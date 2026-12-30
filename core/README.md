# English Moja পার্টনার CRM (Laravel)

শিক্ষক ও লাইব্রেরি পার্টনারদের কল লগ, অর্ডার রিসিভ, অর্ডার, ইনভয়েস, পেমেন্ট, সৌজন্য কপি, অভিযোগ, WhatsApp বার্তা আর রিপোর্ট। ডিজাইন প্রোটোটাইপ থেকে নেওয়া — শুরুতে `englishmoja-crm-admin-v47.html`, এখন `v57` পর্যন্ত (দুটোই `core/docs/`-এ), ডাটা MySQL-এ।

- Laravel 13, PHP 8.3+ (8.4 পরীক্ষিত), MySQL 5.7+/MariaDB 10.3+
- কোনো বাড়তি Composer বা npm প্যাকেজ নেই — রোল-পারমিশন, লগইন, API সব Laravel-এর নিজস্ব ফিচারে লেখা
- লগইন আছে, রেজিস্ট্রেশন নেই — স্টাফ শুধু অ্যাডমিন যুক্ত করেন

## ফোল্ডার কাঠামো (cPanel-এর জন্য)

```
public_html/            ← ওয়েব রুট (এই ফোল্ডারের সবকিছু)
├── index.php           ← core/ থেকে Laravel চালু করে
├── .htaccess           ← URL rewrite + core/ ও dotfile ব্লক
├── css/app.css         ← পুরো UI-এর স্টাইল
├── js/app.js           ← AJAX টেবিল, মোডাল, ফর্ম সেভ, পিকার, টোস্ট
├── favicon.ico, robots.txt
└── core/               ← Laravel (ওয়েব থেকে 403 — দেখা যায় না)
    ├── app/  config/  database/  resources/views/  routes/  storage/  vendor/
    ├── .env
    └── database/install.sql   ← phpMyAdmin-এ ইমপোর্টের জন্য
```

## cPanel-এ আপলোড

1. **PHP ভার্সন**: cPanel → *Select PHP Version* / *MultiPHP Manager* → 8.3 বা 8.4। এক্সটেনশন: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `intl`।
2. **ডাটাবেস**: cPanel → *MySQL Databases* → নতুন ডাটাবেস + ইউজার বানান, ইউজারকে ALL PRIVILEGES দিন।
3. **টেবিল**: phpMyAdmin → ডাটাবেস বাছুন → *Import* → `core/database/install.sql`। এতে সব টেবিল, রোল-পারমিশন, ৬৪ জেলা আর একজন অ্যাডমিন থাকে। কোনো ডামি বই নেই — বই আসে englishmoja.com থেকে (নিচে “ওয়েবসাইট সংযোগ” দেখুন)।
4. **ফাইল**: পুরো প্রজেক্ট ফোল্ডার zip করে *File Manager* দিয়ে `public_html`-এ (বা সাবডোমেইনের ফোল্ডারে) আপলোড করে Extract করুন। `core/vendor` সহ আপলোড করবেন — সার্ভারে composer লাগবে না।
5. **`.env`**: `core/.env.example` কপি করে `core/.env` নাম দিন। `APP_URL`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` বসান। `APP_KEY`-এ লোকাল `core/.env`-এর key কপি করুন (বা SSH থাকলে `php artisan key:generate`)।
6. **পারমিশন**: `core/storage` আর `core/bootstrap/cache` ফোল্ডার 755 (লেখা যায় এমন)।
7. ব্রাউজারে সাইট খুলুন → লগইন:
   - ইউজারনেম `admin`, বা মোবাইল `01700000001`, বা ইমেইল `admin@englishmoja.com`
   - পাসওয়ার্ড `EnglishMoja@2026`
   - **প্রথম লগইনের পরই** উপরে ডানে নিজের নাম → *পাসওয়ার্ড পরিবর্তন* করুন।

SSH থাকলে ধাপ ৩-এর বদলে: `cd core && php artisan migrate --seed --force` এবং পরে `php artisan config:cache && php artisan route:cache && php artisan view:cache`।

### চালু সাইট আপডেট (নতুন ভার্সন)

1. **আগে ডাটাবেসের ব্যাকআপ নিন** (phpMyAdmin → *Export*)। নিচের প্রথম মাইগ্রেশন `order_items`-এর ডাটা বদলায়।
2. নতুন ফাইল আপলোড করুন (`core/.env` আর `core/storage` বাদে)।
3. SSH: `cd core && php artisan migrate --force && php artisan db:seed --class=PermissionSeeder --force && php artisan optimize:clear`।
   SSH না থাকলে লোকালে একই ডাটাবেসের কপিতে মাইগ্রেশন চালিয়ে phpMyAdmin দিয়ে ইমপোর্ট করুন।

এই ভার্সনের মাইগ্রেশন (EM-01 … EM-14):
- `split_courtesy_copies_on_order_items` — `qty` এখন শুধু কেনা কপি, `courtesy_qty` আলাদা (আগে `qty`-এর ভেতরে `free_qty` ছিল)। ওয়েবসাইটের API-তে কিছু বদলায় না: `quantity` = কেনা, `free_quantity` = সৌজন্য।
- `add_courtesy_qty_to_intake_items` — অর্ডার রিসিভে “সৌজন্য চাওয়া” কপি।
- `add_order_edit_and_return` — “রিটার্ন” অবস্থা, অবস্থা বদলের কারণ, অর্ডার সম্পাদনার ইতিহাস (`order_revisions`), “আরও বই পাঠান” (`orders.parent_id`), বদলি অর্ডার (`orders.complaint_id`)।
- `create_complaint_updates` — অভিযোগের টাইমলাইন।
- `create_class_categories` — ক্লাস ক্যাটাগরি এখন ডাটাবেসে (আগে `config/crm.php`-এ ছিল); শিক্ষকদের পুরনো ক্লাসগুলো নিজে থেকে যুক্ত হয়।

> সাবফোল্ডারে বসালে (যেমন `example.com/crm`) শুধু `APP_URL=https://example.com/crm` দিন — আর কিছু বদলাতে হবে না।

## লোকালি চালানো (WAMP)

```
cd core
composer install            # vendor না থাকলে
php artisan migrate:fresh --seed   # রোল, পারমিশন, জেলা আর একজন অ্যাডমিন — কোনো ডামি ডাটা নেই
php artisan crm:sync-products      # বই আর স্টক englishmoja.com থেকে
```
তারপর `http://localhost/emcrm` খুলুন। লগইন: ইউজারনেম `admin` (বা মোবাইল `01700000001` / `admin@englishmoja.com`), পাসওয়ার্ড `EnglishMoja@2026`। বাকি স্টাফ “স্টাফ ও রোল” পেজ থেকে যুক্ত করুন।

টেস্ট: `cd core && php -d xdebug.mode=off vendor/bin/phpunit` (WAMP-এ Xdebug চালু থাকলে `php artisan test`-এর আউটপুট ভরে যায়)

## ওয়েবসাইট সংযোগ (englishmoja.com CRM API)

বইয়ের তালিকা, দাম আর স্টক আসে `https://englishmoja.com/api/crm/v1` থেকে। `core/.env`-এ:

```
EM_API_URL=https://englishmoja.com
CRM_API_TOKEN="ওয়েবসাইটের টোকেন"
EM_LIVE_STOCK_LIBRARY=true   # লাইব্রেরির অর্ডারে স্টক কাটা + বাতিল/রিটার্নে ফেরত (ডিফল্ট false)
EM_LIVE_STOCK_TEACHER=false  # শিক্ষকের অর্ডার ও সৌজন্য কপিতে স্টক কাটা হবে না (ডিফল্ট false)
# operation ID-র prefix নিজে থেকে APP_URL থেকে বসে (যেমন crm-englishmoja-com) — .env-এ কিছু লাগে না
```

| কখন | ওয়েবসাইটে কী যায় |
|---|---|
| “বই ও স্টক সিঙ্ক” পেজ → “ওয়েবসাইট থেকে সিঙ্ক” বাটন (ম্যানুয়াল, `stock.sync` পারমিশন লাগে) | `GET products` — নাম, দাম, ছবি, ক্যাটাগরি আপডেট; তারপর `stock/check` |
| অর্ডার / অর্ডার রিসিভ / সৌজন্য ফর্মে বই বাছলে | `stock/check` — প্রতিটি লাইনের নিচে “স্টকে আছে X কপি” |
| অর্ডার প্লেস | `stock/deduct` (`order_confirmed`, কপি + ফ্রি কপি)। স্টক কম হলে অর্ডার হয় না |
| সৌজন্য কপি যুক্ত | `stock/deduct` (`courtesy_sent`) |
| সৌজন্য কপি সংশোধন (তালিকা → “সংশোধন”) | কপি বাড়লে বাড়তিটুকু `stock/deduct` (`courtesy_sent`); কমলে কমতিটুকু `stock/restore` (`return_received`, items সহ, নতুন কাটা থেকে আগে) |
| সৌজন্য কপি মুছে ফেলা | যত কপি কাটা আছে সব `stock/restore` (`return_received`, items সহ — ওয়েবসাইট সৌজন্যে `cancellation` নেয় না)। ফেরত না গেলে এন্ট্রি মোছা হয় না |
| অর্ডার বাতিল | `stock/restore` (`cancellation`) — বাকি সব কপি ফেরত। এরপর অর্ডার আর চালু করা যায় না |
| অর্ডার পেজ → “রিটার্ন গ্রহণ” | `stock/restore` (`return_received`) — যত কপি হাতে ফেরত এসেছে। বিল/বকেয়া বদলায় না |

- প্রতিটি কাটা/ফেরত `stock_operations` টেবিলে থাকে → বইয়ের তালিকা → **স্টক লগ**। নেট সমস্যায় ব্যর্থ হলে সেখানে বা অর্ডার পেজে **আবার পাঠান** — একই `operation_id` যায়, তাই দুবার কাটা হয় না।
- ওয়েবসাইটের সাথে লিংক নেই এমন বই (`product_id` খালি) দিয়ে অর্ডার করা যায় না যখন ওই পার্টনারের সুইচ (`EM_LIVE_STOCK_LIBRARY` / `EM_LIVE_STOCK_TEACHER`) true।
- সিঙ্ক ওয়েবসাইটের নাম ও দাম দিয়ে CRM-এর বই বদলে দেয়। অর্ডারের দর আগের মতোই হাতে বদলানো যায়।
- উপরের টেবিল পার্টনারের ধরন অনুযায়ী: লাইব্রেরির অর্ডার `EM_LIVE_STOCK_LIBRARY=true` হলে, শিক্ষকের অর্ডার ও সৌজন্য কপি `EM_LIVE_STOCK_TEACHER=true` হলে। সুইচ false হলে ওই পার্টনারের অর্ডারে স্টক দেখা/কাটা/ফেরতের জন্য ওয়েবসাইটে কোনো কল যায় না (শুধু “পাঠানো হয়নি” হিসেবে লগ হয়)। দুটোই false (ডিফল্ট) হলে সব বই “স্টকে আছে” দেখায়। শুধু “ওয়েবসাইট থেকে সিঙ্ক” চলে — নতুন বই আনার জন্য (তখন `stock/check` হয় না)।
- সিঙ্ক শুধু ম্যানুয়াল বাটনে হয়, কোনো cron নেই। বাটন দেখতে রোলে “ওয়েবসাইট থেকে বই ও স্টক সিঙ্ক” (`stock.sync`) পারমিশন দিন। কমান্ড লাইনেও করা যায়: `php artisan crm:sync-products` (`--stock-only` শুধু স্টক)।
- কোড: `app/Services/StoreApi.php` (HTTP), `app/Services/Inventory.php` (নিয়ম), `app/Http/Controllers/Api/StockController.php`।

## রোল ও পারমিশন

- টেবিল: `roles`, `permissions`, `permission_role`, `users.role_id`। পারমিশনের তালিকা `config/crm.php`-এ।
- প্রতিটি পারমিশন একটি Gate ability — রাউটে `->can('orders.create')`। সার্ভার প্রতিটি অনুরোধে যাচাই করে; UI শুধু বাটন লুকায়।
- `admin` রোল সবসময় সব পারমিশন পায় এবং মুছে ফেলা যায় না। অন্তত একজন সক্রিয় অ্যাডমিন থাকতেই হয়।
- `orders.view` না থাকলে সার্ভার দাম, পেমেন্ট ও বকেয়া পাঠায়ই না।
- নতুন পারমিশন: `config/crm.php`-এ যোগ করুন → `php artisan db:seed --class=PermissionSeeder` → রোল পেজে টিক দিন।

## পেজের URL

প্রতিটি পেজের নিজস্ব ঠিকানা আছে। তাই রিফ্রেশ, ব্রাউজারের Back/Forward, বুকমার্ক আর নতুন ট্যাবে খোলা সব কাজ করে।

| URL | পেজ |
|---|---|
| `/` | ওভারভিউ |
| `/calls`, `/intake` | কল লগ, অর্ডার রিসিভ |
| `/orders`, `/orders/new`, `/orders/EM-1001` | অর্ডার তালিকা, নতুন অর্ডার, একটি অর্ডারের বিস্তারিত |
| `/teachers`, `/libraries`, `/partners/{id}` | শিক্ষক, লাইব্রেরি, একজন পার্টনারের প্রোফাইল |
| `/courtesy`, `/complaints` | সৌজন্য ট্র্যাকিং, অভিযোগ |
| `/orders/EM-1001/edit`, `/orders/new?parent=EM-1001`, `/orders/new?complaint=5` | অর্ডার সম্পাদনা (নতুন/প্রসেসিং অবস্থায়), আরও বই পাঠান, অভিযোগের বদলি অর্ডার |
| `/reports/sales`, `/reports/books`, `/reports/dues`, `/reports/courtesy`, `/reports/geography`, `/reports/top-partners`, `/reports/staff` | ৭টি রিপোর্ট — প্রতিটিতে তারিখের রেঞ্জ (`?preset=this|last|3m|6m|year` বা `?from=&to=`), ধরন (`?kind=`) আর CSV (`?csv=1`) |
| `/books`, `/staff` | বইয়ের তালিকা, স্টাফ ও রোল |

- প্রতিটি পেজ সার্ভারে Blade দিয়ে তৈরি হয় — SPA নেই। রাউট: `routes/web.php`, সাইডবারের মেনু: `config/crm.php` → `nav`।
- লগইন না থাকলে যেকোনো URL লগইন পেজে নিয়ে যায়। লগইনের পর সেই পেজেই ফিরে আসে।
- পারমিশন না থাকলে সার্ভার 403 পেজ দেখায়।
- প্রোফাইলের ট্যাব (`/partners/{id}?tab=orders`), রিপোর্টের তারিখ (`?preset=3m`) — সবই URL-এ থাকে।

## টেবিল (AJAX + ফিল্টার)

সব তালিকা AJAX-এ লোড হয়: সার্চ, ড্রপডাউন ফিল্টার, চিপ, সর্ট আর পেজিং বদলালে শুধু টেবিলের অংশ আবার আসে, পুরো পেজ নয়। ফিল্টার URL-এ থাকে, তাই রিফ্রেশ বা লিংক শেয়ার করলেও একই তালিকা দেখায়। CSV এক্সপোর্টও চালু ফিল্টার মেনে চলে।

নতুন টেবিল বানাতে:
1. `app/Tables/`-এ `Table` থেকে একটি ক্লাস — `query()`, `filter()`, `sorts()`, `view()`।
2. `resources/views/tables/`-এ রো-এর Blade partial।
3. কন্ট্রোলারে `table` মেথড: `return (new XyzTable)->json($request);` আর `routes/web.php`-এ রাউট।
4. পেজে `<x-table :url="route('...')" name="xyz" sync>` আর `filters` স্লটে ইনপুট।

## ডাটাবেস টেবিল

| টেবিল | কাজ |
|---|---|
| `users`, `roles`, `permissions`, `permission_role`, `sessions` | লগইন ও অ্যাক্সেস |
| `divisions`, `districts`, `books` | রেফারেন্স ডাটা |
| `partners`, `partner_documents` | শিক্ষক/লাইব্রেরি ও তাদের কাগজপত্র (`core/storage/app/private`) |
| `calls` | কল/WhatsApp/SMS/ইমেইল লগ ও ফলো-আপ |
| `intakes`, `intake_items` | অর্ডার রিসিভ |
| `orders`, `order_items`, `order_payments`, `order_status_histories`, `order_revisions` | অর্ডার, দর (`qty` কেনা + `courtesy_qty` সৌজন্য), পেমেন্ট (ফেরত = ঋণাত্মক পেমেন্ট), অবস্থা ও কারণ, সম্পাদনার ইতিহাস |
| `courtesy_shipments`, `courtesy_items` | সৌজন্য কপি |
| `complaints`, `complaint_updates` | অভিযোগ ও তার টাইমলাইন |
| `class_categories` | শিক্ষকের ক্লাস ক্যাটাগরি (নাম `partners.class_level`-এ থাকে) |
| `broadcasts`, `broadcast_recipients` | WhatsApp বার্তা |
| `activity_logs` | কে কখন কী করেছেন |
| `stock_operations` | ওয়েবসাইটে পাঠানো প্রতিটি স্টক কাটা/ফেরত (ফলাফল, ত্রুটি, request_id) |

অর্ডারের মোট টাকা সবসময় সার্ভারে লাইন আইটেম থেকে হিসাব হয়; ব্রাউজারের পাঠানো মোট বিশ্বাস করা হয় না।

## কোড কোথায়

- রাউট: `routes/web.php`
- পেজ কন্ট্রোলার: `app/Http/Controllers/Web/*` · সেভ/আপডেট (JSON API): `app/Http/Controllers/Api/*`
- টেবিল: `app/Tables/*` + `resources/views/tables/*`
- পেজ: `resources/views/<পেজ>/*.blade.php`, শেল `layouts/app.blade.php`, কম্পোনেন্ট `components/*`
- ছোট হেল্পার (`bn()`, `money()`, `bdate()`, `icon()`): `app/Support/helpers.php`
- UI আচরণ: ওয়েব রুটের `js/app.js`, স্টাইল: `css/app.css`

## অর্ডারের অবস্থা

`নতুন → প্রসেসিং → পাঠানো হয়েছে → ডেলিভারড`। পাঠানোর আগে শুধু “বাতিল”, পাঠানোর পরে শুধু “রিটার্ন” — দুটোতেই কারণ লিখতে হয় আর ওয়েবসাইটের স্টক ফেরত যায় (`Order::NEXT`)। বাতিল/রিটার্ন অর্ডারে টাকা দেওয়া থাকলে “ফেরতযোগ্য” দেখায়; “ফেরত দেওয়া হয়েছে” চাপলে ঋণাত্মক পেমেন্ট লেখা হয়। নতুন/প্রসেসিং অবস্থায় অর্ডার একই নম্বরে সম্পাদনা করা যায় — বাড়তি কপি ওয়েবসাইট থেকে কাটা হয়, কমানো কপি ফেরত যায়।
