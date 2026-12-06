# it2000.ir

فروشگاه اینترنتی کامپیوتر و لوازم IT، ساخته‌شده با Laravel 13 (PHP 8.3)، فارسی و راست‌به‌چپ.

## امکانات

- ورود مشتری با کد پیامکی (کاوه‌نگار)، پنل کارکنان با رمز + ورود دو مرحله‌ای و نقش‌ها
- محصولات، دسته‌بندی، برند، مشخصات فنی، کالای دست دوم، مجله، بنرها
- سبد خرید، کد تخفیف، پرداخت با زرین‌پال، مدیریت سفارش و انبار، گزارش‌ها، اعلان تلگرام

## اجرا روی کامپیوتر (Laragon)

```bash
composer install
copy .env.example .env        # در ویندوز؛ در لینوکس: cp .env.example .env
php artisan key:generate
php artisan migrate --seed    # جدول‌ها + داده نمونه
```

## مستندات

| موضوع | فایل |
|---|---|
| انتشار روی سرور (cPanel / VPS) | [docs/deployment-guide.md](docs/deployment-guide.md) |
| چک‌لیست قبل از انتشار | [docs/deployment-checklist.md](docs/deployment-checklist.md) |
| ساختار دیتابیس | [docs/database.md](docs/database.md) |
| سیستم طراحی (رنگ‌ها، فونت، اجزا) | [docs/design-system.md](docs/design-system.md) |
| بررسی امنیتی | [docs/security-review.md](docs/security-review.md) |
| روش کار با Git و شاخه‌ها | [CONTRIBUTING.md](CONTRIBUTING.md) |

## دستورهای مفید

```bash
php artisan test                        # اجرای تست‌ها
php artisan it2000:check-production     # بررسی آمادگی سرور (چیزی را تغییر نمی‌دهد)
bash scripts/deploy.sh                  # به‌روزرسانی سایت روی سرور
bash scripts/backup.sh                  # نسخه پشتیبان دیتابیس و عکس‌ها
```

هیچ رمز یا کلیدی در این مخزن نیست و نباید باشد؛ قبل از هر commit اسکریپت `scripts/check-secrets.sh` خودکار اجرا می‌شود.
