#!/usr/bin/env python3
"""Read-only HTTP smoke test against loopback Nginx; no patient data."""
import json
import os
from urllib.error import HTTPError
from urllib.request import Request, urlopen

port = os.environ.get('SITARA_HTTP_PORT', '18080')
base = f'http://127.0.0.1:{int(port)}'
with urlopen(base + '/api/health', timeout=15) as response:
    assert response.status == 200
    assert 'application/json' in response.headers['Content-Type']
    assert json.load(response) == {
        'service': 'sitara-api', 'status': 'ok',
        'checks': {'postgres': 'ok', 'redis': 'ok'},
    }
print('PASS Nginx -> Laravel -> PostgreSQL + Redis')
with urlopen(base + '/', timeout=10) as response:
    html = response.read().decode()
    assert response.status == 200 and '/src/main.ts' in html and 'id="app"' in html
with urlopen(base + '/src/App.vue', timeout=10) as response:
    assert response.status == 200 and 'RouterView' in response.read().decode()
print('PASS Nginx -> Vite SPA HTML + Vue module')
try:
    urlopen(base + '/api/not-found', timeout=10)
    raise AssertionError('Expected 404')
except HTTPError as error:
    assert error.code == 404
    assert json.load(error) == {'error': {'status': 404, 'message': 'Not Found'}}
print('PASS API 404 stays JSON (no SPA fallback)')
request = Request(base + '/api/health', method='OPTIONS', headers={
    'Origin': f'http://localhost:{port}', 'Access-Control-Request-Method': 'GET',
})
with urlopen(request, timeout=10) as response:
    assert response.status == 204
    assert response.headers['Access-Control-Allow-Origin'] == f'http://localhost:{port}'
print('PASS CORS preflight through Nginx')
for path in ['/api/auth/user', '/api/security/audit']:
    try:
        urlopen(base + path, timeout=10)
        raise AssertionError('Expected 401')
    except HTTPError as error:
        assert error.code == 401
        assert json.load(error)['error']['status'] == 401
with urlopen(base + '/sanctum/csrf-cookie', timeout=10) as response:
    assert response.status == 204
    assert any('httponly' in h.lower() for h in response.headers.get_all('Set-Cookie'))
print('PASS Nginx auth JSON 401 without Accept and Sanctum CSRF cookie routing')
