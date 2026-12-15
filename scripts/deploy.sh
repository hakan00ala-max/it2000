#!/usr/bin/env bash
# ─────────────────────────────────────────────────────────────
#  به‌روزرسانی سایت روی سرور (VPS یا ترمینال cPanel)
#
#  اجرا از پوشه پروژه روی سرور:
#      bash scripts/deploy.sh
#
#  composer خودکار پیدا می‌شود: دستور composer، یا فایل ~/composer.phar یا composer.phar در پوشه پروژه.
#  اگر php یا composer جای دیگری است:
#      PHP=/usr/local/bin/ea-php83 COMPOSER_BIN="php $HOME/bin/composer.phar" bash scripts/deploy.sh
#  (نام متغیر COMPOSER_BIN است، نه COMPOSER: خود Composer متغیر COMPOSER را نام فایل composer.json می‌داند.)
#
#  قبل از بستن سایت و گرفتن کد، اول بررسی می‌کند php و composer کار می‌کنند؛
#  پس اگر چیزی کم باشد، سایت دست نمی‌خورد.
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
COMPOSER_BIN="${COMPOSER_BIN:-}"
BRANCH="${BRANCH:-main}"

say() { printf '\n\033[36m▶ %s\033[0m\n' "$1"; }

# Composer itself reads the COMPOSER environment variable as the name of composer.json. Older versions of this
# script (and its docs) used COMPOSER for the command: accept that once, then remove it so composer never sees it.
if [ -z "$COMPOSER_BIN" ] && [ -n "${COMPOSER:-}" ] && [[ "$COMPOSER" != *.json ]]; then
  COMPOSER_BIN="$COMPOSER"
fi
unset COMPOSER

# composer.phar on shared hosts: allow_url_fopen is often off in php.ini, so turn it on for composer only
if [ -z "$COMPOSER_BIN" ]; then
  if command -v composer >/dev/null 2>&1; then
    COMPOSER_BIN="composer"
  elif [ -f "$HOME/composer.phar" ]; then
    COMPOSER_BIN="$PHP -d allow_url_fopen=On $HOME/composer.phar"
  elif [ -f composer.phar ]; then
    COMPOSER_BIN="$PHP -d allow_url_fopen=On $(pwd)/composer.phar"
  fi
else
  # "~" inside quotes is not expanded by bash: COMPOSER_BIN="php ~/composer.phar" would otherwise fail
  COMPOSER_BIN="${COMPOSER_BIN//\~\//$HOME/}"
fi

if [ ! -f .env ]; then
  echo "فایل .env پیدا نشد. اول طبق docs/deployment-guide.md آن را بسازید:  cp deploy/env.production.example .env"
  exit 1
fi

say "۰. بررسی ابزارها (سایت هنوز دست نخورده)"
if ! $PHP -v >/dev/null 2>&1; then
  echo "✘ php اجرا نشد. مسیرش را بدهید، مثلاً:  PHP=/usr/local/bin/ea-php83 bash scripts/deploy.sh"
  exit 1
fi
# "validate" reads this project's composer.json, so a wrong setting fails here and not after the site is down
if [ -z "$COMPOSER_BIN" ] || ! $COMPOSER_BIN --version >/dev/null 2>&1 || ! $COMPOSER_BIN validate --no-check-publish --no-check-all --no-interaction >/dev/null 2>&1; then
  echo "✘ composer پیدا نشد یا اجرا نشد${COMPOSER_BIN:+ ($COMPOSER_BIN)}. سایت تغییری نکرد."
  echo "  نصب در پوشه خانه:  cd ~ && php -d allow_url_fopen=On -r \"copy('https://getcomposer.org/installer', 'composer-setup.php');\" && php -d allow_url_fopen=On composer-setup.php && rm composer-setup.php"
  echo "  یا مسیرش را بدهید:  COMPOSER_BIN=\"php \$HOME/composer.phar\" bash scripts/deploy.sh"
  exit 1
fi
echo "php: $($PHP -r 'echo PHP_VERSION;')  ·  composer: $COMPOSER_BIN"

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
# --no-scripts: composer runs its scripts through proc_open, which shared hosts often disable
# ("The Process class relies on proc_open"). The one script the site needs (package:discover)
# runs right after through artisan, which does not need proc_open.
$COMPOSER_BIN install --no-dev --optimize-autoloader --no-interaction --no-progress --no-scripts
$PHP artisan package:discover --ansi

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
