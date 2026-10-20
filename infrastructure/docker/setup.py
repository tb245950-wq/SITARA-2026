#!/usr/bin/env python3
"""Generate development secrets once; never overwrite an existing environment."""
import base64
import os
from pathlib import Path
import secrets

root = Path(__file__).resolve().parents[2]
example = (root / '.env.example').read_text()
env = example.replace('APP_KEY=\n', 'APP_KEY=base64:' + base64.b64encode(secrets.token_bytes(32)).decode() + '\n')
env = env.replace('DB_PASSWORD=\n', 'DB_PASSWORD=' + secrets.token_hex(24) + '\n')
try:
    descriptor = os.open(root / '.env', os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
except FileExistsError:
    print('Existing .env preserved; no changes made.')
else:
    with os.fdopen(descriptor, 'w') as output:
        output.write(env)
    print('Created private development .env; no secret values printed.')
