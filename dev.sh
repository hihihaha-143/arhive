#!/usr/bin/env bash
cd "$(dirname "$0")" || exit 1

trap 'kill 0' INT TERM

( cd back && php artisan serve --host=127.0.0.1 --port=8000 ) &
( cd front && npm run dev -- --port 5173 --strictPort ) &

wait
