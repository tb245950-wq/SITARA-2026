#!/usr/bin/env python3
"""Real Firefox smoke against a built frontend and an isolated SQLite backend.
No Docker/development DB access, no production credentials, no browser sandbox changes.
Uses Firefox's installed Marionette protocol and Python standard library.
"""
import argparse
import base64
import http.client
import http.server
import json
import os
from pathlib import Path
import secrets
import socket
import subprocess
import threading
import time

ROOT = Path(__file__).resolve().parents[2]
parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--dist', type=Path, required=True)
args = parser.parse_args()
dist = args.dist.resolve()
if not (dist / 'index.html').is_file():
    raise SystemExit('Build output index.html is required.')
fixture = Path('/tmp/sitara-task007-smoke-' + secrets.token_hex(6))
fixture.mkdir(mode=0o700)
(fixture / 'sessions').mkdir()
(fixture / 'database.sqlite').touch()
password = 'Synthetic-Only!7' + secrets.token_hex(12)
env = dict(os.environ, APP_ENV='task007-smoke', APP_DEBUG='false',
           APP_KEY='base64:' + base64.b64encode(secrets.token_bytes(32)).decode(),
           DB_CONNECTION='sqlite', DB_DATABASE=str(fixture / 'database.sqlite'), DB_URL='',
           CACHE_STORE='array', SESSION_DRIVER='file', QUEUE_CONNECTION='sync',
           MAIL_MAILER='array', LOG_CHANNEL='single', SITARA_LOCAL_DEMO='false',
           SITARA_SMOKE_DIRECTORY=str(fixture), SITARA_SMOKE_PASSWORD=password)
subprocess.run(['php', str(ROOT / 'tools/task007/smoke_fixture.php')], env=env, cwd=ROOT, check=True)

def free_port():
    with socket.socket() as sock:
        sock.bind(('127.0.0.1', 0))
        return sock.getsockname()[1]

backend_port, marionette_port = free_port(), free_port()
class Frontend(http.server.SimpleHTTPRequestHandler):
    def __init__(self, *args, **kwargs):
        super().__init__(*args, directory=str(dist), **kwargs)
    def log_message(self, *_):
        pass
    def do_GET(self):
        if self.path.startswith(('/api/', '/sanctum/')):
            return self.proxy()
        if not (dist / self.path.split('?')[0].lstrip('/')).is_file():
            self.path = '/index.html'
        super().do_GET()
    def do_POST(self): self.proxy()
    def do_PUT(self): self.proxy()
    def proxy(self):
        connection = http.client.HTTPConnection('127.0.0.1', backend_port, timeout=15)
        body = self.rfile.read(int(self.headers.get('Content-Length', 0)))
        headers = {k: v for k, v in self.headers.items() if k.lower() not in ('host', 'connection')}
        connection.request(self.command, self.path, body=body, headers=headers)
        response = connection.getresponse()
        with (fixture / 'http.trace').open('a') as trace:
            trace.write(f'{self.command} {self.path} {response.status}\n')
        self.send_response(response.status)
        for key, value in response.getheaders():
            if key.lower() not in ('connection', 'transfer-encoding', 'content-length'):
                self.send_header(key, value)
        content = response.read()
        self.send_header('Content-Length', str(len(content)))
        self.end_headers()
        try:
            self.wfile.write(content)
        except (BrokenPipeError, ConnectionResetError):
            pass  # Browser may cancel an in-flight request during navigation.
        finally:
            connection.close()

class Marionette:
    def __init__(self, port):
        self.sock = socket.create_connection(('127.0.0.1', port), timeout=30)
        self.sequence = 0
        self.read()
    def read(self):
        prefix = b''
        while not prefix.endswith(b':'):
            byte = self.sock.recv(1)
            if not byte: raise RuntimeError('Firefox closed the automation connection.')
            prefix += byte
        remaining = int(prefix[:-1]); data = b''
        while remaining:
            chunk = self.sock.recv(remaining)
            if not chunk: raise RuntimeError('Incomplete Firefox response.')
            data += chunk; remaining -= len(chunk)
        return json.loads(data)
    def command(self, command, params=None):
        self.sequence += 1
        data = json.dumps([0, self.sequence, command, params or {}]).encode()
        self.sock.sendall(str(len(data)).encode() + b':' + data)
        result = self.read()
        if result[2]: raise RuntimeError(str(result[2]))
        result = result[3]
        return result.get('value', result) if isinstance(result, dict) else result
    def script(self, script, arguments=None):
        return self.command('WebDriver:ExecuteScript', {'script': script, 'args': arguments or [], 'newSandbox': True})
    def wait(self, expression):
        deadline = time.monotonic() + 20
        while time.monotonic() < deadline:
            if self.script('return Boolean(' + expression + ')'): return
            time.sleep(.15)
        raise RuntimeError('Browser condition timed out: ' + expression + '\n' + str(self.script('return {path:location.pathname,text:document.body.innerText.slice(0,1200)}')))

processes = []
server = None
try:
    backend_log = (fixture / 'backend.log').open('w')
    backend = subprocess.Popen(['php', '-S', f'127.0.0.1:{backend_port}', '-t', str(ROOT / 'backend/public'), str(ROOT / 'tools/task007/smoke_router.php')], cwd=ROOT, env=env, stdout=backend_log, stderr=subprocess.STDOUT)
    processes.append(backend)
    time.sleep(.3)
    if backend.poll() is not None: raise RuntimeError('Isolated backend failed to start.')
    server = http.server.ThreadingHTTPServer(('127.0.0.1', 0), Frontend)
    threading.Thread(target=server.serve_forever, daemon=True).start()
    base = f'http://127.0.0.1:{server.server_port}'
    profile = fixture / 'firefox-profile'; profile.mkdir()
    (profile / 'user.js').write_text(f'user_pref("marionette.port", {marionette_port});\nuser_pref("browser.shell.checkDefaultBrowser", false);\nuser_pref("datareporting.policy.dataSubmissionEnabled", false);\n')
    browser_log = (fixture / 'firefox.log').open('w')
    browser = subprocess.Popen(['firefox', '--headless', '--no-remote', '--profile', str(profile), '--marionette', 'about:blank'], env=dict(os.environ, XDG_CACHE_HOME=str(fixture / 'cache')), stdout=browser_log, stderr=subprocess.STDOUT)
    processes.append(browser)
    deadline = time.monotonic() + 30
    while True:
        try: driver = Marionette(marionette_port); break
        except (ConnectionError, OSError):
            if browser.poll() is not None or time.monotonic() > deadline: raise RuntimeError('Firefox startup blocked; see local firefox.log.')
            time.sleep(.2)
    driver.command('WebDriver:NewSession', {'capabilities': {'alwaysMatch': {'acceptInsecureCerts': False}}})
    driver.command('WebDriver:SetWindowRect', {'width': 1440, 'height': 1000})
    driver.command('WebDriver:Navigate', {'url': base + '/admin/dashboard'})
    driver.wait("document.querySelector('#email')")
    driver.script("const e=document.querySelector('#email'),p=document.querySelector('#password'); e.value=arguments[0];e.dispatchEvent(new Event('input',{bubbles:true}));p.value=arguments[1];p.dispatchEvent(new Event('input',{bubbles:true}));document.querySelector('form').requestSubmit();", ['admin@example.invalid', password])
    driver.wait("location.pathname === '/admin/dashboard' && document.querySelector('.admin-cards')")
    print('PASS real browser: existing login, protected redirect, dashboard API data, integrated sidebar')
    # User creation through the real Vue form.
    driver.script("document.querySelector('a[href=\"/admin/users\"]').click()")
    driver.wait("location.pathname === '/admin/users' && document.querySelector('.admin-table')")
    driver.script("[...document.querySelectorAll('button')].find(b=>b.textContent.includes('Tambah staf internal')).click()")
    driver.wait("document.querySelector('.admin-editor')")
    driver.script("const f=document.querySelector('.admin-editor'); const values=[arguments[0],arguments[1],arguments[2]];f.querySelectorAll('input:not([type=checkbox])').forEach((e,i)=>{e.value=values[i];e.dispatchEvent(new Event('input',{bubbles:true}))});f.querySelector('input[value=psychologist]').click();f.requestSubmit();", ['Synthetic Browser Staff', 'browser-staff@example.invalid', password])
    driver.wait("!document.querySelector('.admin-editor') && document.querySelector('.admin-table')?.textContent?.includes('browser-staff@example.invalid')")
    print('PASS real browser: internal staff creation and list refresh')
    # Exercise edits and status transitions through the same Vue form.
    driver.script("[...document.querySelectorAll('.admin-table tbody tr')].find(r=>r.textContent.includes('browser-staff@example.invalid')).querySelector('button').click()")
    driver.wait("document.querySelector('.admin-editor')")
    driver.script("const f=document.querySelector('.admin-editor');const name=f.querySelector('input:not([type=checkbox])');name.value='Synthetic Browser Staff Updated';name.dispatchEvent(new Event('input',{bubbles:true}));f.querySelector('label > input[type=checkbox]:not([value])').click();f.requestSubmit();")
    driver.wait("!document.querySelector('.admin-editor') && [...document.querySelectorAll('.admin-table tbody tr')].some(r=>r.textContent.includes('Synthetic Browser Staff Updated') && r.textContent.includes('Nonaktif'))")
    driver.script("[...document.querySelectorAll('.admin-table tbody tr')].find(r=>r.textContent.includes('browser-staff@example.invalid')).querySelector('button').click()")
    driver.wait("document.querySelector('.admin-editor')")
    driver.script("const f=document.querySelector('.admin-editor');f.querySelector('label > input[type=checkbox]:not([value])').click();f.requestSubmit();")
    driver.wait("!document.querySelector('.admin-editor') && [...document.querySelectorAll('.admin-table tbody tr')].some(r=>r.textContent.includes('browser-staff@example.invalid') && !r.textContent.includes('Nonaktif'))")
    print('PASS real browser: staff edit, deactivate, and reactivate persisted')

    # Service creation through the real Vue form.
    driver.script("document.querySelector('a[href=\"/admin/services\"]').click()")
    driver.wait("location.pathname === '/admin/services' && document.querySelector('.admin-table')")
    driver.script("[...document.querySelectorAll('button')].find(b=>b.textContent.includes('Tambah layanan')).click()")
    driver.wait("document.querySelector('.admin-editor')")
    driver.script("const f=document.querySelector('.admin-editor');const values=['SMOKE','Synthetic Browser Service','Disposable technical fixture'];f.querySelectorAll('input:not([type=checkbox]),textarea').forEach((e,i)=>{e.value=values[i];e.dispatchEvent(new Event('input',{bubbles:true}))});f.requestSubmit();")
    driver.wait("!document.querySelector('.admin-editor') && document.querySelector('.admin-table')?.textContent?.includes('SMOKE')")
    print('PASS real browser: service creation and list refresh')
    driver.script("[...document.querySelectorAll('.admin-table tbody tr')].find(r=>r.textContent.includes('SMOKE')).querySelector('button').click()")
    driver.wait("document.querySelector('.admin-editor')")
    driver.script("const f=document.querySelector('.admin-editor');const name=f.querySelectorAll('input:not([type=checkbox])')[1];name.value='Synthetic Browser Service Updated';name.dispatchEvent(new Event('input',{bubbles:true}));f.querySelector('input[type=checkbox]').click();f.requestSubmit();")
    driver.wait("!document.querySelector('.admin-editor') && [...document.querySelectorAll('.admin-table tbody tr')].some(r=>r.textContent.includes('Synthetic Browser Service Updated') && r.textContent.includes('Nonaktif'))")
    print('PASS real browser: service edit and deactivate persisted')

    driver.script("document.querySelector('a[href=\"/admin/roles\"]').click()")
    driver.wait("location.pathname === '/admin/roles' && document.querySelectorAll('article').length === 8")
    driver.script("const a=[...document.querySelectorAll('article')].find(a=>a.querySelector('h2').textContent==='Behavioral Therapist');[...a.querySelectorAll('label')].find(l=>l.textContent.includes('services.read')).querySelector('input').click();a.querySelector('button').click()")
    driver.wait("document.body.textContent.includes('Izin teknis diperbarui dan diaudit.')")
    mapped = driver.command('WebDriver:ExecuteAsyncScript', {'script': "const done=arguments[arguments.length-1];fetch('/api/admin/roles',{headers:{Accept:'application/json'}}).then(r=>r.json()).then(d=>done(d.roles.find(r=>r.code==='behavioral-therapist').permissions))", 'args': [], 'newSandbox': True})
    assert mapped == ['services.read'], 'Role permission change was not persisted'
    print('PASS real browser: technical permission edit persisted through backend API')
    actions = driver.command('WebDriver:ExecuteAsyncScript', {'script': "const done=arguments[arguments.length-1];fetch('/api/admin/dashboard',{headers:{Accept:'application/json'}}).then(r=>r.json()).then(d=>done(d.recent_activity.map(e=>e.action)))", 'args': [], 'newSandbox': True})
    assert all(action in actions for action in ['user.created', 'user.updated', 'service.created', 'service.updated', 'role.updated']), 'Expected administrative audit events not found'
    print('PASS real browser: staff, service, and role changes visible in administrative audit')

    screenshot = driver.command('WebDriver:TakeScreenshot', {'full': True})
    (fixture / 'desktop.png').write_bytes(base64.b64decode(screenshot))
    driver.command('WebDriver:SetWindowRect', {'width': 390, 'height': 844})
    driver.script("document.querySelector('.mobile-menu-toggle').click()")
    driver.wait("getComputedStyle(document.querySelector('#technical-admin-navigation')).display !== 'none'")
    driver.script("document.querySelector('.mobile-menu-toggle').click()")
    assert driver.script('return document.documentElement.scrollWidth <= window.innerWidth'), 'Mobile horizontal overflow'
    (fixture / 'mobile.png').write_bytes(base64.b64decode(driver.command('WebDriver:TakeScreenshot', {'full': True})))
    print('PASS real browser: role editor, desktop/mobile rendering without page overflow')
    # Logout, then log in as ordinary staff and confirm route/API denial.
    driver.script("[...document.querySelectorAll('button')].find(b=>b.textContent.trim()==='Keluar').click()")
    driver.wait("location.pathname === '/login' && document.querySelector('#email')")
    driver.script("const e=document.querySelector('#email'),p=document.querySelector('#password');e.value=arguments[0];e.dispatchEvent(new Event('input',{bubbles:true}));p.value=arguments[1];p.dispatchEvent(new Event('input',{bubbles:true}));document.querySelector('form').requestSubmit();", ['browser-staff@example.invalid', password])
    driver.wait("location.pathname === '/'")
    assert driver.script("return !document.querySelector('a[href=\"/admin/users\"]')"), 'Unauthorized navigation displayed'
    driver.command('WebDriver:Navigate', {'url': base + '/admin/users'})
    driver.wait("location.pathname === '/admin/denied'")
    api_status = driver.command('WebDriver:ExecuteAsyncScript', {'script': "fetch('/api/admin/users',{headers:{Accept:'application/json'}}).then(r=>arguments[arguments.length-1](r.status))", 'args': [], 'newSandbox': True})
    assert api_status == 403, f'Expected API 403, got {api_status}'
    print('PASS real browser: staff navigation hidden, direct URL denied, authenticated API returns 403')
    # Expire only synthetic session files; never touches application/runtime sessions.
    for session_file in (fixture / 'sessions').iterdir():
        if session_file.is_file() and not session_file.is_symlink(): session_file.unlink()
    driver.command('WebDriver:Navigate', {'url': base + '/admin/users'})
    driver.wait("location.pathname === '/login' && document.querySelector('#email')")
    print('PASS real browser: expired server session redirects to existing login')

    print('PASS local disposable end-to-end smoke. Artifacts:', fixture)
finally:
    if server: server.shutdown(); server.server_close()
    for process in reversed(processes):
        process.terminate()
        try: process.wait(timeout=10)
        except subprocess.TimeoutExpired: process.kill(); process.wait(timeout=5)
    print('Disposable fixture retained for inspection:', fixture)
