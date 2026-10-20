#!/usr/bin/env python3
"""Phase 3 additive migrations and synthetic disposable auth validation. No database drops."""
import argparse
import hashlib
import http.cookiejar
import json
import secrets
import subprocess
import time
import urllib.error
import urllib.parse
import urllib.request
import uuid
from pathlib import Path
import manage

ROOT = Path(__file__).resolve().parents[2]
COMPOSE = ['docker', 'compose']


def run(args, data=None):
    result = subprocess.run(args, cwd=ROOT, input=data, capture_output=True)
    if result.returncode:
        raise RuntimeError(result.stdout.decode() + result.stderr.decode())
    return result.stdout.decode().strip()


def pg(database, query):
    return run(COMPOSE + ['exec', '-T', 'postgres', 'sh', '-eu', '-c',
        'exec psql -U "$POSTGRES_USER" -d "$1" -XAtq -v ON_ERROR_STOP=1 -c "$2"', 'p3', database, query])


def artisan(database, *args):
    return run(COMPOSE + ['run', '--rm', '--no-deps', '-T', '-e', 'DB_URL=', '-e', 'DB_CONNECTION=pgsql', '-e', 'DB_DATABASE=' + database,
        'backend', 'php', 'artisan', *args])


def http_test(database):
    password = secrets.token_hex(32)
    print(run(COMPOSE + ['run', '--rm', '--no-deps', '-T', '-e', 'DB_DATABASE=' + database,
        'backend', 'php', 'bin/auth-fixture.php'], password.encode()))
    name = 'sitara-p3-http-' + uuid.uuid4().hex[:8]
    run(COMPOSE + ['run', '-d', '--no-deps', '--name', name, '-p', '127.0.0.1::8090',
        '-e', 'DB_DATABASE=' + database, '-e', 'CACHE_PREFIX=' + database, 'backend', 'php', '-S', '0.0.0.0:8090', '-t', 'public', 'public/index.php'])
    try:
        info = json.loads(run(['docker', 'inspect', name]))[0]
        port = info['NetworkSettings']['Ports']['8090/tcp'][0]['HostPort']
        base = 'http://127.0.0.1:' + port
        jar = http.cookiejar.CookieJar()
        client = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(jar))

        def request(path, body=None, csrf=True, opener=client):
            headers = {'Accept': 'application/json', 'Origin': 'http://127.0.0.1:18080', 'Sec-Fetch-Site': 'same-origin',
                'X-Forwarded-For': '198.51.100.' + str(secrets.randbelow(200) + 1), 'X-Forwarded-Proto': 'https'}
            if csrf:
                token = next((c.value for c in jar if c.name == 'XSRF-TOKEN'), '')
                headers['X-XSRF-TOKEN'] = urllib.parse.unquote(token)
            data = json.dumps(body).encode() if body is not None else None
            if data is not None:
                headers['Content-Type'] = 'application/json'
            try:
                response = opener.open(urllib.request.Request(base + path, data=data, headers=headers))
                return response.status, response.read(), response.headers
            except urllib.error.HTTPError as error:
                return error.code, error.read(), error.headers

        status = 0
        for attempt in range(30):
            try:
                status, _, headers = request('/sanctum/csrf-cookie')
                if status == 204:
                    break
            except (urllib.error.URLError, ConnectionError):
                pass
            time.sleep(.2)
        assert status == 204, f'CSRF initialization returned HTTP {status}'
        cookie_headers = headers.get_all('Set-Cookie')
        assert any('httponly' in h.lower() and 'samesite=lax' in h.lower() for h in cookie_headers)
        assert all('domain=' not in h.lower() and '; secure' not in h.lower() for h in cookie_headers)
        credentials = {'email': 'http-dummy@example.invalid', 'password': password}
        assert request('/api/auth/user')[0] == 401
        assert request('/api/auth/login', credentials, csrf=False)[0] == 419
        old_cookie = '; '.join(c.name + '=' + c.value for c in jar)
        assert request('/api/auth/login', credentials)[0] == 200
        authenticated_cookie = '; '.join(c.name + '=' + c.value for c in jar)
        assert old_cookie != authenticated_cookie
        assert request('/api/auth/user')[0] == 200
        assert request('/api/security/audit')[0] == 403

        def replay(cookie):
            req = urllib.request.Request(base + '/api/auth/user', headers={'Accept': 'application/json', 'Cookie': cookie})
            try:
                return urllib.request.urlopen(req).status
            except urllib.error.HTTPError as error:
                return error.code

        assert replay(old_cookie) == 401, 'Pre-login session must not authenticate'
        assert request('/api/auth/logout', {}, csrf=False)[0] == 419
        assert request('/api/auth/logout', {})[0] == 204
        assert request('/api/auth/user')[0] == 401
        assert replay(authenticated_cookie) == 401, 'Logged-out Redis session must be invalid'
        for _ in range(4):
            assert request('/api/auth/login', {**credentials, 'password': 'synthetic-wrong'})[0] == 422
        assert request('/api/auth/login', credentials)[0] == 429
        assert pg(database, "SELECT count(*) FROM security_audit_events WHERE event='login_success'") == '1'
        assert pg(database, "SELECT count(*) FROM security_audit_events WHERE event='logout'") == '1'
        print('PASS real HTTP: Sanctum cookie, CSRF 419, Redis session rotation/replay invalidation, 401/403, throttling, audit')
    finally:
        run(['docker', 'stop', name])
        print('Stopped disposable HTTP container:', name)


def rehearse():
    database = 'sitara_p3_' + uuid.uuid4().hex[:12]
    run(COMPOSE + ['exec', '-T', 'postgres', 'sh', '-eu', '-c',
        'exec createdb -U "$POSTGRES_USER" --template=template0 "$1"', 'p3', database])
    print('CREATED disposable:', database, flush=True)
    print(artisan(database, 'migrate', '--path=database/migrations/framework', '--force'))
    print(artisan(database, 'migrate', '--path=database/migrations/auth', '--force'))
    print(artisan(database, 'migrate', '--path=database/migrations/auth', '--force'))
    print(artisan(database, 'test', '--group=auth'))
    print(artisan(database, 'migrate:rollback', '--path=database/migrations/auth', '--step=1', '--force'))
    assert pg(database, "SELECT string_agg(tablename, ',' ORDER BY tablename) FROM pg_tables WHERE schemaname='public'") == 'failed_jobs,migrations'
    print('PASS disposable rollback preserved Phase 2 tables')
    print(artisan(database, 'migrate', '--path=database/migrations/auth', '--force'))
    http_test(database)
    print('Disposable retained:', database)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('operation', choices=['rehearse', 'migrate-dev'])
    args = parser.parse_args()
    manage.confirm_project()
    manifest = json.loads((ROOT / 'backend/database/auth-migrations.json').read_text())
    for path, digest in manifest.items():
        assert hashlib.sha256((ROOT / 'backend' / path).read_bytes()).hexdigest() == digest
    print('Reviewed auth migration SHA256:', digest, flush=True)
    if args.operation == 'rehearse':
        rehearse()
    else:
        evidence = (ROOT / 'docs/testing/evidence/phase-3-rehearse.txt').read_text()
        assert digest in evidence and 'PASS real HTTP:' in evidence and 'Disposable retained:' in evidence, 'Run successful rehearsal of reviewed migration first'
        # Reviewed additive upgrade only; refuse unexpected schema or migration history.
        manage.audit()
        assert manage.tables('sitara_dev') == ['failed_jobs', 'migrations']
        assert pg('sitara_dev', 'SELECT count(*) FROM migrations') == '1'
        assert pg('sitara_dev', 'SELECT count(*) FROM failed_jobs') == '0'
        manage.backup('sitara_dev')
        print(artisan('sitara_dev', 'migrate', '--path=database/migrations/auth', '--force'))
        assert manage.tables('sitara_dev') == ['failed_jobs', 'migrations', 'security_audit_events', 'users']
        print('PASS additive development migration; no fixtures inserted')


if __name__ == '__main__':
    main()
