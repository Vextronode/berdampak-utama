#!/usr/bin/env bash
# shellcheck shell=bash
# Pustaka bersama skrip operasi Berdampak Utama (di-source oleh setup.sh, deploy.sh, smoke.sh).
#
# Bila dijalankan langsung, berfungsi sebagai pembungkus docker compose dengan tag aktif:
#   bash deploy/scripts/lib.sh ps
#   bash deploy/scripts/lib.sh logs --tail 100 berdampak_app
#   bash deploy/scripts/lib.sh exec berdampak_app php artisan about

BD_SCRIPTS_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
BD_DEPLOY_DIR="$(cd "$BD_SCRIPTS_DIR/.." && pwd)"
BD_REPO_DIR="$(cd "$BD_DEPLOY_DIR/.." && pwd)"
BD_COMPOSE_FILE="$BD_DEPLOY_DIR/docker-compose.yml"
BD_COMPOSE_ENV="$BD_DEPLOY_DIR/compose.env"
BD_APP_ENV="$BD_DEPLOY_DIR/berdampak.env"
BD_STATE_DIR="$BD_DEPLOY_DIR/.state"
BD_TAG_RE='^v[0-9]+\.[0-9]+\.[0-9]+(-[A-Za-z0-9.]+)?$'
BD_LOCK_HELD=0

# ---------- Pesan ----------
info() { printf '[berdampak] %s\n' "$*"; }
warn() { printf '[berdampak] PERINGATAN: %s\n' "$*" >&2; }
die() {
  printf '[berdampak] GAGAL: %s\n' "$*" >&2
  log_line "GAGAL: $*"
  exit 1
}

log_line() {
  if [ -d "$BD_STATE_DIR" ]; then
    printf '%s %s\n' "$(date '+%Y-%m-%dT%H:%M:%S%z')" "$*" >> "$BD_STATE_DIR/deploy.log" 2>/dev/null || true
  fi
}

# ---------- Utilitas ----------
require_docker() {
  command -v docker >/dev/null 2>&1 || die "perintah docker tidak ditemukan."
  docker info >/dev/null 2>&1 || die "daemon Docker tidak terjangkau (Docker belum jalan?)."
  docker compose version >/dev/null 2>&1 || die "docker compose v2 tidak tersedia."
}

# File rahasia wajib ada dan berizin 600 (dicoba diperbaiki otomatis).
require_private_file() {
  local f="$1"
  [ -f "$f" ] || die "$f belum ada. Salin dari $(basename "$f").example lalu isi nilainya."
  if [ "$(stat -c '%a' "$f")" != "600" ]; then
    chmod 600 "$f" 2>/dev/null || true
    [ "$(stat -c '%a' "$f")" = "600" ] || die "izin $f harus 600 (chmod 600 $f)."
    info "izin $f diperbaiki menjadi 600."
  fi
}

# Gagal bila masih ada placeholder <...> pada baris yang bukan komentar.
check_placeholders() {
  local f="$1" hits
  hits="$(grep -nE '^[^#]*<[^>]+>' "$f" || true)"
  [ -z "$hits" ] || die "placeholder <...> belum diganti di $f:
$hits"
}

# Membaca nilai KEY dari file env tanpa mengeksekusinya (baris terakhir menang).
env_get() {
  local key="$1" f="$2"
  grep -E "^${key}=" "$f" 2>/dev/null | tail -n 1 | cut -d= -f2- | sed -e 's/^"//' -e 's/"$//'
}

valid_tag() { [[ "$1" =~ $BD_TAG_RE ]]; }

# confirm "pesan": lanjut hanya bila pengguna mengetik "ya" (dilewati dengan --yes).
confirm() {
  [ "${BD_ASSUME_YES:-0}" = "1" ] && return 0
  local answer
  read -r -p "[berdampak] $1 Ketik ya untuk lanjut: " answer
  [ "$answer" = "ya" ]
}

# Kode di server harus tepat berada di tag yang di-deploy, tanpa perubahan lokal.
require_checkout_at() {
  local tag="$1" head_tag
  head_tag="$(git -C "$BD_REPO_DIR" describe --tags --exact-match HEAD 2>/dev/null || true)"
  [ "$head_tag" = "$tag" ] || die "kode belum di tag $tag (HEAD: ${head_tag:-bukan tag}). Jalankan: git fetch --tags && git checkout $tag"
  [ -z "$(git -C "$BD_REPO_DIR" status --porcelain)" ] || die "ada perubahan lokal di repo; deploy hanya dari tag yang bersih (git status)."
}

# ---------- Konfigurasi & state ----------
load_config() {
  require_private_file "$BD_COMPOSE_ENV"
  require_private_file "$BD_APP_ENV"
  check_placeholders "$BD_COMPOSE_ENV"
  check_placeholders "$BD_APP_ENV"
  BD_PROJECT="$(env_get BERDAMPAK_PROJECT "$BD_COMPOSE_ENV")"
  BD_PROJECT="${BD_PROJECT:-berdampak}"
  BD_HTTP_PORT="$(env_get BERDAMPAK_HTTP_PORT "$BD_COMPOSE_ENV")"
  BD_HTTP_PORT="${BD_HTTP_PORT:-8300}"
  mkdir -p "$BD_STATE_DIR"
}

state_get() {
  local f="$BD_STATE_DIR/$1"
  [ -s "$f" ] && cat "$f"
}

state_set() { printf '%s\n' "$2" > "$BD_STATE_DIR/$1"; }

use_tag() { export BERDAMPAK_IMAGE_TAG="$1"; }

# Tag aktif: dari state, atau dari compose.env bila belum pernah deploy.
active_tag() {
  state_get current_tag || env_get BERDAMPAK_IMAGE_TAG "$BD_COMPOSE_ENV"
}

dc() {
  docker compose -p "$BD_PROJECT" -f "$BD_COMPOSE_FILE" --env-file "$BD_COMPOSE_ENV" "$@"
}

image_exists() { docker image inspect "berdampak-app:$1" >/dev/null 2>&1; }

# ---------- Lock (satu operasi deploy dalam satu waktu) ----------
acquire_lock() {
  mkdir "$BD_STATE_DIR/lock" 2>/dev/null \
    || die "operasi lain sedang berjalan (.state/lock ada). Bila skrip sebelumnya terhenti paksa: rmdir $BD_STATE_DIR/lock"
  BD_LOCK_HELD=1
  trap release_lock EXIT
}

release_lock() {
  if [ "$BD_LOCK_HELD" = "1" ]; then
    rmdir "$BD_STATE_DIR/lock" 2>/dev/null || true
    BD_LOCK_HELD=0
  fi
}

# ---------- Container ----------
# wait_healthy <service> [detik]: tunggu status healthy (healthcheck Dockerfile / compose).
wait_healthy() {
  local svc="$1" timeout="${2:-120}" waited=0 cid status
  cid="$(dc ps -q "$svc")"
  [ -n "$cid" ] || { warn "container $svc tidak ditemukan."; return 1; }
  while [ "$waited" -lt "$timeout" ]; do
    status="$(docker inspect -f '{{if .State.Health}}{{.State.Health.Status}}{{else}}{{.State.Status}}{{end}}' "$cid" 2>/dev/null || echo missing)"
    case "$status" in
      healthy) return 0 ;;
      unhealthy|exited|dead|missing) warn "$svc berstatus $status."; return 1 ;;
    esac
    sleep 3
    waited=$((waited + 3))
  done
  warn "$svc belum healthy setelah ${timeout} detik."
  return 1
}

# ---------- Dijalankan langsung: pembungkus docker compose ----------
if [ "${BASH_SOURCE[0]}" = "$0" ]; then
  set -euo pipefail
  [ "$#" -gt 0 ] || { sed -n '5,8p' "$0" | sed 's/^# \{0,1\}//'; exit 2; }
  require_docker
  load_config
  tag="$(active_tag)"
  valid_tag "$tag" || die "tag aktif tidak valid: '$tag'."
  use_tag "$tag"
  dc "$@"
fi
