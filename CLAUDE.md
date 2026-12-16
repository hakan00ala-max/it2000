# CLAUDE.md — راهنمای پروژه it2000

## سایت چیه؟
**it2000.ir**: فروشگاه اینترنتی کامپیوتر و لوازم IT برای مشتری‌های داخل ایران. دو بخش دارد:
- **فروشگاه** (`/`): محصولات، دسته‌بندی، برند، کالای دست‌دوم (`/used`)، مجله (`/blog`)، سبد خرید، کد تخفیف، پرداخت، پیگیری سفارش و حساب مشتری.
- **پنل مدیریت** (`/admin`): داشبورد آماری (تاریخ شمسی، ساعت تهران)، سفارش و انبار، گزارش‌ها، نقش و مجوز کارکنان، بستن موقت سایت، ورود به‌جای کاربر (فقط مشاهده)، توقف اضطراری پرداخت، اعلان تلگرام.

## تکنولوژی
- **Laravel 13** روی **PHP 8.3**، قالب‌ها با **Blade** (بدون فریم‌ورک JS).
- CSS و JS به‌صورت فایل ساده در `public/css` و `public/js` هستند و **build لازم ندارند** (Vite/Tailwind فقط برای `welcome.blade.php` پیش‌فرض است).
- دیتابیس: SQLite در توسعه، **MySQL/MariaDB با InnoDB** روی سرور. تست‌ها روی SQLite در حافظه.
- سرویس‌ها: پیامک **کاوه‌نگار** (ورود مشتری با کد)، درگاه **زرین‌پال** (ملت و سامان هنوز نوشته نشده‌اند)، **تلگرام**، نقشه **Leaflet** (`public/vendor/leaflet`)، فونت **Vazirmatn** روی خود سایت.
- ورود: مشتری با موبایل + کد پیامکی؛ کارکنان با رمز + **ورود دو مرحله‌ای (TOTP)** و نقش/مجوز.

## ساختار مهم
| مسیر | محتوا |
|---|---|
| `routes/web.php` | مسیرهای فروشگاه (و `require` دو فایل بعدی) |
| `routes/it2000.php` | ورود مشتری و کارکنان |
| `routes/admin.php` | پنل مدیریت؛ صفحه‌های CRUD با یک حلقه ساخته می‌شوند |
| `routes/console.php` | کارهای زمان‌بندی‌شده (سبد رهاشده، پاک‌سازی) |
| `app/Http/Controllers/{Shop,Admin,Auth}` | کنترلرها؛ `Admin/CrudController` پایه CRUD |
| `app/Http/Middleware` | `EnsureStaff`، `StaffCan`، `CheckMaintenance`، `GuardImpersonation`، `TrackPageView`، `SecurityHeaders` |
| `app/Services` | سبد، سفارش، تخفیف، OTP، پیامک، پرداخت (`Payment/Gateways/*`)، آمار داشبورد |
| `app/Support` | ابزارها: `Jalali` (تاریخ شمسی)، `Money` (تومان/ریال)، `Telegram`، `Totp`، `Maintenance`، `Impersonation`، `IpLookup`، `helpers.php` |
| `app/Console/Commands` | `it2000:check-production`، `it2000:import-article`، `it2000:ip-lookup`، `it2000:staging-sanitize` |
| `config/it2000.php` | تنظیمات OTP، کارکنان، IP lookup |
| `resources/views/{shop,admin,account,auth}` | قالب‌ها؛ `shop/layout` و `admin/layout` اصلی‌اند |
| `public/css/tokens.css` | رنگ‌ها و متغیرهای طراحی (روشن و تیره) — منبع همه رنگ‌ها |
| `public/css/shop.css`، `admin.css`، `public/js/shop.js` | ظاهر فروشگاه و پنل؛ دکمه تغییر تم در `shop.js` |
| `database/migrations`، `seeders` | جدول‌ها؛ `DatabaseSeeder` نقش‌ها، درگاه‌ها و مدیر اول را می‌سازد |
| `database/content/articles` | مقاله‌های مارک‌داون مجله |
| `deploy/` | نمونه `.env` سرور، `root.htaccess` برای cPanel، کانفیگ nginx |
| `scripts/` | `deploy.sh`، `backup.sh`، `check-secrets.sh`، `staging-refresh.sh` |
| `docs/` | راهنمای انتشار، دیتابیس، سیستم طراحی، امنیت |

## اجرا و تست
```bash
composer setup                 # نصب، .env، کلید، migrate و فعال کردن هوک pre-commit
php artisan migrate --seed     # داده نمونه
php artisan test               # همه تست‌ها (یا: composer test)
php artisan test --filter=ThemeToggleTest
```
- تست‌ها در `tests/Feature` و `tests/Unit` (PHPUnit 12)؛ تنظیمات محیط تست در `phpunit.xml` (SQLite حافظه، `IP_LOOKUP_ENABLED=false`).
- برای هر منطق مهم (پرداخت، موجودی، قیمت، دسترسی) تست بنویسید.
- `composer secrets` همه فایل‌ها را برای رمز می‌گردد.

## انتشار روی سرور (cPanel)
جزئیات کامل: `docs/deployment-guide.md` و `docs/deployment-checklist.md`.
1. تغییر از راه Pull Request به `main` merge شود.
2. در ترمینال cPanel:
   ```bash
   cd ~/it2000
   bash scripts/deploy.sh      # اگر php مسیر دیگری دارد: PHP=/usr/local/bin/ea-php83 bash scripts/deploy.sh
   ```
   composer خودکار پیدا می‌شود (`composer` یا `~/composer.phar`، با `allow_url_fopen=On`). اگر پیدا نشود، اسکریپت قبل از دست زدن به سایت متوقف می‌شود.
   اسکریپت به ترتیب: `artisan down` ← `git pull --ff-only origin main` ← `composer install --no-dev` ← پشتیبان دیتابیس ← `migrate --force` ← `storage:link` ← `optimize:clear` و `optimize` ← `artisan up` ← `it2000:check-production`.
3. پاک کردن کش به‌صورت دستی (مثلاً بعد از تغییر `.env`):
   ```bash
   php artisan optimize:clear && php artisan optimize
   ```
- اگر Document Root قابل تغییر نیست، `deploy/root.htaccess` با نام `.htaccess` در ریشه پروژه کپی شود.
- Cron: هر دقیقه `php artisan schedule:run`؛ هر شب `bash scripts/backup.sh`.
- **نسخه آزمایشی** روی `new.it2000.ir` (پوشه `~/new-it2000`، `APP_ENV=staging`، درگاه آزمایشی با `PAYMENT_TEST_GATEWAY=true`): `docs/staging-guide.md`. کپی محتوای سایت اصلی به آن: `bash scripts/staging-refresh.sh` (پاک‌سازی با `it2000:staging-sanitize`).
- هرگز فایل را مستقیم روی سرور ویرایش نکنید؛ `APP_KEY` را عوض نکنید؛ `APP_DEBUG` روی سرور `false` بماند.

## قوانین ثابت پروژه
- **زبان فارسی و راست‌چین:** همه صفحه‌ها `<html lang="fa" dir="rtl">`؛ متن‌های رابط کاربری فارسی؛ `APP_LOCALE=fa`.
- **تاریخ شمسی** با `App\Support\Jalali` (ساعت تهران)؛ **مبلغ‌ها به تومان** با `App\Support\Money` (درگاه ریال می‌گیرد: `Money::toRial`).
- **تم روشن و تیره:** فروشگاه و صفحه ورود مشتری دو تم دارند (`data-theme="dark"` روی `<html>`، ذخیره در `localStorage` با کلید `theme`، اسکریپت کوچک داخل `<head>` قبل از رندر). پنل مدیریت دکمه تم ندارد. رنگ جدید فقط با متغیرهای `tokens.css` و برای هر دو تم؛ رنگ ثابت در قالب ننویسید. قوانین طراحی: `docs/design-system.md`.
- **فونت Vazirmatn** از خود سایت؛ هیچ منبع خارجی (Google Fonts، CDN) که در ایران کند یا بسته است اضافه نشود.
- **واکنش‌گرا:** هر صفحه در موبایل و دسکتاپ بررسی شود.
- **امنیت:** هیچ رمز، توکن یا مرچنت‌کدی در کد نیاید (`.env` یا تنظیمات پنل که رمزشده در دیتابیس است). هرگز `--no-verify`. ورودی‌ها `validate` و دسترسی‌ها با نقش/مجوز (`StaffCan`) چک شوند.
- **دیتابیس:** هر تغییر جدول = migration جدید؛ migration قدیمی ویرایش نشود؛ سازگار با InnoDB.
- **Git:** هیچ‌وقت مستقیم روی `main` کار نشود؛ شاخه `feature/`، `fix/`، `docs/`؛ پیام commit به شکل `feat(بخش): توضیح` (جزئیات در `CONTRIBUTING.md`)؛ قالب PR در `.github/pull_request_template.md`.

## نوشتن پاسخ برای کاربر
- در پاسخ‌های فارسی، کلمه، مسیر فایل یا کد انگلیسی وسط جمله فارسی نیاید (در متن راست‌چین جابه‌جا و ناخوانا می‌شود). نام فایل، دستور و کد را در خط جداگانه یا داخل کادر کد بنویسید و جمله‌ها را تا جای ممکن کاملاً فارسی نگه دارید.
