#!/usr/bin/env python3
"""Read-only anonymous checks of the explicitly authorized development hostname.
Never prints response bodies, cookies, configuration values, or credentials.
"""
import json
import re
import urllib.error
import urllib.request

base = 'https://dev.sitaradev.my.id'
for path in ['/login', '/api/health', '/api/auth/user', '/api/admin/users', '/.env']:
    try:
        result = urllib.request.urlopen(urllib.request.Request(base + path, headers={'Accept': 'application/json' if path.startswith('/api/') else 'text/html'}), timeout=20)
    except urllib.error.HTTPError as error:
        result = error
    with result:
        body = result.read(100000).decode(errors='replace')
        print(json.dumps({'path': path, 'status': result.status,
                          'content_type': result.headers.get('Content-Type', ''),
                          'configuration_exposed': bool(re.search(r'(?m)^(APP_KEY|DB_PASSWORD|DB_USERNAME|APP_ENV)\s*=', body))}))
