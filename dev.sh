#!/usr/bin/env bash
# Запуск для разработки: Laravel на :8000, Vite на :5173.
# Для работы с других машин локальной сети Laravel слушает 0.0.0.0.
cd "$(dirname "$0")" || exit 1

fuser -k 8000/tcp 2>/dev/null || true
fuser -k 5173/tcp 2>/dev/null || true

trap 'kill 0' INT TERM

( cd back && php artisan serve --host=0.0.0.0 --port=8000 ) &
( cd back && npm run dev -- --host 0.0.0.0 --port 5173 --strictPort ) &

wait
