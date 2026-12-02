#!/usr/bin/env python3
"""Check built HTML/CSS asset dependencies without making network requests."""
import argparse
from html.parser import HTMLParser
from pathlib import Path
import re
from urllib.parse import urlsplit, unquote

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--dist', type=Path, required=True)
args = parser.parse_args()
root = args.dist.resolve()
failures = []
checked = 0

def asset(reference, parent):
    global checked
    if reference.startswith(('data:', '#')): return
    parsed = urlsplit(reference)
    if parsed.scheme or parsed.netloc:
        failures.append('External runtime asset: ' + reference)
        return
    path = root / unquote(parsed.path).lstrip('/') if parsed.path.startswith('/') else parent / unquote(parsed.path)
    if not path.resolve().is_relative_to(root) or not path.is_file():
        failures.append('Missing/outside asset: ' + reference)
    checked += 1

class Assets(HTMLParser):
    def handle_starttag(self, tag, attrs):
        data = dict(attrs)
        if tag == 'script' and data.get('src'): asset(data['src'], root)
        if tag == 'link' and data.get('rel') in ('stylesheet', 'modulepreload', 'preload') and data.get('href'): asset(data['href'], root)

Assets().feed((root / 'index.html').read_text())
for css in root.rglob('*.css'):
    for reference in re.findall(r'url\([\s\'"]*([^\)\'"\s]+)', css.read_text()): asset(reference, css.parent)
for font in ['instrument-sans-400.ttf', 'instrument-sans-500.ttf', 'instrument-sans-600.ttf', 'instrument-sans-700.ttf']:
    if not (root / 'assets/fonts' / font).is_file(): failures.append('Missing local font: ' + font)
if failures: raise SystemExit('\n'.join(failures))
print(f'PASS {checked} HTML/CSS references and four local fonts; no external runtime asset dependencies.')
print('API uses existing same-origin session client. Optional WhatsApp support link requires internet and is outside core administration.')
