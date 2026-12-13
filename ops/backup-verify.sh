#!/usr/bin/env bash
# Тест восстановления из резервной копии (A8).
# Запускать от root: wsl -d Ubuntu -u root -- bash ~/projects/arhive/ops/backup-verify.sh
set -euo pipefail

APP_DIR=/home/bhhhh/projects/arhive/back
BACKUP_DIR="$APP_DIR/storage/app/backups"
VERIFY_DB=arhive_verify
TMP=""

cleanup() {
  [ -n "$TMP" ] && rm -rf "$TMP"
  mysql -e "DROP DATABASE IF EXISTS \`$VERIFY_DB\`" >/dev/null 2>&1 || true
}
trap cleanup EXIT

# копии лежат в подпапке с именем приложения — ищем рекурсивно
LATEST=$(find "$BACKUP_DIR" -name '*.zip' -printf '%T@ %p\n' 2>/dev/null | sort -n | tail -1 | cut -d' ' -f2- || true)

if [ -z "$LATEST" ]; then
  echo "ОШИБКА: резервных копий не найдено в $BACKUP_DIR"
  exit 1
fi

echo "Резервная копия: $(basename "$LATEST") ($(du -h "$LATEST" | cut -f1))"

TMP=$(mktemp -d)
unzip -q "$LATEST" -d "$TMP"

DUMP=$(find "$TMP" -name '*.sql' | head -1)
if [ -z "$DUMP" ]; then
  echo "ОШИБКА: в архиве нет SQL-дампа"
  exit 1
fi
echo "Дамп: $(basename "$DUMP") ($(du -h "$DUMP" | cut -f1))"

echo "--- восстанавливаю в отдельную базу $VERIFY_DB ---"
mysql -e "DROP DATABASE IF EXISTS \`$VERIFY_DB\`"
mysql -e "CREATE DATABASE \`$VERIFY_DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql "$VERIFY_DB" < "$DUMP"

echo "--- сверка количества строк ---"
FAIL=0
for table in users cases boxes archive_requests case_loans destruction_acts activity_log settings; do
  SRC=$(mysql -N -B arhive -e "SELECT COUNT(*) FROM \`$table\`" 2>/dev/null || echo "n/a")
  DST=$(mysql -N -B "$VERIFY_DB" -e "SELECT COUNT(*) FROM \`$table\`" 2>/dev/null || echo "n/a")

  if [ "$SRC" = "$DST" ] && [ "$SRC" != "n/a" ]; then
    printf '  %-20s %8s = %-8s OK\n' "$table" "$SRC" "$DST"
  else
    printf '  %-20s %8s != %-8s FAIL\n' "$table" "$SRC" "$DST"
    FAIL=1
  fi
done

if [ "$FAIL" -eq 0 ]; then
  echo "РЕЗУЛЬТАТ: восстановление прошло, данные целы"
else
  echo "РЕЗУЛЬТАТ: расхождения в данных"
  exit 1
fi
