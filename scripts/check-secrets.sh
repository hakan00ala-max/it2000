#!/usr/bin/env bash
# ─────────────────────────────────────────────────────────────
#  بررسی فایل‌ها برای اطلاعات محرمانه (رمز، کلید API، کلید خصوصی، ...)
#  Scans files for secrets before they reach GitHub.
#
#  استفاده:
#    scripts/check-secrets.sh            → فقط فایل‌های آماده commit (staged)
#    scripts/check-secrets.sh --all      → همه فایل‌های داخل Git (برای CI)
#
#  اگر مطمئن هستید یک خط مشکلی ندارد (مثلاً رمز ساختگی در تست)،
#  در انتهای همان خط بنویسید:   secret-scan:allow
# ─────────────────────────────────────────────────────────────
set -u

MODE="${1:-staged}"
if [ "$MODE" = "--all" ]; then
  FILES=$(git ls-files)
else
  FILES=$(git diff --cached --name-only --diff-filter=ACMR)
fi
[ -z "$FILES" ] && exit 0

fail=0
report() { echo "  ✗ $1"; fail=1; }

# ۱) فایل‌هایی که اصلاً نباید commit شوند (Forbidden file names)
while IFS= read -r f; do
  base=$(basename "$f")
  case "$base" in
    .env.example) ;;
    .env|.env.*|*.env) report "$f  ← فایل .env نباید در Git باشد" ;;
    *.pem|*.key|*.p12|*.pfx|id_rsa*|id_ed25519*|*.keystore) report "$f  ← فایل کلید خصوصی/گواهی" ;;
    *.sqlite|*.sqlite3|*.sql|*.sql.gz|*.dump|*.bak) report "$f  ← فایل دیتابیس یا نسخه پشتیبان" ;;
    auth.json|credentials*.json|secrets*.json|service-account*.json) report "$f  ← فایل اطلاعات ورود" ;;
  esac
done <<< "$FILES"

# ۲) الگوهای رمز داخل محتوای فایل (Secret patterns in content)
PATTERNS=(
  '-----BEGIN ([A-Z]+ )?PRIVATE KEY-----'                       # کلید خصوصی
  'AKIA[0-9A-Z]{16}'                                            # AWS
  'gh[pousr]_[A-Za-z0-9]{36,}'                                  # GitHub token
  '[0-9]{8,10}:AA[A-Za-z0-9_-]{30,}'                            # Telegram bot token
  'api\.kavenegar\.com/v1/[A-Za-z0-9]{20,}'                     # Kavenegar key in URL
  '(merchant_id|merchant)["'"'"' ]*(=>|=|:)[ ]*["'"'"'][0-9a-fA-F]{8}-[0-9a-fA-F]{4}-' # ZarinPal merchant
  '(DB_PASSWORD|ADMIN_PASSWORD|REDIS_PASSWORD|MAIL_PASSWORD|APP_KEY|AWS_SECRET_ACCESS_KEY)=[^[:space:]$"'"'"'{}]{4,}'
  '(^|[^A-Za-z_])(password|passwd|secret|api_key|apikey|access_token|bot_token)["'"'"']?[ ]*(=>|=|:)[ ]*["'"'"'][^"'"'"'[:space:]|$]{8,}["'"'"']'
)
NAMES=("کلید خصوصی" "کلید AWS" "توکن GitHub" "توکن ربات تلگرام" "کلید کاوه‌نگار" "مرچنت‌کد زرین‌پال" "رمز در قالب .env" "رمز یا کلید نوشته‌شده در کد")

while IFS= read -r f; do
  [ -f "$f" ] || continue
  case "$f" in
    scripts/check-secrets.sh|.env.example|composer.lock|package-lock.json) continue ;;
  esac
  # فایل‌های باینری را رد کن
  if ! grep -Iq . "$f" 2>/dev/null; then continue; fi
  if [ "$MODE" = "--all" ]; then content=$(cat "$f"); else content=$(git show ":$f" 2>/dev/null); fi
  for i in "${!PATTERNS[@]}"; do
    # الگوی کلی رمز در پوشه تست‌ها نادیده گرفته می‌شود (رمزهای ساختگی)
    if [ "$i" -eq 7 ] && [[ "$f" == tests/* ]]; then continue; fi
    hits=$(printf '%s\n' "$content" | grep -nE -e "${PATTERNS[$i]}" | grep -v 'secret-scan:allow' | cut -d: -f1 | tr '\n' ' ')
    [ -n "$hits" ] && report "$f (خط $hits) ← ${NAMES[$i]}"
  done
done <<< "$FILES"

if [ "$fail" -ne 0 ]; then
  echo ""
  echo "⛔ احتمال وجود اطلاعات محرمانه. commit/انتشار متوقف شد."
  echo "   ۱) رمز را از فایل بردارید و در .env یا پنل مدیریت بگذارید."
  echo "   ۲) اگر فایل نباید در Git باشد:  git rm --cached <فایل>"
  echo "   ۳) اگر مطمئنید مشکلی نیست، به آخر خط اضافه کنید:  secret-scan:allow"
  exit 1
fi
[ "$MODE" = "--all" ] && echo "✓ هیچ اطلاعات محرمانه‌ای پیدا نشد."
exit 0
