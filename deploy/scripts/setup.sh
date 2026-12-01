#!/usr/bin/env bash
# Setup pertama Berdampak Utama dengan SATU perintah di server yang sudah ada Docker
# (PHP, Composer, Node.js, Apache, MySQL semuanya di dalam container; tidak dipasang di host).
#   bash deploy/scripts/setup.sh [<tag>]
#
#   <tag>    default: BERDAMPAK_IMAGE_TAG di compose.env. Kode harus sudah di tag itu (git checkout <tag>).
#
# Pertama kali : build image -> migrasi -> isi katalog tech stack -> stack naik -> smoke.
# Sudah pernah : hanya memastikan stack berjalan + smoke (data TIDAK diubah).
# Update versi : bash deploy/scripts/deploy.sh <tag> --migrate
set -euo pipefail

# shellcheck source=lib.sh
source "$(dirname "${BASH_SOURCE[0]}")/lib.sh"

TAG_ARG=""
while [ "$#" -gt 0 ]; do
  case "$1" in
    -h|--help) sed -n '2,10p' "$0" | sed 's/^# \{0,1\}//'; exit 0 ;;
    -*) echo "Opsi tidak dikenal: $1" >&2; exit 2 ;;
    *) TAG_ARG="$1" ;;
  esac
  shift
done

require_docker
load_config
acquire_lock

CURRENT="$(state_get current_tag || true)"
if [ -n "$CURRENT" ]; then
  info "sudah terpasang (tag $CURRENT). Memastikan stack berjalan; data tidak diubah."
  use_tag "$CURRENT"
  dc up -d
  wait_healthy berdampak_app || die "berdampak_app tidak sehat (bash deploy/scripts/lib.sh logs berdampak_app)."
  bash "$BD_SCRIPTS_DIR/smoke.sh"
  exit 0
fi

TAG="${TAG_ARG:-$(env_get BERDAMPAK_IMAGE_TAG "$BD_COMPOSE_ENV")}"
valid_tag "$TAG" || die "tag tidak valid: '$TAG' (format vX.Y.Z)."
require_checkout_at "$TAG"
use_tag "$TAG"
log_line "setup $TAG dimulai"

info "membangun image berdampak-app:$TAG (beberapa menit pertama kali)..."
dc build berdampak_app

info "menyalakan database..."
dc up -d berdampak_db
wait_healthy berdampak_db 180 || die "berdampak_db tidak sehat (bash deploy/scripts/lib.sh logs berdampak_db)."

info "menjalankan migrasi (deploy pertama, tanpa konfirmasi)..."
dc run --rm --no-deps -T berdampak_app php artisan migrate --force

count="$(dc run --rm --no-deps -T berdampak_app php artisan tinker --execute='echo App\Models\TechStack::count();' | tail -n 1 | tr -dc '0-9')"
if [ "${count:-0}" = "0" ]; then
  info "katalog tech stack kosong; mengisi data awal..."
  dc run --rm --no-deps -T berdampak_app php artisan db:seed --force
else
  info "katalog tech stack sudah berisi $count data; seed dilewati."
fi

info "menyalakan aplikasi..."
dc up -d berdampak_app
wait_healthy berdampak_app || die "berdampak_app tidak sehat (bash deploy/scripts/lib.sh logs berdampak_app)."

bash "$BD_SCRIPTS_DIR/smoke.sh"
state_set current_tag "$TAG"
log_line "setup $TAG selesai"
info "setup $TAG selesai. Langkah berikutnya: buat akun admin (docs/DEPLOYMENT.md bagian B3)."
