#!/usr/bin/env python3
"""Read-only fingerprint of dirty working-tree build inputs. No Docker/build/deploy.
Prints a unique release tag and source hashes for operator review; never reads
runtime storage, environment files, credentials, caches, or dependency stores.
"""
import hashlib
import json
from pathlib import Path
import secrets
from datetime import datetime, timezone

root = Path(__file__).resolve().parents[2]
excluded_parts = {'node_modules', 'vendor', 'dist', '__pycache__', '.git', '.aws'}
files = []
for directory in ['backend', 'frontend', 'tools/task010']:
    for path in (root / directory).rglob('*'):
        relative = path.relative_to(root)
        if not path.is_file() or path.is_symlink() or excluded_parts.intersection(relative.parts): continue
        if relative.parts[:2] == ('backend', 'storage'): continue
        if relative.parts[:3] == ('backend', 'bootstrap', 'cache'): continue
        if path.name.startswith(('.env', '.phpunit')) or path.name in {'.npmrc', 'auth.json'}: continue
        if path.name.startswith(('id_rsa', 'id_ed25519')): continue
        if path.suffix in {'.log', '.tsbuildinfo', '.pem', '.key', '.p12', '.pfx', '.dump', '.bak', '.sqlite', '.sqlite3', '.sql'}: continue
        files.append(relative)
files += [path.relative_to(root) for path in (root / 'docs/mapping/schemas').glob('*.schema.json')
          if path.is_file() and not path.is_symlink()]
files += [Path('infrastructure/docker/php.ini'), Path('infrastructure/docker/php-fpm.conf'),
          Path('docker-compose.yml'), Path('compose.development-images.yaml')]
manifest = {str(path): hashlib.sha256((root / path).read_bytes()).hexdigest() for path in sorted(set(files))}
digest = hashlib.sha256(json.dumps(manifest, sort_keys=True, separators=(',', ':')).encode()).hexdigest()
tag = 'task010-' + datetime.now(timezone.utc).strftime('%Y%m%dT%H%M%SZ') + '-' + digest[:12] + '-' + secrets.token_hex(3)
print(json.dumps({'release': tag, 'source_sha256': digest,
                  'backend_image': 'sitara-development/backend:' + tag,
                  'frontend_image': 'sitara-development/frontend:' + tag,
                  'files': manifest}, indent=2))
