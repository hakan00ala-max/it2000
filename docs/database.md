# مستندات دیتابیس فروشگاه it2000

این سند ساختار دیتابیس فروشگاه را به زبان ساده توضیح می‌دهد: چه جدول‌هایی داریم، هر جدول چه ستون‌هایی دارد، جدول‌ها چطور به هم وصل‌اند، و چه چیزهایی جلوی داده‌ی تکراری یا ناسازگار را می‌گیرد.

> **قرارداد مهم:** همه‌ی مبلغ‌ها عدد صحیح و به **تومان** ذخیره می‌شوند (نه اعشاری، نه ریال). فقط هنگام ارسال به درگاه بانکی به ریال تبدیل می‌شود (`payments.amount_sent_to_gateway`).

---

## ۱. فهرست جداول (نسبت به درخواست کارفرما)

| درخواست | جدول در پروژه | وضعیت |
|---|---|---|
| Users | `customers` (مشتری‌ها، ورود با کد پیامکی) + `addresses` | موجود بود |
| Products | `products` | موجود بود |
| Categories | `categories` (درختی با `parent_id`) | موجود بود |
| Brands | `brands` | موجود بود |
| Product Specifications | `attributes` + `attribute_options` + `product_attribute_values` | موجود بود |
| Product Images | `product_images` | موجود بود |
| Orders | `orders` + `order_status_histories` + `order_notes` | موجود بود |
| Order Items | `order_items` | موجود بود |
| Payments | `payments` + `payment_gateways` + `payment_errors` + `refunds` | موجود بود |
| **Discounts** | **`discounts` + `discount_targets` + `discount_usages`** | **ساخته شد** |
| Shipping | `shipping_methods` + `shipments` | موجود بود |
| Inventory | `products.stock_quantity` + `stock_movements` + رزرو هنگام پرداخت (`orders.stock_reserved_until`) | موجود بود؛ رزرو **جدید** |
| Admin Users | `staff_users` + `login_attempts` | موجود بود |
| Roles | `roles` | موجود بود |
| Permissions | `permissions` + `role_permission` | موجود بود |
| Activity Logs | `audit_logs` | موجود بود |

جدول‌های دیگر پروژه: `carts`، `cart_items`، `otp_codes`، `product_related`، `price_histories`، `product_comments`، `articles`، `article_categories`، `banners`، `licenses`، `used_items`، `used_item_images`، `settings`، `menu_items`، `message_templates`، `message_logs`، `page_views`، `click_events`، `contact_messages`، و جدول‌های سیستمی لاراول (`sessions`، `cache`، `jobs`، `password_reset_tokens`).

**دربارهٔ جدول `users`:** این جدول پیش‌فرض لاراول است و برنامه از آن استفاده نمی‌کند (مشتری‌ها در `customers` و مدیران در `staff_users` هستند). حذفش نکردم؛ اگر بخواهید، در یک مرحله‌ی جدا و با تأیید شما حذف می‌شود.

---

## ۲. نمودار ارتباط جداول (ERD)

```mermaid
erDiagram
    customers ||--o{ addresses : has
    customers ||--o{ orders : places
    customers ||--o{ carts : owns
    customers ||--o{ product_comments : writes
    carts ||--o{ cart_items : contains
    cart_items }o--|| products : refers

    categories ||--o{ categories : parent_of
    categories ||--o{ products : groups
    brands ||--o{ products : makes
    categories ||--o{ attributes : defines
    attributes ||--o{ attribute_options : allows
    products ||--o{ product_attribute_values : has
    attributes ||--o{ product_attribute_values : describes
    products ||--o{ product_images : shows
    products ||--o{ price_histories : logs
    products ||--o{ stock_movements : moves
    products ||--o{ product_related : links

    orders ||--o{ order_items : contains
    order_items }o--o| products : snapshot_of
    orders ||--o{ payments : paid_by
    payment_gateways ||--o{ payments : processes
    payments ||--o{ payment_errors : logs
    orders ||--o{ refunds : refunds
    orders ||--o| shipments : shipped_by
    shipping_methods ||--o{ shipments : uses
    shipping_methods ||--o{ orders : chosen_for
    orders ||--o{ order_status_histories : tracks
    orders ||--o{ order_notes : notes
    orders }o--o| discounts : uses
    discounts ||--o{ discount_targets : applies_to
    discounts ||--o{ discount_usages : used_in
    orders ||--o{ discount_usages : records

    roles ||--o{ staff_users : assigns
    roles ||--o{ role_permission : grants
    permissions ||--o{ role_permission : granted
    staff_users ||--o{ audit_logs : performs
    staff_users ||--o{ orders : assigned

    customers {
        bigint id PK
        varchar mobile UK
        varchar first_name
        varchar last_name
        enum status
        timestamp deleted_at
    }
    products {
        bigint id PK
        bigint category_id FK
        bigint brand_id FK
        varchar slug UK
        varchar sku UK
        enum status
        bigint price
        bigint sale_price
        int stock_quantity
        timestamp deleted_at
    }
    orders {
        bigint id PK
        varchar order_number UK
        bigint customer_id FK
        bigint discount_id FK
        enum status
        enum payment_status
        bigint grand_total
    }
    order_items {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        varchar product_name
        bigint unit_price
        int quantity
    }
    payments {
        bigint id PK
        bigint order_id FK
        bigint gateway_id FK
        varchar authority
        varchar ref_id
        enum status
    }
    discounts {
        bigint id PK
        varchar code UK
        enum type
        bigint value
        int usage_limit
        int used_count
    }
    staff_users {
        bigint id PK
        bigint role_id FK
        varchar mobile UK
        varchar email UK
        varchar password
    }
```

---

## ۳. فیلدهای هر جدول، کلیدها و نوع داده

علامت‌ها: **PK** = کلید اصلی، **FK** = کلید خارجی، **UK** = یکتا (تکراری نمی‌پذیرد)، **N** = می‌تواند خالی باشد.

### مشتری‌ها و کاربران
**customers** — مشتری‌های فروشگاه
| ستون | نوع | توضیح |
|---|---|---|
| id | bigint PK | |
| first_name, last_name | varchar N | |
| mobile | varchar(11) UK | شماره موبایل، شناسه‌ی ورود |
| mobile_verified_at | timestamp N | |
| email | varchar N | |
| status | enum(active, suspended) | |
| last_activity_at | timestamp N | |
| created_at, updated_at, deleted_at | timestamp | حذف نرم |

**addresses**: `id` PK، `customer_id` FK→customers (با حذف مشتری حذف می‌شود)، `receiver_name`، `receiver_mobile(11)`، `province`، `city`، `address` text، `postal_code(10)` N، `is_default` bool.

**otp_codes**: `id`، `mobile` (index)، `code_hash` (کد به صورت هش، نه متن ساده)، `purpose` enum، `expires_at`، `attempts`، `ip`، `used_at`.

### مدیران، نقش‌ها و دسترسی‌ها
**staff_users** — کاربران پنل مدیریت
| ستون | نوع | توضیح |
|---|---|---|
| id | bigint PK | |
| name | varchar | |
| mobile | varchar(11) UK | |
| email | varchar UK N | |
| password | varchar | هش bcrypt |
| role_id | FK→roles | حذف نقشِ دارای کاربر ممکن نیست (restrict) |
| status | enum(active, disabled) | به‌جای حذف، غیرفعال می‌شود |
| must_change_password | bool | |
| two_factor_secret | text N | رمزنگاری‌شده |
| two_factor_confirmed_at, last_login_at | timestamp N | |
| last_login_ip | varchar(45) N | |

**roles**: `id`، `code` UK، `title`. **permissions**: `id`، `code` UK، `title`.
**role_permission**: کلید اصلی ترکیبی (`role_id`, `permission_id`)، هر دو FK با حذف آبشاری؛ پس یک دسترسی دو بار به یک نقش داده نمی‌شود.
**login_attempts**: `identifier` (index)، `ip`، `success`، `user_agent`، `created_at`.

### کاتالوگ
**categories**: `id`، `parent_id` FK→categories N (با حذف والد، خالی می‌شود)، `name`، `slug` UK، `image`، `is_active`، `show_in_menu`، `sort_order`.

**brands**: `id`، `name` (**UK جدید**)، `slug` UK، `logo`، `is_active`، `sort_order`.

**products**
| ستون | نوع | توضیح |
|---|---|---|
| id | bigint PK | |
| category_id | FK→categories | restrict: دسته‌ی دارای کالا حذف نمی‌شود |
| brand_id | FK→brands N | با حذف برند خالی می‌شود (پنل هم جلوی حذف برند دارای کالا را می‌گیرد) |
| name | varchar | |
| slug | varchar UK | آدرس صفحه |
| sku | varchar UK N | کد کالا |
| short_description, description | text N | |
| status | enum(draft, active, archived) | |
| is_sellable, is_featured | bool | |
| price, cost_price, sale_price | bigint unsigned (تومان) | قیمت منفی ممکن نیست |
| sale_starts_at, sale_ends_at | timestamp N | |
| stock_quantity | int | موجودی فعلی |
| low_stock_threshold | int N | |
| warranty_months, warranty_provider, warranty_terms | | گارانتی |
| allow_share, allow_comments, view_count | | |
| deleted_at | timestamp N | حذف نرم |

**product_images**: `id`، `product_id` FK (آبشاری)، `path`، `alt`، `sort_order`، `is_main`. **جدید:** یکتا روی (`product_id`, `path`).

**مشخصات فنی (Product Specifications)** به شکل EAV ذخیره می‌شود تا هر دسته مشخصات خودش را داشته باشد:
- **attributes**: `id`، `category_id` FK N، `name`، `type` enum(text, number, select)، `is_filterable`، `sort_order`.
- **attribute_options**: `id`، `attribute_id` FK، `value`، `sort_order`. **جدید:** یکتا روی (`attribute_id`, `value`).
- **product_attribute_values**: کلید اصلی ترکیبی (`product_id`, `attribute_id`)، `value`. هر کالا برای هر مشخصه فقط یک مقدار دارد.

**product_related**: کلید ترکیبی (`product_id`, `related_product_id`)، `type`.
**price_histories**: `product_id`، `old_price`، `new_price`، `old_sale_price`، `new_sale_price`، `change_percent`، `changed_by` FK→staff_users، `reason`.

### انبار (Inventory)
- عدد موجودی در `products.stock_quantity` است.
- هر تغییر موجودی یک سطر در **stock_movements** می‌سازد: `product_id` FK، `change` (مثبت/منفی)، `quantity_after`، `reason` enum(order, manual, return, import)، `order_id` N (**index جدید**)، `staff_id` FK N، `created_at`.
- با جمع ستون `change` می‌شود موجودی را بازسازی و با `stock_quantity` مقایسه کرد (بخش ۹).

#### رزرو موجودی هنگام پرداخت (جدید)
- **افزودن به سبد و ثبت سفارش چیزی رزرو نمی‌کنند** و سبد مشتری تا پرداخت موفق خالی نمی‌شود.
- وقتی مشتری به درگاه فرستاده می‌شود (از سبد یا از «سفارش‌های من»)، کالاهای همان سفارش **۲۰ دقیقه** رزرو می‌شوند: `orders.stock_reserved_until = now + 20 دقیقه`. این کار در `StockService::reserve` داخل یک transaction و با قفل سطری (`lockForUpdate`) روی کالاها و سفارش انجام می‌شود. مدت رزرو هرگز از مهلت درگاه کمتر نیست (`config/it2000.php` → `stock.reservation_minutes` و `stock.gateway_window_minutes`).
- **موجودی قابل فروش** = `stock_quantity` منهای جمع `order_items.quantity` سفارش‌هایی که `status = pending_payment`، `payment_status <> paid` و `stock_reserved_until > now` دارند. همین عدد در کارت کالا، صفحه‌ی کالا، فیلتر «فقط کالاهای موجود»، سبد، ثبت سفارش و شروع پرداخت به کار می‌رود.
- رزروهای **خودِ مشتری** جلوی خودش را نمی‌گیرند (می‌تواند دوباره از سبد یا «سفارش‌های من» پرداخت کند). وقتی پرداخت سفارش تازه‌ای را شروع می‌کند، رزرو سفارش‌های پرداخت‌نشده‌ی قبلی‌اش آزاد می‌شود.
- **آزاد شدن رزرو:** پرداخت ناموفق یا لغو در درگاه (مگر تلاش تازه‌تری برای همان سفارش در جریان باشد)، خطای اتصال به درگاه، لغو سفارش در پنل، پرداخت موفق، یا **پایان ۲۰ دقیقه**. پایان مهلت به cron نیاز ندارد: زمانِ گذشته خودبه‌خود دیگر شمرده نمی‌شود.
- `stock_quantity` فقط بعد از تأیید پرداخت و فقط یک بار کم می‌شود (قفل روی `payments` + بررسی `status = success`).
- **مهلت پرداخت سفارش:** سفارش پرداخت‌نشده تا ۲۴ ساعت بعد از ثبت قابل پرداخت است (`orders.pay_within_hours`). بعد از آن `Order::isPayable()` آن را رد می‌کند؛ کار زمان‌بندی‌شده‌ی `expire-unpaid-orders` (هر ۱۰ دقیقه) وضعیتش را «لغوشده» می‌کند. سفارشی که رزرو فعال دارد لغو نمی‌شود.
- **پرداخت دیررس** (بعد از پایان رزرو یا لغو سفارش): موجودی دوباره با قفل بررسی می‌شود.
  - اگر هنوز کالا هست ← سفارش عادی پرداخت می‌شود.
  - اگر کالا نیست ← از موجودی **هیچ چیزی کم نمی‌شود** (منفی نمی‌شود)، `payment_status = paid`، `status = reviewing`، `payment_issue = out_of_stock`.
  - اگر سفارش لغو شده بود ← `payment_status = paid`، وضعیت «لغوشده» می‌ماند، `payment_issue = order_canceled`.
  - پرداخت دوم برای سفارشی که قبلاً پرداخت شده ← `payment_issue = duplicate_payment`، موجودی دست نمی‌خورد.
  - در هر سه حالت یادداشت هشدار روی سفارش، پیام تلگرام به مدیر (اگر تلگرام روشن باشد)، پیام درست به مشتری در صفحه‌ی نتیجه و «سفارش‌های من»، و فرم «ثبت بازپرداخت» در پنل فعال است. فیلتر «پرداخت نیازمند بررسی» در فهرست سفارش‌ها این موارد را نشان می‌دهد.
- **لغو سفارش در پنل** دقیقاً همان مقداری را به انبار برمی‌گرداند که آن سفارش در `stock_movements` کم کرده بود (برای پرداخت دیررسِ بدون موجودی، صفر).

### سبد خرید، سفارش و ارسال
**carts**: `customer_id` FK N، `session_token` (index)، `status` enum(active, converted, abandoned)، `followup_status`، `last_activity_at`.
**cart_items**: `cart_id` FK، `product_id` FK، `quantity`؛ یکتا روی (`cart_id`, `product_id`).

**orders**
| ستون | نوع | توضیح |
|---|---|---|
| id | bigint PK | |
| order_number | varchar UK | شماره‌ی سفارش برای مشتری |
| customer_id | FK→customers | restrict |
| status | enum (۱۰ وضعیت) | pending_payment … delivered / canceled / refunded |
| payment_status | enum(unpaid, paid, failed, refunded) | |
| subtotal, discount_total, tax_total, grand_total | bigint (تومان) | هزینه‌ی ارسال پس‌کرایه است و جزو جمع نیست |
| discount_id | FK→discounts N | **جدید** |
| discount_code | varchar(50) N | **جدید** — کپی کد، حتی اگر تخفیف بعداً حذف شود |
| shipping_method_id | FK N | |
| ship_* | | **کپی** آدرس در لحظه‌ی خرید (تغییر آدرس مشتری سفارش قدیمی را عوض نمی‌کند) |
| assigned_staff_id | FK→staff_users N | |
| customer_note | text N | |
| paid_at, created_at, updated_at | timestamp | |
| stock_reserved_until | timestamp N | **جدید** — تا این زمان کالاهای سفارش برای پرداخت رزرو است؛ NULL = رزروی نیست |
| payment_issue | varchar(30) N | **جدید** — `order_canceled`، `out_of_stock` یا `duplicate_payment`: پرداخت تأییدشده‌ای که به سفارش عادی تبدیل نشد و باید بازپرداخت یا هماهنگ شود |

**order_items**: `order_id` FK (آبشاری)، `product_id` FK N (اگر کالا حذف شود خالی می‌شود)، `product_name`، `unit_price`، `unit_sale_price`، `quantity`، `line_total`. نام و قیمت **کپی** می‌شوند تا تغییر قیمت بعدی، فاکتور قدیمی را عوض نکند.

**order_status_histories**: تاریخچه‌ی تغییر وضعیت (`from_status`، `to_status`، `staff_id`، `note`).
**order_notes**: یادداشت داخلی کارمندان.

**shipping_methods**: `code` UK، `title`، `description`، `is_active`، `sort_order`.
**shipments**: `order_id` FK، `method_id` FK N، `status` enum، `tracking_code`، `courier_name`، `courier_mobile`، `pickup_*`، `shipped_at`، `delivered_at`.

### پرداخت
**payment_gateways**: `code` UK، `title`، `is_active`، `is_default`، `credentials` (رمزنگاری‌شده با APP_KEY)، `last_check_*`.
**payments**
| ستون | نوع | توضیح |
|---|---|---|
| id | PK | |
| order_id | FK→orders | |
| gateway_id | FK→payment_gateways | |
| amount_toman | bigint | |
| amount_sent_to_gateway | bigint | به ریال |
| status | enum(initiated, success, failed) | |
| authority | varchar N | شناسه‌ی تراکنش از درگاه. **جدید:** یکتا با `gateway_id` |
| ref_id | varchar N | کد پیگیری بانک. **جدید:** یکتا با `gateway_id` |
| tracking_code, card_pan_masked | varchar N | فقط شماره کارت ماسک‌شده |
| paid_at, verified_at, created_at | timestamp | |

**payment_errors**: خطاهای درگاه. **refunds**: بازپرداخت‌ها (`amount`، `reason`، `status`، `staff_id`).

### تخفیف‌ها (جدید)
**discounts**
| ستون | نوع | توضیح |
|---|---|---|
| id | PK | |
| code | varchar(50) UK N | کد تخفیف؛ خالی یعنی تخفیف خودکار |
| title | varchar | |
| type | enum(percent, fixed) | درصدی یا مبلغ ثابت |
| value | bigint | درصد (۱ تا ۱۰۰) یا تومان |
| max_discount_amount | bigint N | سقف تخفیف درصدی |
| min_order_amount | bigint N | حداقل مبلغ سبد |
| starts_at, ends_at | timestamp N | بازه‌ی اعتبار |
| usage_limit | int N | کل دفعات استفاده |
| usage_limit_per_customer | int N | |
| used_count | int | شمارنده (مرجع اصلی: discount_usages) |
| is_active | bool | |
| created_by | FK→staff_users N | |
| deleted_at | timestamp N | حذف نرم |

**discount_targets**: `discount_id` FK، `target_type` enum(product, category, brand)، `target_id`؛ یکتا روی هر سه. اگر هیچ سطری نداشته باشد، تخفیف روی کل سبد است.

**discount_usages**: `discount_id` FK (restrict)، `order_id` FK، `customer_id` FK N، `amount`، `created_at`؛ یکتا روی (`discount_id`, `order_id`).

**orders.coupon_amount** (جدید): مبلغی که کد تخفیف کم کرده (تومان). `discount_total` = تخفیف حراج + این مبلغ.

> **چرخهٔ کد تخفیف:** مشتری کد را در سبد یا صفحهٔ پرداخت وارد می‌کند و کد در session نگه داشته می‌شود. هر بار که جمع سبد حساب می‌شود، کد دوباره بررسی می‌شود (فعال بودن، تاریخ، سقف کل، سقف هر مشتری، حداقل سبد، کالاهای مشمول). هنگام ثبت سفارش، کد با قفل سطری دوباره بررسی و مبلغش روی سفارش کپی می‌شود. **استفاده فقط بعد از تأیید پرداخت شمرده می‌شود** (در همان تراکنش تأیید پرداخت)، پس سفارش‌های پرداخت‌نشده سهمیهٔ کد را مصرف نمی‌کنند. اگر سفارش پرداخت‌شده لغو شود، استفاده برمی‌گردد. کد تخفیف هیچ‌وقت مبلغ قابل پرداخت را کمتر از ۱٬۰۰۰ تومان نمی‌کند (حداقل مبلغ درگاه).

### گزارش فعالیت (Activity Logs)
**audit_logs**: `staff_id` FK N، `action` (index)، `subject_type` + `subject_id` (**index جدید**)، `old_values` و `new_values` (JSON)، `ip`، `user_agent`، `created_at` (**index جدید**). هر ساخت/ویرایش/حذف در پنل مدیریت اینجا ثبت می‌شود.

### محتوا و سیستم
`articles`، `article_categories`، `banners`، `licenses`، `product_comments`، `used_items`، `used_item_images`، `settings` (کلیدهای حساس با `is_encrypted`)، `menu_items`، `message_templates`، `message_logs`، `page_views`، `click_events`، `contact_messages`.

---

## ۴. محدودیت‌ها و اعتبارسنجی داده‌ها

دو لایه داریم: **دیتابیس** (آخرین خط دفاع) و **فرم‌های لاراول** (پیام خطای فارسی به کاربر).

| قانون | کجا اعمال می‌شود |
|---|---|
| موبایل ۱۱ رقمی و یکتا | `customers.mobile` UK + اعتبارسنجی فرم ورود |
| slug کالا، دسته، برند، مقاله یکتا | UK در دیتابیس |
| SKU یکتا | UK |
| نام برند تکراری نباشد | UK جدید |
| کد تخفیف یکتا، فقط حروف/عدد/خط تیره | UK + فرم پنل (`DiscountController`) |
| درصد تخفیف بین ۱ تا ۱۰۰ | فرم پنل (`DiscountController`) |
| تاریخ پایان تخفیف بعد از شروع | فرم پنل (`DiscountController`) |
| قیمت و موجودی منفی نباشد | ستون‌های unsigned + `min:0` در فرم کالا |
| یک کالا دو بار در یک سبد نباشد | UK (`cart_id`, `product_id`) |
| یک تراکنش بانکی دو بار ثبت نشود | UK (`gateway_id`, `authority`) و (`gateway_id`, `ref_id`) |
| یک تخفیف دو بار روی یک سفارش حساب نشود | UK (`discount_id`, `order_id`) |
| وضعیت‌ها فقط مقادیر مجاز | ستون‌های enum |

---

## ۵. Indexهای موردنیاز

Index مثل فهرست کتاب است: دیتابیس بدون خواندن کل جدول، سطر مورد نظر را پیدا می‌کند.

| جدول | Index | برای چه |
|---|---|---|
| products | (`category_id`, `status`) **جدید** | صفحه‌ی دسته |
| products | (`brand_id`, `status`) **جدید** | فیلتر برند |
| products | `price` **جدید** | فیلتر حداقل/حداکثر قیمت و مرتب‌سازی |
| products | (`status`, `is_sellable`) | فهرست کالاهای فعال |
| orders | (`customer_id`, `created_at`) **جدید** | «سفارش‌های من» |
| orders | (`payment_status`, `created_at`) **جدید** | گزارش فروش |
| orders | (`status`, `created_at`) | فهرست سفارش‌ها در پنل |
| orders | (`status`, `stock_reserved_until`) **جدید** | جمع رزروهای فعال برای «موجودی قابل فروش» |
| order_items | `product_id` **جدید** | گزارش پرفروش‌ها |
| payments | (`order_id`, `status`) **جدید** | پیدا کردن پرداخت موفق یک سفارش |
| payments | `authority` | بازگشت از درگاه |
| stock_movements | `order_id`، (`product_id`, `created_at`) **جدید** | تاریخچه‌ی انبار |
| audit_logs | (`subject_type`, `subject_id`)، `created_at` **جدید** | «چه کسی این کالا را تغییر داد؟» |
| carts | (`customer_id`, `status`) **جدید** | سبد فعال مشتری |
| discounts | (`is_active`, `starts_at`, `ends_at`) | تخفیف‌های فعال |

---

## ۶. ملاحظات کارایی و توسعه‌پذیری

- **SQLite فقط برای توسعه.** روی سرور اصلی از MySQL 8 یا MariaDB 10.6+ استفاده کنید؛ قفل سطری (`lockForUpdate`) که برای جلوگیری از فروش بیش از موجودی استفاده شده، در SQLite کل دیتابیس را قفل می‌کند.
- **جدول‌های پرحجم:** `page_views`، `click_events`، `audit_logs`، `message_logs`، `login_attempts` سریع بزرگ می‌شوند. سیاست پاک‌سازی بخش ۸ را اجرا کنید.
- **شمارنده‌ی بازدید** (`view_count`) در هر بازدید یک UPDATE روی جدول کالا می‌زند. اگر ترافیک زیاد شد، بازدیدها را در cache جمع کنید و دوره‌ای ذخیره کنید.
- **فیلتر مشخصات** روی `product_attribute_values.value` (متن) است. با بیش از چند ده هزار کالا، بهتر است مقدار عددی جدا ذخیره شود یا از جست‌وجوی تخصصی (Meilisearch) استفاده شود.
- **چند انبار:** فعلاً یک عدد موجودی داریم. اگر چند انبار یا شعبه اضافه شد، جدول `warehouses` و `warehouse_stock` لازم است؛ `stock_movements` آماده‌ی این تغییر است.
- **رزرو موجودی:** موجودی هنگام پرداخت موفق کم می‌شود، نه هنگام ثبت سفارش؛ در فاصله‌ی رفتن به درگاه تا برگشت، کالا با `orders.stock_reserved_until` رزرو است (بخش ۳، «رزرو موجودی هنگام پرداخت»). رزروها هنگام خواندن از روی `order_items` جمع زده می‌شوند و جدول یا ستون شمارنده‌ی جدایی ندارند، پس هیچ‌وقت با واقعیت ناهمخوان نمی‌شوند.

---

## ۷. استراتژی Migration

1. **هیچ وقت migration اجراشده را ویرایش نکنید.** برای هر تغییر یک فایل جدید بسازید: `php artisan make:migration add_x_to_y_table`.
2. **فقط افزودنی:** ستون جدید باید `nullable` یا دارای `default` باشد تا روی داده‌ی موجود خطا ندهد.
3. **حذف یا تغییر نام ستون در سه مرحله:** (الف) ستون جدید اضافه شود، (ب) کد هر دو را بخواند/بنویسد و داده منتقل شود، (ج) در انتشار بعدی ستون قدیمی حذف شود (با تأیید).
4. **قبل از هر migration روی سرور اصلی:** نسخه‌ی پشتیبان بگیرید: `mysqldump -u USER -p DBNAME > backup-$(date +%F).sql`.
5. روی سرور فقط `php artisan migrate --force` اجرا شود. **دستورهای `migrate:fresh`، `migrate:reset` و `db:wipe` همه‌ی داده‌ها را پاک می‌کنند؛ هرگز روی سرور اصلی اجرا نشوند.**
6. هر migration باید متد `down()` درست داشته باشد و در تست، rollback و اجرای دوباره‌اش بررسی شود (`tests/Feature/DatabaseSchemaTest.php`).
7. کلید یکتای جدید روی جدول پر: migration این PR اول بررسی می‌کند داده‌ی تکراری وجود ندارد؛ اگر داشت، آن کلید را اضافه نمی‌کند و در لاگ هشدار می‌نویسد. پیدا کردن تکراری‌ها:
   ```sql
   SELECT gateway_id, authority, COUNT(*) FROM payments
   WHERE authority IS NOT NULL GROUP BY gateway_id, authority HAVING COUNT(*) > 1;
   ```

---

## ۸. سیاست حذف و نگهداری اطلاعات

| داده | روش حذف | مدت نگهداری پیشنهادی |
|---|---|---|
| مشتری | حذف نرم (`deleted_at`)؛ سفارش‌هایش می‌مانند | تا درخواست مشتری؛ بعد اطلاعات شخصی ناشناس شود |
| کالا | حذف نرم؛ در فاکتورهای قدیمی نام و قیمت کپی‌شده می‌ماند | دائمی |
| برند / دسته | اگر کالا دارد، پنل اجازه‌ی حذف نمی‌دهد؛ غیرفعال کنید | دائمی |
| سفارش، پرداخت، بازپرداخت | **هرگز حذف نشود** (سند مالی) | حداقل ۱۰ سال (الزام مالیاتی) |
| کاربر مدیر | حذف نمی‌شود، `status = disabled` | دائمی (برای ردیابی audit) |
| تخفیف | حذف نرم؛ تخفیفِ استفاده‌شده با restrict محافظت می‌شود | دائمی |
| audit_logs | حذف نشود | حداقل ۲ سال |
| otp_codes | حذف خودکار | ۲۴ ساعت |
| login_attempts | حذف خودکار | ۹۰ روز |
| page_views / click_events | حذف یا خلاصه‌سازی | ۱۸۰ روز |
| سبدهای رهاشده | حذف | ۹۰ روز |
| message_logs | حذف | ۱ سال |

برای حذف خودکار می‌شود یک دستور زمان‌بندی‌شده (Scheduler) اضافه کرد؛ این کار هنوز انجام نشده و قبل از ساخت آن از شما تأیید می‌گیرم چون داده حذف می‌کند.

---

## ۹. جلوگیری از داده‌ی تکراری و ناسازگار

- **کلیدهای یکتا** در بخش ۴.
- **تراکنش و قفل سطری:** ثبت سفارش (`OrderService`) و تأیید پرداخت (`PaymentService::finalize`) داخل `DB::transaction` با `lockForUpdate` اجرا می‌شوند.
- **عملیات تکرارپذیر (idempotent):** اگر بانک دو بار به سایت برگردد، `finalize` پرداختِ `success` را دوباره پردازش نمی‌کند.
- **کپی اطلاعات در لحظه‌ی خرید (snapshot):** نام و قیمت کالا، آدرس و کد تخفیف روی سفارش کپی می‌شوند.
- **بررسی دوره‌ای انبار:**
  ```sql
  -- کالاهایی که موجودی‌شان با تاریخچه نمی‌خواند
  SELECT p.id, p.name, p.stock_quantity, m.quantity_after
  FROM products p
  JOIN stock_movements m ON m.id = (SELECT MAX(id) FROM stock_movements WHERE product_id = p.id)
  WHERE p.stock_quantity <> m.quantity_after;
  ```

---

## ۱۰. سناریوهایی که می‌توانند داده را ناسازگار کنند

| # | سناریو | پیامد | وضعیت فعلی | پیشنهاد |
|---|---|---|---|---|
| ۱ | دو مشتری هم‌زمان آخرین عدد یک کالا را می‌خرند | فروش بیش از موجودی | هنگام رفتن به درگاه کالا ۲۰ دقیقه با قفل رزرو می‌شود و نفر دوم پیام «رزرو شده» می‌گیرد. اگر پرداخت بعد از پایان رزرو برسد و کالا نباشد، از موجودی کم نمی‌شود (منفی نمی‌شود) و سفارش با `payment_issue = out_of_stock` برای بازپرداخت علامت می‌خورد | — |
| ۲ | بانک دو بار callback می‌فرستد یا مشتری صفحه را رفرش می‌کند | دو بار کم شدن موجودی یا دو پرداخت | محافظت با قفل + بررسی `status === success` + **کلید یکتای جدید روی authority و ref_id** | — |
| ۳ | پرداخت موفق بعد از لغو سفارش (کاربر دیر برمی‌گردد) | پول گرفته شده ولی سفارش لغو است | `payment_status = paid` و `payment_issue = order_canceled` می‌شود، موجودی دست نمی‌خورد، یادداشت و پیام تلگرام به مدیر می‌رود، مشتری پیام بازگشت وجه می‌بیند و بازپرداخت از پنل ممکن است (فیلتر «پرداخت نیازمند بررسی») | — |
| ۳ب | سفارش پرداخت‌نشده هیچ‌وقت منقضی نشود | پرداخت سفارش قدیمی با قیمت و موجودی قدیم | مهلت ۲۴ ساعت (`Order::isPayable`) + لغو خودکار با کار زمان‌بندی‌شده؛ شروع پرداخت قیمت و موجودی را دوباره چک می‌کند | — |
| ۴ | حذف برندی که کالا دارد | کالاها بی‌برند می‌شوند | پنل اجازه نمی‌دهد. اما کالاهای **حذف‌نرم‌شده** شمرده نمی‌شوند و برندشان خالی می‌شود | بررسی با `withTrashed()` |
| ۵ | حذف دسته‌ای که کالا دارد | خطای دیتابیس | FK با restrict + پیام پنل | — |
| ۶ | تغییر قیمت بعد از سفارش | فاکتور قدیمی عوض شود | قیمت روی `order_items` کپی شده | — |
| ۷ | تغییر قیمت وقتی کالا در سبد است | مشتری قیمت قدیم را ببیند | سبد هنگام نمایش قیمت را دوباره از کالا می‌خواند | پیام «قیمت تغییر کرد» در سبد |
| ۸ | دو مشتری هم‌زمان آخرین ظرفیت یک کد را می‌پردازند | بیش از سقف استفاده شود | استفاده با قفل روی سطر تخفیف و کلید یکتای (`discount_id`, `order_id`) ثبت می‌شود؛ بازگشت دوبارهٔ بانک دو بار نمی‌شمارد. اگر دو پرداخت هم‌زمان از سقف رد شوند، مشتری پولش را داده و سفارش معتبر است؛ یک یادداشت هشدار روی سفارش برای بررسی ثبت می‌شود | — |
| ۹ | ویرایش دستی موجودی در پنل هم‌زمان با یک خرید | عدد اشتباه | ویرایش پنل مقدار را مستقیم جایگزین می‌کند | در پنل به‌جای «عدد جدید»، «افزایش/کاهش» ثبت شود |
| ۱۰ | سفارش با مبلغ صفر (تخفیف ۱۰۰٪) | درگاه خطا می‌دهد | `amountFor` تخفیف را حداکثر برابر جمع سبد می‌کند | سفارش صفر بدون درگاه تأیید شود |
| ۱۱ | مشتری حذف می‌شود | سفارش‌ها یتیم شوند | حذف نرم + FK restrict | — |
| ۱۲ | دو نفر هم‌زمان یک slug می‌سازند | خطای ذخیره | کلید یکتا خطا می‌دهد | تولید slug با پسوند عددی |
| ۱۳ | migration روی سرور نیمه‌کاره بماند | جدول‌ها ناقص | MySQL تغییرات ساختاری را rollback نمی‌کند | پشتیبان قبل از migration (بخش ۷) |
| ۱۴ | بازپرداخت بیش از مبلغ پرداختی | ضرر مالی | هر بازپرداخت جداگانه حداکثر برابر مبلغ سفارش است، ولی **مجموع چند بازپرداخت کنترل نمی‌شود** | بررسی `SUM(refunds.amount) <= payment.amount_toman` در کد |
