#!/usr/bin/env python3
"""Run foundation checks and record stdout, stderr and actual exit status."""
import argparse
from datetime import datetime, timezone
from pathlib import Path
import re
import subprocess
import sys

parser = argparse.ArgumentParser()
parser.add_argument('--phase', choices=['phase-1', 'phase-2', 'phase-3'], default='phase-1')
phase = parser.parse_args().phase
root = Path(__file__).resolve().parents[2]
evidence = root / 'docs/testing/evidence'
evidence.mkdir(parents=True, exist_ok=True)
checks = [
    ('compose-config', ['docker', 'compose', 'config', '--quiet']),
    ('backend-tests', ['docker', 'compose', 'exec', '-T', 'backend', 'php', 'artisan', 'test', '--exclude-group=integration', '--exclude-group=database', '--exclude-group=auth']),
    ('integration', ['docker', 'compose', 'exec', '-T', '-e', 'FOUNDATION_INTEGRATION=1', 'backend', 'php', 'artisan', 'test', '--group=integration']),
    ('frontend-tests', ['docker', 'compose', 'exec', '-T', 'frontend', 'npm', 'test']),
    ('vite-build', ['docker', 'compose', 'exec', '-T', 'frontend', 'npm', 'run', 'build']),
    ('composer-validate', ['docker', 'compose', 'exec', '-T', 'backend', 'composer', 'validate', '--strict']),
    ('pint', ['docker', 'compose', 'exec', '-T', 'backend', 'vendor/bin/pint', '--test']),
    ('nginx-config', ['docker', 'compose', 'exec', '-T', 'nginx', 'nginx', '-t']),
    ('smoke', [sys.executable, 'infrastructure/docker/smoke.py']),
    ('isolation', [sys.executable, 'infrastructure/docker/check-foundation.py']),
    ('git-whitespace', ['git', 'diff', '--check']),
]
failed = []
rows = []
for name, command in checks:
    result = subprocess.run(command, cwd=root, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, text=True)
    clean = re.sub(r'\x1b\[[0-9;]*[A-Za-z]', '', result.stdout)
    clean = '\n'.join(line.rstrip() for line in clean.splitlines()).strip()
    text = '$ ' + ' '.join(command) + '\n' + clean + f'\nEXIT_CODE={result.returncode}\n'
    (evidence / f'{phase}-{name}.txt').write_text(text)
    state = 'PASS' if result.returncode == 0 else 'FAIL'
    print(f'{state} {name} (exit {result.returncode})', flush=True)
    rows.append(f'| {name} | {state} | {result.returncode} | [output]({phase}-{name}.txt) |')
    if result.returncode:
        failed.append(name)
summary = '# Foundation verification run\n\nUTC: ' + datetime.now(timezone.utc).isoformat() + '\n\n'
summary += '| Check | Status | Exit | Evidence |\n|---|---|---|---|\n' + '\n'.join(rows) + '\n'
(evidence / f'{phase}-verification.md').write_text(summary)
sys.exit(1 if failed else 0)
