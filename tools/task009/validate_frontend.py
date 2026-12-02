#!/usr/bin/env python3
"""Typecheck/test/build MAIN frontend with a writable, lockfile-matched tool store.
Does not copy application sources or replace protected node_modules. Temporary
configuration changes only build-time module resolution/cache locations.
"""
import argparse
import hashlib
import json
import os
from pathlib import Path
import subprocess
import tempfile

ROOT = Path(__file__).resolve().parents[2]
FRONTEND = ROOT / 'frontend'
parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--node', type=Path, required=True)
parser.add_argument('--tool-store', type=Path, required=True, help='Directory containing package-lock.json and complete node_modules')
args = parser.parse_args()
node = args.node.resolve()
store = args.tool_store.resolve()
modules = store / 'node_modules'
version = subprocess.check_output([str(node), '--version'], text=True).strip()
if not version.startswith('v22.') or tuple(map(int, version[1:].split('.'))) < (22, 18, 0):
    raise SystemExit('Requires supported Node 22 >=22.18 for the locked tooling.')
for name in ['package.json', 'package-lock.json']:
    if (store / name).read_bytes() != (FRONTEND / name).read_bytes():
        raise SystemExit(f'Refused: {name} differs between main source and tool store.')
lock = json.loads((FRONTEND / 'package-lock.json').read_text())
manifest = json.loads((FRONTEND / 'package.json').read_text())
for name in {**manifest['dependencies'], **manifest['devDependencies']}:
    package = json.loads((modules / name / 'package.json').read_text())
    if package['version'] != lock['packages']['node_modules/' + name]['version']:
        raise SystemExit('Installed direct dependency differs from lockfile: ' + name)

def package_entry(name, key):
    directory = modules / name
    metadata = json.loads((directory / 'package.json').read_text())
    entry = metadata.get(key)
    if entry is None and key == 'module' and isinstance(metadata.get('exports', {}).get('.'), str):
        entry = metadata['exports']['.']
    if not isinstance(entry, str): raise SystemExit('Unsupported package entry: ' + name + '/' + key)
    return str(directory / entry)

work = Path(tempfile.mkdtemp(prefix='sitara-task009-check-'))
paths = {name: [package_entry(name, 'types')] for name in ['vue', 'pinia', 'vue-router']}
config = {
    'extends': str(FRONTEND / 'tsconfig.app.json'),
    'compilerOptions': {'tsBuildInfoFile': str(work / 'app.tsbuildinfo'), 'types': [], 'paths': paths},
    'include': [str(FRONTEND / 'src/**/*.ts'), str(FRONTEND / 'src/**/*.vue'), str(FRONTEND / 'task006/**/*.vue'),
                str(FRONTEND / 'task007/**/*.ts'), str(FRONTEND / 'task007/**/*.vue'), str(modules / 'vite/client.d.ts')],
}
(work / 'app.json').write_text(json.dumps(config, indent=2))
aliases = [{'find': name, 'replacement': package_entry(name, 'module')} for name in ['vue', 'pinia', 'vue-router']]
aliases.append({'find': 'vue/server-renderer', 'replacement': str(modules / 'vue/server-renderer/index.mjs')})
build_config = work / 'vite.config.mts'
build_config.write_text(
    'import { mergeConfig } from ' + json.dumps(str(modules / 'vite/dist/node/index.js')) + ';\n'
    'import base from ' + json.dumps(str(FRONTEND / 'vite.config.ts')) + ';\n'
    'export default mergeConfig(base, ' + json.dumps({
        'root': str(FRONTEND), 'cacheDir': str(work / 'vite-cache'),
        'resolve': {'alias': aliases},
        'test': {'fsModuleCachePath': str(work / 'vitest-modules')},
        'build': {'outDir': str(FRONTEND / 'dist'), 'emptyOutDir': False},
    }) + ');\n')
# Match bare packages exactly so vue/server-renderer is not treated as a path below a file.
s = build_config.read_text().replace('export default mergeConfig(base, ', 'const config = mergeConfig(base, ')
s += "config.resolve.alias = config.resolve.alias.map(a => ({...a, find: new RegExp('^' + a.find + '$')}));\nexport default config;\n"
build_config.write_text(s)
env = dict(os.environ, PATH=str(node.parent) + os.pathsep + os.environ.get('PATH', ''), XDG_DATA_HOME=str(work / 'xdg'))
print('Runtime:', version, flush=True)
print('Main source:', FRONTEND, flush=True)
print('Lockfile SHA-256:', hashlib.sha256((FRONTEND / 'package-lock.json').read_bytes()).hexdigest(), flush=True)
print('Writable build cache/config:', work, flush=True)

def run(script, *arguments):
    subprocess.run([str(node), str(modules / script), *arguments], cwd=FRONTEND, env=env, check=True)

run('vue-tsc/bin/vue-tsc.js', '-p', str(work / 'app.json'), '--noEmit')
run('vue-tsc/bin/vue-tsc.js', '-p', str(FRONTEND / 'tsconfig.node.json'), '--noEmit', '--tsBuildInfoFile', str(work / 'node.tsbuildinfo'))
run('vitest/vitest.mjs', 'run', '--config', str(build_config), '--configLoader', 'runner')
run('vite/bin/vite.js', 'build', '--config', str(build_config), '--configLoader', 'runner')
print('PASS main-source typecheck, frontend tests, and production build. No source/dependency ownership changes.', flush=True)
