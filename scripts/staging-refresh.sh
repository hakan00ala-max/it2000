#!/usr/bin/env bash
# ─────────────────────────────────────────────────────────────
#  نسخه آزمایشی (new.it2000.ir) را مثل سایت اصلی می‌کند:
#  محصولات، دسته‌ها، تنظیمات، صفحه تماس، مقاله‌ها، منو و عکس‌ها.
#
#  اجرا از پوشه نسخه آزمایشی (نه سایت اصلی):
#      cd ~/new-it2000
#      bash scripts/staging-refresh.sh
#
#  اگر سایت اصلی جای دیگری است:   SOURCE_DIR=/home/USER/it2000 bash scripts/staging-refresh.sh
#  اگر php مسیر دیگری دارد:        PHP=/usr/local/bin/ea-php83 bash scripts/staging-refresh.sh
#
#  کارهایی که می‌کند (به ترتیب):
#   ۰. بررسی: این پوشه APP_ENV=staging دارد و دیتابیسش با سایت اصلی فرق دارد
#   ۱. پشتیبان از دیتابیس فعلی نسخه آزمایشی (backups/ همین پوشه)
#   ۲. خروجی از دیتابیس سایت اصلی (فقط خواندن؛ سایت اصلی دست نمی‌خورد و بسته نمی‌شود)
#   ۳. جایگزینی دیتابیس نسخه آزمایشی با آن و ساخت جدول‌های تازه (migrate)
#   ۴. پاک‌سازی (it2000:staging-sanitize): رمزها پاک، پیامک آزمایشی، تلگرام و درگاه واقعی خاموش،
#      درگاه آزمایشی روشن، نام و موبایل و آدرس مشتری‌ها ساختگی، ورود دو مرحله‌ای مدیرها از نو
#   ۵. کپی عکس‌ها از سایت اصلی
#  فایل خروجی موقت (که اطلاعات واقعی مشتری‌ها را دارد) در پایان، حتی با خطا، پاک می‌شود.
# ─────────────────────────────────────────────────────────────
set -euo pipefail

cd "$(dirname "$0")/.."
PHP="${PHP:-php}"
SOURCE_DIR="${SOURCE_DIR:-$HOME/it2000}"

say() { printf '\n\033[36m▶ %s\033[0m\n' "$1"; }
fail() { echo "✘ $1"; exit 1; }

# read Laravel config of the project in the current directory (works with a cached config too)
read_cfg() { $PHP artisan tinker --execute="echo config('$1');" 2>/dev/null | tail -n1; }

say "۰. بررسی (هنوز چیزی تغییر نکرده)"
[ -f .env ] || fail "فایل .env در این پوشه نیست."
[ -f "$SOURCE_DIR/artisan" ] || fail "سایت اصلی در $SOURCE_DIR پیدا نشد. مسیرش را بدهید: SOURCE_DIR=/home/USER/it2000"
HERE="$(pwd -P)"
SRC="$(cd "$SOURCE_DIR" && pwd -P)"
[ "$HERE" != "$SRC" ] || fail "این دستور باید در پوشه نسخه آزمایشی اجرا شود، نه سایت اصلی."

ENV_HERE="$(read_cfg app.env)"
[ "$ENV_HERE" = "staging" ] || fail "این پوشه APP_ENV=staging ندارد (الان: ${ENV_HERE:-نامعلوم}). روی سایت اصلی اجرا نمی‌شود."

T_DRIVER="$(read_cfg database.default)"
T_HOST="$(read_cfg "database.connections.$T_DRIVER.host")"
T_PORT="$(read_cfg "database.connections.$T_DRIVER.port")"
T_DB="$(read_cfg "database.connections.$T_DRIVER.database")"
T_USER="$(read_cfg "database.connections.$T_DRIVER.username")"
T_PASS="$(read_cfg "database.connections.$T_DRIVER.password")"

S_DRIVER="$(cd "$SRC" && read_cfg database.default)"
S_HOST="$(cd "$SRC" && read_cfg "database.connections.$S_DRIVER.host")"
S_PORT="$(cd "$SRC" && read_cfg "database.connections.$S_DRIVER.port")"
S_DB="$(cd "$SRC" && read_cfg "database.connections.$S_DRIVER.database")"
S_USER="$(cd "$SRC" && read_cfg "database.connections.$S_DRIVER.username")"
S_PASS="$(cd "$SRC" && read_cfg "database.connections.$S_DRIVER.password")"

case "$T_DRIVER:$S_DRIVER" in
  mysql:mysql|mysql:mariadb|mariadb:mysql|mariadb:mariadb) ;;
  *) fail "هر دو سایت باید MySQL/MariaDB باشند (اصلی: $S_DRIVER، آزمایشی: $T_DRIVER)." ;;
esac
[ -n "$S_DB" ] && [ -n "$T_DB" ] || fail "نام دیتابیس در .env یکی از دو سایت خالی است."
[ "$S_DB" != "$T_DB" ] || fail "دیتابیس نسخه آزمایشی همان دیتابیس سایت اصلی است ($S_DB). اول دیتابیس جدا بدهید."

echo "سایت اصلی:      $SRC  ←  دیتابیس $S_DB (فقط خواندن)"
echo "نسخه آزمایشی:   $HERE  ←  دیتابیس $T_DB (کامل جایگزین می‌شود)"
if [ "${1:-}" != "--yes" ]; then
  read -r -p "ادامه بدهم؟ (yes/no) " answer
  # web terminals and Persian keyboards can add spaces, \r or invisible direction marks around the word
  clean="$(printf '%s' "$answer" | LC_ALL=C tr -cd 'A-Za-z' | tr 'A-Z' 'a-z')"
  if [ "$clean" != "yes" ] && [ "$clean" != "y" ] && [[ "$answer" != *"بله"* ]]; then
    fail "لغو شد. چیزی تغییر نکرد. (پاسخ دریافت‌شده: '$answer'؛ برای ادامه yes یا بله بنویسید، یا: bash scripts/staging-refresh.sh --yes)"
  fi
fi

mkdir -p backups && chmod 700 backups
DUMP="backups/live-copy-$(date +%Y%m%d%H%M%S).sql"
went_down=0
cleanup() {
  rm -f "$DUMP"
  unset MYSQL_PWD
}
on_error() {
  echo
  echo "✘ کار در مرحله بالا متوقف شد. سایت اصلی دست نخورده است."
  echo "  نسخه پشتیبان دیتابیس آزمایشی (قبل از این کار) در پوشه backups است."
  [ "$went_down" = 1 ] && $PHP artisan up || true
  cleanup
}
trap on_error ERR
trap cleanup EXIT

say "۱. پشتیبان از دیتابیس فعلی نسخه آزمایشی"
bash scripts/backup.sh db

say "۲. خروجی از دیتابیس سایت اصلی (فقط خواندن)"
( umask 077
  MYSQL_PWD="$S_PASS" mysqldump --single-transaction --quick --no-tablespaces --default-character-set=utf8mb4 \
    -h "$S_HOST" -P "$S_PORT" -u "$S_USER" "$S_DB" > "$DUMP" )
echo "حجم: $(du -h "$DUMP" | cut -f1)"

say "۳. جایگزینی دیتابیس نسخه آزمایشی"
$PHP artisan down --retry=60 || true
went_down=1
$PHP artisan db:wipe --force
MYSQL_PWD="$T_PASS" mysql --default-character-set=utf8mb4 -h "$T_HOST" -P "$T_PORT" -u "$T_USER" "$T_DB" < "$DUMP"
rm -f "$DUMP"
$PHP artisan migrate --force

say "۴. پاک‌سازی اطلاعات حساس"
$PHP artisan it2000:staging-sanitize --force

say "۵. کپی عکس‌ها"
mkdir -p storage/app/public
if command -v rsync >/dev/null 2>&1; then
  rsync -a --delete "$SRC/storage/app/public/" storage/app/public/
else
  find storage/app/public -mindepth 1 -delete
  cp -a "$SRC/storage/app/public/." storage/app/public/
fi
[ -e public/storage ] || $PHP artisan storage:link

$PHP artisan optimize:clear
$PHP artisan optimize
$PHP artisan up
went_down=0
trap - ERR

echo
echo "✔ نسخه آزمایشی مثل سایت اصلی شد."
echo "  مدیرها با همان رمز سایت اصلی وارد می‌شوند و ورود دو مرحله‌ای را دوباره فعال می‌کنند."
echo "  مشتری‌ها ساختگی شده‌اند؛ برای خرید آزمایشی با موبایل خودتان وارد شوید (کد در storage/logs با [DEV OTP])."
