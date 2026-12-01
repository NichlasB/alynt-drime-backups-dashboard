"""Isolated API/IO models only: no acquisition, core, real child or SQL."""
import importlib.util
import json
from pathlib import Path, PurePosixPath
import sys
import stat
from types import SimpleNamespace
import unittest
from unittest.mock import MagicMock, patch

ROOT = Path(__file__).resolve().parents[2]


def load(name, file):
    spec = importlib.util.spec_from_file_location(name, ROOT / file)
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    return module


M = load('definition_proof', 'scripts/ci/source-policy-ppa-definition-proof.py')
P, IO = M.P, M.IO
PINS = P.rows((ROOT / 'scripts/ci/source-policy-ppa-definition-catalog.php').read_bytes())
JOB = {'run': '123', 'head': 'a' * 40}
HELPER, RUNTIME = P.digest('\n'.join(['b' * 64] * 6).encode()), 'c' * 64


def fixture():
    points = []
    sources = {name: sha for name, _, sha in PINS}
    for i, phase in enumerate(('empty-fixture-prepared', 'warm-fixture-prepared')):
        hooks = []
        for n, name in enumerate(P.SLOTS):
            callbacks = [] if n else [{'name': callback, 'priority': 10, 'accepted_args': 1,
                                       'source': 'core/wp-includes/' + file, 'digest': sources[file]}
                                      for callback, file in (('_wp_specialchars', 'formatting.php'), ('_canonical_charset', 'functions.php'))]
            hooks.append({'name': name, 'callbacks': callbacks})
        points.append({'phase': phase, 'cache': {'alloptions': 'UTF-8' if i else None,
                       'options': 'UTF-8' if i else None, 'notoptions': False, 'protected_cache': False}, 'hooks': hooks})
    return {'model': 'ppa-definition-worker-v1', 'evidence_kind': P.KIND, 'job': JOB.copy(),
            'helper': HELPER, 'runtime': RUNTIME, 'core': P.digest('\n'.join(sha for _, _, sha in PINS).encode()),
            'points': points, 'elapsed_ns': 1000, **{key: False for key in P.FLAGS}}


def env():
    return {'GITHUB_ACTIONS': 'true', 'GITHUB_EVENT_NAME': 'workflow_dispatch',
            'GITHUB_REPOSITORY': 'NichlasB/alynt-drime-backups-dashboard', 'GITHUB_REF': 'refs/heads/master',
            'GITHUB_ACTOR': 'NichlasB', 'GITHUB_JOB': 'definitions', 'GITHUB_RUN_ATTEMPT': '1',
            'ADBP_DEFINITION_CONTRACT': P.CONTRACT, 'RUNNER_OS': 'Linux', 'GITHUB_SHA': JOB['head'],
            'GITHUB_WORKFLOW_SHA': JOB['head'], 'ADBP_EXPECTED_HEAD': JOB['head'], 'GITHUB_RUN_ID': JOB['run'],
            'GITHUB_WORKFLOW_REF': 'NichlasB/alynt-drime-backups-dashboard/.github/workflows/source-policy-ppa-core-definitions.yml@refs/heads/master'}


def accept(value):
    return P.packet(json.dumps(value).encode(), JOB, HELPER, RUNTIME, PINS)


class Protocol(unittest.TestCase):
    def test_available(self):
        self.assertEqual(accept(fixture())['points'][1]['cache']['options'], 'UTF-8')

    def test_job(self):
        self.assertEqual(P.admit(env()), JOB)
        for key in env():
            value = env(); value[key] = 'foreign'
            with self.subTest(key=key), self.assertRaises(P.Refusal):
                P.admit(value)

    def test_ci(self):
        run = {'id': 42, 'head_sha': JOB['head'], 'status': 'completed', 'conclusion': 'success', 'event': 'push'}
        self.assertEqual(P.ordinary_ci(json.dumps({'workflow_runs': [run]}).encode(), JOB), 42)
        for key in ('head_sha', 'status', 'conclusion', 'event'):
            value = dict(run); value[key] = 'wrong'
            with self.assertRaises(P.Refusal):
                P.ordinary_ci(json.dumps({'workflow_runs': [value]}).encode(), JOB)

    def test_keys_kinds_and_identity(self):
        for key in ('model', 'evidence_kind', 'helper', 'runtime', 'core'):
            row = fixture(); row[key] = 'wrong'
            with self.assertRaises(P.Refusal): accept(row)
        for change in (lambda row: row.update(extra=True), lambda row: row['job'].update(head='b' * 40)):
            row = fixture(); change(row)
            with self.assertRaises(P.Refusal): accept(row)

    def test_false_flags(self):
        for flag in P.FLAGS:
            for value in (True, 0, None):
                row = fixture(); row[flag] = value
                with self.assertRaises(P.Refusal): accept(row)

    def test_clock_and_points(self):
        for value in (-1, 60_000_000_000, True, 1.0):
            row = fixture(); row['elapsed_ns'] = value
            with self.assertRaises(P.Refusal): accept(row)
        row = fixture(); row['points'].reverse()
        with self.assertRaises(P.Refusal): accept(row)

    def test_cache(self):
        for key in ('alloptions', 'options', 'notoptions', 'protected_cache'):
            row = fixture(); row['points'][1]['cache'][key] = 'wrong'
            with self.assertRaises(P.Refusal): accept(row)

    def test_hooks(self):
        for field in ('name', 'priority', 'accepted_args', 'source', 'digest'):
            row = fixture(); row['points'][0]['hooks'][0]['callbacks'][1][field] = 'wrong'
            with self.assertRaises(P.Refusal): accept(row)
        row = fixture(); row['points'][0]['hooks'].pop()
        with self.assertRaises(P.Refusal): accept(row)

    def test_duplicates_bound(self):
        wire = json.dumps(fixture()).encode()
        for bad in (wire + b' ' * 8192, b'{"model":1,"model":2}', b'null', b'[]'):
            with self.assertRaises(P.Refusal): P.packet(bad, JOB, HELPER, RUNTIME, PINS)

    def test_pins(self):
        self.assertEqual(sum(size for _, size, _ in PINS), 901357)
        with self.assertRaises(P.Refusal): P.rows(b'')


class Supervisor(unittest.TestCase):
    def test_limit_set_and_readback(self):
        resource = SimpleNamespace(RLIMIT_AS=1, RLIMIT_CORE=2, RLIMIT_CPU=3, RLIMIT_NOFILE=4)
        limits = {1: (IO.PARENT_AS, IO.CHILD_AS), 2: (0, 0)}
        resource.setrlimit = lambda key, value: limits.update({key: value})
        resource.getrlimit = lambda key: limits[key]
        with patch.dict(sys.modules, {'resource': resource}):
            IO.parent_limits(); IO.child_limits()
        self.assertEqual(limits, {1: (IO.CHILD_AS, IO.CHILD_AS), 2: (0, 0), 3: (60, 60), 4: (64, 64)})

    def supervise(self, pieces, credit=None, code=0, end=100):
        child = MagicMock(pid=77); child.poll.return_value = code; child.wait.return_value = code
        child.stdout.fileno.return_value = 10; child.stderr.fileno.return_value = 11
        selector = MagicMock(); active = {}; events = list(pieces)
        selector.register.side_effect = lambda stream, _event, name: active.update({stream.fileno(): SimpleNamespace(fileobj=stream, data=name)})
        selector.unregister.side_effect = lambda stream: active.pop(stream.fileno())
        selector.get_map.side_effect = lambda: active
        selector.select.side_effect = lambda _timeout: [(active[events[0][0]], 1)]
        def read(_fd, _cap): return events.pop(0)[1]
        image = SimpleNamespace(root=PurePosixPath('/owned'), active=None)
        with patch.object(IO.subprocess, 'Popen', return_value=child) as launch, patch.object(IO.selectors, 'DefaultSelector', return_value=selector), patch.object(IO.os, 'set_blocking'), patch.object(IO.os, 'read', side_effect=read), patch.object(IO.os, 'killpg', side_effect=ProcessLookupError, create=True), patch.object(IO.time, 'monotonic', return_value=10):
            result = IO.supervise(PurePosixPath('/fixed/php'), PurePosixPath('/owned/worker.php'), {'ONLY': 'fixed'}, image, end, credit if credit is not None else {'stdout': 0, 'stderr': 0})
        self.assertIsNone(image.active)
        kwargs = launch.call_args.kwargs
        self.assertFalse(kwargs['shell']); self.assertTrue(kwargs['close_fds']); self.assertTrue(kwargs['start_new_session'])
        self.assertEqual(kwargs['env'], {'ONLY': 'fixed'}); self.assertIs(kwargs['preexec_fn'], IO.child_limits)
        self.assertIn('open_basedir=/owned:/fixed/php', launch.call_args.args[0])
        self.assertTrue(child.stdout.close.called and child.stderr.close.called)
        return result

    def test_positive_eof_exit_reap(self):
        self.assertEqual(self.supervise([(10, b'good'), (10, b''), (11, b'')]), (0, b'good', b''))

    def test_shared_credit(self):
        with self.assertRaisesRegex(RuntimeError, 'shared-output'):
            self.supervise([(10, b'xx')], {'stdout': 8191, 'stderr': 0})

    def test_expired_before_launch(self):
        with self.assertRaisesRegex(RuntimeError, 'phase-expired'):
            self.supervise([], end=9)

    def test_nonzero_not_success(self):
        self.assertEqual(self.supervise([(10, b''), (11, b'')], code=1)[0], 1)

    def test_unreaped_no_cleanup(self):
        image = IO.OwnedImage.__new__(IO.OwnedImage); image.active = 77
        with self.assertRaisesRegex(RuntimeError, 'unreaped-owned-child'): image.cleanup()

    def image(self):
        root, directory, file = MagicMock(), MagicMock(), MagicMock()
        root.stat.return_value = root.lstat.return_value = SimpleNamespace(st_dev=1, st_ino=1, st_uid=5, st_mode=stat.S_IFDIR)
        directory.lstat.return_value = SimpleNamespace(st_dev=1, st_ino=2, st_uid=5, st_mode=stat.S_IFDIR)
        file.lstat.return_value = SimpleNamespace(st_dev=1, st_ino=3, st_uid=5, st_mode=stat.S_IFREG, st_size=20)
        root.__truediv__.side_effect = lambda name: {'core': directory, 'worker.php': file}[name]
        directory.relative_to.return_value = 'core'; file.relative_to.return_value = 'worker.php'
        root.iterdir.return_value = [directory, file]; directory.iterdir.return_value = []
        root.exists.return_value = False
        image = IO.OwnedImage(root); image.dirs = [('core', (1, 2))]; image.files = {'worker.php': (1, 3)}
        return image, root, directory, file

    def test_exact_owned_cleanup(self):
        image, root, directory, file = self.image()
        with patch.object(IO.os, 'getuid', return_value=5, create=True): image.cleanup()
        file.unlink.assert_called_once(); directory.rmdir.assert_called_once(); root.rmdir.assert_called_once()

    def test_foreign_member_prevents_any_deletion(self):
        image, root, directory, file = self.image()
        foreign = MagicMock(); foreign.relative_to.return_value = 'foreign'
        root.iterdir.return_value = [directory, file, foreign]
        with patch.object(IO.os, 'getuid', return_value=5, create=True), self.assertRaisesRegex(RuntimeError, 'foreign-owned-member'): image.cleanup()
        file.unlink.assert_not_called(); root.rmdir.assert_not_called()

    def test_replaced_inode_prevents_any_deletion(self):
        image, root, directory, file = self.image(); file.lstat.return_value.st_ino = 99
        with patch.object(IO.os, 'getuid', return_value=5, create=True), self.assertRaisesRegex(RuntimeError, 'file-ownership'): image.cleanup()
        file.unlink.assert_not_called(); root.rmdir.assert_not_called()


class SemanticControls(unittest.TestCase):
    def test_protocol_controls(self):
        source = (ROOT / 'scripts/ci/source_policy_definition_protocol.py').read_text()
        cases = [
            ("value['evidence_kind'] == KIND", 'True', lambda row: row.update(evidence_kind='isolated-api')),
            ('all(value[key] is False for key in FLAGS)', 'True', lambda row: row.update(production_eligible=True)),
            ("value['elapsed_ns'] < 60_000_000_000", 'True', lambda row: row.update(elapsed_ns=60_000_000_000)),
            ("cache['protected_cache'] is False", 'True', lambda row: row['points'][0]['cache'].update(protected_cache=True)),
            ("callback['accepted_args'] == 1", 'True', lambda row: row['points'][0]['hooks'][0]['callbacks'][0].update(accepted_args=2)),
        ]
        killed = 0
        for before, after, change in cases:
            self.assertIn(before, source)
            namespace = {'__name__': 'isolated_protocol_control'}
            exec(compile(source.replace(before, after, 1), '<isolated-control>', 'exec'), namespace)
            row = fixture(); change(row)
            def denial():
                with self.assertRaises(namespace['Refusal']):
                    namespace['packet'](json.dumps(row).encode(), JOB, HELPER, RUNTIME, PINS)
            with self.assertRaises(AssertionError): denial()
            killed += 1
        self.assertEqual(killed, 5)

    def test_supervisor_controls(self):
        global IO
        original = IO
        source = (ROOT / 'scripts/ci/source_policy_definition_io.py').read_text()
        cases = [('preexec_fn=child_limits', 'preexec_fn=None', 'positive'),
                 ("credit[name] > (8192 if name == 'stdout' else 65536)", 'False', 'credit'),
                 ('(self.root / name).unlink()', 'pass', 'cleanup')]
        killed = 0
        for before, after, kind in cases:
            self.assertIn(before, source)
            namespace = {'__name__': 'isolated_io_control'}
            exec(compile(source.replace(before, after, 1), '<isolated-io-control>', 'exec'), namespace)
            IO = SimpleNamespace(**namespace)
            def check():
                case = Supervisor()
                if kind == 'positive': case.test_positive_eof_exit_reap()
                elif kind == 'cleanup': case.test_exact_owned_cleanup()
                else:
                    with self.assertRaises(RuntimeError):
                        case.supervise([(10, b'xx'), (10, b''), (11, b'')], {'stdout': 8191, 'stderr': 0})
            try:
                with self.assertRaises(AssertionError): check()
                killed += 1
            finally: IO = original
        self.assertEqual(killed, 3)


if __name__ == '__main__':
    if sys.argv[1:] == ['--emit-packet']:
        print(json.dumps(fixture()))
    else:
        result = unittest.TextTestRunner(verbosity=0).run(unittest.defaultTestLoader.loadTestsFromModule(sys.modules[__name__]))
        print(json.dumps({'tests': result.testsRun, 'failures': len(result.failures), 'errors': len(result.errors), 'skips': len(result.skipped)}))
        sys.exit(not result.wasSuccessful())
