#!/usr/bin/env python3
"""Read-only source/document consistency checks; no product tests or Notion writes."""
import collections
import csv
import hashlib
import json
from pathlib import Path
import re
import subprocess

ROOT = Path(__file__).resolve().parents[2]
SOURCES = ROOT / 'docs/requirements/sources'
OUTPUT = ROOT / 'docs/testing/evidence/phase-4-documentation-checks.txt'


def git(*args):
    return subprocess.check_output(['git', *args], cwd=ROOT, text=True).splitlines()


def read_json(path):
    return json.loads(path.read_text())


def main():
    messages = []

    def check(condition, message):
        if not condition:
            raise AssertionError(message)
        messages.append('PASS ' + message)

    snap = read_json(SOURCES / 'requirements-register.json')
    rows = snap['rows']
    by_id = {r['Requirement ID']: r for r in rows}
    ids = set(by_id)
    check(len(rows) == len(ids) == 37 and snap['has_more'] is False,
          '37 unique canonical FR; default view read completely (has_more=false)')
    check(len(snap['pages']) == 37 and {p['requirement_id'] for p in snap['pages']} == ids,
          '37 requirement detail pages recovered')
    keys = ['Requirement ID', 'Requirement', 'Acceptance Criteria', 'Status',
            'Blocking Validation', 'Decision IDs', 'Flow IDs', 'Test / Evidence Required']
    check(all(p['properties'].get(k, '') == by_id[p['requirement_id']].get(k, '')
              for p in snap['pages'] for k in keys) and not snap['property_comparison'],
          'all eight core properties agree between each row and page detail')
    check(all(not p['body'] for p in snap['pages']),
          'all returned requirement page bodies empty; properties contain the requirement')
    check(collections.Counter(r['Status'] for r in rows) == {
        'Supported / Active': 18, 'Requires Refinement': 14, 'Blocked by Validation': 5},
        'canonical status counts preserved (18/14/5)')
    with (ROOT / 'docs/requirements/requirements-inventory.csv').open(newline='') as stream:
        csv_rows = list(csv.DictReader(stream))
    check(len(csv_rows) == 37 and {r['Requirement ID'] for r in csv_rows} == ids,
          'CSV contains the exact 37 FR IDs')
    check(all(r[k] == by_id[r['Requirement ID']].get(k, '')
              for r in csv_rows for k in r if k in by_id[r['Requirement ID']]),
          'CSV canonical property values match captured rows exactly')
    check(all(r['source_read_status'] == 'SOURCE READ' and
              r['local_acceptance_status'] == 'NOT VERIFIED' for r in csv_rows),
          'all 37 local implementation acceptance statuses remain NOT VERIFIED')
    rtm = (ROOT / 'docs/requirements/traceability.md').read_text()
    check(set(re.findall(r'^\| \[(R\d+\.\d+)\]', rtm, re.M)) == ids,
          'RTM covers exact 37 canonical IDs')
    register = (ROOT / 'docs/requirements/verification-register.md').read_text()
    check(set(re.findall(r'^### (R\d+\.\d+)', register, re.M)) == ids,
          'human register has 37 individual FR entries')
    manifest = read_json(SOURCES / 'sha256.json')
    check(all(hashlib.sha256((SOURCES / name).read_bytes()).hexdigest() == digest
              for name, digest in manifest.items()) and
          all(not p.read_bytes().endswith(b'\n\n') for p in SOURCES.glob('*.json')),
          f'all {len(manifest)} captured artifact SHA256 values valid')
    for name, count in [('decisions', 19), ('validations', 21), ('evidence', 20)]:
        data = read_json(SOURCES / (name + '-register.json'))
        check(len(data['rows']) == count and data['has_more'] is False,
              f'{name} returned view fully read ({count} rows)')
    check(len(read_json(SOURCES / 'link-reconciliation.json')) == 6,
          'six source text/relation discrepancies retained and reported')
    recheck = read_json(ROOT / 'docs/testing/evidence/phase-4-source-recheck.json')
    check(recheck['unchanged'] and recheck['row_count'] == 37 and not recheck['has_more'],
          'read-only Notion recheck recorded unchanged 37-row source')
    planned = (ROOT / 'docs/testing/patient-identity-intake-cases.md').read_text()
    check(len(re.findall(r'^\| PI-\d+', planned, re.M)) == 18 and 'NOT EXECUTED' in planned,
          '18 planned cases explicitly marked not executed')
    changed = set(git('diff', '--name-only', 'baf80ad') +
                  git('ls-files', '--others', '--exclude-standard'))
    check(all(p == 'README.md' or p.startswith('docs/') for p in changed),
          'only README/docs changed; no application/dependency/migration/runtime changes')
    # The report references this check's output; create an explicit pending artifact first.
    OUTPUT.write_text('Documentation/source verification pending; no PASS claimed.\n')
    checked_links = 0
    for name in changed:
        path = ROOT / name
        if path.suffix != '.md' or not path.is_file():
            continue
        if path.parent == SOURCES and path.name != 'README.md':
            continue  # Enhanced Notion Markdown is a captured source, not local authored links.
        for target in re.findall(r'\]\(([^\s)]+)\)', path.read_text()):
            if re.match(r'^[A-Za-z][A-Za-z0-9+.-]*:', target) or target.startswith('#'):
                continue
            raw = target.split('#', 1)[0]
            if raw and not (path.parent / raw).resolve().exists():
                raise AssertionError(f'Broken local link: {name} -> {target}')
            checked_links += 1
    check(True, f'{checked_links} local Markdown links resolve (raw source snapshots excluded)')
    check(not git('remote'), 'Git remotes remain absent')
    subprocess.run(['git', 'diff', 'baf80ad', '--check'], cwd=ROOT, check=True)
    check(True, 'baseline diff whitespace check passes; staged check required before commit')
    OUTPUT.write_text('Phase 4 documentation/source checks; not product test execution.\n\n' +
                      '\n'.join(messages) + '\nEXIT_CODE=0\n')
    print('\n'.join(messages))


if __name__ == '__main__':
    main()
