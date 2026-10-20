#!/usr/bin/env python3
"""Regression and local staff-help tests against a new disposable database."""
from pathlib import Path
import json
import os
import re
import secrets
import subprocess
import sys
import uuid

ROOT = Path(__file__).resolve().parents[2]
OUT = ROOT / 'docs/testing/evidence/local-staff-help'
OUT.mkdir(parents=True, exist_ok=True)
os.chdir(ROOT)
sys.path.insert(0, str(ROOT / 'infrastructure/database'))
import manage
import phase3

manage.confirm_project()


def run(name, command, **kwargs):
    result = subprocess.run(command, capture_output=True, **kwargs)
    output = (result.stdout + result.stderr).decode()
    output = re.sub(r'\x1b\[[0-9;]*[A-Za-z]', '', output)
    output = '\n'.join(line.rstrip() for line in output.splitlines())
    (OUT / (name + '.txt')).write_text('$ ' + ' '.join(command) + '\n' + output + f'\nEXIT_CODE={result.returncode}\n')
    print(name, 'exit', result.returncode, flush=True)
    if result.returncode:
        raise RuntimeError(name + ' failed; inspect evidence')
    return output


if sys.argv[1] == 'backend':
    database = 'sitara_p3_' + uuid.uuid4().hex[:12]
    phase3.run(['docker', 'compose', 'exec', '-T', 'postgres', 'sh', '-eu', '-c', 'exec createdb -U "$POSTGRES_USER" --template=template0 "$1"', 'staff-help', database])
    (OUT / 'disposable.json').write_text(json.dumps({'database': database, 'clinical_migrations': False}, indent=2) + '\n')
    common = ['docker', 'compose', 'run', '--rm', '--no-deps', '-T', '-e', 'DB_URL=', '-e', 'DB_DATABASE=' + database, '-e', 'CACHE_PREFIX=' + database, '-e', 'REDIS_PREFIX=' + database, 'backend', 'php', 'artisan']
    for folder in ['framework', 'auth']:
        run('migrate-' + folder, common + ['migrate', '--path=database/migrations/' + folder, '--force'])
    run('auth-tests', common + ['test', '--group=auth'])
    run('backend-regression', common + ['test', '--exclude-group=auth', '--exclude-group=database', '--exclude-group=integration'])
elif sys.argv[1] == 'browser':
    database = json.loads((OUT / 'disposable.json').read_text())['database']
    assert re.fullmatch(r'sitara_p3_[a-f0-9]{12}', database)
    credentials = {email: secrets.token_urlsafe(30) for email in ['admin.demo@example.invalid', 'terapis.demo@example.invalid', 'psikolog.demo@example.invalid']}
    run('demo-fixture', ['docker', 'compose', 'run', '--rm', '--no-deps', '-T', '-e', 'DB_DATABASE=' + database, '-e', 'DB_URL=', '-e', 'SITARA_LOCAL_DEMO=true', 'backend', 'php', 'artisan', 'demo:create-accounts'], input=json.dumps(credentials).encode())
    name = 'sitara-help-http-' + uuid.uuid4().hex[:8]
    frontend_name = 'sitara-help-ui-' + uuid.uuid4().hex[:8]
    phase3.run(['docker', 'compose', 'run', '-d', '--no-deps', '--name', frontend_name, '-p', '127.0.0.1::5173', 'frontend'])
    phase3.run(['docker', 'compose', 'run', '-d', '--no-deps', '--name', name, '-p', '127.0.0.1::8090', '-e', 'DB_DATABASE=' + database, '-e', 'DB_URL=', '-e', 'SITARA_LOCAL_DEMO=true', '-e', 'CACHE_PREFIX=' + database, '-e', 'REDIS_PREFIX=' + database, '-e', 'SESSION_COOKIE=sitara_help_test', 'backend', 'php', '-S', '0.0.0.0:8090', '-t', 'public', 'public/index.php'])
    try:
        info = json.loads(phase3.run(['docker', 'inspect', name]))[0]
        port = info['NetworkSettings']['Ports']['8090/tcp'][0]['HostPort']
        frontend_info = json.loads(phase3.run(['docker', 'inspect', frontend_name]))[0]
        frontend_port = frontend_info['NetworkSettings']['Ports']['5173/tcp'][0]['HostPort']
        config = {'backend': 'http://127.0.0.1:' + port, 'frontend': 'http://127.0.0.1:' + frontend_port, 'credentials': credentials, 'evidence': str(OUT), 'database': database}
        run('browser', ['node', 'docs/testing/local-staff-help.cjs'], input=json.dumps(config).encode())
    finally:
        phase3.run(['docker', 'stop', name])
        phase3.run(['docker', 'stop', frontend_name])
        print('Stopped isolated server; retained synthetic DB', database, flush=True)
elif sys.argv[1] == 'frontend':
    for name, args in [('typecheck', ['npm', 'run', 'typecheck']), ('unit', ['npm', 'test']), ('build', ['npm', 'run', 'build'])]:
        run(name, ['docker', 'compose', 'exec', '-T', 'frontend'] + args)
else:
    raise ValueError('Expected backend, browser, or frontend')
