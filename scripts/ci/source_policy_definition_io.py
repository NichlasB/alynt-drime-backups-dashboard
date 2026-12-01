"""Owned-only files and bounded fixed PHP supervision; no automatic entry."""
import hashlib
import os
import selectors
import signal
import stat
import subprocess
import time

MIB = 1024 * 1024
PARENT_AS, CHILD_AS = 40 * MIB, 128 * MIB


def parent_limits():
    import resource
    resource.setrlimit(resource.RLIMIT_AS, (PARENT_AS, CHILD_AS))
    resource.setrlimit(resource.RLIMIT_CORE, (0, 0))
    if resource.getrlimit(resource.RLIMIT_AS) != (PARENT_AS, CHILD_AS) or resource.getrlimit(resource.RLIMIT_CORE) != (0, 0):
        raise RuntimeError('parent-limit')


def child_limits():
    import resource
    if resource.getrlimit(resource.RLIMIT_AS) != (PARENT_AS, CHILD_AS):
        raise RuntimeError('inherited-limit')
    for key, value in ((resource.RLIMIT_AS, CHILD_AS), (resource.RLIMIT_CPU, 60),
                       (resource.RLIMIT_CORE, 0), (resource.RLIMIT_NOFILE, 64)):
        resource.setrlimit(key, (value, value))
        if resource.getrlimit(key) != (value, value):
            raise RuntimeError('child-limit')


def regular(path, cap):
    info = path.lstat()
    if not stat.S_ISREG(info.st_mode) or info.st_size > cap or info.st_uid != os.getuid():
        raise RuntimeError('regular-file')
    return info


def hash_file(path):
    value = hashlib.sha256()
    with path.open('rb') as stream:
        for part in iter(lambda: stream.read(65536), b''):
            value.update(part)
    return value.hexdigest()


class OwnedImage:
    """Exact file/inode journal; never recursive-delete unknown members."""
    def __init__(self, root):
        self.root, self.files, self.dirs = root, {}, []
        self.identity = (root.stat().st_dev, root.stat().st_ino)
        self.active = None

    def directory(self, relative):
        path = self.root / relative
        path.mkdir(mode=0o700)
        info = path.lstat()
        self.dirs.append((relative, (info.st_dev, info.st_ino)))

    def write(self, relative, data):
        path = self.root / relative
        with path.open('xb') as stream:
            info = os.fstat(stream.fileno())
            self.files[relative] = (info.st_dev, info.st_ino)
            stream.write(data)
        path.chmod(0o400)

    def verify_ownership(self):
        info = self.root.lstat()
        if not stat.S_ISDIR(info.st_mode) or (info.st_dev, info.st_ino) != self.identity or info.st_uid != os.getuid():
            raise RuntimeError('root-ownership')
        expected = set(self.files) | {name for name, _ in self.dirs}
        actual = set()
        for directory, identity in [(self.root, self.identity)] + [(self.root / name, identity) for name, identity in self.dirs]:
            info = directory.lstat()
            if not stat.S_ISDIR(info.st_mode) or info.st_uid != os.getuid() or (info.st_dev, info.st_ino) != identity:
                raise RuntimeError('directory-ownership')
            for entry in directory.iterdir():
                name = str(entry.relative_to(self.root))
                if name not in expected:
                    raise RuntimeError('foreign-owned-member')
                actual.add(name)
        if actual != expected:
            raise RuntimeError('foreign-owned-member')
        for name, identity in self.files.items():
            info = regular(self.root / name, 400000)
            if (info.st_dev, info.st_ino) != identity:
                raise RuntimeError('file-ownership')

    def cleanup(self):
        if self.active is not None:
            raise RuntimeError('unreaped-owned-child')
        self.verify_ownership()
        end = time.monotonic() + 30
        for name in self.files:
            if time.monotonic() >= end:
                raise RuntimeError('cleanup-deadline')
            (self.root / name).unlink()
        for name, _ in reversed(self.dirs):
            (self.root / name).rmdir()
        self.root.rmdir()
        if self.root.exists():
            raise RuntimeError('cleanup-absence')


def supervise(php, worker, env, image, phase_end, credit):
    """Fixed argv, no shell; shared phase/output credit, EOF/exit/reap all required."""
    disabled = 'exec,system,passthru,shell_exec,proc_open,popen,pcntl_exec,pcntl_fork,fsockopen,pfsockopen,stream_socket_client,stream_socket_server,fopen,file_put_contents,unlink,mkdir,rmdir,rename,copy,touch,chmod,chown,chgrp,symlink,link'
    args = [str(php), '-n', '-d', 'memory_limit=128M', '-d', 'display_errors=0', '-d', 'log_errors=0',
            '-d', 'allow_url_fopen=0', '-d', 'allow_url_include=0', '-d', 'disable_functions=' + disabled,
            '-d', 'open_basedir=' + str(image.root) + ':' + str(php), str(worker), '--definition-fixtures']
    end = min(phase_end, time.monotonic() + 15)
    if end <= time.monotonic():
        raise RuntimeError('phase-expired')
    streams = selectors.DefaultSelector()
    try:
        child = subprocess.Popen(args, cwd=image.root, env=env, stdin=subprocess.DEVNULL,
                                 stdout=subprocess.PIPE, stderr=subprocess.PIPE, shell=False,
                                 start_new_session=True, preexec_fn=child_limits, close_fds=True)
    except Exception:
        streams.close()
        raise
    image.active = child.pid
    output = {'stdout': bytearray(), 'stderr': bytearray()}
    try:
        for name in output:
            stream = getattr(child, name)
            os.set_blocking(stream.fileno(), False)
            streams.register(stream, selectors.EVENT_READ, name)
        while streams.get_map():
            if time.monotonic() >= end:
                raise RuntimeError('child-deadline')
            for key, _ in streams.select(min(0.05, max(0, end - time.monotonic()))):
                data = os.read(key.fileobj.fileno(), 4096)
                if not data:
                    streams.unregister(key.fileobj)
                    continue
                name = key.data
                credit[name] += len(data)
                if credit[name] > (8192 if name == 'stdout' else 65536):
                    raise RuntimeError('shared-output')
                output[name].extend(data)
        code = child.wait(timeout=max(0.001, end - time.monotonic()))
        if time.monotonic() >= end:
            raise RuntimeError('late-exit')
        return code, bytes(output['stdout']), bytes(output['stderr'])
    finally:
        streams.close()
        if child.poll() is None:
            try:
                os.killpg(child.pid, signal.SIGKILL)  # Only this newly owned isolated process group.
            except ProcessLookupError:
                pass
        try:
            child.wait(timeout=5)
        finally:
            child.stdout.close()
            child.stderr.close()
        try:
            os.killpg(child.pid, 0)
        except ProcessLookupError:
            image.active = None
        else:
            raise RuntimeError('owned-group-remains')
