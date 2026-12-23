#!/usr/bin/env bash
# Menjalankan SIKP lengkap (backend + queue + scheduler + frontend PWA) dan
# membukanya ke publik lewat satu tunnel ngrok. Satu origin HTTPS dipakai agar
# PWA bisa dipasang di ponsel dan /api diteruskan ke Laravel tanpa urusan CORS.
# Pakai: ./run-ngrok.sh   (Ctrl+C menghentikan semuanya)
set -euo pipefail

ROOT="$(cd "$(dirname "$0")" && pwd)"
LOG="$ROOT/.run-logs"
mkdir -p "$LOG"

# Node via nvm (npm/npx tidak ada di PATH bawaan zsh non-interaktif).
export NVM_DIR="$HOME/.nvm"
[ -s "$NVM_DIR/nvm.sh" ] && . "$NVM_DIR/nvm.sh"

PIDS=()
cleanup() {
  echo; echo "Menghentikan semua proses..."
  for p in "${PIDS[@]}"; do kill "$p" 2>/dev/null || true; done
  wait 2>/dev/null || true
}
trap cleanup EXIT INT TERM

for port in 8000 4173; do
  if lsof -iTCP:$port -sTCP:LISTEN -n -P >/dev/null 2>&1; then
    echo "Port $port sudah dipakai. Hentikan proses lama dulu (lsof -iTCP:$port)." >&2
    exit 1
  fi
done

echo "1/5 Build frontend..."
(cd "$ROOT/frontend" && npm run build >"$LOG/build.log" 2>&1) || { echo "Build gagal, lihat $LOG/build.log" >&2; exit 1; }

echo "2/5 Laravel API (127.0.0.1:8000)..."
# php/uploads.ini menaikkan batas unggah PHP (bawaan 2 MB); --no-reload agar pengaturannya diteruskan.
(cd "$ROOT/backend" && PHP_INI_SCAN_DIR=":$ROOT/backend/php" exec php artisan serve --no-reload --host 127.0.0.1 --port 8000) >"$LOG/backend.log" 2>&1 & PIDS+=($!)

echo "3/5 Queue worker & scheduler (pengingat WA, backup)..."
(cd "$ROOT/backend" && exec php artisan queue:work) >"$LOG/queue.log" 2>&1 & PIDS+=($!)
(cd "$ROOT/backend" && exec php artisan schedule:work) >"$LOG/schedule.log" 2>&1 & PIDS+=($!)

echo "4/5 Frontend PWA + proxy /api (127.0.0.1:4173)..."
(cd "$ROOT/frontend" && exec npx vite preview --host 127.0.0.1 --port 4173 --strictPort) >"$LOG/frontend.log" 2>&1 & PIDS+=($!)

echo "5/5 Tunnel ngrok..."
ngrok http 4173 --log=stdout >"$LOG/ngrok.log" 2>&1 & PIDS+=($!)

URL=""
for _ in $(seq 1 20); do
  sleep 1
  URL=$(curl -s http://127.0.0.1:4040/api/tunnels 2>/dev/null | grep -o '"public_url":"https[^"]*' | head -1 | cut -d'"' -f4 || true)
  [ -n "$URL" ] && break
done

echo
if [ -n "$URL" ]; then
  echo "SIKP online di: $URL"
else
  echo "URL ngrok belum terbaca. Cek $LOG/ngrok.log atau http://127.0.0.1:4040" >&2
fi
echo "Log ada di $LOG. Tekan Ctrl+C untuk menghentikan semuanya."
wait
