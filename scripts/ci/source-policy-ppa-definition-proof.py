"""ONE manual definition-only host-test batch. Never imported by ordinary CI."""
import importlib.util
import json
import os
from pathlib import Path
import re
import ssl
import subprocess
import sys
import tempfile
import time
import urllib.request
import urllib.error


def sibling(name):
    spec = importlib.util.spec_from_file_location(name, Path(__file__).with_name(name + '.py'))
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module


P = sibling('source_policy_definition_protocol')
IO = sibling('source_policy_definition_io')
ROOT = Path(__file__).resolve().parents[2]
STAGE = 'admission'
AUDIT_MODE = '--read-only-admission-audit'
STAGES = frozenset(('admission', 'checkout-head', 'checkout-status', 'checkout-files', 'ci-prerequisite',
                    'completion-checkout-head', 'completion-checkout-status', 'completion-checkout-files',
                    'runtime-admission', 'owned-materialization', 'source-acquisition', 'context-control',
                    'source-control', 'genuine-positive'))
SEAL = ('.github/workflows/source-policy-ppa-core-definitions.yml',
        'scripts/ci/source-policy-ppa-definition-controller.mjs',
        'scripts/ci/source-policy-ppa-definition-proof.py',
        'scripts/ci/source_policy_definition_protocol.py', 'scripts/ci/source_policy_definition_io.py')


def git(*args):
    return subprocess.check_output(['/usr/bin/git', '--no-optional-locks', *args], cwd=ROOT, timeout=5,
                                   env={'PATH': '/usr/bin:/bin', 'LANG': 'C'}, stderr=subprocess.DEVNULL).decode().strip()


def checkout(job, completion=False):
    global STAGE
    prefix = 'completion-' if completion else ''
    STAGE = prefix + 'checkout-head'
    P.require(git('rev-parse', 'HEAD') == job['head'], 'checkout-head')
    STAGE = prefix + 'checkout-status'
    P.require(not git('status', '--porcelain'), 'checkout-head')
    STAGE = prefix + 'checkout-files'
    files = SEAL + tuple('scripts/ci/source-policy-ppa-' + part + '.php' for part in P.HELPERS)
    values = {}
    for relative in files:
        file = ROOT / relative
        IO.regular(file, 65536)
        P.require(file.resolve() == file, 'checkout-path')
        values[relative] = IO.hash_file(file)
    return values


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        raise P.Refusal('source-redirect')


def fetch(name, size, sha, end):
    P.require(time.monotonic() < end, 'acquisition-deadline')
    url = 'https://raw.githubusercontent.com/WordPress/WordPress/' + P.COMMIT + '/wp-includes/' + name
    opener = urllib.request.build_opener(urllib.request.ProxyHandler({}), NoRedirect(),
                                        urllib.request.HTTPSHandler(context=ssl.create_default_context()))
    request = urllib.request.Request(url, headers={'Accept-Encoding': 'identity', 'User-Agent': 'ADBP-definition-proof'})
    with opener.open(request, timeout=min(5, max(0.001, end - time.monotonic()))) as response:
        P.require(response.status == 200 and response.geturl() == url
                  and response.headers.get('Content-Encoding', 'identity') == 'identity', 'source-response')
        data = response.read(size + 1)
    P.require(time.monotonic() < end and len(data) == size and P.digest(data) == sha, 'source-pin')
    return data


def prerequisite(job):
    global STAGE
    STAGE = 'ci-prerequisite'
    # Public read-only metadata; no token/permission increase or inherited secret.
    url = ('https://api.github.com/repos/NichlasB/alynt-drime-backups-dashboard/actions/workflows/ci.yml/runs'
           '?head_sha=' + job['head'] + '&status=completed&per_page=1')
    opener = urllib.request.build_opener(urllib.request.ProxyHandler({}), NoRedirect(),
                                        urllib.request.HTTPSHandler(context=ssl.create_default_context()))
    with opener.open(urllib.request.Request(url, headers={'Accept-Encoding': 'identity', 'User-Agent': 'ADBP-definition-proof'}), timeout=5) as response:
        P.require(response.status == 200 and response.geturl() == url, 'ci-response')
        raw = response.read(65537)
    return P.ordinary_ci(raw, job)


def failure_packet(error, stage, audit=False):
    """Fixed failure-only facts. Never format exception text, args, URLs or headers."""
    reason, category, status = 'owned-supervisor-refused', 'unclassified', None
    kind = type(error)
    if kind is P.Refusal:
        category = 'guard'
        if len(error.args) == 1 and type(error.args[0]) is str and error.args[0] in P.SAFE_REFUSALS:
            reason = error.args[0]
    elif kind is urllib.error.HTTPError:
        category = 'http'
        if type(error.code) is int and 400 <= error.code <= 599:
            status = error.code
    elif kind is urllib.error.URLError:
        nested = type(error.reason)
        category = 'tls-verification' if nested is ssl.SSLCertVerificationError else (
            'tls' if nested is ssl.SSLError else 'timeout' if nested is TimeoutError else 'network')
    else:
        category = {ssl.SSLCertVerificationError: 'tls-verification', ssl.SSLError: 'tls',
                    TimeoutError: 'timeout', subprocess.TimeoutExpired: 'timeout',
                    subprocess.CalledProcessError: 'process-exit', FileNotFoundError: 'missing-file',
                    PermissionError: 'permission', IsADirectoryError: 'file-type', OSError: 'io',
                    json.JSONDecodeError: 'json', UnicodeDecodeError: 'encoding', MemoryError: 'memory'}.get(kind, 'unclassified')
        if kind is RuntimeError and len(error.args) == 1 and type(error.args[0]) is str and error.args[0] == 'regular-file':
            category = 'file-shape-or-ownership'
    return {'model': 'ppa-definition-admission-audit-v1' if audit else 'ppa-owned-definition-proof-v1', 'unavailable': True,
            'stage': stage if type(stage) is str and stage in STAGES else 'unknown',
            'reason': reason, 'category': category, 'http_status': status}


def verify_image(image, pins, helpers, marker):
    image.verify_ownership()
    for name, size, sha in pins:
        path = image.root / 'core/wp-includes' / name
        P.require(IO.regular(path, size).st_size == size and IO.hash_file(path) == sha, 'owned-source-pin')
    for part, data in helpers.items():
        path = image.root / 'proof/scripts/ci' / ('source-policy-ppa-' + part + '.php')
        P.require(path.read_bytes() == data, 'owned-helper-pin')
    P.require((image.root / '.definition-owner').read_bytes() == marker, 'owned-marker')


def batch(image, pins, helpers, marker, php, runtime, env, job, phase_end, credit):
    global STAGE
    worker = image.root / 'proof/scripts/ci/source-policy-ppa-definition-worker.php'
    STAGE = 'context-control'
    wrong = dict(env, ADBP_EXPECTED_HEAD='0' * 40)
    code, out, err = IO.supervise(php, worker, wrong, image, phase_end, credit)
    P.require(code == 1 and out == b'' and err == b'definition-refused', 'context-control')
    verify_image(image, pins, helpers, marker)
    file = image.root / 'core/wp-includes/load.php'
    original = file.read_bytes()
    file.chmod(0o600)
    STAGE = 'source-control'
    try:
        with file.open('r+b') as stream:
            stream.seek(len(original) - 1)
            stream.write(b' ' if original[-1:] != b' ' else b'\n')
        code, out, err = IO.supervise(php, worker, env, image, phase_end, credit)
        P.require(code == 1 and out == b'' and err == b'definition-refused', 'source-control')
    finally:
        with file.open('r+b') as stream:
            stream.write(original)
        file.chmod(0o400)
    verify_image(image, pins, helpers, marker)
    STAGE = 'genuine-positive'
    code, out, err = IO.supervise(php, worker, env, image, phase_end, credit)
    P.require(code == 0 and not err, 'genuine-positive')
    result = P.packet(out, job, env['ADBP_HELPER_IDENTITY'], runtime, pins)
    verify_image(image, pins, helpers, marker)
    P.require(time.monotonic() < phase_end and image.active is None, 'batch-terminal')
    return result


def paths(job):
    temp = Path(os.environ.get('RUNNER_TEMP', ''))
    P.require(temp.is_absolute() and temp.resolve() == temp and temp.is_dir() and not temp.is_symlink(), 'runner-temp')
    return temp, temp / ('adb-definition-' + job['run'] + '-' + job['head'] + '.journal')


def admission_audit(job, started):
    """Only existing checkout/seal and public CI metadata reads. No runtime entry."""
    begin = time.monotonic()
    seal = checkout(job)
    ci_run = prerequisite(job)
    P.require(0 <= time.monotonic() - begin < 60 and time.monotonic() - started < 570, 'audit-deadline')
    result = {'model': 'ppa-definition-admission-audit-v1', 'evidence_kind': 'read-only-admission-audit',
              'job': job, 'checkout_identity': P.digest(json.dumps(seal, sort_keys=True).encode()),
              'checked_files': len(seal), 'ordinary_ci_run': ci_run,
              'completed_checks': ['checkout-head', 'checkout-status', 'checkout-files', 'ci-prerequisite'],
              'runtime_admission_performed': False, 'qualification_root_created': False,
              'source_acquisition_performed': False, 'genuine_execution_performed': False,
              **{key: False for key in P.FLAGS}}
    wire = json.dumps(result, separators=(',', ':'))
    P.require(len(wire.encode()) <= 8192, 'total-receipt-bound')
    return wire


def main(mode):
    global STAGE
    P.require(mode in ('--approved-definition-proof', '--reconcile', AUDIT_MODE), 'fixed-argv')
    job = P.admit(os.environ, P.AUDIT_CONTRACT if mode == AUDIT_MODE else P.CONTRACT)
    P.require(sys.platform == 'linux' and sys.maxsize > 2**32, 'host-platform')
    job_start = os.environ.get('ADBP_JOB_STARTED_NS', '')
    P.require(re.fullmatch('[0-9]{1,20}', job_start), 'job-clock')
    started = int(job_start) / 1e9
    P.require(0 <= time.monotonic() - started < (600 if mode == '--reconcile' else 570), 'job-reserve')
    if mode == AUDIT_MODE:
        print(admission_audit(job, started))
        return
    temp, journal = paths(job)
    if mode == '--reconcile':
        # A retained journal means ownership/process cleanup is unresolved. Never guess/delete.
        P.require(not journal.exists() and not journal.is_symlink(), 'cleanup-retained-journal')
        print('{"definition_cleanup_verified":true}')
        return
    P.require(mode == '--approved-definition-proof' and not journal.exists() and not journal.is_symlink(), 'one-owned-entry')
    seal = checkout(job)
    ci_run = prerequisite(job)
    STAGE = 'runtime-admission'
    pins = P.rows((ROOT / 'scripts/ci/source-policy-ppa-definition-catalog.php').read_bytes())
    php = Path(os.environ.get('ADBP_TEST_PHP', ''))
    build, runtime = os.environ.get('ADBP_TEST_BUILD', ''), os.environ.get('ADBP_TEST_SHA256', '')
    P.require(php.is_absolute() and php.resolve() == php and php.is_file() and not php.is_symlink()
              and re.fullmatch(r'8\.3\.\d+', build) and re.fullmatch('[a-f0-9]{64}', runtime)
              and IO.hash_file(php) == runtime, 'test-runtime')
    IO.parent_limits()  # No new candidate/codec exception; same or stricter outer ceilings.
    STAGE = 'owned-materialization'
    phase_start = time.monotonic()
    phase_end = min(phase_start + 60, started + 570)
    helpers = {part: (ROOT / ('scripts/ci/source-policy-ppa-' + part + '.php')).read_bytes() for part in P.HELPERS}
    helper = P.digest('\n'.join(P.digest(data) for data in helpers.values()).encode())
    marker = (P.KIND + '\n' + job['run'] + '\n' + job['head'] + '\n' + runtime + '\n' + helper + '\n').encode()
    with journal.open('x') as stream:
        journal_identity = os.fstat(stream.fileno())
        stream.write('definition-owned-proof-in-progress\n')
    image, result, cleaned = None, None, False
    credit = {'stdout': 0, 'stderr': 0}
    try:
        image = IO.OwnedImage(Path(tempfile.mkdtemp(prefix='adb-definition-' + job['run'] + '-', dir=temp)))
        for directory in ('core', 'core/wp-includes', 'proof', 'proof/scripts', 'proof/scripts/ci'):
            image.directory(directory)
        image.write('.definition-owner', marker)
        for part, data in helpers.items():
            image.write('proof/scripts/ci/source-policy-ppa-' + part + '.php', data)
        for name, size, sha in pins:
            STAGE = 'source-acquisition'
            image.write('core/wp-includes/' + name, fetch(name, size, sha, phase_end))
        verify_image(image, pins, helpers, marker)
        env = {key: os.environ[key] for key in ('GITHUB_ACTIONS', 'GITHUB_REPOSITORY', 'GITHUB_JOB', 'GITHUB_REF', 'GITHUB_ACTOR', 'GITHUB_RUN_ATTEMPT', 'GITHUB_RUN_ID', 'GITHUB_SHA', 'ADBP_EXPECTED_HEAD')}
        env.update({'LANG': 'C', 'LC_ALL': 'C', 'PHP_INI_SCAN_DIR': '',
                    'ADBP_HELPER_IDENTITY': helper, 'ADBP_RUNTIME_HASH': runtime})
        result = batch(image, pins, helpers, marker, php, runtime, env, job, phase_end, credit)
        P.require(checkout(job, completion=True) == seal and IO.hash_file(php) == runtime, 'checkout-runtime-drift')
    finally:
        if image is not None:
            image.cleanup()
        cleaned = True
        current_journal = IO.regular(journal, 512)
        P.require((current_journal.st_dev, current_journal.st_ino)
                  == (journal_identity.st_dev, journal_identity.st_ino), 'journal-ownership')
        journal.unlink()
    P.require(cleaned and result is not None and time.monotonic() - started < 570, 'completion-reserve')
    receipt = {'model': 'ppa-owned-definition-proof-v1', 'evidence_kind': P.KIND, 'job': job,
               'runtime_build': build, 'runtime_sha256': runtime, 'checkout_identity': P.digest(json.dumps(seal, sort_keys=True).encode()),
               'source_files': 9, 'source_bytes': 901357, 'children': 3, 'refusal_controls': 2,
               'ordinary_ci_run': ci_run,
               'fixture_points': [point['phase'] for point in result['points']],
               'phase_ms': int((time.monotonic() - phase_start) * 1000), 'stdout_total': credit['stdout'],
               'stderr_total': credit['stderr'], 'source_rechecked': True, 'exit_eof_reap_verified': True,
               'cleanup_verified': True, **{key: False for key in P.FLAGS}}
    wire = json.dumps(receipt, separators=(',', ':'))
    P.require(len(wire.encode()) + credit['stdout'] <= 8192, 'total-receipt-bound')
    print(wire)


if __name__ == '__main__':
    try:
        if len(sys.argv) != 2:
            raise P.Refusal('fixed-argv')
        main(sys.argv[1])
    except Exception as error:
        print(json.dumps(failure_packet(error, STAGE, audit=sys.argv[1:] == [AUDIT_MODE])))
        sys.exit(1)
