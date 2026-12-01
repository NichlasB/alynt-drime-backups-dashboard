"""Read-only audit API/barrier tests. No real network, process or fixture IO."""
import contextlib
import importlib.util
import io
import json
from pathlib import Path
import sys
from types import SimpleNamespace
import unittest
from unittest.mock import Mock, patch

ROOT = Path(__file__).resolve().parents[2]
FILE = ROOT / 'scripts/ci/source-policy-ppa-definition-proof.py'
spec = importlib.util.spec_from_file_location('audit_existing_fixtures', ROOT / 'tests/support/source_policy_definition_proof_test.py')
F = importlib.util.module_from_spec(spec); spec.loader.exec_module(F)
M, P, JOB = F.M, F.P, F.JOB


def environment():
    value = F.env()
    value['ADBP_DEFINITION_CONTRACT'] = P.AUDIT_CONTRACT
    value['ADBP_JOB_STARTED_NS'] = '100000000000'
    return value


class Audit(unittest.TestCase):
    def invoke(self, module=M, prerequisite=42):
        output = io.StringIO()
        checkout = Mock(return_value={'fixed': 'b'*64})
        metadata = Mock(return_value=prerequisite)
        namespace = module.main.__globals__
        # Any fallthrough is an assertion failure, not a native/parser error.
        closed = {'checkout': checkout, 'prerequisite': metadata,
                  'paths': Mock(side_effect=AssertionError('audit must not enter fixture paths')),
                  'fetch': Mock(side_effect=AssertionError('audit must not acquire sources')),
                  'batch': Mock(side_effect=AssertionError('audit must not execute a child'))}
        with patch.dict(module.os.environ, environment(), clear=True), patch.object(module.sys, 'platform', 'linux'), patch.object(module.time, 'monotonic', return_value=101), patch.dict(namespace, closed), patch.object(module.IO, 'parent_limits', side_effect=AssertionError('audit must not enter runtime limits')), contextlib.redirect_stdout(output):
            module.main(module.AUDIT_MODE)
        checkout.assert_called_once_with(JOB); metadata.assert_called_once_with(JOB)
        return json.loads(output.getvalue())

    def test_positive_stops_before_runtime_or_fixture_paths(self):
        row = self.invoke()
        self.assertEqual(row['model'], 'ppa-definition-admission-audit-v1')
        self.assertEqual(row['evidence_kind'], 'read-only-admission-audit')
        self.assertEqual(row['ordinary_ci_run'], 42)
        self.assertEqual(row['completed_checks'], ['checkout-head', 'checkout-status', 'checkout-files', 'ci-prerequisite'])
        for key in ('runtime_admission_performed', 'qualification_root_created', 'source_acquisition_performed', 'genuine_execution_performed') + P.FLAGS:
            self.assertIs(row[key], False)
        self.assertLess(len(json.dumps(row)), 8192)
        with self.assertRaises(P.Refusal): P.packet(json.dumps(row).encode(), JOB, F.HELPER, F.RUNTIME, F.PINS)

    def test_mode_contract_domains_never_mix(self):
        audit_env = environment()
        self.assertEqual(P.admit(audit_env, P.AUDIT_CONTRACT), JOB)
        with self.assertRaises(P.Refusal): P.admit(audit_env)
        with self.assertRaises(P.Refusal): P.admit(F.env(), P.AUDIT_CONTRACT)
        with self.assertRaises(P.Refusal): P.admit(audit_env, 'invented')
        with patch.dict(M.os.environ, F.env(), clear=True), patch.object(M, 'checkout') as checkout:
            with self.assertRaises(P.Refusal): M.main(M.AUDIT_MODE)
        checkout.assert_not_called()
        with patch.dict(M.os.environ, audit_env, clear=True), patch.object(M, 'checkout') as checkout:
            with self.assertRaises(P.Refusal): M.main('--approved-definition-proof')
        checkout.assert_not_called()

    def test_unknown_mode_stops_before_context_or_reads(self):
        with patch.object(P, 'admit') as admit, patch.object(M, 'checkout') as checkout:
            with self.assertRaises(P.Refusal): M.main('--invented-audit')
        admit.assert_not_called(); checkout.assert_not_called()

    def test_refused_prerequisite_cannot_produce_audit_success(self):
        with patch.dict(M.os.environ, environment(), clear=True), patch.object(M.sys, 'platform', 'linux'), patch.object(M.time, 'monotonic', return_value=101), patch.object(M, 'checkout', return_value={}), patch.object(M, 'prerequisite', side_effect=P.Refusal('ordinary-ci-required')), patch.object(M, 'paths') as paths:
            with self.assertRaises(P.Refusal): M.main(M.AUDIT_MODE)
        paths.assert_not_called()

    def test_original_phase_and_job_credit_not_extended(self):
        with patch.object(M, 'checkout', return_value={}), patch.object(M, 'prerequisite', return_value=42):
            for times in ([100, 160], [100, 101, 600], [101, 100]):
                with patch.object(M.time, 'monotonic', side_effect=times), self.assertRaises(P.Refusal): M.admission_audit(JOB, 0)

    def test_git_is_fixed_and_disables_optional_index_writes(self):
        with patch.object(M.subprocess, 'check_output', return_value=b'good') as process:
            self.assertEqual(M.git('rev-parse', 'HEAD'), 'good')
        self.assertEqual(process.call_args.args[0], ['/usr/bin/git', '--no-optional-locks', 'rev-parse', 'HEAD'])
        self.assertEqual(process.call_args.kwargs['timeout'], 5)

    def test_failure_uses_distinct_audit_model_without_success_grants(self):
        row = M.failure_packet(PermissionError('not exported'), 'checkout-files', audit=True)
        self.assertEqual(row['model'], 'ppa-definition-admission-audit-v1')
        self.assertIs(row['unavailable'], True); self.assertEqual(row['category'], 'permission')
        self.assertNotIn('not exported', json.dumps(row))

    def test_workflow_skips_php_and_proof_for_audit_contract(self):
        workflow = (ROOT / '.github/workflows/source-policy-ppa-core-definitions.yml').read_text()
        self.assertEqual(workflow.count("if: inputs.contract != 'definition-read-only-admission-audit-v1'"), 4)
        self.assertIn("if: inputs.contract == 'definition-read-only-admission-audit-v1'\n        run: python3 -I -S -B scripts/ci/source-policy-ppa-definition-proof.py --read-only-admission-audit", workflow)
        self.assertIn("if: inputs.contract == 'genuine-nine-file-definitions-proof-v1'", workflow)
        self.assertIn('default: definition-preparation-only-v1', workflow)

    def test_removed_early_return_is_assertion_killed(self):
        source = FILE.read_text()
        before = '        return\n    temp, journal = paths(job)'
        self.assertIn(before, source)
        def clone(text):
            namespace = {'__name__': 'isolated_audit_barrier_control', '__file__': str(FILE)}
            exec(compile(text, '<audit-control>', 'exec'), namespace)
            return SimpleNamespace(**namespace)
        # A nonmutated RAM image must pass the SAME oracle before the mutant kill.
        self.assertEqual(self.invoke(clone(source))['ordinary_ci_run'], 42)
        mutant = clone(source.replace(before, '        pass\n    temp, journal = paths(job)', 1))
        with self.assertRaises(AssertionError): self.invoke(mutant)


if __name__ == '__main__':
    result = unittest.TextTestRunner(verbosity=0).run(unittest.defaultTestLoader.loadTestsFromModule(sys.modules[__name__]))
    print(json.dumps({'tests': result.testsRun, 'failures': len(result.failures), 'errors': len(result.errors), 'skips': len(result.skipped)}))
    sys.exit(not result.wasSuccessful())
