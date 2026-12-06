#!/usr/bin/env bash
# ─────────────────────────────────────────────────────────────
#  به‌روزرسانی سایت روی سرور (VPS یا ترمینال cPanel)
#
#  اجرا از پوشه پروژه روی سرور:
#      bash scripts/deploy.sh
#
#  اگر روی هاست، php یا composer با نام دیگری هستند:
#      PHP=/usr/local/bin/ea-php83 COMPOSER="php ~/composer.phar" bash scripts/deploy.sh
#
#  کارهایی که می‌کند (به ترتیب):
#   ۱. سایت را موقتاً در حالت «در حال به‌روزرسانی» می‌برد
#   ۲. آخرین نسخه را از شاخه main می‌گیرد (git pull)
#   ۳. کتابخانه‌ها را بدون ابزارهای توسعه نصب می‌کند
#   ۴. از دیتابیس نسخه پشتیبان می‌گیرد (scripts/backup.sh)
#   ۵. جدول‌های جدید را می‌سازد (migrate)، لینک عکس‌ها و کش‌ها
#   ۶. سایت را دوباره باز می‌کند و بررسی آمادگی را نشان می‌دهد
#  هیچ داده‌ای پاک نمی‌شود.
# ─────────────────────────────────────────────────────────────
set -euo pipefail

cd "$(dirname "$0")/.."
PHP="${PHP:-php}"
COMPOSER="${COMPOSER:-composer}"
BRANCH="${BRANCH:-main}"

say() { printf '\n\033[36m▶ %s\033[0m\n' "$1"; }

if [ ! -f .env ]; then
  echo "فایل .env پیدا نشد. اول طبق docs/deployment-guide.md آن را بسازید:  cp deploy/env.production.example .env"
  exit 1
fi

went_down=0
on_error() {
  echo
  echo "✘ به‌روزرسانی در مرحله بالا متوقف شد. سایت دوباره باز می‌شود (نسخه قبلی کد ممکن است ناقص باشد)."
  echo "  پیام خطا را بخوانید؛ راه برگشت در docs/deployment-guide.md بخش «اگر خراب شد» است."
  [ "$went_down" = 1 ] && $PHP artisan up || true
}
trap on_error ERR

say "۱. حالت در حال به‌روزرسانی"
$PHP artisan down --retry=60 --refresh=15 || true
went_down=1

say "۲. گرفتن آخرین نسخه از GitHub (شاخه $BRANCH)"
git pull --ff-only origin "$BRANCH"

say "۳. نصب کتابخانه‌ها"
$COMPOSER install --no-dev --optimize-autoloader --no-interaction --no-progress

say "۴. نسخه پشتیبان دیتابیس قبل از تغییر"
bash scripts/backup.sh db

say "۵. به‌روزرسانی جدول‌ها، لینک عکس‌ها و کش"
$PHP artisan migrate --force
[ -e public/storage ] || $PHP artisan storage:link
$PHP artisan optimize:clear
$PHP artisan optimize

say "۶. باز کردن سایت"
$PHP artisan up
went_down=0
trap - ERR

say "بررسی آمادگی"
$PHP artisan it2000:check-production || true

echo
echo "✔ به‌روزرسانی تمام شد."
