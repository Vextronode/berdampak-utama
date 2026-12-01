#!/usr/bin/env bash
# Smoke test stack Berdampak Utama yang sedang berjalan.
#   bash deploy/scripts/smoke.sh [<base_url>]
#
#   <base_url>  default: http://127.0.0.1:<BERDAMPAK_HTTP_PORT> (langsung ke container).
#               Setelah proxy tim aktif, uji juga https://berdampak.widyatama.ac.id
#
# Exit non-nol bila ada pemeriksaan yang gagal (dipakai deploy.sh untuk rollback).
set -euo pipefail

# shellcheck source=lib.sh
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"

command -v curl >/dev/null 2>&1 || die "curl tidak ditemukan di host."
load_config
BASE="${1:-http://127.0.0.1:$BD_HTTP_PORT}"
BASE="${BASE%/}"
TO=15
fails=0

ok() { printf 'OK     %s\n' "$*"; }
bad() { printf 'GAGAL  %s\n' "$*"; fails=$((fails + 1)); }

code_of() { curl -sS -m "$TO" -o /dev/null -w '%{http_code}' "$@" 2>/dev/null || echo 000; }
expect() {
  local want="$1" path="$2" got
  got="$(code_of "$BASE$path")"
  if [ "$got" = "$want" ]; then ok "$path $got"; else bad "$path -> $got (harap $want)"; fi
}

info "smoke test $BASE"

expect 200 /up
expect 200 /
expect 200 /program
expect 200 /catatan
expect 404 "/proyek/smoke-tidak-ada-$$"
expect 200 /apanel/login

location="$(curl -sS -m "$TO" -o /dev/null -w '%{redirect_url}' "$BASE/apanel" 2>/dev/null || true)"
case "$location" in
  */apanel/login) ok "/apanel mengarah ke login" ;;
  *) bad "/apanel -> '$location' (harap ke /apanel/login)" ;;
esac

headers="$(curl -sS -m "$TO" -o /dev/null -D - "$BASE/" 2>/dev/null | tr -d '\r' || true)"
for h in X-Frame-Options X-Content-Type-Options Referrer-Policy Content-Security-Policy; do
  if printf '%s\n' "$headers" | grep -qi "^$h:"; then ok "header $h ada"; else bad "header $h tidak ada"; fi
done
server="$(printf '%s\n' "$headers" | grep -i '^server:' | head -n 1 || true)"
if printf '%s' "$server" | grep -q '[0-9]'; then bad "header Server membocorkan versi ($server)"; else ok "header Server tanpa versi"; fi

if [ "$fails" -gt 0 ]; then
  log_line "smoke $BASE: $fails pemeriksaan gagal"
  die "smoke test: $fails pemeriksaan gagal."
fi
log_line "smoke $BASE: semua pemeriksaan lulus"
info "smoke test lulus."
