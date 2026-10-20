#!/usr/bin/env python3
"""Validate local Git/config and running container isolation without printing secrets."""
import hashlib
import json
from pathlib import Path
import subprocess

root = Path(__file__).resolve().parents[2]
def output(*args):
    return subprocess.check_output(args, cwd=root).decode()
assert output('git', 'remote').strip() == '', 'Git remotes must remain empty'
assert output('git', 'check-ignore', '.env').strip() == '.env'
manifest = json.loads((root / 'backend/database/framework-migrations.json').read_text())
manifest.update(json.loads((root / 'backend/database/auth-migrations.json').read_text()))
actual = {str(p.relative_to(root / 'backend')) for p in (root / 'backend/database/migrations').rglob('*.php')}
assert actual == set(manifest), 'Only reviewed framework and authentication migrations are allowed'
for name, digest in manifest.items():
    assert hashlib.sha256((root / 'backend' / name).read_bytes()).hexdigest() == digest
assert {p.name for p in (root / 'backend/app/Models').glob('*.php')} == {'User.php'}
paths = output('git', 'ls-files', '--cached', '--others', '--exclude-standard').splitlines()
secrets = dict(line.split('=', 1) for line in (root / '.env').read_text().splitlines() if '=' in line and not line.startswith('#'))
for name in paths:
    p = root / name
    if not p.is_file():
        continue
    body = p.read_bytes()
    for key in ('APP_KEY', 'DB_PASSWORD'):
        secret = secrets.get(key, '')
        assert not secret or secret.encode() not in body, f'Generated secret detected in {name}'
    assert (b'-----BEGIN ' + b'PRIVATE KEY-----') not in body, f'Private key in {name}'
history = output('git', 'log', '-p', '--all').encode()
for key in ('APP_KEY', 'DB_PASSWORD'):
    secret = secrets.get(key, '')
    assert not secret or secret.encode() not in history, 'Generated secret found in Git history'
print('PASS no Git remotes, .env ignored, reviewed framework/auth migrations, only User model, generated secrets absent from tracked/candidate files and Git history')
ids = output('docker', 'compose', 'ps', '-q').splitlines()
assert len(ids) == 5, 'Expected five running foundation services'
for container_id in ids:
    info = json.loads(output('docker', 'inspect', container_id))[0]
    service = info['Config']['Labels']['com.docker.compose.service']
    assert info['State']['Health']['Status'] == 'healthy', service
    user_id = output('docker', 'exec', container_id, 'id', '-u').strip()
    assert user_id != '0', f'{service} must run non-root'
    for bindings in (info['NetworkSettings']['Ports'] or {}).values():
        for binding in bindings or []:
            assert service == 'nginx' and binding['HostIp'] == '127.0.0.1', service
    print(f'PASS {service}: healthy, non-root uid={user_id}, ports restricted')
