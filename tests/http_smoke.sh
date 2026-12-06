#!/usr/bin/env bash
set -euo pipefail

if [[ "${APP_ENV:-}" != "test" || "${DB_NAME:-}" != "placefolio_test" ]]; then
  echo "Refusing HTTP smoke test: set APP_ENV=test and DB_NAME=placefolio_test." >&2
  exit 2
fi
command -v curl >/dev/null || { echo "curl is required." >&2; exit 2; }
export APP_SESSION_SECURE=false

root="$(cd "$(dirname "$0")/.." && pwd)"
php -r 'require $argv[1]."/app/Core/Database.php"; $u=\Placefolio\Core\Database::env("DATABASE_URL"); $dbn=$u!==null ? rawurldecode(ltrim((string)(parse_url($u, PHP_URL_PATH) ?: ""), "/")) : \Placefolio\Core\Database::env("DB_NAME"); if (\Placefolio\Core\Database::env("APP_ENV")!=="test" || $dbn!=="placefolio_test") { fwrite(STDERR,"Refusing HTTP smoke test: effective DB target is not placefolio_test.\\n"); exit(2); } $db=\Placefolio\Core\Database::connection(); if ((string)$db->query("SELECT DATABASE()")->fetchColumn()!=="placefolio_test") { fwrite(STDERR,"Refusing HTTP smoke test: connected DB is not placefolio_test.\\n"); exit(2); }' "$root"
usage_baseline="$(php -r 'require $argv[1]."/app/Core/Database.php"; $db=\Placefolio\Core\Database::connection(); if ((string)$db->query("SELECT DATABASE()")->fetchColumn()!=="placefolio_test") exit(2); echo (int)$db->query("SELECT COALESCE(MAX(id),0) FROM api_usage")->fetchColumn();' "$root")"
tmp="$(mktemp -d)"
port="$(python3 - <<'PY'
import socket
s = socket.socket()
s.bind(('127.0.0.1', 0))
print(s.getsockname()[1])
s.close()
PY
)"
base="http://127.0.0.1:${port}"
server_pid=""
project_id=""
cleanup() {
  if [[ -n "$server_pid" ]]; then kill "$server_pid" 2>/dev/null || true; wait "$server_pid" 2>/dev/null || true; fi
  if [[ -n "$project_id" ]]; then
    php -r 'require $argv[1]."/app/Core/Database.php"; $db=\Placefolio\Core\Database::connection(); $q=$db->prepare("DELETE a FROM api_usage a JOIN anonymous_sessions s ON s.id=a.session_id JOIN temporary_workspaces w ON w.anonymous_session_id=s.id JOIN projects p ON p.workspace_id=w.id WHERE p.id=UNHEX(?)"); $q->execute([$argv[2]]); $q=$db->prepare("UPDATE anonymous_sessions s JOIN temporary_workspaces w ON w.anonymous_session_id=s.id JOIN projects p ON p.workspace_id=w.id SET s.expires_at=DATE_SUB(NOW(),INTERVAL 1 DAY), w.expires_at=DATE_SUB(NOW(),INTERVAL 1 DAY), p.expires_at=DATE_SUB(NOW(),INTERVAL 1 DAY) WHERE p.id=UNHEX(?)"); $q->execute([$argv[2]]); require $argv[1]."/bin/cleanup.php";' "$root" "$project_id" >/dev/null 2>&1 || true
  fi
  php -r 'require $argv[1]."/app/Core/Database.php"; $db=\Placefolio\Core\Database::connection(); if ((string)$db->query("SELECT DATABASE()")->fetchColumn()!=="placefolio_test") exit(2); $q=$db->prepare("DELETE FROM api_usage WHERE id > ?"); $q->execute([(int)$argv[2]]);' "$root" "$usage_baseline" >/dev/null 2>&1 || true
  rm -rf "$tmp"
}
trap cleanup EXIT

php -S "127.0.0.1:${port}" -t "$root/public" "$root/public/index.php" >"$tmp/server.log" 2>&1 &
server_pid=$!
for _ in $(seq 1 50); do
  if curl --silent --fail "$base/_health" >/dev/null; then break; fi
  sleep 0.1
done
curl --silent --fail "$base/_health" >/dev/null || { cat "$tmp/server.log" >&2; echo "HTTP server failed readiness." >&2; exit 1; }

status="$(curl --silent --show-error --cookie-jar "$tmp/cookies" --cookie "$tmp/cookies" -o "$tmp/home.html" -w '%{http_code}' "$base/")"
[[ "$status" == "200" ]] || { echo "Landing returned HTTP $status." >&2; exit 1; }
grep -q 'assets/brand.svg' "$tmp/home.html" || { echo "Original brand mark was not included." >&2; exit 1; }
grep -q 'assets/favicon.svg' "$tmp/home.html" || { echo "Favicon was not included." >&2; exit 1; }
! grep -q '37°33' "$tmp/home.html" || { echo "Landing still contains an unrelated hard-coded location." >&2; exit 1; }
token="$(grep -oE 'name="_csrf" value="[^"]+"' "$tmp/home.html" | head -1 | sed -E 's/.*value="([^"]+)"/\1/')"
[[ -n "$token" ]] || { echo "Landing did not include a CSRF token." >&2; exit 1; }

status="$(curl --silent --show-error --cookie "$tmp/cookies" -o "$tmp/no-csrf.html" -w '%{http_code}' -X POST "$base/resolve" --data-urlencode 'maps_url=https://www.google.com/maps/place/HTTP+Smoke/@37.5665,126.9780,15z?query_place_id=ChIJ12345')"
[[ "$status" == "419" ]] || { echo "Resolve without CSRF returned HTTP $status, expected 419." >&2; exit 1; }

status="$(curl --silent --show-error --cookie "$tmp/cookies" --cookie-jar "$tmp/cookies" -o "$tmp/gallery.html" -w '%{http_code}' -X POST "$base/resolve" --data-urlencode "_csrf=$token" --data-urlencode 'maps_url=https://www.google.com/maps/place/HTTP+Smoke/@37.5665,126.9780,15z?query_place_id=ChIJ12345')"
[[ "$status" == "200" ]] || { echo "Resolve returned HTTP $status." >&2; exit 1; }
project_id="$(grep -oE 'data-project-id="[a-f0-9]{32}"' "$tmp/gallery.html" | head -1 | sed -E 's/.*data-project-id="([a-f0-9]{32})"/\1/')"
[[ -n "$project_id" ]] || { echo "Resolve did not create a persisted project." >&2; exit 1; }
grep -q 'Belum ada sumber yang berizin dan terhubung' "$tmp/gallery.html" || { echo "Empty provider registry state was not clear." >&2; exit 1; }
grep -q 'Belum ada foto untuk ditampilkan' "$tmp/gallery.html" || { echo "Honest initial empty state was not rendered." >&2; exit 1; }
! grep -Eq 'type="file"|/photos/(upload|view|delete)' "$tmp/gallery.html" || { echo "A legacy media control or path remains in the rendered gallery." >&2; exit 1; }

status="$(curl --silent --show-error --cookie "$tmp/cookies" -o /dev/null -w '%{http_code}' -X POST "$base/maps-photos" --data-urlencode "project_id=$project_id")"
[[ "$status" == "404" ]] || { echo "Removed Google photo endpoint returned HTTP $status, expected 404." >&2; exit 1; }

for legacy_path in '/photos/upload' '/photos/view?id=0123456789abcdef0123456789abcdef' '/photos/delete' '/photos/delete-selected'; do
  status="$(curl --silent --show-error --cookie "$tmp/cookies" -o /dev/null -w '%{http_code}' -X POST "$base$legacy_path")"
  [[ "$status" == "404" ]] || { echo "Removed route $legacy_path returned HTTP $status, expected 404." >&2; exit 1; }
done

status="$(curl --silent --show-error --cookie-jar "$tmp/other-cookies" -o /dev/null -w '%{http_code}' "$base/gallery?id=$project_id")"
[[ "$status" == "404" ]] || { echo "A different anonymous session read the gallery (HTTP $status)." >&2; exit 1; }

php -r 'require $argv[1]."/app/Core/Database.php"; $db=\Placefolio\Core\Database::connection(); $q=$db->prepare("DELETE a FROM api_usage a JOIN anonymous_sessions s ON s.id=a.session_id JOIN temporary_workspaces w ON w.anonymous_session_id=s.id JOIN projects p ON p.workspace_id=w.id WHERE p.id=UNHEX(?)"); $q->execute([$argv[2]]); $q=$db->prepare("UPDATE anonymous_sessions s JOIN temporary_workspaces w ON w.anonymous_session_id=s.id JOIN projects p ON p.workspace_id=w.id SET s.expires_at=DATE_SUB(NOW(),INTERVAL 1 DAY), w.expires_at=DATE_SUB(NOW(),INTERVAL 1 DAY), p.expires_at=DATE_SUB(NOW(),INTERVAL 1 DAY) WHERE p.id=UNHEX(?)"); $q->execute([$argv[2]]);' "$root" "$project_id"
cleanup_output="$(php "$root/bin/cleanup.php")"
grep -q '1 expired projects' <<< "$cleanup_output" || { echo "Cleanup did not expire the smoke-test project: $cleanup_output" >&2; exit 1; }
project_id=""

printf 'PASS: HTTP smoke assertions (CSRF, local Maps resolve, honest empty gallery, removed Google photo endpoint/media routes, session isolation, cleanup).\n'
