#!/usr/bin/env bash
# ─────────────────────────────────────────────────────────────
#  نسخه پشتیبان از دیتابیس و عکس‌های آپلودی
#
#      bash scripts/backup.sh        ← دیتابیس + عکس‌ها
#      bash scripts/backup.sh db     ← فقط دیتابیس (قبل از هر به‌روزرسانی)
#
#  فایل‌ها در پوشه backups/ کنار پروژه ساخته می‌شوند (این پوشه در Git نمی‌رود)
#  و نسخه‌های قدیمی‌تر از KEEP_DAYS روز (پیش‌فرض ۱۴) خودکار حذف می‌شوند.
#  فقط فایل‌های پشتیبان قدیمی خود این پوشه پاک می‌شوند، نه چیز دیگری.
#
#  اجرای خودکار هر شب ساعت ۳ (crontab -e یا Cron Jobs در cPanel):
#      0 3 * * * cd /home/USER/it2000 && bash scripts/backup.sh >> storage/logs/backup.log 2>&1
#
#  مهم: یک نسخه از پوشه backups را هر هفته جایی بیرون از سرور هم نگه دارید
#  (دانلود از File Manager، Google Drive، ...). اگر سرور از بین برود، پشتیبانِ روی خودش هم می‌رود.
# ─────────────────────────────────────────────────────────────
set -euo pipefail

cd "$(dirname "$0")/.."
PHP="${PHP:-php}"
KEEP_DAYS="${KEEP_DAYS:-14}"
DEST="${BACKUP_DIR:-backups}"
STAMP="$(date +%Y-%m-%d_%H%M)"
mkdir -p "$DEST"
chmod 700 "$DEST"

# read DB settings through Laravel so a cached config works too
read_cfg() { $PHP artisan tinker --execute="echo config('$1');" 2>/dev/null | tail -n1; }
DRIVER="$(read_cfg database.default)"
conn="database.connections.$DRIVER"

case "$DRIVER" in
  mysql|mariadb)
    export MYSQL_PWD="$(read_cfg "$conn.password")"
    mysqldump --single-transaction --quick --no-tablespaces \
      -h "$(read_cfg "$conn.host")" -P "$(read_cfg "$conn.port")" -u "$(read_cfg "$conn.username")" \
      "$(read_cfg "$conn.database")" | gzip > "$DEST/db-$STAMP.sql.gz"
    unset MYSQL_PWD
    ;;
  sqlite)
    gzip -c "$(read_cfg "$conn.database")" > "$DEST/db-$STAMP.sqlite.gz"
    ;;
  *)
    echo "نوع دیتابیس پشتیبانی نمی‌شود: $DRIVER"; exit 1 ;;
esac
echo "✔ دیتابیس: $DEST/db-$STAMP.*"

if [ "${1:-all}" != "db" ]; then
  tar -czf "$DEST/uploads-$STAMP.tar.gz" -C storage/app public
  echo "✔ عکس‌ها: $DEST/uploads-$STAMP.tar.gz"
fi

chmod 600 "$DEST"/* 2>/dev/null || true
find "$DEST" -maxdepth 1 -type f \( -name 'db-*' -o -name 'uploads-*' \) -mtime +"$KEEP_DAYS" -delete
