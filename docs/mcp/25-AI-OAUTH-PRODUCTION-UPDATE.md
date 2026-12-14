# بسته به‌روزرسانی AI Integrations و OAuth

مبنای نخستین بسته OAuth با تأیید مالک، `king-c2-feba7df2949d-no-dev.zip` و Commit `feba7df2949d995c2fac59cdee2e71c710f54c50` بود؛ مقصد آن بسته `cd8ff583057279bc4ae083d33a6f7a8828fa133a` است. این دو شناسه مربوط به بسته اولیه‌اند. مالک پس از استقرار آن و سه اصلاح روی سرور، موفقیت اتصال OAuth واقعی و نمایش Connected را گزارش کرده است. وضعیت فعلی در [گزارش پذیرش شماره ۲۶](26-AI-OAUTH-PRODUCTION-ACCEPTANCE.md) ثبت شده است.

راهنمای حاضر برای سورس و اسکریپت‌های اصلاح‌شده روی شاخه `upgrade/laravel13-c2` به‌روز شده است. آرشیو اولیه `king-ai-oauth-cd8ff5830572.tar.gz`، manifest و checksum آن دست‌نخورده‌اند و اصلاحات پس از پذیرش در آن آرشیو نیستند. در این نوبت بسته جدید ساخته نشده است؛ راهنمای مستقل کنار آرشیو برای ثبت وضعیت به‌روز می‌شود. از اجرای دوباره بسته اولیه برای اعمال این اصلاحات استفاده نکنید.

در انتقال اولیه و ثبت اصلاحات پس از پذیرش، هیچ تست خودکار، تست مرورگر، ممیزی، Build، Push یا Force Push اجرا نشده است. نتایج تست گزارش شماره ۲۴ مربوط به مرحله قبلی Local هستند. مالک اکنون موفقیت اجرای `get_site_context` از OAuth و نمایش Connected در پنل Production را گزارش کرده است. در نسخه دسکتاپ او Authenticate نمایش داده نشد و شروع اتصال از طریق `codex mcp login` موفق بود. عامل برای ثبت این نتیجه هیچ درخواست یا استقراری روی Production انجام نداده است.

## محتویات و چیزهایی که حفظ می‌شوند

- `payload/`: فقط فایل‌های اجرایی تغییرکرده و Migration جدید.
- `manifest.json`: Commit مبنا/مقصد، فهرست دقیق فایل‌ها، SHA-256 قبلی و جدید و چند فایل مرجع C2/Remote.
- `ops/`: دستور استقرار، بازگشت، بکاپ خصوصی و نمونه تنظیمات Nginx.
- `SHA256SUMS`: صحت فایل‌های داخل بسته؛ checksum بیرونی کنار آرشیو است.

بسته شامل `.env` واقعی، vendor، Composer/Node lock جایگزین، SQL یا تاریخچه Git، رسانه، session، cache، تست، seed و build frontend نیست. Composer install/update و npm لازم نیست. فقط autoload کلاس‌های جدید بازتولید می‌شود؛ این عملیات وابستگی نصب یا به‌روزرسانی نمی‌کند. فایل `composer.json` و Lockها همان نسخه مستقر C2 باقی می‌مانند.

بسته env را جایگزین نمی‌کند. اسکریپت اصلاح‌شده `KING_MCP_OAUTH_ENABLED=true` را اضافه/به‌روز می‌کند و canonical origin همان نصب را به `KING_MCP_ALLOWED_ORIGINS` می‌افزاید؛ originهای مجاز قبلی حفظ می‌شوند. مقدار canonical از APP_URL معتبر و منطبق با Remote Origin گرفته می‌شود، نه از دامنه ثابت در کد یا ورودی کاربر کلاینت. APP_KEY، DB، شناسه Installation، Scope/Tool policy، proxyها و دیگر تنظیمات فعال Remote تغییر نمی‌کنند. Bearer فعلی revoke یا rotate نمی‌شود. اگر فایل‌های سرور با مبنای بسته متفاوت باشند، نصب پیش از تغییر فایل و Schema متوقف می‌شود تا اصلاح دستی سرور بازنویسی نشود.

## ۱. انتقال از Windows

نام آرشیو و مسیر فایل واقعی کنار همین راهنماست. مقدار SSH و مسیر دریافت را با سرور موجود پر کنید؛ هیچ password یا token در این دستورها قرار ندهید. پوشه دریافت بیرون از document root باشد.

```powershell
$releaseFolder = 'D:\khanelsf\king-ai-oauth-release-20261214\artifacts'
$sshTarget = 'DEPLOY_USER@SERVER_HOST'
$remoteFolder = '/home/DEPLOY_USER/king-ai-oauth-upload'
$archive = (Get-ChildItem -LiteralPath $releaseFolder -Filter 'king-ai-oauth-*.tar.gz' -File | Select-Object -First 1).FullName
ssh $sshTarget "umask 077; mkdir -p '$remoteFolder'"
scp $archive "$archive.sha256" "${sshTarget}:$remoteFolder/"
ssh $sshTarget
```

روی سرور، مقادیر نمونه را **یک‌بار مطابق نصب موجود** تنظیم کنید. PHP CLI و FPM باید همان نسخه C2 مستقر بمانند؛ بسته نسخه PHP را عوض نمی‌کند.

```bash
set -euo pipefail
umask 077
export KING_APP_ROOT='/var/www/EXISTING_KING_APP'
export KING_APP_USER='www-data'
export KING_PHP_BIN='/usr/bin/php8.4'
export KING_FPM_SERVICE='php8.4-fpm'
export KING_FPM_UPSTREAM='unix:/run/php/php8.4-fpm.sock'
export KING_COMPOSER_BIN='/usr/local/bin/composer'
export KING_DUMP_BIN='/usr/bin/mysqldump' # برای MariaDB مسیر mariadb-dump موجود را بگذارید.
export KING_BACKUP_ROOT='/var/backups/king-ai-oauth'
export KING_NGINX_SITE='/etc/nginx/sites-available/EXISTING_SITE'

cd /home/DEPLOY_USER/king-ai-oauth-upload
sha256sum --check king-ai-oauth-*.tar.gz.sha256
ARCHIVE=$(find . -maxdepth 1 -type f -name 'king-ai-oauth-*.tar.gz' -print -quit)
BUNDLE="$PWD/unpacked"
mkdir -m 0700 -- "$BUNDLE"
tar -xzf "$ARCHIVE" -C "$BUNDLE"
cd "$BUNDLE"
sha256sum --check SHA256SUMS
```

اعتبارسنجی hash فقط کنترل صحت انتقال و مبنای بسته است؛ دستور تست برنامه یا درخواست عملکردی به سایت اجرا نمی‌شود.

## ۲. بکاپ Nginx و جلوگیری از ثبت اسرار، پیش از فعال‌سازی OAuth

ابتدا تنظیمات فعلی Nginx را نگه دارید. snippetهای بسته، server block، گواهی TLS یا root سایت را جایگزین نمی‌کنند. FPM upstream دقیقاً همان socket/upstream سایت فعلی است؛ آن را به نسخه دیگر PHP عوض نکنید.

```bash
NGINX_BACKUP="/var/backups/king-ai-oauth-nginx/nginx-before-oauth-$(date -u +%Y%m%dT%H%M%SZ).tar.gz"
sudo install -d -m 0700 /var/backups/king-ai-oauth-nginx
sudo tar -czf "$NGINX_BACKUP" -C /etc nginx
sudo chmod 0600 "$NGINX_BACKUP"
sudo install -d -m 0755 /etc/nginx/snippets
sudo install -m 0644 ops/nginx-http.conf /etc/nginx/snippets/king-oauth-http.conf
sudo install -m 0644 ops/nginx-server-locations.conf /etc/nginx/snippets/king-oauth-server-locations.conf

# فقط حروف مجاز socket/upstream؛ از تزریق به فایل Nginx جلوگیری می‌کند.
[[ "$KING_FPM_UPSTREAM" =~ ^[a-zA-Z0-9_./:-]+$ ]]
sed "s|@@KING_FPM_UPSTREAM@@|$KING_FPM_UPSTREAM|g" ops/nginx-sensitive-fastcgi.conf > nginx-sensitive-fastcgi.rendered.conf
sudo install -m 0644 nginx-sensitive-fastcgi.rendered.conf /etc/nginx/snippets/king-oauth-sensitive-fastcgi.conf
sudoedit /etc/nginx/nginx.conf "$KING_NGINX_SITE"
```

در `http {}` فایل nginx.conf، **پیش از include سایت‌ها**، این یک خط را اضافه کنید:

```nginx
include /etc/nginx/snippets/king-oauth-http.conf;
```

در server موجود HTTPS همین سایت، snippet زیر را اضافه کنید. locationهایی که با همین مسیرها از قبل وجود دارند باید با این نسخه ادغام/جایگزین شوند، نه اینکه دو location هم‌نام ایجاد شود. location و تنظیمات فعلی `/mcp/page-builder` را حفظ کنید.

```nginx
include /etc/nginx/snippets/king-oauth-server-locations.conf;

# تمام access_logهای موجود همین vhost را با این قالب جایگزین کنید؛
# اضافه کردن این خط در کنار log قبلی، ثبت در log قبلی را متوقف نمی‌کند.
access_log /var/log/nginx/king-access.log king_without_oauth_secrets;

# خطای داخلی Nginx می‌تواند request URI و query را حتی در سطح error درج کند.
# برای این vhost به‌جای log قبلی، sink زیر را بگذارید. خطاهای برنامه/audit مستقل می‌مانند.
error_log /dev/null crit;
```

همان access_log امن و error_log بالا را در vhost HTTP/80 همین سایت نیز به‌جای log قبلی بگذارید. برای قبول‌نکردن درخواست ماشینی دارای credential روی HTTP، شرط زیر را **قبل از return/redirect عمومی HTTP به HTTPS** قرار دهید؛ OAuth Client باید از ابتدا URL HTTPS را استفاده کند:

```nginx
if ($uri ~ "^/(oauth/king/|mcp/page-builder(/|$))") { return 404; }
```

snippetهای OAuth مستقیم به index.php می‌روند و access/error log خود location و cache را می‌بندند. قالب access عمومی نیز هیچ `$request`، `$request_uri`، `$args`، Referer، Authorization، Cookie یا body ندارد. اگر FPM، CDN، WAF یا APM جداگانه request/response capture دارند، برای همین مسیرها ثبت body، query، Authorization، Cookie و پاسخ token را خاموش کنید؛ Nginx قادر به تغییر log سرویس دیگر نیست. `APP_DEBUG=false` فعلی حفظ می‌شود. در pool اختصاصی FPM، access/debug logging دارای `%q`، `%r`، query، header یا body نباید برای این مسیرها فعال باشد؛ در صورت عدم امکان redact، access log آن pool را به `/dev/null` هدایت کنید و error log معمول برنامه بدون body/credential را حفظ کنید.

پس از ذخیره فایل‌ها:

```bash
sudo nginx -t
sudo systemctl reload nginx
```

این کنترل syntax برای اعمال تنظیم Nginx است؛ تست خودکار برنامه اجرا نمی‌کند. در صورت خطای syntax، reload انجام ندهید و همان تنظیم قبلی را نگه دارید. مسئولیت پیکربندی مسیر/socket واقعی با مسئول استقرار است؛ این بسته آن‌ها را حدس نمی‌زند.

## ۳. بکاپ دیتابیس و فایل‌ها، اعمال بسته و Migration

در همان shell و همان `$BUNDLE`، پس از بارگذاری تنظیمات Nginx:

```bash
sudo env \
  KING_APP_ROOT="$KING_APP_ROOT" \
  KING_APP_USER="$KING_APP_USER" \
  KING_PHP_BIN="$KING_PHP_BIN" \
  KING_FPM_SERVICE="$KING_FPM_SERVICE" \
  KING_COMPOSER_BIN="$KING_COMPOSER_BIN" \
  KING_DUMP_BIN="$KING_DUMP_BIN" \
  KING_BACKUP_ROOT="$KING_BACKUP_ROOT" \
  bash ops/deploy.sh
```

این دستور به‌ترتیب:

1. صحت بسته و مبنای فایل‌های مستقر را بررسی و قبل از overwrite ناسازگاری را متوقف می‌کند.
2. فایل‌های جایگزین‌شونده و `.env` فعلی را در backup خصوصی بیرون document root کپی می‌کند.
3. credential دیتابیس را از config/cache واقعی همان نصب در فایل موقت 0600 می‌گذارد؛ credential در argv، stdout، history یا URL قرار نمی‌گیرد. سایت را موقتاً maintenance می‌کند و dump کامل transaction-consistent را فشرده و نگهداری می‌کند. کاربر DB باید مجوز dump routine/trigger/event موجود را داشته باشد؛ شکست dump باعث ادامه نصب نمی‌شود. config موقت client پس از dump پاک می‌شود.
4. فقط فایل‌های payload را بدون `--delete` جایگزین می‌کند. پوشه‌های تازه سورس با chmod صریح `0755` و مالک app user ایجاد می‌شوند تا `umask 077` آن‌ها را برای www-data غیرقابل عبور نکند. فایل جدید `0644` دارد و فایل موجود مالک/مجوز قبلی را حفظ می‌کند؛ chmod/chown بازگشتی روی کل برنامه یا پوشه‌های خصوصی انجام نمی‌شود. autoload و cacheهای مسیر/View/Filament برای کشف صفحه جدید تازه می‌شوند.
5. فقط دستور زیر را اجرا می‌کند؛ Migrationهای دیگر و seeder اجرا نمی‌شوند:

```bash
php artisan migrate --force --path=database/migrations/2026_12_14_000001_create_king_ai_oauth_tables.php
```

6. `KING_MCP_OAUTH_ENABLED=true` و allowlist شامل canonical origin را در env فعلی تنظیم می‌کند. canonical از تنظیمات معتبر همان نصب در `oauth-environment.json` خصوصی به helper تحویل می‌شود؛ allowlist واقعی env بر cache قدیمی اولویت دارد و مقادیر قبلی حذف نمی‌شوند. سپس config/route cache بازسازی، FPM موجود reload و سایت از maintenance خارج می‌شود. Emergency Disable حذف نمی‌شود.

پیش‌نیاز: چون Bearer Remote فعلی برقرار است، `APP_ENV=production`، `APP_DEBUG=false`، APP_URL و Remote Origin یکسان HTTPS، Installation ID و دو کلید فعال‌سازی MCP موجود باید از قبل درست باشند. اسکریپت در غیر این صورت متوقف می‌شود و آن‌ها را بازنویسی نمی‌کند. کلید تازه‌ای برای APP_KEY یا Installation ID تولید نکنید. برای Codex بومی، `KING_MCP_OAUTH_REDIRECT_URIS` نیاز به افزودن مقدار ندارد؛ اگر از قبل برای کلاینت hosted مقدار دارد، همان حفظ می‌شود.

مسیر دقیق backup خصوصی در پایان چاپ می‌شود. در خطا پس از آغاز maintenance، سایت بسته باقی می‌ماند؛ علت را در ترمینال خصوصی اصلاح یا از بازگشت زیر استفاده کنید. از اجرای `migrate:fresh`، `db:seed`، `migrate:rollback` عمومی، `git reset --hard`، کپی env نمونه یا حذف storage استفاده نکنید. استقرار marker قطع اضطراری را برنمی‌دارد و توکن قدیمی را تعویض نمی‌کند.

## ۴. بررسی شخصی از پنل

در مسیر `/admin/ai-integrations` روی APP_URL همان نصب با حساب مدیر فعال وارد شوید. ویزارد را طی کنید و URL HTTPS همان سایت را در رابط Codex برای اتصال OAuth وارد کنید. ورودی Bearer اتصال جدید باید خالی باشد؛ تنظیم و توکن Bearer قبلی را حذف نکنید. اگر Authenticate نمایش داده می‌شود از آن استفاده کنید. در نسخه دسکتاپ گزارش‌شده توسط مالک، این گزینه نبود و فرمان زیر با نام سرور ثبت‌شده موفق بود:

```bash
codex mcp login SERVER_NAME
```

`SERVER_NAME` نام همان اتصال در تنظیمات Codex است و دامنه یا شناسه عددی کاربر نیست. پس از login، اجرای `get_site_context` از اتصال OAuth و نمایش Connected در کینگ توسط مالک تأیید شد. مسیر کاملاً گرافیکی برای آن نسخه دسکتاپ تأیید نشده است. قطع اتصال و مدیریت دسترسی مربوط به OAuth جدیدند؛ دکمه ابطال Bearer موجود را در پذیرش OAuth نزنید. هیچ URL callback یا token را در چت، screenshot یا تیکت منتشر نکنید.

## بازگشت سورس بدون از دست‌دادن داده سایت

اگر لازم شد، با همان package و backup خصوصی همین استقرار:

```bash
export KING_ROLLBACK_BACKUP='/var/backups/king-ai-oauth/ai-oauth-EXACT_DIRECTORY_PRINTED_BY_DEPLOY'
sudo env \
  KING_APP_ROOT="$KING_APP_ROOT" KING_APP_USER="$KING_APP_USER" \
  KING_PHP_BIN="$KING_PHP_BIN" KING_FPM_SERVICE="$KING_FPM_SERVICE" \
  KING_COMPOSER_BIN="$KING_COMPOSER_BIN" KING_ROLLBACK_BACKUP="$KING_ROLLBACK_BACKUP" \
  bash ops/rollback.sh
```

بازگشت ابتدا فقط خانواده‌ها و Access Tokenهای OAuth همین Installation را باطل می‌کند، OAuth را خاموش و سورس قبلی را برمی‌گرداند. فایل‌های تازه به backup quarantine منتقل می‌شوند؛ اطلاعات سایت و Bearerهای قدیمی لغو نمی‌شوند. تنظیمات جدید دیگر env بازنویسی نمی‌شوند. جدول‌ها و ستون‌های افزایشی باقی می‌مانند و هیچ restore دیتابیس یا downgrade وابستگی انجام نمی‌شود. dump دیتابیس برای بازیابی مستقل نگهداری شده است؛ restore کامل آن خودکار نیست تا تغییرات جدید سایت از دست نروند. تنظیم log امن Nginx را نگه دارید.

در اسکریپت اصلاح‌شده rollback، root فایل helper را از پوشه خصوصی بسته باز و از stdin به PHP با هویت app user می‌دهد. بنابراین www-data به مجوز عبور از پوشه خصوصی upload/استخراج بسته نیاز ندارد و آن پوشه‌ها `0700` می‌مانند. Referrer-Policy نیز فقط روی GET مسیر `oauth/king/authorize` برابر `strict-origin` است؛ POST همین مسیر و سایر مسیرها `no-referrer` باقی می‌مانند.

## ثبت انتقال محلی

تغییرات ثبت‌نشده پیشین main پیش از انتقال به‌طور کامل در stash با عنوان `preserve-main-before-oauth-transfer-20261214` و snapshot خارج مخزن `D:\khanelsf\king-ai-oauth-release-20261214\source-backup` نگهداری شدند. تمام تغییرات غیرOAuth آن وضعیت، به‌جز Composer/Lock قدیمی Laravel 11، از قبل روی شاخه ارتقا بودند؛ Composer/Lock نسخه C2 حفظ شدند. Worktree قدیمی C2 در Commit `2ff191d` به‌صورت detached حفظ شده و workspace اصلی روی شاخه ارتقا است. پس از اعمال بسته، تفاوت سورس اجرایی سرور با Local از همین manifest قابل ردیابی است. مشکل SQL در تاریخچه Git با این تحویل تغییر داده نشده و هیچ تاریخچه یا فایل SQL وارد بسته نمی‌شود.
