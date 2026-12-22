#!/usr/bin/env bash
# Deploy Kenapa Dipikir? Studio (Laravel 12) di server Linux.
# Pakai:  ./deploy.sh            deploy biasa
#         ./deploy.sh --no-pull  lewati git pull (kode sudah disalin manual)
#         ./deploy.sh --no-build lewati npm (aset sudah dibuild)
# Jalankan dari folder proyek, sebagai user yang memiliki file proyek (bukan root).
set -Eeuo pipefail

cd "$(dirname "$0")"

PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
BRANCH="${BRANCH:-main}"
PHP_FPM_SERVICE="${PHP_FPM_SERVICE:-}"   # contoh: php8.2-fpm  (kosong = tidak reload)
DO_PULL=1; DO_BUILD=1
for arg in "$@"; do
  case "$arg" in
    --no-pull) DO_PULL=0 ;;
    --no-build) DO_BUILD=0 ;;
    *) echo "Argumen tidak dikenal: $arg" >&2; exit 2 ;;
  esac
done

say()  { printf '\n\033[1;36m==> %s\033[0m\n' "$*"; }
fail() { printf '\n\033[1;31mGAGAL: %s\033[0m\n' "$*" >&2; exit 1; }

[ "$(id -u)" -ne 0 ] || fail "jangan jalankan sebagai root (file bisa jadi milik root dan web server tak bisa menulis)."
[ -f artisan ] || fail "artisan tidak ditemukan; jalankan dari folder proyek."
[ -f .env ] || fail ".env belum ada. Salin .env.production.example ke .env, isi, lalu php artisan key:generate."

env_get() { grep -E "^$1=" .env | tail -1 | cut -d= -f2- | tr -d '"' | tr -d "'" ; }
[ "$(env_get APP_ENV)" = "production" ] || fail "APP_ENV harus production."
[ "$(env_get APP_DEBUG)" = "false" ] || fail "APP_DEBUG harus false."
[ -n "$(env_get APP_KEY)" ] || fail "APP_KEY kosong. Jalankan: php artisan key:generate"
[ "$(env_get APP_TIMEZONE)" = "UTC" ] || fail "APP_TIMEZONE harus UTC (waktu ditampilkan WIB oleh aplikasi)."
case "$(env_get DB_PASSWORD)" in ""|password|secret|root) fail "DB_PASSWORD kosong atau lemah." ;; esac

"$PHP_BIN" -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' || fail "butuh PHP >= 8.2."

# Backup database sebelum migrasi (butuh mysqldump). Simpan 14 backup terakhir.
backup_db() {
  command -v mysqldump >/dev/null || { echo "mysqldump tidak ada, backup dilewati."; return 0; }
  mkdir -p storage/backups
  local f="storage/backups/db-$(date +%Y%m%d-%H%M%S).sql.gz"
  MYSQL_PWD="$(env_get DB_PASSWORD)" mysqldump -h "$(env_get DB_HOST)" -P "$(env_get DB_PORT)" \
    -u "$(env_get DB_USERNAME)" --single-transaction --no-tablespaces "$(env_get DB_DATABASE)" | gzip > "$f"
  chmod 600 "$f"
  echo "Backup: $f"
  ls -1t storage/backups/db-*.sql.gz 2>/dev/null | tail -n +15 | xargs -r rm -f
}

maintenance=0
cleanup() {
  code=$?
  if [ "$maintenance" -eq 1 ]; then
    if [ "$code" -ne 0 ]; then
      printf '\n\033[1;33mDeploy gagal; situs TETAP dalam mode maintenance. Perbaiki lalu jalankan ulang, atau "php artisan up" jika yakin aman.\033[0m\n'
    fi
  fi
}
trap cleanup EXIT

if [ "$DO_PULL" -eq 1 ] && [ -d .git ]; then
  say "Mengambil kode terbaru ($BRANCH)"
  [ -z "$(git status --porcelain --untracked-files=no)" ] || fail "ada perubahan lokal yang belum di-commit di server."
  git fetch --prune origin
  git checkout "$BRANCH"
  git pull --ff-only origin "$BRANCH"
else
  say "Melewati git pull"
fi

say "Backup database"
backup_db

say "Mode maintenance"
"$PHP_BIN" artisan down --retry=60 || true
maintenance=1

say "Composer install (tanpa paket dev)"
"$COMPOSER_BIN" install --no-dev --prefer-dist --optimize-autoloader --no-interaction

if [ "$DO_BUILD" -eq 1 ]; then
  command -v npm >/dev/null || fail "npm tidak ada. Build aset di komputer lain lalu salin public/build, atau pakai --no-build."
  say "Build aset (Vite)"
  if [ -f package-lock.json ]; then npm ci; else npm install; fi
  npm run build
else
  say "Melewati build aset"
fi
[ -f public/build/manifest.json ] || fail "public/build/manifest.json tidak ada; aset belum dibuild."

say "Migrasi database"
"$PHP_BIN" artisan migrate --force

say "Storage link & izin folder"
"$PHP_BIN" artisan storage:link 2>/dev/null || true
chmod -R ug+rwX storage bootstrap/cache

say "Cache konfigurasi, route, view"
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache
"$PHP_BIN" artisan event:cache || true

if [ -n "$PHP_FPM_SERVICE" ]; then
  say "Reload $PHP_FPM_SERVICE"
  sudo systemctl reload "$PHP_FPM_SERVICE"
fi

say "Pemeriksaan kesehatan (kdp:doctor)"
"$PHP_BIN" artisan kdp:doctor

say "Mode maintenance dimatikan"
"$PHP_BIN" artisan up
maintenance=0

printf '\n\033[1;32mSelesai. Deploy berhasil.\033[0m\n'
