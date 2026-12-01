"""Closed definition proof DATA. No acquisition, subprocess or source loading."""
import hashlib
import json
import re

KIND = 'genuine-core-definitions-hosttest-v1'
CONTRACT = 'genuine-nine-file-definitions-proof-v1'
AUDIT_CONTRACT = 'definition-read-only-admission-audit-v1'
COMMIT = 'db96f5eaa77a8d3e8eec8923a518fa2326f0d46a'
HELPERS = ('boundary-source', 'boundary-fields', 'definition-catalog',
           'definition-context', 'definition-owner', 'definition-worker')
NAMES = ('load.php', 'plugin.php', 'class-wp-hook.php', 'class-wp-filter-sentinel.php',
         'formatting.php', 'functions.php', 'option.php', 'cache.php', 'class-wp-object-cache.php')
FLAGS = ('physical_boundary_verified', 'registration_lifetime_verified', 'effective_charset_observed',
         'consumer_closure_verified', 'dependency_closure_verified', 'native_execution_enabled', 'production_eligible')
SLOTS = ('option_blog_charset', 'pre_option_blog_charset', 'pre_option', 'default_option_blog_charset',
         'pre_wp_load_alloptions', 'pre_cache_alloptions', 'alloptions', 'all', 'wp_autoload_values_to_autoload')
LIMITS = {'job': 600, 'phase': 60, 'cleanup': 30, 'child': 15, 'stdout': 8192, 'stderr': 65536}
SAFE_REFUSALS = frozenset('''catalog-bound catalog-shape job-context exact-head workflow-origin
ci-response-bound ci-runs ordinary-ci-required ci-run-id duplicate-key packet-bound packet-json
packet-keys packet-origin packet-identity packet-time-points packet-phase packet-cache packet-hooks
packet-slot packet-callback checkout-head checkout-path source-redirect acquisition-deadline
source-response source-pin ci-response owned-source-pin owned-helper-pin owned-marker context-control
source-control genuine-positive batch-terminal runner-temp host-platform job-clock job-reserve
cleanup-retained-journal one-owned-entry test-runtime checkout-runtime-drift journal-ownership
completion-reserve total-receipt-bound fixed-argv audit-deadline'''.split())


class Refusal(Exception):
    """Fixed reason only, never raw native or HTTP diagnostics."""


def require(value, reason):
    if not value:
        raise Refusal(reason)


def digest(data):
    return hashlib.sha256(data).hexdigest()


def rows(catalog):
    require(type(catalog) is bytes and len(catalog) <= 65536, 'catalog-bound')
    found = re.findall(rb"'([a-z-]+\.php)'\s*=> array\( (\d+), '([a-f0-9]{64})' \)", catalog)
    result = [(name.decode('ascii'), int(size), sha.decode('ascii')) for name, size, sha in found]
    require(tuple(name for name, _, _ in result) == NAMES and sum(size for _, size, _ in result) == 901357, 'catalog-shape')
    return result


def admit(env, expected_contract=CONTRACT):
    require(expected_contract in (CONTRACT, AUDIT_CONTRACT), 'job-context')
    expected = {'GITHUB_ACTIONS': 'true', 'GITHUB_EVENT_NAME': 'workflow_dispatch',
                'GITHUB_REPOSITORY': 'NichlasB/alynt-drime-backups-dashboard', 'GITHUB_REF': 'refs/heads/master',
                'GITHUB_ACTOR': 'NichlasB', 'GITHUB_JOB': 'definitions', 'GITHUB_RUN_ATTEMPT': '1',
                'ADBP_DEFINITION_CONTRACT': expected_contract, 'RUNNER_OS': 'Linux'}
    require(all(env.get(key) == value for key, value in expected.items()), 'job-context')
    head, run = env.get('GITHUB_SHA', ''), env.get('GITHUB_RUN_ID', '')
    require(re.fullmatch('[a-f0-9]{40}', head) and head == env.get('ADBP_EXPECTED_HEAD')
            == env.get('GITHUB_WORKFLOW_SHA'), 'exact-head')
    require(re.fullmatch('[1-9][0-9]{0,19}', run) and env.get('GITHUB_WORKFLOW_REF')
            == 'NichlasB/alynt-drime-backups-dashboard/.github/workflows/source-policy-ppa-core-definitions.yml@refs/heads/master', 'workflow-origin')
    return {'run': run, 'head': head}


def ordinary_ci(raw, job):
    require(type(raw) is bytes and 0 < len(raw) <= 65536, 'ci-response-bound')
    value = json.loads(raw, object_pairs_hook=unique)
    require(type(value) is dict and type(value.get('workflow_runs')) is list and len(value['workflow_runs']) == 1, 'ci-runs')
    run = value['workflow_runs'][0]
    require(type(run) is dict and run.get('head_sha') == job['head'] and run.get('status') == 'completed'
            and run.get('conclusion') == 'success' and run.get('event') == 'push', 'ordinary-ci-required')
    require(type(run.get('id')) is int and run['id'] > 0, 'ci-run-id')
    return run['id']


def unique(pairs):
    result = {}
    for key, value in pairs:
        require(key not in result, 'duplicate-key')
        result[key] = value
    return result


def exact(value, keys):
    return type(value) is dict and list(value) == list(keys)


def packet(wire, job, helper, runtime, pins):
    require(type(wire) is bytes and 0 < len(wire) <= LIMITS['stdout'], 'packet-bound')
    try:
        value = json.loads(wire, object_pairs_hook=unique)
    except (ValueError, UnicodeError):
        raise Refusal('packet-json') from None
    require(exact(value, ('model', 'evidence_kind', 'job', 'helper', 'runtime', 'core', 'points', 'elapsed_ns') + FLAGS), 'packet-keys')
    require(value['model'] == 'ppa-definition-worker-v1' and value['evidence_kind'] == KIND
            and exact(value['job'], ('run', 'head')) and value['job'] == job, 'packet-origin')
    require(value['helper'] == helper and value['runtime'] == runtime
            and value['core'] == digest('\n'.join(sha for _, _, sha in pins).encode())
            and all(value[key] is False for key in FLAGS), 'packet-identity')
    require(type(value['elapsed_ns']) is int and 0 <= value['elapsed_ns'] < 60_000_000_000
            and type(value['points']) is list and len(value['points']) == 2, 'packet-time-points')
    sources = {name: sha for name, _, sha in pins}
    for i, point in enumerate(value['points']):
        require(exact(point, ('phase', 'cache', 'hooks')) and point['phase'] == ('empty-fixture-prepared', 'warm-fixture-prepared')[i], 'packet-phase')
        cache = point['cache']
        require(exact(cache, ('alloptions', 'options', 'notoptions', 'protected_cache'))
                and cache['alloptions'] == ('UTF-8' if i else None) and cache['options'] == ('UTF-8' if i else None)
                and cache['notoptions'] is False and cache['protected_cache'] is False, 'packet-cache')
        require(type(point['hooks']) is list and len(point['hooks']) == 9, 'packet-hooks')
        for n, hook in enumerate(point['hooks']):
            require(exact(hook, ('name', 'callbacks')) and hook['name'] == SLOTS[n]
                    and type(hook['callbacks']) is list and len(hook['callbacks']) == (0 if n else 2), 'packet-slot')
            if not n:
                for k, callback in enumerate(hook['callbacks']):
                    name, file = (('_wp_specialchars', 'formatting.php'), ('_canonical_charset', 'functions.php'))[k]
                    require(exact(callback, ('name', 'priority', 'accepted_args', 'source', 'digest'))
                            and callback['name'] == name and type(callback['priority']) is int and callback['priority'] == 10
                            and type(callback['accepted_args']) is int and callback['accepted_args'] == 1
                            and callback['source'] == 'core/wp-includes/' + file and callback['digest'] == sources[file], 'packet-callback')
    return value
