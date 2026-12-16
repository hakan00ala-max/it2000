# CLAUDE.md — راهنمای پروژه it2000

## معرفی
**it2000.ir**: فروشگاه اینترنتی کامپیوتر و لوازم IT برای مشتری‌های داخل ایران. مخزن: `hakan00ala-max/it2000` (تنها شاخه ماندگار `main`).
- **فروشگاه** (`/`): محصول، دسته، برند، کالای دست‌دوم (`/used`)، مجله (`/blog`)، سبد، کد تخفیف، پرداخت، پیگیری سفارش، حساب مشتری.
- **پنل مدیریت** (`/admin`): داشبورد آماری، سفارش و انبار، گزارش‌ها، نقش و مجوز، حالت تعمیرات، ورود به‌جای کاربر (فقط مشاهده)، توقف اضطراری پرداخت، اعلان تلگرام، تنظیمات.
- صاحب پروژه **حکان** است و فارسی می‌نویسد: همه توضیح‌ها، پیام‌ها و متن PR فارسی باشد.

## تکنولوژی
- **Laravel 13** روی **PHP 8.3**، قالب **Blade** بدون فریم‌ورک JS. CSS/JS ساده در `public/css` و `public/js` و **بدون build** (Vite فقط برای `welcome.blade.php`). لینک CSS/JS با `asset_v()`.
- دیتابیس: SQLite در توسعه و تست (حافظه)، **MySQL/MariaDB** روی سرور با موتور InnoDB (متغیر `DB_ENGINE`؛ پیش‌فرض هاست MyISAM است و مایگریشن‌ها را می‌شکست).
- سرویس‌ها: پیامک **کاوه‌نگار**، درگاه **زرین‌پال** (+ درگاه آزمایشی `TestGateway`؛ ملت و سامان نوشته نشده)، **تلگرام** (با رله اختیاری `telegram_proxy_url`)، نقشه **Leaflet** محلی، فونت **Vazirmatn** محلی، QR دوعاملی با `bacon/bacon-qr-code`.
- ورود: مشتری با موبایل + کد پیامکی؛ کارکنان با رمز + **TOTP** و نقش/مجوز.
- صف (queue) ندارد و worker لازم نیست.

## ساختار پوشه‌ها
| مسیر | محتوا |
|---|---|
| `routes/web.php`، `it2000.php`، `admin.php`، `console.php` | فروشگاه؛ ورود؛ پنل (CRUD با حلقه)؛ کارهای زمان‌بندی‌شده |
| `app/Http/Controllers/{Shop,Admin,Auth}` | کنترلرها؛ `Admin/CrudController` پایه CRUD |
| `app/Http/Middleware` | `EnsureStaff`، `StaffCan`، `CheckMaintenance`، `GuardImpersonation`، `TrackPageView`، `SecurityHeaders` |
| `app/Services` | سبد، سفارش، تخفیف، موجودی، OTP، پیامک، پرداخت (`Payment/Gateways`)، آمار، `Notifier` |
| `app/Support` | `Jalali`، `Money`، `Telegram`، `Totp`، `QrSvg`، `Maintenance`، `Impersonation`، `SafeUrl`، `helpers.php` و… |
| `app/Console/Commands` | `it2000:check-production`، `import-article`، `ip-lookup`، `staging-sanitize` |
| `config/it2000.php` | تنظیمات OTP، کارکنان، IP lookup |
| `resources/views/{shop,admin,account,auth}` | قالب‌ها؛ `shop/layout` و `admin/layout` اصلی‌اند |
| `public/css/tokens.css` | همه رنگ‌ها و فاصله‌ها (روشن و تیره) |
| `database/migrations`، `seeders`، `content/articles` | جدول‌ها؛ سیدر نقش/درگاه/مدیر اول؛ مقاله‌های مارک‌داون |
| `deploy/` | نمونه `.env` تولید و staging، `root.htaccess`، کانفیگ nginx |
| `scripts/` | `deploy.sh`، `backup.sh`، `check-secrets.sh`، `staging-refresh.sh` |
| `docs/` | انتشار، چک‌لیست، staging، دیتابیس، سیستم طراحی، امنیت |

## اجرا و تست
```bash
composer setup                       # نصب، .env، کلید، migrate، هوک pre-commit
php artisan migrate --seed
php artisan test                     # یا: php artisan test --filter=ThemeToggleTest
composer secrets                     # جست‌وجوی رمز در فایل‌ها
```
- تست‌ها در `tests/Feature` و `tests/Unit` (PHPUnit 12). تست پنل با `actingAsStaff`. برای پرداخت، موجودی، قیمت و دسترسی تست بنویسید.
- خروجی دستورها برای ایجنت توسط Laravel pao خلاصه می‌شود؛ برای خروجی کامل: `env -i PATH=$PATH HOME=$HOME php artisan test`.

## سایت اصلی، سایت تست و سرور
- **اصلی**: `it2000.ir` روی هاست cPanel (کاربر `it2000ir`، PHP 8.3)، کد در `~/it2000`، دیتابیس `it2000ir_shop`. Document Root قابل تغییر نیست: `public_html` یک symlink به `~/it2000/public` است (راه جایگزین: `deploy/root.htaccess`).
- **آزمایشی**: `new.it2000.ir`، پوشه `~/new-it2000`، دیتابیس جدای `it2000ir_new`، `APP_ENV=staging`، `PAYMENT_TEST_GATEWAY=true`. راهنما: `docs/staging-guide.md`. کپی محتوا از اصلی: `bash scripts/staging-refresh.sh`.
- تنظیمات فروشگاه (ساعت کاری، نقشه، تلگرام و…) در دیتابیس است و روی هر سایت **جدا** وارد می‌شود.
- اسرار (کلید پیامک، توکن تلگرام، مرچنت زرین‌پال) رمزنگاری‌شده در دیتابیس و از پنل ادمین؛ اطلاعات دیتابیس و رمز ادمین اول فقط در `.env` سرور.
- روی هاست دستور `composer` نیست (از `~/composer.phar` با `--no-scripts` و بعد `php artisan package:discover`) و `proc_open` بسته است.
- Cron: هر دقیقه `php artisan schedule:run`؛ هر شب `bash scripts/backup.sh`.
- داخل کانتینر ایجنت دامنه `it2000.ir` بسته است؛ سایت زنده را فقط حکان از مرورگر خودش می‌بیند.

## مراحل انتشار
1. هر کار روی شاخه جدا → Pull Request (قالب `.github/pull_request_template.md`) → **Squash and merge** توسط خود حکان. بعد از مرج یادآوری کن **Delete branch** را بزند.
2. روی هاست (ترمینال cPanel):
   ```bash
   cd ~/it2000 && bash scripts/deploy.sh
   ```
   به ترتیب: بررسی php/composer ← `down` ← `git pull --ff-only` ← `composer install --no-dev --no-scripts` + `package:discover` ← بکاپ دیتابیس ← `migrate --force` ← `storage:link` ← `optimize:clear` و `optimize` ← `up` ← `it2000:check-production` (فقط‌خواندنی).
3. بعد از مرج هر چیز جدید معمولاً `migrate` و `optimize:clear` لازم است؛ نسخه Laragon حکان هم همین را می‌خواهد. اگر کتابخانه اضافه شده، `composer install` هم.
4. قبل از seed روی سرور `php artisan config:clear` بزنید (سیدر ادمین مستقیم `env()` می‌خواند).
- جزئیات: `docs/deployment-guide.md` و `docs/deployment-checklist.md`. هرگز فایل را مستقیم روی سرور ویرایش نکنید؛ `APP_KEY` را عوض نکنید؛ `APP_DEBUG=false`.

## قوانین ثابت
- **قبل از هر دستور مخرب یا حذف داده حتماً از حکان بپرس.** مایگریشن‌ها فقط افزایشی: هر تغییر جدول = migration جدید، قدیمی ویرایش نشود، سازگار با InnoDB.
- **فارسی و راست‌چین**: `<html lang="fa" dir="rtl">`، متن رابط فارسی، `APP_LOCALE=fa`. تاریخ شمسی با `Jalali` (ساعت تهران)؛ مبلغ به تومان با `Money` (درگاه ریال: `Money::toRial`).
- **طراحی**: رنگ و فاصله فقط از توکن‌های `tokens.css` برای هر دو تم؛ رنگ ثابت در قالب ممنوع. فروشگاه و ورود مشتری تم روشن/تیره دارند (`data-theme="dark"`، `localStorage` کلید `theme`)؛ پنل مدیریت دکمه تم ندارد. راهنما: `docs/design-system.md`. هر صفحه در موبایل و دسکتاپ بررسی شود.
- **بدون منبع خارجی** (Google Fonts، CDN) که در ایران کند یا بسته است.
- **فوتر**: دقیقاً «Power by Meisam.A» با لینک واتس‌اپ (عبارت خود حکان؛ اصلاح نشود).
- **امنیت**: هیچ رمز/توکن/مرچنت‌کد در کد؛ ورودی‌ها `validate`؛ دسترسی با `StaffCan`؛ لینک واردشده توسط کارمند با قانون `safe_link`؛ آپلود فقط تصویر raster. هرگز `--no-verify`.
- **نقش‌ها** از `/admin/roles` ویرایش می‌شوند؛ سیدر فقط نقش جدید اضافه می‌کند، پس مجوز جدید برای نقش‌های غیرادمین با migration افزایشی بیاید.
- **کد تخفیف** فقط بعد از پرداخت تأییدشده شمرده می‌شود. بعد از پرداخت ناموفق، اگر سبد تغییر نکرده، همان سفارش پرداخت‌نشده دوباره استفاده می‌شود.
- **تعمیرات و ورود به‌جای کاربر** داخل پنل‌اند؛ ادمینِ واردشده در حالت تعمیرات سایت را عادی می‌بیند، پس تست با پنجره Incognito.
- **تلگرام** برای: سفارش پرداخت‌شده، نظر جدید، تعمیرات، قطع پرداخت، موجودی کم.
- **Git**: هیچ‌وقت مستقیم روی `main`؛ پیام commit مثل `feat(بخش): توضیح` (`CONTRIBUTING.md`).

## نوشتن پاسخ برای حکان
- دستورها را ساده توضیح بده؛ هر دستور در بلوک کد جدا.
- کلمه، مسیر یا کد انگلیسی وسط جمله فارسی نیاید (در متن راست‌چین ناخوانا می‌شود)؛ آن‌ها را در خط جدا یا کادر کد بنویس.

## مشکل‌های شناخته‌شده
- **gitleaks** همه شاخه‌ها را اسکن می‌کند: هیچ رشته رمزی‌شکل در تست ننویسید (از ثابت/const استفاده کنید)، وگرنه `main` هم قرمز می‌شود.
- Force-push به شاخه قدیمی بعد از squash مجاز نیست؛ برای اصلاح، شاخه جدید بسازید.
- `update()`/`create()` لاراول فیلدِ بیرون از `$fillable` را **بی‌صدا** نادیده می‌گیرد (باگ تایید نظر از همین بود). فیلدهای مدیریتی مثل وضعیت نظر عمداً fillable نیستند تا فرم فروشگاه نتواند آن‌ها را بفرستد؛ با متد خود مدل و `forceFill` ذخیره شوند (`ProductComment::approve`).
- QR دوعاملی با `bacon-qr-code` اضافه شد؛ روی هر نصب قدیمی `composer install` لازم است.

## کارهای باز
- کلید واقعی کاوه‌نگار و زرین‌پال، Force HTTPS، محصولات واقعی.
- درگاه ملت و سامان پیاده نشده. `README.md` هنوز پیش‌فرض لاراول است.
- دسترسی هاست به `api.telegram.org` معلوم نیست؛ اگر بسته بود، رله (مثلاً Cloudflare Worker) در تنظیمات تلگرام.
- امنیت: بمباران پیامکی با شماره‌های زیاد (کپچا یا سقف روزانه)، CSP کامل (اسکریپت‌های inline مانع‌اند)، `TRUSTED_PROXIES=*` که فایروال Cloudflare لازم دارد.
