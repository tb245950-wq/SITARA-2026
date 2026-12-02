#!/usr/bin/env python3
"""Apply reviewed navigation integration only when original files and access match.
No ownership/ACL/Git changes. Also supports a disposable copied tree for validation.
"""
import argparse
import hashlib
import json
import os
from pathlib import Path
import subprocess

REPOSITORY = Path(__file__).resolve().parents[2]
parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--root', type=Path, default=REPOSITORY)
mode = parser.add_mutually_exclusive_group()
mode.add_argument('--apply', action='store_true', help='Write integration after all checks pass')
mode.add_argument('--verify-only', action='store_true', help='Check baseline and patch without requiring or changing write access')
args = parser.parse_args()
root = args.root.resolve()
manifest = json.loads((REPOSITORY / 'frontend/task007/navigation-base.json').read_text())
problems = []
for relative, digest in manifest.items():
    path = root / relative
    if not path.is_file() or path.is_symlink():
        problems.append(f'Missing/unsupported file: {relative}')
        continue
    if hashlib.sha256(path.read_bytes()).hexdigest() != digest:
        problems.append(f'Source changed; review patch again: {relative}')
    if not args.verify_only and (not os.access(path, os.W_OK) or not os.access(path.parent, os.W_OK)):
        problems.append(f'Write access required for file and parent: {relative}')
if problems:
    raise SystemExit('\n'.join(problems))
patch = (REPOSITORY / 'frontend/task007/navigation.patch').read_bytes()
subprocess.run(['patch', '-p1', '--forward', '--dry-run'], cwd=root, input=patch, check=True)
if args.apply:
    subprocess.run(['patch', '-p1', '--forward'], cwd=root, input=patch, check=True)
    print('Applied existing-router, sidebar, and home integration. No permissions changed.')
elif args.verify_only:
    print('Baseline SHA-256 and patch verified read-only. No source or permission changed.')
else:
    print('Source/access checks passed. Use --apply to write the reviewed integration.')
