#!/usr/bin/env python3
"""Provision three local demo identities or read simulated mail into private files."""
import argparse
import html
import json
import os
from pathlib import Path
import secrets
import subprocess
import sys

ROOT = Path(__file__).resolve().parents[2]
sys.path.insert(0, str(ROOT / 'infrastructure/database'))
import manage

os.chdir(ROOT)
manage.confirm_project()
parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('operation', choices=['create-accounts', 'read-mail'])
parser.add_argument('--workspace', choices=['admin', 'tka', 'psychologist'])
args = parser.parse_args()
accounts = {'admin.demo@example.invalid': 'admin', 'terapis.demo@example.invalid': 'tka', 'psikolog.demo@example.invalid': 'psychologist'}
private = ROOT / '.local'
private.mkdir(mode=0o700, exist_ok=True)
owner = ROOT.stat()
os.chown(private, owner.st_uid, owner.st_gid)
os.chmod(private, 0o700)


def save(name, content):
    destination = private / name
    # Refuse symlinks and accidental replacement of a private credential handoff.
    fd = os.open(destination, os.O_CREAT | os.O_EXCL | os.O_WRONLY, 0o600)
    with os.fdopen(fd, 'w') as file:
        os.fchown(file.fileno(), owner.st_uid, owner.st_gid)
        file.write(content)
    return destination


if args.operation == 'create-accounts':
    if (private / 'demo-credentials.md').exists():
        raise SystemExit('Private handoff already exists; no credential or account overwritten.')
    credentials = {email: secrets.token_urlsafe(30) for email in accounts}
    result = subprocess.run(['docker', 'compose', 'exec', '-T', 'backend', 'php', 'artisan', 'demo:create-accounts'], input=json.dumps(credentials).encode(), capture_output=True)
    if result.returncode:
        raise SystemExit('Account provisioning refused/failed; no credential printed. Check local feature flag and existing demo accounts.')
    text = '# Kredensial dummy SITARA — privat, development lokal\n\nLogin: http://localhost:18080/login\n\n'
    for email, workspace in accounts.items():
        text += f'## {workspace}\n\nEmail: {email}\n\nKata sandi: `{credentials[email]}`\n\n'
    text += 'Data dashboard sintetis; label ini bukan izin klinis. Jika sandi direset, sandi dalam file ini menjadi lama.\n'
    destination = save('demo-credentials.md', text)
else:
    if not args.workspace:
        raise SystemExit('--workspace is required for read-mail')
    email = next(email for email, workspace in accounts.items() if workspace == args.workspace)
    result = subprocess.run(['docker', 'compose', 'exec', '-T', 'backend', 'php', 'artisan', 'demo:read-mail', email], capture_output=True)
    if result.returncode:
        raise SystemExit('No unexpired simulated email or local feature disabled. Submit the forgot-password form first.')
    mail = json.loads(result.stdout)
    content = '<!doctype html><meta charset="utf-8"><meta name="referrer" content="no-referrer"><title>Email simulasi SITARA</title><h1>Email reset sandi — simulasi lokal</h1>'
    content += f'<p>Untuk: {html.escape(mail["to"])}</p><p>Berlaku sampai: {html.escape(mail["expires_at"])}</p>'
    content += f'<p><a href="{html.escape(mail["url"], quote=True)}">Atur ulang kata sandi</a></p>'
    destination = save(f'reset-mail-{args.workspace}-{secrets.token_hex(3)}.html', content)
print('Private local handoff saved:', destination.relative_to(ROOT))
