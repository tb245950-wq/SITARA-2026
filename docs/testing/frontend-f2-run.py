#!/usr/bin/env python3
"""Local F2 checks. No production/development database provisioning or cleanup."""
import json
import hashlib
import os
from pathlib import Path
import re
import secrets
import subprocess
import sys
import uuid

ROOT = Path(__file__).resolve().parents[2]
OUT = ROOT / 'docs/testing/evidence/frontend-f2'
OUT.mkdir(parents=True, exist_ok=True)
os.chdir(ROOT)


def record(name, args, **kwargs):
    result = subprocess.run(args, capture_output=True, **kwargs)
    output = (result.stdout + result.stderr).decode()
    output = re.sub(r'\x1b\[[0-9;]*[A-Za-z]', '', output)
    output = '\n'.join(line.rstrip() for line in output.splitlines())
    (OUT / (name + '.txt')).write_text('$ ' + ' '.join(args) + '\n' + output + f'\nEXIT_CODE={result.returncode}\n')
    print(f'{name}: exit {result.returncode}', flush=True)
    if result.returncode:
        raise RuntimeError(f'{name} failed; inspect saved output')
    return output.strip()


phase = sys.argv[1]
if phase in ('baseline', 'after'):
    for name, args in [
        ('typecheck', ['npm', 'run', 'typecheck']),
        ('unit', ['npm', 'test']),
        ('build', ['npm', 'run', 'build']),
    ]:
        record(phase + '-' + name, ['docker', 'compose', 'exec', '-T', 'frontend'] + args)
    if phase == 'baseline':
        record('baseline-backend', ['docker', 'compose', 'exec', '-T', 'backend', 'php', 'artisan', 'test', '--exclude-group=auth', '--exclude-group=database', '--exclude-group=integration'])
    env = dict(os.environ, SITARA_BROWSER_EVIDENCE=str(OUT / phase))
    if phase == 'after':
        env['SITARA_F2_GEOMETRY'] = '1'
    record(phase + '-browser', ['node', 'docs/testing/frontend-browser-smoke.cjs'], env=env)
elif phase == 'real-auth':
    sys.path.insert(0, str(ROOT / 'infrastructure/database'))
    import manage
    import phase3
    manage.confirm_project()
    database = 'sitara_p3_' + uuid.uuid4().hex[:12]
    phase3.run(['docker', 'compose', 'exec', '-T', 'postgres', 'sh', '-eu', '-c', 'exec createdb -U "$POSTGRES_USER" --template=template0 "$1"', 'f2', database])
    (OUT / 'disposable.json').write_text(json.dumps({'database': database, 'scope': 'synthetic F2 only; retained; development DB unchanged'}, indent=2) + '\n')
    common = ['docker', 'compose', 'run', '--rm', '--no-deps', '-T', '-e', 'DB_URL=', '-e', 'DB_DATABASE=' + database, 'backend', 'php', 'artisan']
    for folder in ('framework', 'auth'):
        record('migrate-' + folder, common + ['migrate', '--path=database/migrations/' + folder, '--force'])
    record('backend-auth', common + ['test', '--group=auth'])
    password = secrets.token_hex(32)
    record('synthetic-fixture', ['docker', 'compose', 'run', '--rm', '--no-deps', '-T', '-e', 'DB_DATABASE=' + database, 'backend', 'php', 'bin/auth-fixture.php'], input=password.encode())
    name = 'sitara-f2-http-' + uuid.uuid4().hex[:8]
    phase3.run(['docker', 'compose', 'run', '-d', '--no-deps', '--name', name, '-p', '127.0.0.1::8090', '-e', 'DB_DATABASE=' + database, '-e', 'DB_URL=', '-e', 'CACHE_PREFIX=' + database, '-e', 'REDIS_PREFIX=' + database, '-e', 'SESSION_COOKIE=sitara_f2_session', '-e', 'SESSION_LIFETIME=1', 'backend', 'php', '-S', '0.0.0.0:8090', '-t', 'public', 'public/index.php'])
    try:
        info = json.loads(phase3.run(['docker', 'inspect', name]))[0]
        port = info['NetworkSettings']['Ports']['8090/tcp'][0]['HostPort']
        config = {'backend': 'http://127.0.0.1:' + port, 'frontend': 'http://127.0.0.1:18080', 'email': 'http-dummy@example.invalid', 'password': password, 'evidence': str(OUT)}
        # Secret goes only to child stdin, never argv, filesystem, report, or stdout.
        record('real-browser-auth', ['node', 'docs/testing/frontend-f2-real-auth.cjs'], input=json.dumps(config).encode())
    finally:
        phase3.run(['docker', 'stop', name])
        print('Stopped isolated HTTP server; disposable DB retained:', database, flush=True)
elif phase == 'final':
    record('final-runtime-build', ['docker', 'compose', 'exec', '-T', 'frontend', 'npm', 'run', 'build'])
    check = "const fs=require('fs'),assert=require('node:assert/strict');const js=fs.readdirSync('dist/assets').filter(n=>n.endsWith('.js')).map(n=>fs.readFileSync('dist/assets/'+n,'utf8')).join('');assert.ok(js.length>1000);for(const marker of ['PREVIEW DEVELOPMENT','WorkspacePreview','preview/:workspace'])assert.ok(!js.includes(marker),marker);console.log('PASS production preview exclusion')"
    record('production-preview-exclusion', ['docker', 'compose', 'exec', '-T', 'frontend', 'node', '-e', check])
    links = 0
    docs = [ROOT / 'docs/frontend/visual-qa-report.md', ROOT / 'docs/frontend/workspace-permission-matrix.md', ROOT / 'docs/testing/evidence/frontend-f2-e2e.md', ROOT / 'docs/reports/frontend-foundation-f2-validation.md']
    for doc in docs:
        for target in re.findall(r'\]\(([^)]+)\)', doc.read_text()):
            if target.startswith(('https:', 'http:', '#')):
                continue
            assert (doc.parent / target.split('#')[0]).exists(), (doc.name, target)
            links += 1
    assets = json.loads((ROOT / 'docs/testing/evidence/frontend-figma/assets.json').read_text())
    for name, metadata in assets.items():
        assert hashlib.sha256((ROOT / name).read_bytes()).hexdigest() == metadata['sha256'], name
    for file in (ROOT / 'frontend/src').rglob('*'):
        if file.is_file():
            runtime = subprocess.run(['docker', 'compose', 'exec', '-T', 'frontend', 'cat', '/app/' + str(file.relative_to(ROOT / 'frontend'))], capture_output=True, check=True).stdout
            assert runtime == file.read_bytes(), file
    invariant_paths = ['backend', 'infrastructure', 'frontend/src/auth.ts', 'frontend/src/router.ts', 'frontend/package.json', 'frontend/package-lock.json', 'docs/testing/evidence/frontend-figma']
    assert not subprocess.check_output(['git', 'diff', 'b41d63d', '--name-only', '--'] + invariant_paths).strip()
    subprocess.run(['git', 'diff', '--check'], check=True)
    (OUT / 'final-checks.txt').write_text(f'PASS {links} local evidence/document links\nPASS {len(assets)} original asset/font checksums\nPASS source equals rebuilt runtime\nPASS backend/infrastructure/auth/router/dependencies/F1 evidence unchanged\nPASS whitespace\n')
    print('Final links, asset hashes, runtime equality and scope checks PASS', flush=True)
else:
    raise ValueError('Expected baseline, after, real-auth, or final')
