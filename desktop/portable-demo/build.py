"""Build the portable demo from verified official runtime ZIPs and this checkout."""
from pathlib import Path
import hashlib, json, shutil, subprocess, zipfile

ROOT = Path(__file__).resolve().parents[2]
OUT = ROOT / '.local/windows-build/PFConnect-Demo-Windows-x64'
DOWNLOADS = ROOT / '.local/windows-downloads'
RELEASE = ROOT / 'releases'
RUNTIMES = [
    ('php.zip', 'sha256', '1a097d52b7a68622cdc723073b61cc70caf79c941218ff65b2d8441dbc6b10d4', 'https://downloads.php.net/~windows/releases/php-8.3.36-1-nts-Win32-vs16-x64.zip'),
    ('mysql.zip', 'md5', '7b94489d5524dea9b27097068bea25a8', 'https://cdn.mysql.com/Downloads/MySQL-8.4/mysql-8.4.13-winx64.zip'),
]
for name, algorithm, expected, url in RUNTIMES:
    with (DOWNLOADS / name).open('rb') as stream:
        assert hashlib.file_digest(stream, algorithm).hexdigest() == expected, name + ' checksum mismatch'
assert not OUT.exists(), 'Build directory already exists; preserve it or choose a new build path.'
OUT.mkdir(parents=True)
for path in Path(__file__).parent.iterdir():
    if path.suffix in ('.php', '.cmd', '.txt') and path.name != 'test.php':
        shutil.copy2(path, OUT / path.name)
        if path.suffix == '.cmd':
            text = path.read_text()
            (OUT / path.name).write_bytes(text.replace('\r\n', '\n').replace('\n', '\r\n').encode())
(OUT / 'runtime').mkdir()
with zipfile.ZipFile(DOWNLOADS / 'php.zip') as archive:
    archive.extractall(OUT / 'runtime/php')
shutil.copy2(Path(__file__).parent / 'php.ini', OUT / 'runtime/php/php.ini')
with zipfile.ZipFile(DOWNLOADS / 'mysql.zip') as archive:
    archive.extractall(OUT / 'runtime')
(OUT / 'runtime/mysql-8.4.13-winx64').rename(OUT / 'runtime/mysql')
ignore = shutil.ignore_patterns('.*', 'vendor', 'node_modules', 'tests', '.git', '.env', '.env.*', 'storage', 'AGENTS.md', 'CLAUDE.md', '.ai', '.phpunit.result.cache', '*.log')
shutil.copytree(ROOT / 'app', OUT / 'app', ignore=ignore)
shutil.copytree(ROOT / 'app/vendor', OUT / 'app/vendor')
for path in (OUT / 'app/bootstrap/cache').glob('*'):
    if path.is_file(): path.unlink()
for directory in ['storage/app/private', 'storage/framework/views', 'storage/framework/sessions', 'storage/framework/cache/data', 'storage/logs']:
    (OUT / 'app' / directory).mkdir(parents=True, exist_ok=True)
subprocess.run(['composer', 'install', '--no-dev', '--prefer-dist', '--optimize-autoloader', '--no-interaction', '--no-scripts'], cwd=OUT / 'app', check=True)
manifest = {'build': '0.6.3-demo', 'date': '2026-11-29', 'platform': 'Windows x64', 'native_windows_tested': False, 'runtimes': [{'file': name, 'algorithm': algo, 'checksum': checksum, 'url': url} for name, algo, checksum, url in RUNTIMES]}
(OUT / 'BUILD.json').write_text(json.dumps(manifest, indent=2))
(OUT / 'THIRD-PARTY-NOTICES.txt').write_text('Runtime license notices are preserved in runtime/php and runtime/mysql.\nPHP source: https://www.php.net/downloads.php?version=8.3\nMySQL 8.4.13 source and license: https://dev.mysql.com/downloads/mysql/8.4.html (Source Code)\nComposer dependency license notices are preserved under app/vendor. See app/vendor/composer/installed.json for package metadata.\nMicrosoft Visual C++ is not redistributed in this ZIP; the prerequisite shortcut opens the official Microsoft download.\n')
for exe in ['runtime/php/php.exe', 'runtime/mysql/bin/mysqld.exe', 'runtime/mysql/bin/mysqldump.exe']:
    assert (OUT / exe).read_bytes()[:2] == b'MZ', exe
assert not (OUT / 'app/.env').exists()
assert not list((OUT / 'app/storage').rglob('*.log'))
assert not list((OUT / 'app/storage/app/private').iterdir())
packages = json.loads((OUT / 'app/vendor/composer/installed.json').read_text())
assert not packages.get('dev', True), 'Dev dependencies remain'
assert not (OUT / 'app/vendor/laravel/boost').exists()
print('Staged package:', OUT, flush=True)
RELEASE.mkdir(exist_ok=True)
print('Packaging ZIP...', flush=True)
archive = shutil.make_archive(str(RELEASE / 'PFConnect-Demo-Windows-x64-20261129'), 'zip', OUT.parent, OUT.name)
with open(archive, 'rb') as stream:
    digest = hashlib.file_digest(stream, 'sha256').hexdigest()
Path(archive + '.sha256').write_text(digest + '  ' + Path(archive).name + '\n')
print('Created:', archive, flush=True)
print('SHA256:', digest, flush=True)
