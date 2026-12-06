# چک‌لیست انتشار سایت روی سرور (Production)

هر خط را قبل از باز کردن سایت برای مشتری‌ها تیک بزنید.
راهنمای کامل قدم‌به‌قدم (cPanel و VPS): [deployment-guide.md](deployment-guide.md)

> بیشتر خط‌های این فهرست را دستور `php artisan it2000:check-production` روی سرور خودکار بررسی می‌کند.

## قبل از انتشار

- [ ] روی سرور فایل `.env` جداگانه بسازید (از روی `deploy/env.production.example`). این فایل هرگز از کامپیوتر شما کپی یا در Git گذاشته نشود.
- [ ] `APP_ENV=production` و `APP_DEBUG=false` (اگر `true` بماند، در صفحه خطا رمزها و مسیرها نمایش داده می‌شوند).
- [ ] `APP_URL=https://it2000.ir` و گواهی SSL (HTTPS) فعال باشد.
- [ ] `php artisan key:generate` فقط یک بار روی سرور. کلید را عوض نکنید، چون کلیدهای API ذخیره‌شده دیگر باز نمی‌شوند.
- [ ] `SESSION_SECURE_COOKIE=true` و `LOG_LEVEL=warning`.
- [ ] دیتابیس با یک کاربر جدا و رمز قوی (نه `root`)، فقط با دسترسی به همین دیتابیس.
- [ ] `STAFF_2FA_REQUIRED=true`.
- [ ] مدیر اول: `ADMIN_*` را در `.env` بگذارید، `php artisan config:clear` و بعد `php artisan db:seed --force` بزنید، بعد **`ADMIN_PASSWORD` را از `.env` پاک کنید**.
- [ ] در پنل مدیریت: کلید کاوه‌نگار و توکن تلگرام را وارد کنید، **حالت آزمایشی پیامک را خاموش کنید**، درگاه زرین‌پال را با مرچنت‌کد واقعی و `sandbox` خاموش فعال کنید.
- [ ] درگاه «آزمایشی» نباید فعال باشد.

## نصب و به‌روزرسانی روی سرور

اولین نصب: بخش ۳ (cPanel) یا ۴ (VPS) در [deployment-guide.md](deployment-guide.md).

هر به‌روزرسانی بعدی، فقط یک دستور (قبل از migrate خودش از دیتابیس پشتیبان می‌گیرد):

```bash
bash scripts/deploy.sh
```

## امنیت سرور

- [ ] ریشه وب‌سرور (document root) روی پوشه `public/` باشد، نه ریشه پروژه. (وگرنه `.env` از اینترنت قابل دانلود است!)
- [ ] تست: آدرس `https://it2000.ir/.env` باید خطای 404 یا 403 بدهد.
- [ ] دسترسی نوشتن فقط برای `storage/` و `bootstrap/cache/`.
- [ ] ورود SSH به سرور فقط با کلید، نه رمز.
- [ ] Cron: `php artisan schedule:run` هر دقیقه و `bash scripts/backup.sh` هر شب. (فعلاً queue worker لازم نیست.)
- [ ] اگر سایت پشت Cloudflare است: `TRUSTED_PROXIES=*` در `.env`.
- [ ] `php artisan it2000:check-production` بدون هیچ خط قرمز (✘).

## بعد از انتشار

- [ ] یک خرید واقعی کم‌مبلغ با زرین‌پال انجام و بعد برگشت داده شود.
- [ ] ورود با پیامک روی موبایل واقعی تست شود.
- [ ] نسخه پشتیبان روزانه (`scripts/backup.sh` در cron) و هر هفته یک نسخه بیرون از سرور.
- [ ] هر هفته `composer audit` برای پیدا کردن کتابخانه‌های دارای مشکل امنیتی.

## اگر انتشار خراب شد (برگشت)

```bash
git log --oneline -5                  # شناسه نسخه سالم قبلی را پیدا کنید
git checkout <شناسه-نسخه-سالم>        # کد سرور را به آن نسخه برمی‌گرداند (بدون پاک کردن چیزی)
php artisan config:cache
```

اگر migration جدید مشکل داشت، `php artisan migrate:rollback` ⚠️ ممکن است داده پاک کند. اول از دیتابیس نسخه پشتیبان را بررسی کنید.
