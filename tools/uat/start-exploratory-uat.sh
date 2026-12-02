#!/usr/bin/env bash
set -euo pipefail

repo_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
env_path="$repo_root/.local/exploratory-uat.env"
compose=(docker compose --env-file "$env_path" -f "$repo_root/compose.exploratory-uat.yaml")
python3 - "$repo_root/.local/exploratory-uat-storage" <<'PY'
import os, sys
path = sys.argv[1]
os.makedirs(path, mode=0o700, exist_ok=True)
os.chmod(path, 0o700)
PY

if [[ ! -f "$env_path" ]]; then
  mkdir -p "$(dirname "$env_path")"
  python3 - "$env_path" <<'PY'
import os, secrets, sys
path = sys.argv[1]
fd = os.open(path, os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600)
with os.fdopen(fd, 'w') as f:
    f.write('SITARA_EXPLORATORY_UAT_DB_PASSWORD=' + secrets.token_urlsafe(36) + '\n')
PY
fi

"${compose[@]}" up --build -d --wait --wait-timeout 180
for area in framework auth admin patient clinical provisional; do
  "${compose[@]}" exec -T backend php artisan migrate --path="database/migrations/$area" --force
done

seed_state="$("${compose[@]}" exec -T postgres psql -U sitara_uat -d sitara_full_uat_provisional -tAc "SELECT CASE count(*) WHEN 0 THEN 'empty' WHEN 3 THEN 'seeded' ELSE 'partial' END FROM users WHERE email IN ('admin@sitara.test','terapis@sitara.test','psikolog@sitara.test')" | tr -d '[:space:]')"
credential_path="$repo_root/.local/exploratory-uat-storage/private/provisional-uat-credentials.json"
case "$seed_state" in
  empty)
    if [[ -f "$credential_path" ]]; then
      archive_path="$credential_path.stale-$(date -u +%Y%m%dT%H%M%SZ)"
      mv -- "$credential_path" "$archive_path"
      printf 'Archived credentials for the previous disposable database at %s\n' "${archive_path#"$repo_root/"}"
    fi
    "${compose[@]}" exec -T backend php artisan sitara:seed-provisional-uat --confirm-synthetic-only
    ;;
  seeded)
    if [[ ! -s "$credential_path" ]]; then
      printf 'Synthetic accounts exist, but the private credential file is missing. Refusing to replace credentials.\n' >&2
      exit 1
    fi
    printf 'Existing synthetic UAT accounts and private credentials retained.\n'
    ;;
  *)
    printf 'Partial synthetic UAT seed detected. Refusing to create or modify accounts.\n' >&2
    exit 1
    ;;
esac

printf 'Isolated synthetic UAT is available at http://127.0.0.1:18088\n'
printf 'Private test credentials are stored at .local/exploratory-uat-storage/private/provisional-uat-credentials.json\n'
printf 'To stop and discard the disposable database: docker compose --env-file %q -f %q down\n' "$env_path" "$repo_root/compose.exploratory-uat.yaml"
