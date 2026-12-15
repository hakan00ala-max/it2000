# راهنمای انتشار سایت it2000 روی سرور واقعی

این راهنما برای کسی نوشته شده که تا امروز سایت را فقط روی Laragon (کامپیوتر خودش) اجرا کرده است.
قدم‌ها را به ترتیب انجام دهید. هر جا دستوری هست، آن را در **ترمینال سرور** بزنید، نه روی کامپیوتر خودتان.

فهرست:

1. [کارهایی که فقط خودتان می‌توانید انجام دهید](#۱-کارهایی-که-فقط-خودتان-میتوانید-انجام-دهید)
2. [هاست اشتراکی یا سرور مجازی (VPS)؟](#۲-هاست-اشتراکی-یا-سرور-مجازی-vps)
3. [نصب روی هاست اشتراکی cPanel](#۳-نصب-روی-هاست-اشتراکی-cpanel)
4. [نصب روی سرور مجازی (VPS اوبونتو)](#۴-نصب-روی-سرور-مجازی-vps-اوبونتو)
5. [تنظیمات داخل پنل مدیریت سایت](#۵-تنظیمات-داخل-پنل-مدیریت-سایت)
6. [بررسی نهایی قبل از باز کردن سایت](#۶-بررسی-نهایی-قبل-از-باز-کردن-سایت)
7. [به‌روزرسانی‌های بعدی](#۷-بهروزرسانیهای-بعدی)
8. [نسخه پشتیبان و بازگردانی](#۸-نسخه-پشتیبان-و-بازگردانی)
9. [اگر خراب شد](#۹-اگر-خراب-شد)
10. [(اختیاری) MySQL روی Laragon](#۱۰-اختیاری-mysql-روی-laragon)

چک‌لیست کوتاه تیک‌زدنی: [deployment-checklist.md](deployment-checklist.md)

---

## ۱. کارهایی که فقط خودتان می‌توانید انجام دهید

این‌ها خرید یا ثبت‌نام به نام شما هستند و از کد ساخته نمی‌شوند:

| کار | توضیح |
|---|---|
| **دامنه** `it2000.ir` | دامنه‌های `.ir` از [nic.ir](https://nic.ir) یا نمایندگی‌هایش ثبت می‌شوند. اگر قبلاً خریده‌اید، فقط باید DNS آن را به هاست جدید وصل کنید (هاست آدرس‌ها را می‌دهد). |
| **هاست یا سرور** | بخش ۲ را ببینید. |
| **گواهی SSL (قفل HTTPS)** | در اغلب هاست‌ها رایگان است (Let's Encrypt / AutoSSL). بدون HTTPS درگاه پرداخت و ورود امن کار نمی‌کند. |
| **کاوه‌نگار** | حساب، شارژ، **کلید API** و **شماره خط ارسال**. |
| **زرین‌پال** | حساب تأییدشده، تعریف درگاه برای دامنه `it2000.ir` و گرفتن **مرچنت‌کد**. زرین‌پال معمولاً برای فعال کردن درگاه، سایت آماده و اطلاعات تماس می‌خواهد. |
| **اینماد (enamad.ir)** | برای اعتماد مشتری و برای بیشتر درگاه‌های بانکی لازم است. بعد از بالا آمدن سایت درخواست بدهید؛ کد نماد را در پنل مدیریت ← «مجوزها» وارد کنید. |
| **ربات تلگرام (اختیاری)** | برای خبر سفارش جدید: توکن از `@BotFather`. سرور ایران به تلگرام دسترسی ندارد؛ در آن صورت «آدرس واسط» در تنظیمات تلگرام پنل لازم است. |

> درگاه‌های ملت و سامان هنوز در کد نوشته نشده‌اند. فعلاً فقط **زرین‌پال** آماده است.
> درگاه‌های مستقیم بانکی معمولاً سرور با IP ایران می‌خواهند و IP باید به بانک اعلام شود.

**هیچ‌کدام از رمزها و کلیدها را در چت، ایمیل یا GitHub نفرستید.** فقط روی خود سرور (فایل `.env`) یا داخل پنل مدیریت سایت وارد کنید.

---

## ۲. هاست اشتراکی یا سرور مجازی (VPS)؟

| | هاست اشتراکی (cPanel / DirectAdmin) | سرور مجازی (VPS) |
|---|---|---|
| مناسب برای | شروع کار، بدون دانش سرور | وقتی فروش زیاد شد یا کنترل کامل خواستید |
| هزینه | کمتر | بیشتر |
| نگهداری سرور | با شرکت هاست | با خودتان (به‌روزرسانی، امنیت) |
| پیشنهاد | **برای شروع همین را بگیرید** | بعداً |

**هنگام خرید هاست این‌ها را از پشتیبانی بپرسید** (اگر یکی نبود، آن هاست را نگیرید):

- [ ] **PHP نسخه 8.3 یا بالاتر** (قابل انتخاب در پنل)
- [ ] **دسترسی ترمینال / SSH** (لاراول بدون آن تقریباً نصب نمی‌شود)
- [ ] **Composer** نصب باشد (یا اجازه نصب `composer.phar`)
- [ ] **MySQL یا MariaDB**
- [ ] **امکان تغییر Document Root** دامنه به پوشه `public` (اگر نبود، راه جایگزین در بخش ۳ هست)
- [ ] **Cron Job** (کار زمان‌بندی‌شده)
- [ ] **SSL رایگان**
- [ ] افزونه‌های PHP: `pdo_mysql`، `mbstring`، `openssl`، `curl`، `fileinfo`، `tokenizer`، `xml`، `ctype`
- [ ] سرور ایران (برای سرعت مشتری داخل ایران و درگاه‌های بانکی)

---

## ۳. نصب روی هاست اشتراکی cPanel

### ۳.۱ ساخت دیتابیس

1. در cPanel بروید به **MySQL® Databases**.
2. یک دیتابیس بسازید (مثلاً `shop`؛ cPanel پیشوند حساب را جلویش می‌گذارد، مثل `it2000ir_shop`).
3. یک کاربر بسازید با **رمز قوی** (دکمه Password Generator). رمز را جایی امن یادداشت کنید.
4. کاربر را به دیتابیس اضافه کنید و **ALL PRIVILEGES** بدهید.

### ۳.۲ آوردن کد روی هاست

**راه پیشنهادی: Git از ترمینال**

مخزن GitHub شما خصوصی است، پس هاست باید اجازه خواندن داشته باشد:

```bash
# در ترمینال cPanel
ssh-keygen -t ed25519 -C "it2000-server" -f ~/.ssh/github_it2000 -N ""
cat ~/.ssh/github_it2000.pub        # این متن را کپی کنید
```

متن را در GitHub ← مخزن it2000 ← **Settings ← Deploy keys ← Add deploy key** بگذارید (تیک Write را نزنید؛ فقط خواندن).

```bash
cat >> ~/.ssh/config <<'CONF'
Host github.com
  IdentityFile ~/.ssh/github_it2000
CONF
cd ~
git clone git@github.com:hakan00ala-max/it2000.git it2000
cd it2000
composer install --no-dev --optimize-autoloader
```

پروژه در `~/it2000` است (بیرون از `public_html`). این خوب است: کد از اینترنت قابل دیدن نیست.

**راه جایگزین (اگر Git یا Composer روی هاست نبود):**
روی Laragon در پوشه پروژه `composer install --no-dev` بزنید، کل پوشه را **بدون** فایل `.env` و **بدون** `database/database.sqlite` زیپ کنید، با File Manager آپلود و Extract کنید. (بعد از این کار، روی Laragon دوباره `composer install` بزنید تا ابزارهای توسعه برگردند.)

### ۳.۳ وصل کردن دامنه به پوشه public

مهم‌ترین قدم امنیتی: اینترنت فقط باید پوشه `public` را ببیند.

- **اگر هاست اجازه می‌دهد** (cPanel ← **Domains** ← دامنه ← Document Root): مسیر را بگذارید `it2000/public`.
- **اگر اجازه نمی‌دهد:** پوشه پروژه را داخل ریشه دامنه بگذارید و فایل `deploy/root.htaccess` را با نام `.htaccess` در ریشه پروژه کپی کنید:
  ```bash
  cp deploy/root.htaccess .htaccess
  ```
  این فایل همه چیز را به `public/` می‌فرستد و فایل‌های محرمانه را می‌بندد.

### ۳.۴ فایل تنظیمات `.env`

```bash
cd ~/it2000
cp deploy/env.production.example .env
php artisan key:generate
```

حالا `.env` را با File Manager (Edit) یا `nano .env` باز کنید و پر کنید:

- `DB_DATABASE`، `DB_USERNAME`، `DB_PASSWORD` ← از قدم ۳.۱
- `ADMIN_NAME`، `ADMIN_MOBILE` (موبایل خودتان)، `ADMIN_PASSWORD` (حداقل ۱۲ کاراکتر)
- اگر سایت پشت Cloudflare است: `TRUSTED_PROXIES=*`

> `APP_KEY` را **هرگز** بعداً عوض نکنید. کلیدهای پیامک و درگاه با آن رمز شده‌اند و دیگر باز نمی‌شوند.
> از این فایل یک نسخه در جای امن (نه GitHub) نگه دارید.

### ۳.۵ ساخت جدول‌ها و مدیر اول

```bash
php artisan config:clear              # مطمئن می‌شود .env تازه خوانده شود
php artisan migrate --force           # ساخت جدول‌ها
php artisan db:seed --force           # نقش‌ها، روش‌های ارسال، درگاه‌ها و مدیر اول
```

حالا **`ADMIN_PASSWORD` را از `.env` پاک کنید** (خالی بگذارید). مدیر ساخته شده و رمز دیگر لازم نیست.

> روی سرور محصول نمونه ساخته نمی‌شود و درگاه «آزمایشی» هم ساخته نمی‌شود.

### ۳.۶ عکس‌ها، کش و دسترسی پوشه‌ها

```bash
php artisan storage:link              # عکس محصولات از اینترنت دیده شوند
php artisan optimize                  # کش تنظیمات و مسیرها (سرعت)
chmod -R 775 storage bootstrap/cache
```

اگر `storage:link` خطا داد (بعضی هاست‌ها symlink را بسته‌اند)، به پشتیبانی هاست بگویید «symlink برای Laravel storage:link» را فعال کنند.

### ۳.۷ کارهای زمان‌بندی‌شده (Cron Jobs)

در cPanel ← **Cron Jobs** دو خط اضافه کنید (`USER` نام کاربری cPanel شماست؛ مسیر php را از پشتیبانی بپرسید، معمولاً `/usr/local/bin/php`):

| زمان | دستور |
|---|---|
| هر دقیقه (`* * * * *`) | `cd /home/USER/it2000 && php artisan schedule:run >> /dev/null 2>&1` |
| هر شب ساعت ۳ (`0 3 * * *`) | `cd /home/USER/it2000 && bash scripts/backup.sh >> storage/logs/backup.log 2>&1` |

خط اول سبدهای رهاشده را علامت می‌زند و جدول‌های موقت را تمیز می‌کند. خط دوم نسخه پشتیبان می‌گیرد.

> فعلاً هیچ کار پس‌زمینه‌ای در صف (queue) نیست، پس «queue worker» لازم نیست.

### ۳.۸ HTTPS

1. cPanel ← **SSL/TLS Status** ← **Run AutoSSL** (یا Let's Encrypt).
2. cPanel ← **Domains** ← **Force HTTPS Redirect** را روشن کنید.
3. در مرورگر `http://it2000.ir` را باز کنید؛ باید خودش به `https://` برود.

بروید به بخش ۵.

---

## ۴. نصب روی سرور مجازی (VPS اوبونتو)

برای Ubuntu 24.04. اگر با لینوکس آشنا نیستید، این کار را به یک مدیر سرور بسپارید و همین بخش را به او بدهید.

### ۴.۱ امنیت اولیه سرور

```bash
adduser deploy && usermod -aG sudo deploy        # کاربر جدا به‌جای root
# کلید SSH کامپیوتر خودتان را به /home/deploy/.ssh/authorized_keys اضافه کنید، بعد:
sudo sed -i 's/^#\?PasswordAuthentication.*/PasswordAuthentication no/' /etc/ssh/sshd_config
sudo sed -i 's/^#\?PermitRootLogin.*/PermitRootLogin no/' /etc/ssh/sshd_config
sudo systemctl restart ssh
sudo ufw allow OpenSSH && sudo ufw allow 'Nginx Full' && sudo ufw enable
sudo apt install -y unattended-upgrades          # نصب خودکار وصله‌های امنیتی
```

### ۴.۲ نصب نرم‌افزارها

```bash
sudo apt update
sudo apt install -y nginx mariadb-server git unzip certbot python3-certbot-nginx \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath php8.3-intl
sudo mysql_secure_installation
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
```

### ۴.۳ دیتابیس

```bash
sudo mysql
```
```sql
CREATE DATABASE it2000 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'it2000'@'localhost' IDENTIFIED BY 'یک-رمز-قوی-اینجا';
GRANT ALL PRIVILEGES ON it2000.* TO 'it2000'@'localhost';
EXIT;
```

### ۴.۴ کد و تنظیمات

```bash
sudo mkdir -p /var/www/it2000 && sudo chown deploy:www-data /var/www/it2000
cd /var/www/it2000
# Deploy key مثل بخش ۳.۲، بعد:
git clone git@github.com:hakan00ala-max/it2000.git .
composer install --no-dev --optimize-autoloader
cp deploy/env.production.example .env && php artisan key:generate
nano .env                                        # DB_* و ADMIN_* را پر کنید
php artisan migrate --force && php artisan db:seed --force
nano .env                                        # ADMIN_PASSWORD را پاک کنید
php artisan storage:link && php artisan optimize
sudo chown -R deploy:www-data storage bootstrap/cache && sudo chmod -R 775 storage bootstrap/cache
```

### ۴.۵ Nginx و SSL

```bash
sudo cp deploy/nginx-it2000.conf /etc/nginx/sites-available/it2000
sudo ln -s /etc/nginx/sites-available/it2000 /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo certbot --nginx -d it2000.ir -d www.it2000.ir   # گواهی رایگان و تمدید خودکار
sudo nginx -t && sudo systemctl reload nginx
```

در `/etc/php/8.3/fpm/php.ini` مقدار `upload_max_filesize = 10M` و `post_max_size = 12M` و `expose_php = Off` بگذارید و `sudo systemctl restart php8.3-fpm`.

### ۴.۶ Cron

```bash
crontab -e
```
```
* * * * * cd /var/www/it2000 && php artisan schedule:run >> /dev/null 2>&1
0 3 * * * cd /var/www/it2000 && bash scripts/backup.sh >> storage/logs/backup.log 2>&1
```

---

## ۵. تنظیمات داخل پنل مدیریت سایت

`https://it2000.ir/admin` را باز کنید و با موبایل و رمز مدیر اول وارد شوید.

1. **رمز را عوض کنید** (سیستم خودش مجبورتان می‌کند).
2. **ورود دو مرحله‌ای** را با Google Authenticator (یا هر برنامه مشابه) راه بیندازید؛ سیستم خودش می‌خواهد. بدون این برنامه روی گوشی نمی‌توانید وارد پنل شوید، پس در صورت تعویض گوشی، اول آن را منتقل کنید.
3. **تنظیمات ← پیامک:** کلید API کاوه‌نگار و خط ارسال را وارد کنید، «ارسال پیامک» را روشن و **«حالت آزمایشی» را خاموش** کنید. دکمه «پیامک آزمایشی» را بزنید و ببینید به موبایلتان می‌رسد.
4. **درگاه‌های پرداخت ← زرین‌پال:** مرچنت‌کد را وارد کنید، **Sandbox خاموش**، درگاه را فعال و پیش‌فرض کنید.
5. **تنظیمات ← تلگرام** (اختیاری): توکن ربات و شناسه چت.
6. اطلاعات فروشگاه، لوگو، شماره تماس، روش‌های ارسال، منوها، دسته‌بندی‌ها و محصولات را وارد کنید.
7. برای هر کارمند دیگر یک حساب جدا با نقش مناسب بسازید (رمز مشترک ممنوع).

---

## ۶. بررسی نهایی قبل از باز کردن سایت

در ترمینال سرور:

```bash
php artisan it2000:check-production
```

این دستور **چیزی را تغییر نمی‌دهد**؛ فقط می‌گوید چه چیزی درست است (✔)، چه چیزی هشدار است (!) و چه چیزی باید حتماً درست شود (✘). از جمله بررسی می‌کند:

- `APP_DEBUG` خاموش، `APP_ENV=production`، آدرس https، کوکی امن، ورود دو مرحله‌ای
- اتصال دیتابیس و اینکه با root وصل نشده باشید
- پیامک واقعی روشن، زرین‌پال با مرچنت‌کد و بدون Sandbox، درگاه آزمایشی خاموش
- لینک عکس‌ها و دسترسی نوشتن پوشه‌ها
- از راه اینترنت: باز شدن صفحه اصلی، هدر HSTS، **دانلود نشدن فایل `.env`**، رفتن http به https

تا وقتی خط قرمز (✘) هست، سایت را اعلام نکنید.

بعد با دست امتحان کنید:

- [ ] ورود مشتری با کد پیامکی روی موبایل واقعی
- [ ] یک خرید واقعی کم‌مبلغ با زرین‌پال، از سبد تا «پرداخت موفق»، و دیدن سفارش در پنل
- [ ] برگشت دادن همان مبلغ از پنل زرین‌پال
- [ ] آپلود یک عکس محصول و دیدنش در سایت

---

## ۷. به‌روزرسانی‌های بعدی

هر بار که تغییری در GitHub به شاخه `main` اضافه (merge) شد:

```bash
cd ~/it2000          # یا /var/www/it2000
bash scripts/deploy.sh
```

اسکریپت به ترتیب: سایت را در حالت «در حال به‌روزرسانی» می‌برد، کد تازه را می‌گیرد، کتابخانه‌ها را نصب می‌کند، **قبل از هر تغییر از دیتابیس پشتیبان می‌گیرد**، جدول‌های جدید را می‌سازد، کش‌ها را تازه می‌کند، سایت را باز می‌کند و در آخر بررسی آمادگی را نشان می‌دهد. هیچ داده‌ای پاک نمی‌کند.

اگر php روی هاست مسیر دیگری دارد:
```bash
PHP=/usr/local/bin/ea-php83 bash scripts/deploy.sh
```

**composer:** اسکریپت خودش آن را پیدا می‌کند: دستور `composer`، یا فایل `~/composer.phar`، یا `composer.phar` در پوشه پروژه. اگر `composer.phar` باشد، تنظیم `allow_url_fopen` را فقط برای همان اجرا روشن می‌کند (روی بیشتر هاست‌های اشتراکی در `php.ini` خاموش است). اگر php یا composer پیدا نشود، اسکریپت **قبل از** بستن سایت و گرفتن کد متوقف می‌شود و سایت دست نمی‌خورد. composer جای دیگری است؟
```bash
COMPOSER_BIN="php $HOME/bin/composer.phar" bash scripts/deploy.sh
```
> روی هاست‌هایی که `proc_open` خاموش است، اسکریپت‌های خود composer اجرا نمی‌شوند («The Process class relies on proc_open»). برای همین `deploy.sh` دستور `composer install` را با `--no-scripts` اجرا می‌کند و تنها کار لازمِ آن‌ها (`package:discover`) را جداگانه با `php artisan` انجام می‌دهد.

> نام متغیر **`COMPOSER_BIN`** است، نه `COMPOSER`. خود Composer متغیر `COMPOSER` را نام فایل `composer.json` می‌داند و با آن خطای «Composer could not find the config file» می‌دهد. اسکریپت شکل قدیمی را هم می‌پذیرد و قبل از اجرای composer پاکش می‌کند.

> هرگز فایل‌ها را مستقیم روی سرور ویرایش نکنید. تغییر همیشه از GitHub بیاید، وگرنه دفعه بعد `git pull` خطا می‌دهد.

---

## ۸. نسخه پشتیبان و بازگردانی

**گرفتن پشتیبان با دست:**
```bash
bash scripts/backup.sh          # دیتابیس + عکس‌ها
bash scripts/backup.sh db       # فقط دیتابیس
```
فایل‌ها در پوشه `backups/` کنار پروژه ساخته می‌شوند و نسخه‌های قدیمی‌تر از ۱۴ روز خودکار حذف می‌شوند.

**مهم:** هر هفته یک نسخه از `backups/` را دانلود کنید و جایی بیرون از سرور نگه دارید. پشتیبانی که فقط روی همان سرور است، با خراب شدن سرور از بین می‌رود.

از فایل `.env` سرور هم یک نسخه جای امن نگه دارید (بدون آن، کلیدهای رمزشده باز نمی‌شوند).

**بازگردانی دیتابیس** ⚠️ این کار داده فعلی دیتابیس را با نسخه پشتیبان **جایگزین** می‌کند. اول از وضع فعلی هم پشتیبان بگیرید:
```bash
bash scripts/backup.sh db                                  # پشتیبان از وضع فعلی
php artisan down
gunzip -c backups/db-2026-12-06_0300.sql.gz | mysql -u DB_USERNAME -p DB_DATABASE
php artisan up
```

**بازگردانی عکس‌ها:**
```bash
tar -xzf backups/uploads-2026-12-06_0300.tar.gz -C storage/app
```

---

## ۹. اگر خراب شد

1. **خطای 500 / صفحه سفید:** آخرین خطاها را ببینید:
   ```bash
   tail -n 50 storage/logs/laravel-$(date +%Y-%m-%d).log
   ```
   **هرگز** برای دیدن خطا `APP_DEBUG=true` نکنید؛ با آن رمزها به همه نشان داده می‌شوند.
2. **بعد از تغییر `.env` اثری ندید:** `php artisan optimize:clear && php artisan optimize`
3. **برگشت به نسخه قبلی کد:**
   ```bash
   git log --oneline -5                  # شناسه نسخه سالم قبلی را پیدا کنید
   git checkout <شناسه-نسخه-سالم>
   composer install --no-dev --optimize-autoloader
   php artisan optimize
   ```
   وقتی مشکل در GitHub درست شد: `git checkout main && bash scripts/deploy.sh`
4. **migration مشکل داشت:** `php artisan migrate:rollback` ⚠️ ممکن است ستون یا جدول (و داده‌اش) را پاک کند. اول پشتیبانی را که `deploy.sh` قبل از migrate گرفته در `backups/` پیدا کنید، بعد تصمیم بگیرید.
5. **سایت در حالت «در حال به‌روزرسانی» ماند:** `php artisan up`
6. **خطای `1071 Specified key was too long; max key length is 1000 bytes` هنگام `migrate`:**
   یعنی هاست جدول‌ها را با موتور قدیمی MyISAM می‌سازد. کد از این نسخه به بعد همیشه InnoDB می‌خواهد
   (`DB_ENGINE=InnoDB` در `.env`، اگر نباشد هم همین پیش‌فرض است). کارها به ترتیب:
   ```bash
   git pull origin main
   php artisan config:clear
   php artisan migrate:status            # کدام migration ها ثبت شده‌اند؟
   ```
   اجرای ناموفق قبلی ممکن است چند جدول نیمه‌کاره (مثل `users` و `migrations`) گذاشته باشد و migrate دوباره
   خطای «already exists» بدهد. **فقط اگر دیتابیس تازه و خالی است** (هنوز هیچ سفارش و محصول واقعی ندارد)
   می‌توانید همه جدول‌ها را پاک کنید و از اول بسازید:
   ```bash
   php artisan db:wipe --force           # ⚠️ همه جدول‌های این دیتابیس پاک می‌شوند
   php artisan migrate --force
   php artisan db:seed --force
   ```
   اگر باز هم همین خطا آمد ولی عدد آن **767 bytes** بود، MySQL/MariaDB هاست خیلی قدیمی است: در `.env` بنویسید
   `DB_DEFAULT_STRING_LENGTH=191`، دوباره `php artisan config:clear` و مراحل بالا را تکرار کنید (یا از هاست نسخه جدیدتر بخواهید).
   برای اطمینان: `php artisan it2000:check-production --skip-http` باید «همه جدول‌ها InnoDB هستند» را نشان دهد.

---

## ۱۰. (اختیاری) MySQL روی Laragon

سرور واقعی MySQL دارد ولی Laragon شما با SQLite کار می‌کند. کد روی هر دو تست شده است. اگر می‌خواهید روی کامپیوتر هم دقیقاً مثل سرور باشد:

1. در Laragon دکمه **Start All** (MySQL هم روشن می‌شود).
2. **Database** ← در HeidiSQL روی اتصال راست‌کلیک ← Create new ← Database ← نام `it2000` با collation `utf8mb4_unicode_ci`.
3. در `.env` پروژه:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=it2000
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   (روی کامپیوتر خودتان root بدون رمز اشکالی ندارد؛ روی سرور هرگز.)
4. در ترمینال Laragon: `php artisan migrate --seed` و `php artisan optimize:clear`

> داده‌های SQLite فعلی به MySQL منتقل نمی‌شوند؛ دیتابیس جدید خالی (با داده نمونه) شروع می‌شود. فایل `database/database.sqlite` دست نمی‌خورد و با برگرداندن `DB_CONNECTION=sqlite` دوباره همان قبلی را دارید.
>
> اگر محصولات واقعی را روی Laragon وارد کرده‌اید و می‌خواهید همان‌ها به سرور بروند، قبل از نصب بگویید تا ابزار انتقال آماده شود.
