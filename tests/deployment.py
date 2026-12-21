"""Offline release rehearsal. All server paths, PHP artisan commands and HTTP calls are fixtures."""
import hashlib
import io
import os
from pathlib import Path
import shutil
import subprocess
import tarfile
import tempfile
import unittest

ROOT = Path(__file__).resolve().parents[1]
SHA = 'a' * 40


class Release(unittest.TestCase):
    def setUp(self):
        tmp = tempfile.TemporaryDirectory()
        self.addCleanup(tmp.cleanup)
        self.home = Path(tmp.name).resolve()
        self.base = self.home / 'domains/mydeviceservice.com'
        for target in ['staging', 'mydeviceservice']:
            site = self.base / target
            web = self.base / 'public_html'
            if target == 'staging':
                web /= 'staging'
            web.mkdir(parents=True, exist_ok=True)
            (web / '.htaccess').touch()
            old = site / 'releases/previous'
            (old / 'public').mkdir(parents=True)
            (site / 'current').symlink_to(old)
            (web / 'public').symlink_to(site / 'current/public')
            shared = site / 'shared'
            (shared / 'storage/app/private').mkdir(parents=True)
            (shared / 'storage/app/public').mkdir()
            (shared / '.env').write_text('fixture')
            (old / '.env').symlink_to(shared / '.env')
            (old / 'storage').symlink_to(shared / 'storage')
            (old / 'public/storage').symlink_to(shared / 'storage/app/public')
        self.stub('flock', 'exit 0')
        self.stub('sleep', 'exit 0')
        self.stub('curl', """
while [[ $# -gt 1 ]]; do
    if [[ $1 == -D ]]; then echo "X-Robots-Tag: $INDEX" > "$2"; fi
    shift
done
case "$1" in
    */?release=*) echo "${ASSET:-assets/new.css}" ;;
    */webhooks/*) echo 403 ;;
    */repair) echo "${REPAIR:-200}" ;;
    *) echo 200 ;;
esac""")
        self.stub('php', """
echo "$2 ${3:-}" >> "$HOME/commands"
if [[ $1 == -r ]]; then exec "$PHP_LOCAL" -d display_errors=stderr "$@"; fi
if [[ $2 == sitemap:generate ]]; then touch public/sitemap.xml; fi
if [[ $2 == app:health-check ]]; then
    "$PHP_LOCAL" -d display_errors=stderr -r 'echo json_encode(["ok"=>true,"results"=>array_fill(0,getenv("INDEX")==="noindex"?6:8,["ok"=>true])]);'
fi
[[ "${3:-}" != "${FAIL:-none}" ]]""")
        self.stub('mv', """[[ $1 == -Tf ]] || exit 1
exec python3 -c 'import os,sys;os.replace(sys.argv[1],sys.argv[2])' "$2" "$3" """)
        if not shutil.which('sha256sum'):
            self.stub('sha256sum', 'exec shasum -a 256 "$@"')
        stream = io.BytesIO()
        with tarfile.open(fileobj=stream, mode='w:gz') as archive:
            entry = tarfile.TarInfo('public/index.php')
            archive.addfile(entry)
            manifest = b'{"resources/css/app.css":{"file":"assets/new.css"}}'
            entry = tarfile.TarInfo('public/build/manifest.json')
            entry.size = len(manifest)
            archive.addfile(entry, io.BytesIO(manifest))
        self.bundle = stream.getvalue()

    def stub(self, name, body):
        path = self.home / name
        path.write_text('#!/bin/bash\nset -eu\n' + body)
        path.chmod(0o700)

    def release(self, target='staging', ok=True, **env):
        script = (ROOT / 'deploy/hostinger-release.sh').read_text().replace(
            '/opt/alt/php83/usr/bin/php', '"$HOME/php"')
        result = subprocess.run(['bash', '-c', script, 'test', target, SHA,
                                 hashlib.sha256(self.bundle).hexdigest(), 'stub'],
                                input=self.bundle, capture_output=True,
                                env=dict(HOME=str(self.home), PATH=str(self.home)+':'+os.environ['PATH'],
                                         PHP_LOCAL=str(ROOT / 'bin/php'),
                                         INDEX='noindex' if target == 'staging' else 'index', **env))
        self.assertEqual(result.returncode == 0, ok, (result.stdout, result.stderr))

    def test_real_encrypted_backup(self):
        archive = self.home / 'test.zip'
        # The standalone guard is shared with both hosted targets.
        # The MacPorts build may lack AES. The release entry point always requires AES-256.
        method = """
            $method = ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256)
                ? ZipArchive::EM_AES_256 : ZipArchive::EM_TRAD_PKWARE;
        """
        setup = method + """
            $zip = new ZipArchive;
            $zip->open($argv[1], ZipArchive::CREATE);
            $zip->addFromString('db.sql', 'CREATE TABLE `migrations` (id int);');
            if (!$zip->setEncryptionName('db.sql', $method, 'fixture')) exit(2);
            $zip->close();
        """
        check = method + """
            define('RELEASE_ARCHIVE_TEST', true);
            require 'deploy/verify-release.php';
            checkArchive($argv[1], $argv[2], explode(',', $argv[3]), $method);
        """
        php = [ROOT / 'bin/php', '-r']
        subprocess.run(php + [setup, archive], cwd=ROOT, check=True, capture_output=True)
        for password, tables, ok in [('fixture', 'migrations', True),
                                     ('wrong', 'migrations', False),
                                     ('fixture', 'migrations,orders', False)]:
            result = subprocess.run(php + [check, archive, password, tables],
                                    cwd=ROOT, capture_output=True)
            self.assertEqual(result.returncode == 0, ok, (result.stdout, result.stderr))

    def test_promotion_preserves_shared_storage(self):
        self.release('production', ok=False)
        self.release()
        staging = (self.home / 'commands').read_text()
        self.assertNotIn('backup:', staging)
        self.assertNotIn('staging db', staging)
        self.release('production')
        for name in ['staging', 'mydeviceservice']:
            current = self.base / name / 'current'
            self.assertEqual((current / "public/sitemap.xml").stat().st_mode & 0o777, 0o644)
            self.assertTrue((current / '.verified-release').is_file())
            self.assertEqual((current / '.env').read_text(), 'fixture')
            self.assertEqual((current / 'public/storage').resolve(), current.parent / 'shared/storage/app/public')
        commands = (self.home / 'commands').read_text()
        production = commands[len(staging):]
        self.assertLess(production.index('production db'), production.index('migrate --force'))
        self.assertLess(production.index('production uploads'), production.index('migrate --force'))
        self.assertIn('production uploads', commands)
        self.assertNotIn('seed', commands)

    def test_invalid_backup_stops_before_migration(self):
        self.release()
        commands = self.home / 'commands'
        for failure in ('db', 'uploads'):
            commands.write_text('')
            self.release('production', ok=False, FAIL=failure)
            self.assertNotIn('migrate', commands.read_text())
            self.assertEqual((self.base / 'mydeviceservice/current').resolve().name, 'previous')

    def test_failed_smoke_restores_previous_release(self):
        self.release(ok=False, REPAIR='500')
        self.assertEqual((self.base / 'staging/current').resolve().name, 'previous')
        self.assertEqual((self.home / 'commands').read_text().count('queue:restart'), 2)

    def test_stale_php_release_rolls_back(self):
        self.release(ok=False, ASSET='assets/old.css')
        self.assertEqual((self.base / 'staging/current').resolve().name, 'previous')

    def test_target_mismatch(self):
        self.release('other', ok=False)
        self.assertFalse((self.home / 'commands').exists())


if __name__ == '__main__':
    unittest.main()
