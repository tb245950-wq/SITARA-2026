#!/usr/bin/env python3
"""Development-only PostgreSQL operations. Never drop databases/volumes or overwrite archives."""
import argparse
from datetime import datetime, timezone
import hashlib
import json
import os
from pathlib import Path
import re
import subprocess
import sys
import uuid

ROOT = Path(__file__).resolve().parents[2]
BACKUPS = ROOT / '.backups'
DEV = 'sitara_dev'
DISPOSABLE = re.compile(r'^sitara_p2_[a-f0-9]{12}_(migration|restore)$')
COMPOSE = ['docker', 'compose', 'exec', '-T']


def run(args, data=None):
    result = subprocess.run(args, cwd=ROOT, input=data, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    if result.returncode:
        # Commands never contain passwords. Local socket errors are diagnostic, not env dumps.
        raise RuntimeError(f'Command failed ({result.returncode}): {args!r}\n{result.stderr.decode(errors="replace")}\n{result.stdout.decode(errors="replace")}')
    return result.stdout


def pg(tool, database, *args, data=None):
    if database != DEV and not DISPOSABLE.fullmatch(database):
        raise ValueError('Refused: database outside development/disposable allowlist')
    # Positional parameters prevent shell interpolation of database names/arguments.
    script = 'sitara_tool=$1; sitara_database=$2; shift 2; exec "$sitara_tool" -U "$POSTGRES_USER" -d "$sitara_database" "$@"'
    return run(COMPOSE + ['postgres', 'sh', '-eu', '-c', script, 'sitara-pg', tool, database, *args], data)


def sql(database, query):
    return pg('psql', database, '-X', '-v', 'ON_ERROR_STOP=1', '-Atq', '-c', query).decode().strip()


def tables(database):
    return json.loads(sql(database, "SELECT coalesce(json_agg(tablename ORDER BY tablename), '[]'::json) FROM pg_tables WHERE schemaname = 'public'"))


def empty(database):
    count = sql(database, """SELECT (
      (SELECT count(*) FROM pg_class c JOIN pg_namespace n ON n.oid=c.relnamespace WHERE n.nspname NOT LIKE 'pg_%' AND n.nspname <> 'information_schema') +
      (SELECT count(*) FROM pg_proc p JOIN pg_namespace n ON n.oid=p.pronamespace WHERE n.nspname NOT LIKE 'pg_%' AND n.nspname <> 'information_schema') +
      (SELECT count(*) FROM pg_type t JOIN pg_namespace n ON n.oid=t.typnamespace WHERE n.nspname NOT LIKE 'pg_%' AND n.nspname <> 'information_schema') +
      (SELECT count(*) FROM pg_namespace WHERE nspname NOT LIKE 'pg_%' AND nspname NOT IN ('public','information_schema'))
    )""")
    if count != '0':
        raise ValueError('Refused: database has existing user objects')


def confirm_project():
    container = run(['docker', 'compose', 'ps', '-q', 'postgres']).decode().strip()
    info = json.loads(run(['docker', 'inspect', container]))[0]
    labels = info['Config']['Labels']
    if labels.get('com.docker.compose.project') != 'sitara-independent' or labels.get('com.docker.compose.service') != 'postgres':
        raise ValueError('Refused: wrong Docker project/service')
    if info['State']['Health']['Status'] != 'healthy':
        raise ValueError('PostgreSQL is not healthy')


def audit():
    details = json.loads(sql(DEV, """SELECT json_build_object(
      'database', current_database(), 'role', current_user, 'timezone', current_setting('TimeZone'),
      'encoding', current_setting('server_encoding'), 'version', current_setting('server_version'),
      'superuser', (SELECT rolsuper FROM pg_roles WHERE rolname=current_user))"""))
    details['tables'] = tables(DEV)
    app = json.loads(run(COMPOSE + ['backend', 'php', '/app/bin/database-audit.php']))
    if app['configured_database'] != DEV or app['actual']['database'] != DEV or app['driver'] != 'pgsql' or app['host'] != 'postgres':
        raise ValueError('Refused: Laravel connection differs from approved development target')
    print(json.dumps({'postgres': details, 'laravel': app}, indent=2))
    return details


def disposable(kind):
    name = 'sitara_p2_' + uuid.uuid4().hex[:12] + '_' + kind
    # createdb refuses existing names; never reuse/clean a pre-existing database.
    run(COMPOSE + ['postgres', 'sh', '-eu', '-c', 'exec createdb -U "$POSTGRES_USER" --template=template0 --encoding=UTF8 "$1"', 'sitara-createdb', name])
    empty(name)
    sql(name, f"COMMENT ON DATABASE {name} IS 'SITARA Phase 2 disposable synthetic-only'")
    print('CREATED disposable:', name, flush=True)
    return name


def artisan(database, *args, test=False):
    if not DISPOSABLE.fullmatch(database):
        raise ValueError('Migration/rollback rehearsal requires disposable database')
    env = ['-e', 'DB_DATABASE=' + database]
    if test:
        env += ['-e', 'DATABASE_INTEGRITY=1', '-e', 'SITARA_DISPOSABLE_DATABASE=' + database]
    return run(COMPOSE + env + ['backend', 'php', 'artisan', *args]).decode()


def backup(database):
    BACKUPS.mkdir(mode=0o700, exist_ok=True)
    path = BACKUPS / (database + '-' + datetime.now(timezone.utc).strftime('%Y%m%dT%H%M%SZ') + '-' + uuid.uuid4().hex[:8] + '.dump')
    archive = pg('pg_dump', database, '--format=custom', '--no-owner', '--no-privileges')
    with os.fdopen(os.open(path, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600), 'wb') as output:
        output.write(archive)
    digest = hashlib.sha256(archive).hexdigest()
    with os.fdopen(os.open(str(path) + '.sha256', os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600), 'w') as output:
        output.write(digest + '\n')
    pg('pg_restore', database, '--list', data=archive)  # --list ignores DB; actual restore validates archive.
    print('BACKUP:', str(path.relative_to(ROOT)), 'sha256=' + digest, 'mode=0600', flush=True)
    return path


def restore(path):
    path = path.resolve()
    if not path.is_relative_to(BACKUPS.resolve()) or path.suffix != '.dump':
        raise ValueError('Only trusted archives created under .backups are accepted')
    archive = path.read_bytes()
    if hashlib.sha256(archive).hexdigest() != Path(str(path) + '.sha256').read_text().strip():
        raise ValueError('Archive checksum mismatch')
    target = disposable('restore')
    pg('pg_restore', target, '--single-transaction', '--exit-on-error', '--no-owner', '--no-privileges', data=archive)
    print('RESTORED into new disposable:', target, flush=True)
    return target


def snapshot(database):
    # Compare content, sequence state and schema catalog without dumping payload into evidence.
    return {
        'rows': json.loads(sql(database, "SELECT json_build_object('failed_jobs', (SELECT coalesce(json_agg(t ORDER BY id),'[]'::json) FROM failed_jobs t), 'migrations', (SELECT coalesce(json_agg(t ORDER BY id),'[]'::json) FROM migrations t))")),
        'columns': sql(database, "SELECT json_agg(t ORDER BY table_name, ordinal_position) FROM (SELECT table_name, column_name, data_type, is_nullable, column_default, character_maximum_length, datetime_precision, ordinal_position FROM information_schema.columns WHERE table_schema='public') t"),
        'indexes': sql(database, "SELECT json_agg(t ORDER BY indexname) FROM (SELECT indexname, indexdef FROM pg_indexes WHERE schemaname='public') t"),
        'constraints': sql(database, "SELECT json_agg(t ORDER BY conname) FROM (SELECT conname, pg_get_constraintdef(c.oid) AS definition FROM pg_constraint c JOIN pg_namespace n ON n.oid=c.connamespace WHERE n.nspname='public') t"),
        'sequences': [sql(database, 'SELECT row_to_json(t) FROM (SELECT last_value, is_called FROM ' + sequence + ') t') for sequence in ['failed_jobs_id_seq', 'migrations_id_seq']],
    }


def rehearse():
    source = disposable('migration')
    patharg = '--path=database/migrations/framework'
    print(artisan(source, 'migrate', patharg, '--force', '--no-interaction'))
    if tables(source) != ['failed_jobs', 'migrations']:
        raise AssertionError('Unexpected tables after framework migration')
    before = snapshot(source)
    print(artisan(source, 'migrate', patharg, '--force', '--no-interaction'))
    if snapshot(source) != before:
        raise AssertionError('Second migrate changed database')
    print('PASS migration idempotency', flush=True)
    print(artisan(source, 'test', '--group=database', test=True))
    print(artisan(source, 'migrate:rollback', patharg, '--step=1', '--force', '--no-interaction'))
    if tables(source) != ['migrations'] or sql(source, 'SELECT count(*) FROM migrations') != '0':
        raise AssertionError('Rollback did not remove only the reviewed framework migration')
    print('PASS disposable rollback: failed_jobs removed, migration repository retained empty', flush=True)
    print(artisan(source, 'migrate', patharg, '--force', '--no-interaction'))
    sql(source, """INSERT INTO failed_jobs(uuid, connection, queue, payload, exception)
      VALUES ('00000000-0000-4000-8000-000000000002', 'redis', 'synthetic-phase-2', '{"synthetic":true,"case":"restore"}', 'SITARA synthetic infrastructure rehearsal')""")
    expected = snapshot(source)
    archive = backup(source)
    target = restore(archive)
    actual = snapshot(target)
    if actual != expected:
        raise AssertionError('Restored rows/schema/indexes/constraints/sequences differ')
    max_id = max(row['id'] for row in actual['rows']['failed_jobs'])
    inserted = int(sql(target, "INSERT INTO failed_jobs(uuid,connection,queue,payload,exception) VALUES ('00000000-0000-4000-8000-000000000003','redis','synthetic-phase-2','{}','Synthetic sequence check') RETURNING id"))
    if inserted <= max_id:
        raise AssertionError('Restored sequence did not advance safely')
    digest = hashlib.sha256(json.dumps(expected, sort_keys=True).encode()).hexdigest()
    print('PASS synthetic backup/restore: exact rows, columns, indexes, constraints, sequences; sequence insert valid', flush=True)
    print('Snapshot SHA256:', digest)
    print('Disposable databases retained (no automatic drop):', source, target)


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('operation', choices=['audit', 'migrate-dev', 'backup-dev', 'restore-disposable', 'rehearse'])
    parser.add_argument('--archive', type=Path)
    args = parser.parse_args()
    confirm_project()
    if args.operation == 'audit':
        audit()
    elif args.operation == 'migrate-dev':
        audit()
        empty(DEV)
        print(run(COMPOSE + ['backend', 'php', 'artisan', 'foundation:migrate']).decode())
    elif args.operation == 'backup-dev':
        audit()
        backup(DEV)
    elif args.operation == 'restore-disposable':
        if not args.archive:
            parser.error('--archive is required')
        restored = restore(args.archive)
        print('Restored public tables:', tables(restored))
    else:
        rehearse()


if __name__ == '__main__':
    try:
        main()
    except Exception as error:
        print('FAIL:', str(error), file=sys.stderr)
        sys.exit(1)
