#!/usr/bin/env python3
"""Review-only evidence runner. Product source is never edited; no Notion/Figma writes."""
import argparse
from datetime import datetime, timezone
import hashlib
import importlib.util
import json
from pathlib import Path
import re
import subprocess
import sys

sys.dont_write_bytecode = True

ROOT = Path(__file__).resolve().parents[2]
EVIDENCE = ROOT / 'docs/testing/evidence'
PREFIX = 'phase-4b-review'
BASELINE = '85b0da6'


def output(*args):
    return subprocess.check_output(args, cwd=ROOT, text=True)


def normalize(text):
    text = re.sub(r'\x1b\[[0-9;]*[A-Za-z]', '', text)
    return '\n'.join(line.rstrip() for line in text.splitlines()).strip() + '\n'


def regress():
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
        ('git-whitespace', ['git', 'diff', BASELINE, '--check']),
        ('auth-rehearse', [sys.executable, 'infrastructure/database/phase3.py', 'rehearse']),
        ('database-rehearse', [sys.executable, 'infrastructure/database/manage.py', 'rehearse']),
    ]
    results = []
    for name, command in checks:
        result = subprocess.run(command, cwd=ROOT, stdout=subprocess.PIPE, stderr=subprocess.STDOUT, text=True)
        (EVIDENCE / f'{PREFIX}-{name}.txt').write_text(
            '$ ' + ' '.join(command) + '\n' + normalize(result.stdout) + f'EXIT_CODE={result.returncode}\n')
        state = 'PASS' if result.returncode == 0 else 'FAIL'
        results.append((name, state, result.returncode))
        print(f'{state} {name} (exit {result.returncode})', flush=True)
    summary = '# Phase 4B review — fresh foundation regression\n\nUTC: ' + datetime.now(timezone.utc).isoformat()
    summary += '\n\nNo application changes or new clinical migration. Existing technical-only disposable rehearsals use fictional data.\n\n'
    summary += '| Check | Status | Exit | Evidence |\n|---|---|---|---|\n'
    summary += '\n'.join(f'| {name} | {state} | {code} | [output]({PREFIX}-{name}.txt) |'
                         for name, state, code in results) + '\n'
    summary += '\nPatient PI-01–18 are planned, not executed. Figma screenshot/visual comparison is BLOCKED, not part of this PASS set.\n'
    (EVIDENCE / f'{PREFIX}-verification.md').write_text(summary)
    if any(code for _, _, code in results):
        raise RuntimeError('Foundation regression failed; see fresh evidence')


def documents():
    scope_path = EVIDENCE / f'{PREFIX}-scope.json'
    if not scope_path.exists():
        scope_path.write_text(json.dumps({'status': 'PENDING review verification'}) + '\n')
    # Reuse the source/CSV/RTM checks with a fresh output, preserving Phase 4 evidence.
    spec = importlib.util.spec_from_file_location('phase4_checks', ROOT / 'docs/testing/verify-phase4.py')
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)
    module.OUTPUT = EVIDENCE / f'{PREFIX}-documentation-checks.txt'
    module.main()
    assertions = []

    def check(condition, label):
        if not condition:
            raise AssertionError(label)
        assertions.append('PASS ' + label)

    changed = set(output('git', 'diff', '--name-only', BASELINE).splitlines() +
                  output('git', 'ls-files', '--others', '--exclude-standard').splitlines())
    check(all(p == 'README.md' or p.startswith('docs/') for p in changed),
          'review delta is README/docs only; no runtime, migration or dependency edits')
    preserved = ['docs/requirements/verification-register.md', 'docs/requirements/traceability.md',
                 'docs/requirements/requirements-inventory.csv', 'docs/requirements/domain-glossary.md']
    preserved += [str(p.relative_to(ROOT)) for p in (ROOT / 'docs/requirements/sources').iterdir() if p.is_file()]
    check(all(subprocess.check_output(['git', 'show', BASELINE + ':' + p], cwd=ROOT) ==
              (ROOT / p).read_bytes() for p in preserved),
          'canonical snapshots/register/CSV/RTM/glossary byte-identical to reviewed baseline')
    runtime = [p for p in output('git', 'ls-tree', '-r', '--name-only', BASELINE).splitlines()
               if p.startswith(('backend/', 'frontend/', 'infrastructure/')) or p in ('docker-compose.yml', '.env.example')]
    hashes = {}
    for path in runtime:
        current = (ROOT / path).read_bytes()
        original = subprocess.check_output(['git', 'show', BASELINE + ':' + path], cwd=ROOT)
        check_value = current == original
        if not check_value:
            raise AssertionError('Runtime changed: ' + path)
        hashes[path] = hashlib.sha256(current).hexdigest()
    check(True, f'all {len(hashes)} tracked runtime/config/instruction files unchanged')
    package = (ROOT / 'docs/reviews/phase-4b-decision-package.md').read_text()
    check(all('DP-' + str(i).zfill(2) in package for i in range(1, 9)), 'DP-01–08 documented')
    check(all(f'P4-B0{i}' in package for i in range(1, 6)), 'all five inherited gate blocker groups retained')
    check(all(word in package for word in ['CONFIRMED BY FR', 'PROPOSED', 'NEEDS APPROVAL', 'BLOCKED']),
          'field/decision classifications explicit; no approval inferred')
    check('zero newly RESOLVED' in package and 'NO-GO' in package and 'REVIEW ONLY' in package,
          'no new resolved blocker or implementation approval claimed')
    check(all(word in package for word in ['Exact', 'Potential duplicate', 'No match', 'Missing identifiers',
                                          'Conflicting demographics', 'Manual review', 'Merge / unmerge']),
          'matching scenarios and unsupported merge/unmerge covered')
    access = json.loads((EVIDENCE / 'figma-reference-access.json').read_text())
    check(access['status'] == 'BLOCKED' and access['verified_frame_count'] == 0 and
          access['total_frame_count'] is None and not access['design_tokens_verified'],
          'Figma coverage unknown; no invented frames/tokens/pixel comparison')
    for name in ['figma-screen-inventory.md', 'design-system.md', 'screen-route-mapping.md', 'implementation-plan.md']:
        check((ROOT / 'docs/frontend' / name).is_file(), 'frontend audit deliverable: ' + name)
    required = {'R02.1', 'R02.2', 'R02.3', 'R02.4', 'R03.1', 'R04.1', 'R04.2', 'R04.3',
                'R01.1', 'R01.2', 'R01.3', 'R07.3', 'R15.3'}
    check(required.issubset(set(re.findall(r'R\d+\.\d+', package))), 'relevant identity/intake/security FR explicitly referenced')
    manifest = {'baseline_commit': BASELINE, 'captured_at_utc': datetime.now(timezone.utc).isoformat(),
                'runtime_files_checked': len(hashes), 'runtime_sha256': hashes,
                'canonical_artifacts_preserved': preserved, 'delta_scope': 'README/docs only',
                'new_clinical_migrations': 0, 'figma_source_status': 'BLOCKED',
                'phase_4b_open_gate_groups': 5, 'newly_resolved_gate_groups': 0,
                'already_resolved_source_validations': ['O-ADM-02', 'O-ADM-08'],
                'phase_4c_implementation': 'NOT AUTHORIZED', 'phase_5': 'NOT AUTHORIZED'}
    (EVIDENCE / f'{PREFIX}-scope.json').write_text(json.dumps(manifest, indent=2) + '\n')
    with (EVIDENCE / f'{PREFIX}-documentation-checks.txt').open('a') as stream:
        stream.write('\nAdditional Phase 4B review checks:\n' + '\n'.join(assertions) + '\nEXIT_CODE=0\n')
    print('\n'.join(assertions))


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--regression', action='store_true', help='Run fresh existing foundation tests and disposable technical rehearsals')
    args = parser.parse_args()
    EVIDENCE.mkdir(parents=True, exist_ok=True)
    if args.regression:
        regress()
    documents()


if __name__ == '__main__':
    main()
