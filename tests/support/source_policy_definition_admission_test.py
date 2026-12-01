"""Failure classification and admission API tests only. No real process/network IO."""
import ast
import importlib.util
import json
from pathlib import Path
import ssl
import subprocess
import sys
from types import SimpleNamespace
import unittest
from unittest.mock import MagicMock, patch
import urllib.error

ROOT = Path(__file__).resolve().parents[2]
FILE = ROOT / 'scripts/ci/source-policy-ppa-definition-proof.py'
spec = importlib.util.spec_from_file_location('isolated_admission_owner', FILE)
M = importlib.util.module_from_spec(spec); spec.loader.exec_module(M)
JOB = {'run': '123', 'head': 'a' * 40}
SECRET = 'DO-NOT-EXPORT-private-url-token-path-message-body'


class Poison:
    def __str__(self): raise AssertionError('No arbitrary formatting')
    def __repr__(self): raise AssertionError('No arbitrary representation')
    def __eq__(self, other): raise AssertionError('No arbitrary comparison')


def stage(module):
    return module.checkout.__globals__['STAGE']


def safe(case, row, category, status=None):
    case.assertEqual(list(row), ['model', 'unavailable', 'stage', 'reason', 'category', 'http_status'])
    case.assertIs(row['unavailable'], True)
    case.assertEqual(row['category'], category); case.assertEqual(row['http_status'], status)
    wire = json.dumps(row)
    case.assertNotIn(SECRET, wire); case.assertLess(len(wire), 512)
    case.assertNotIn('production_eligible', row); case.assertNotIn('execution_enabled', row)


class Classification(unittest.TestCase):
    def test_fixed_io_process_categories(self):
        cases = [(FileNotFoundError(SECRET), 'missing-file'), (PermissionError(SECRET), 'permission'),
                 (IsADirectoryError(SECRET), 'file-type'), (OSError(SECRET), 'io'),
                 (subprocess.CalledProcessError(1, SECRET, output=SECRET, stderr=SECRET), 'process-exit'),
                 (subprocess.TimeoutExpired(SECRET, 5, output=SECRET, stderr=SECRET), 'timeout'),
                 (TimeoutError(SECRET), 'timeout'), (MemoryError(SECRET), 'memory'),
                 (json.JSONDecodeError(SECRET, SECRET, 0), 'json'),
                 (UnicodeDecodeError('utf-8', SECRET.encode(), 0, 1, SECRET), 'encoding'),
                 (RuntimeError('regular-file'), 'file-shape-or-ownership')]
        for error, category in cases:
            safe(self, M.failure_packet(error, 'checkout-files'), category)

    def test_http_status_is_typed_bounded_and_not_a_rate_limit_inference(self):
        for code in (400, 403, 429, 500, 599, True, 403.0, 399, 600, SECRET, Poison()):
            error = urllib.error.HTTPError(SECRET, code, Poison(), {'Authorization': SECRET}, None)
            expected = code if type(code) is int and 400 <= code <= 599 else None
            safe(self, M.failure_packet(error, 'ci-prerequisite'), 'http', expected)
        for headers in ({'X-RateLimit-Remaining': '0'}, {'X-RateLimit-Remaining': '500'}):
            row = M.failure_packet(urllib.error.HTTPError(SECRET, 403, SECRET, headers, None), 'ci-prerequisite')
            self.assertEqual(row['category'], 'http'); self.assertEqual(row['http_status'], 403)
            self.assertNotIn('rate', json.dumps(row))

    def test_tls_network_timeout_without_reason_text(self):
        for nested, category in [(ssl.SSLCertVerificationError(SECRET), 'tls-verification'),
                                 (ssl.SSLError(SECRET), 'tls'), (TimeoutError(SECRET), 'timeout'),
                                 (Poison(), 'network')]:
            safe(self, M.failure_packet(urllib.error.URLError(nested), 'ci-prerequisite'), category)
        safe(self, M.failure_packet(ssl.SSLCertVerificationError(SECRET), 'ci-prerequisite'), 'tls-verification')

    def test_guard_reasons_are_closed_not_arbitrary_exception_messages(self):
        for reason in M.P.SAFE_REFUSALS:
            row = M.failure_packet(M.P.Refusal(reason), 'admission')
            safe(self, row, 'guard'); self.assertEqual(row['reason'], reason)
        for reason in (SECRET, Poison(), True, None):
            row = M.failure_packet(M.P.Refusal(reason), 'admission')
            safe(self, row, 'guard'); self.assertEqual(row['reason'], 'owned-supervisor-refused')

    def test_unknown_subclass_and_stage_never_invoke_magic(self):
        class TrapError(Exception):
            def __str__(self): raise AssertionError('No exception formatting')
        class TrapHTTP(urllib.error.HTTPError):
            def __getattribute__(self, key): raise AssertionError('No subclass property reads')
        error = TrapHTTP.__new__(TrapHTTP)
        for item in (TrapError(Poison()), error, RuntimeError(Poison())):
            row = M.failure_packet(item, Poison()); safe(self, row, 'unclassified')
            self.assertEqual(row['stage'], 'unknown')

    def test_all_current_code_owned_refusals_are_listed(self):
        reasons = set()
        for file in (FILE, ROOT / 'scripts/ci/source_policy_definition_protocol.py'):
            for node in ast.walk(ast.parse(file.read_text())):
                if isinstance(node, ast.Call) and node.args:
                    name = node.func.attr if isinstance(node.func, ast.Attribute) else getattr(node.func, 'id', '')
                    arg = node.args[-1] if name == 'require' else node.args[0] if name == 'Refusal' else None
                    if isinstance(arg, ast.Constant) and type(arg.value) is str: reasons.add(arg.value)
        self.assertTrue(reasons); self.assertLessEqual(reasons, M.P.SAFE_REFUSALS)


class Admission(unittest.TestCase):
    def test_job_refusal_precedes_all_checkout_and_network_reads(self):
        with patch.object(M.P, 'admit', side_effect=M.P.Refusal('job-context')), patch.object(M, 'checkout') as checkout, patch.object(M, 'prerequisite') as network:
            with self.assertRaises(M.P.Refusal): M.main('--approved-definition-proof')
        checkout.assert_not_called(); network.assert_not_called()

    def test_positive_checkout_and_completion_stages(self):
        for completion in (False, True):
            seen = []
            def git(*args):
                seen.append(stage(M)); return JOB['head'] if args[0] == 'rev-parse' else ''
            with patch.object(M, 'git', side_effect=git), patch.object(M.IO, 'regular'), patch.object(M.IO, 'hash_file', return_value='b' * 64):
                values = M.checkout(JOB, completion=completion)
            prefix = 'completion-' if completion else ''
            self.assertEqual(seen, [prefix+'checkout-head', prefix+'checkout-status'])
            self.assertEqual(stage(M), prefix+'checkout-files')
            self.assertEqual(len(values), len(M.SEAL) + len(M.P.HELPERS))

    def test_wrong_head_refuses_before_status_or_file_io(self):
        with patch.object(M, 'git', return_value='b' * 40) as git, patch.object(M.IO, 'regular') as regular:
            with self.assertRaises(M.P.Refusal): M.checkout(JOB)
        self.assertEqual(git.call_count, 1); regular.assert_not_called()
        self.assertEqual(stage(M), 'checkout-head')

    def test_actual_git_wrapper_and_status_failures_are_distinguishable(self):
        error = subprocess.CalledProcessError(1, SECRET, output=SECRET, stderr=SECRET)
        with patch.object(M.subprocess, 'check_output', side_effect=error) as process:
            with self.assertRaises(subprocess.CalledProcessError) as found: M.checkout(JOB)
        self.assertEqual(process.call_args.kwargs['timeout'], 5)
        self.assertIs(process.call_args.kwargs['stderr'], subprocess.DEVNULL)
        safe(self, M.failure_packet(found.exception, stage(M)), 'process-exit')
        self.assertEqual(stage(M), 'checkout-head')
        with patch.object(M, 'git', side_effect=[JOB['head'], TimeoutError(SECRET)]):
            with self.assertRaises(TimeoutError) as found: M.checkout(JOB)
        safe(self, M.failure_packet(found.exception, stage(M)), 'timeout')
        self.assertEqual(stage(M), 'checkout-status')

    def test_checkout_file_failure_keeps_fixed_operation_only(self):
        with patch.object(M, 'git', side_effect=[JOB['head'], '']), patch.object(M.IO, 'regular', side_effect=RuntimeError('regular-file')):
            with self.assertRaises(RuntimeError) as found: M.checkout(JOB)
        safe(self, M.failure_packet(found.exception, stage(M)), 'file-shape-or-ownership')
        self.assertEqual(stage(M), 'checkout-files')

    def test_positive_ci_read_preserves_bounds_and_gate(self):
        raw = json.dumps({'workflow_runs': [{'id': 42, 'head_sha': JOB['head'], 'status': 'completed', 'conclusion': 'success', 'event': 'push'}]}).encode()
        response = MagicMock(status=200); response.geturl.return_value = 'https://api.github.com/repos/NichlasB/alynt-drime-backups-dashboard/actions/workflows/ci.yml/runs?head_sha='+JOB['head']+'&status=completed&per_page=1'
        response.read.return_value = raw
        opener = MagicMock(); opener.open.return_value.__enter__.return_value = response
        with patch.object(M.ssl, 'create_default_context'), patch.object(M.urllib.request, 'build_opener', return_value=opener):
            self.assertEqual(M.prerequisite(JOB), 42)
        self.assertEqual(stage(M), 'ci-prerequisite'); response.read.assert_called_once_with(65537)
        self.assertEqual(opener.open.call_args.kwargs['timeout'], 5)
        self.assertNotIn('Authorization', opener.open.call_args.args[0].headers)

    def test_ci_exception_classification_has_no_extra_request(self):
        for error, category in [(urllib.error.HTTPError(SECRET, 403, Poison(), {}, None), 'http'),
                                (urllib.error.URLError(ssl.SSLCertVerificationError(SECRET)), 'tls-verification')]:
            opener = MagicMock(); opener.open.side_effect = error
            with patch.object(M.ssl, 'create_default_context'), patch.object(M.urllib.request, 'build_opener', return_value=opener):
                with self.assertRaises(type(error)) as found: M.prerequisite(JOB)
            opener.open.assert_called_once()
            safe(self, M.failure_packet(found.exception, stage(M)), category, 403 if category == 'http' else None)


class SemanticControls(unittest.TestCase):
    def test_privacy_and_stage_controls_are_assertion_killed(self):
        source = FILE.read_text()
        def clone(before, after):
            self.assertIn(before, source)
            namespace = {'__name__': 'isolated_admission_control', '__file__': str(FILE)}
            exec(compile(source.replace(before, after, 1), '<admission-control>', 'exec'), namespace)
            return SimpleNamespace(**namespace)
        candidate = clone('error.args[0] in P.SAFE_REFUSALS', 'True')
        with self.assertRaises(AssertionError): safe(self, candidate.failure_packet(candidate.P.Refusal(SECRET), 'admission'), 'guard')
        candidate = clone('type(error.code) is int and 400 <= error.code <= 599', 'True')
        with self.assertRaises(AssertionError): safe(self, candidate.failure_packet(urllib.error.HTTPError(SECRET, SECRET, SECRET, {}, None), 'ci-prerequisite'), 'http')
        candidate = clone("STAGE = prefix + 'checkout-status'", "STAGE = 'admission'")
        # Functions retain their own RAM-image globals, not a copied ready ticket.
        namespace = candidate.checkout.__globals__
        with patch.object(candidate.IO, 'regular'), patch.object(candidate.IO, 'hash_file', return_value='b' * 64):
            seen = []
            def git(*args): seen.append(stage(candidate)); return JOB['head'] if args[0] == 'rev-parse' else ''
            with patch.dict(namespace, {'git': git}): candidate.checkout(JOB)
        with self.assertRaises(AssertionError): self.assertEqual(seen, ['checkout-head', 'checkout-status'])


if __name__ == '__main__':
    result = unittest.TextTestRunner(verbosity=0).run(unittest.defaultTestLoader.loadTestsFromModule(sys.modules[__name__]))
    print(json.dumps({'tests': result.testsRun, 'failures': len(result.failures), 'errors': len(result.errors), 'skips': len(result.skipped)}))
    sys.exit(not result.wasSuccessful())
