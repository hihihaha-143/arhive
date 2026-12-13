#!/usr/bin/env bash
# Запуск для разработки: Laravel на :8000, Vite на :5173.
#
# Важно: Vite слушает 127.0.0.1, а не 0.0.0.0. Иначе Laravel получает в
# public/hot адрес http://0.0.0.0:5173, который браузер не открывает —
# получается белая страница с ERR_ADDRESS_INVALID.
# Laravel при этом слушает 0.0.0.0, чтобы приложение было доступно в локальной сети.
cd "$(dirname "$0")" || exit 1

fuser -k 8000/tcp 2>/dev/null || true
fuser -k 5173/tcp 2>/dev/null || true

trap 'kill 0' INT TERM
trap 'rm -f back/public/hot' EXIT

( cd back && php artisan serve --host=0.0.0.0 --port=8000 ) &
( cd back && npm run dev -- --host 127.0.0.1 --port 5173 --strictPort ) &

wait
