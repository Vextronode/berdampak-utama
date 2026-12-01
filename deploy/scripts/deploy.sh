#!/usr/bin/env bash
# Rilis versi baru Berdampak Utama dari tag (image dibangun di server dari source).
#   git fetch --tags && git checkout <tag>
#   bash deploy/scripts/deploy.sh <tag> [--migrate] [--yes]
#
#   --migrate   jalankan migrasi pending (ditampilkan dulu, lalu minta ketik ya) sebelum stack diganti.
#               Tanpa opsi ini deploy berhenti bila ada migrasi pending.
#   --yes       tanpa konfirmasi interaktif
#
# Build gagal -> stack berjalan tidak disentuh. Smoke gagal setelah stack diganti -> rollback
# otomatis ke tag sebelumnya (image lama masih ada), smoke ulang, exit non-nol.
# Rollback tidak membatalkan migrasi yang sudah jalan. Tidak pernah menjalankan `down -v`.
set -euo pipefail

# shellcheck source=lib.sh
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"

usage() {
  sed -n '2,12p' "$0" | sed 's/^# \{0,1\}//'
  exit 2
}

TAG=""
DO_MIGRATE=0
while [ "$#" -gt 0 ]; do
  case "$1" in
    --migrate) DO_MIGRATE=1 ;;
    --yes) BD_ASSUME_YES=1 ;;
    -h|--help) usage ;;
    -*) echo "Opsi tidak dikenal: $1" >&2; usage ;;
    *) TAG="$1" ;;
  esac
  shift
done
[ -n "$TAG" ] || usage

require_docker
load_config
acquire_lock

valid_tag "$TAG" || die "tag tidak valid: '$TAG' (format vX.Y.Z)."
PREV="$(state_get current_tag || true)"
[ -n "$PREV" ] || die "belum pernah dipasang. Jalankan dulu: bash deploy/scripts/setup.sh $TAG"
require_checkout_at "$TAG"
[ "$PREV" = "$TAG" ] && info "tag sama dengan yang berjalan ($TAG): deploy ulang agar perubahan env berlaku."
log_line "deploy $TAG dimulai (sebelumnya $PREV)"

use_tag "$TAG"
info "membangun image berdampak-app:$TAG..."
dc build berdampak_app || die "build $TAG gagal; stack berjalan ($PREV) tidak disentuh."

pending="$(dc run --rm --no-deps -T berdampak_app php artisan migrate:status --pending 2>/dev/null | grep -E 'Pending' || true)"
if [ -n "$pending" ]; then
  n="$(printf '%s\n' "$pending" | wc -l | tr -d ' ')"
  info "migrasi pending ($n):"
  printf '%s\n' "$pending"
  [ "$DO_MIGRATE" = "1" ] || die "ada $n migrasi pending. Ulangi dengan --migrate."
  confirm "Jalankan $n migrasi di atas?" || die "dibatalkan; stack berjalan ($PREV) tidak disentuh."
  dc run --rm --no-deps -T berdampak_app php artisan migrate --force || die "migrasi gagal; periksa log sebelum mencoba lagi."
  log_line "deploy $TAG: $n migrasi dijalankan"
fi

info "mengganti berdampak_app ke $TAG..."
dc up -d --no-deps berdampak_app
if wait_healthy berdampak_app && bash "$BD_SCRIPTS_DIR/smoke.sh"; then
  state_set previous_tag "$PREV"
  state_set current_tag "$TAG"
  log_line "deploy $TAG selesai"
  info "deploy $TAG selesai (sebelumnya $PREV)."
  exit 0
fi

warn "deploy $TAG gagal; rollback ke $PREV..."
image_exists "$PREV" || die "image berdampak-app:$PREV tidak ada; rollback manual diperlukan."
use_tag "$PREV"
dc up -d --no-deps berdampak_app
if wait_healthy berdampak_app && bash "$BD_SCRIPTS_DIR/smoke.sh"; then
  die "deploy $TAG gagal dan sudah dikembalikan ke $PREV (bash deploy/scripts/lib.sh logs berdampak_app)."
fi
die "deploy $TAG gagal dan rollback ke $PREV juga tidak sehat. Periksa segera: bash deploy/scripts/lib.sh ps"
