# انتشار Schema Completion و Page Writing در خانه LSF

بررسی: ۱۵ دسامبر ۲۰۲۶. پیشنهاد: **Commit محلی، انتقال بسته اختلافی با SCP، بکاپ، فقط Migration جدید و رضایت مجدد OAuth**. Push و رفع تاریخچه Git پیش‌نیاز این مسیر نیستند. هیچ تغییر محصول، Refactor، تست برنامه، Build، Composer update، Commit، Push، SSH یا Deploy در این بررسی انجام نشده است. فقط گزارش و بسته candidate/دستورات عملیاتی آماده شدند؛ syntax helperهای بسته با PHP lint و Bash `-n` بررسی شد، نه با اجرای استقرار.

## وضعیت تأییدشده و موانع

| مورد | وضعیت |
| --- | --- |
| Branch Local | `upgrade/laravel13-c2`، بدون upstream |
| HEAD | `be6f7ede713ec67c92ed423485fcc930875c79ba`؛ ثبت اصلاحات واقعی OAuth |
| تغییرات پیش از این گزارش | ۲۲ فایل tracked اصلاح‌شده و ۱۷ فایل untracked؛ مراحل ۲۷ و ۲۸ هنوز commit نشده‌اند |
| Remote زنده | `git ls-remote --heads origin` فقط `main=d006c3ffeb3a0b5e2bd82faee274ff316b7e6248` را برگرداند |
| اختلاف تاریخچه | main محلی همان origin/main است؛ HEAD ارتقا ۹ commit جلوتر و صفر commit عقب‌تر از آن است. شاخه ارتقا روی Remote وجود ندارد |
| Production، طبق پذیرش مالک | C2 `feba7df` سپس بسته OAuth `cd8ff58` و سه hotfix سرور؛ مرحله ۲۷/۲۸ مستقر نشده‌اند |
| مبنای دقیق فایل‌های سرور | هنوز با SSH/hash بررسی نشده؛ Git سرور، حتی اگر موجود باشد، اثبات فایل‌های overlay نیست. helper بسته پیش از تغییر، hash فایل‌های هدف و anchor را کنترل می‌کند |
| تاریخچه SQL | مسیر شناخته‌شده `backups/noor-before-template-work-2026-08-16.sql` در تاریخچه یک blob با ۸۹۸۵۸ بایت دارد و از قبل در main است. علت رد قبلی Push از این داده اثبات نمی‌شود؛ Push آزمایشی انجام نشد. پاک‌سازی یا Force Push لازم این انتشار نیست |
| مانع عملیاتی باقی‌مانده | Commit محلی، تأیید مبنای فایل/پیش‌نیاز DB روی سرور، تأیید رفتار OPcache در FPM مشترک و تأیید مالک برای اجرای Deploy |

هر ۹ commit ارتقا، Remote MCP، OAuth و اصلاحات Production در ancestry شاخه باقی‌اند. `OAuthBoundary` همان GET دقیق authorize با strict-origin را دارد؛ سایر مسیرها no-referrer مانده‌اند. helper فایل، مجوز صریح 0755 پوشه تازه و 0644 فایل تازه را حفظ می‌کند. env فعلی و canonical Origin سرور جایگزین نمی‌شوند. راهنمای جایگزین `codex mcp login` هم حفظ شده است. دامنه فقط در دستور عملیاتی همین سایت است، نه در هسته عمومی King.

## وابستگی و Migration

`composer.json/lock` و lock فرانت‌اند نسبت به C2 مستقر و `be6f7ed` تغییر ندارند. Lock فعلی: Laravel **13.46.0**، MCP **1.4.0**، PHP-Parser **5.8.0**، Filament **3.3.62** و Livewire **3.8.14**. PHP سرور **8.4.26** با PHP `^8.4` سازگار است. dependency تازه‌ای لازم نیست؛ فقط `dump-autoload --no-dev --optimize --no-scripts` برای کلاس‌های تازه اجرا می‌شود. Composer install/update و npm/build لازم نیستند.

**vendor اصلی Local هنوز Laravel 11.54/MCP 0.9.7 دارد؛ آن را به سرور کپی نکنید.** آزمون قبلی ۲۹ تست/۴۰۸۴ assertion با dependency tree C2 انجام شده بود؛ در این نوبت تکرار نشد. بسته candidate اصلاً vendor، SQL، env، lock جایگزین، asset، تست، رسانه یا تاریخچه Git ندارد.

تنها Migration اجرایی:

```bash
/usr/bin/php8.4 artisan migrate --force --path=database/migrations/2026_12_14_000002_create_king_mcp_page_writing_tables.php
```

دو جدول `king_mcp_page_drafts` و `king_mcp_page_operations` افزوده می‌شوند؛ schema جدول pages و محتوای سایت تغییر نمی‌کنند. پیش‌نیاز: users/pages/media، جداول Revision، MCP Token/Remote Identity و سه جدول OAuth. به‌خصوص Migrationهای `2026_08_19_000000_create_revisions_table`، `2026_12_12_000001_add_remote_identity_to_king_mcp_tokens` و `2026_12_14_000001_create_king_ai_oauth_tables` باید ثبت شده باشند. helper prerequisites فقط وجود و نسخه را می‌خواند؛ اگر ناقص باشد، نصب پیش از overwrite متوقف می‌شود؛ Migrationهای دیگر را خودکار اجرا نمی‌کند.

## بسته آماده بررسی و Commit محلی

مسیر: `D:\khanelsf\king-mcp-page-writing-readiness-20261215`.

- آرشیو: `king-mcp-page-writing-candidate-52278f97c1d4.tar.gz` و فایل `.sha256` کنار آن.
- ۳۲ فایل runtime، از جمله ۱۳ فایل جدید، همراه manifest، helperهای عملیاتی و این راهنما.
- مبنای قابل قبول فایل‌ها: bytes شناخته‌شده cd8ff58 یا be6f7ed؛ محتوای ناشناخته سرور به‌صورت خودکار پذیرفته/بازنویسی نمی‌شود. Anchorهای Composer و Foundation باید دقیقاً یکسان باشند.
- شناسه snapshot runtime: `52278f97c1d47b283e0c5c592b67344b502e62ce9f2eae55987adb38473290f4`.
- این یک **candidate از working tree** است، نه ادعای Commit مقصد. Commit جدید و mapping آن به همین snapshot باید پیش از Deploy ثبت شوند. آرشیو اولیه OAuth و exporter قدیمی آن برای این انتشار استفاده نشوند؛ مبنا، anchorهای CLI و Migration آن‌ها متعلق به مرحله قبلی‌اند.

دستورات آماده، **در این نوبت اجرا نشده‌اند**:

```powershell
Set-Location D:\khanelsf\khanelsf
git add --pathspec-from-file=D:/khanelsf/king-mcp-page-writing-readiness-20261215/commit-paths.txt
git diff --cached --stat
git commit -m "feat(mcp): complete block schemas and safe draft page authoring"
$releaseCommit = git rev-parse HEAD
$releaseCommit
```

فهرست path صریح است؛ stash قبلی main و worktree detached C2 دست‌نخورده می‌مانند. اگر سورس پس از ساخت candidate عوض شود، قبل از انتشار بسته و checksum تازه بسازید. بعد از Commit، `verify-commit.py` کنار بسته محتوای runtime همان Commit را با manifest تطبیق می‌دهد:

```powershell
python D:/khanelsf/king-mcp-page-writing-readiness-20261215/verify-commit.py $releaseCommit
```

هیچ Push در این مسیر وجود ندارد. بعداً، فقط با تأیید جداگانه، می‌توان شاخه را بدون Force Push منتشر کرد؛ خطای واقعی Remote باید جداگانه بررسی شود و مانع SCP نیست.

## آماده‌سازی سرور، بدون اثر بر CRM

مقادیر تأییدشده مالک: `root@srv6426612026`، برنامه `/var/www/khanelsf`، CLI `/usr/bin/php8.4`، FPM `php8.4-fpm.service` و CRM جدا در `/var/www/crm` است. از `/usr/bin/php` پیش‌فرض استفاده نمی‌شود. اگر hostname بیرون شبکه resolve نمی‌شود، همان SSH alias/IP موجود را جایگزین کنید؛ IP حدس زده نشده است.

ابتدا فقط این اطلاعات غیرمحرمانه FPM را در SSH موجود بخوانید:

```bash
/usr/sbin/php-fpm8.4 -i | awk '/^opcache.enable =>|^opcache.validate_timestamps =>|^opcache.revalidate_freq =>|^opcache.preload =>/ {print}'
/usr/sbin/php-fpm8.4 -tt 2>&1 | awk '/php(_admin)?_(value|flag)\[opcache\.(enable|validate_timestamps|revalidate_freq|preload)\]/{print}'
```

این‌ها اجرای تست پروژه یا reload نیستند. مسئول سرور باید تأیید کند config خوانده‌شده همان config بارگذاری‌شده pool این سایت است و override مخالف ندارد. برای این مسیر بدون restart، OPcache باید خاموش باشد یا validate_timestamps روشن و preload کد برنامه غیرفعال باشد. اگر validate_timestamps خاموش یا preload برنامه فعال است، **همین‌جا توقف**؛ `opcache_reset()` عمومی، restart/reload سرویس مشترک یا تغییر poolهای CRM مجاز این راهنما نیست. تعیین راه invalidate مختص کینگ نیازمند شناخت pool واقعی است و از روی نسخه CLI قابل استنتاج نیست.

در مسیر مجاز، هیچ `systemctl reload/restart php8.4-fpm`، reload Nginx، تغییر تنظیم مشترک PHP یا فرمانی در `/var/www/crm` اجرا نمی‌شود. فقط maintenance خود King و cacheهای همان برنامه استفاده می‌شوند. تنظیم امن logهای OAuth از استقرار قبل حفظ می‌شود؛ route یا snippet Nginx تازه لازم نیست. OPcache خاموش یا timestamp validation، پس از زمان revalidate، فایل‌های تازه همین برنامه را می‌خواند.

## انتقال و اجرای Deployment پس از تأیید

روی Windows، همان Commit تأییدشده را نگه دارید:

```powershell
$releaseFolder = 'D:\khanelsf\king-mcp-page-writing-readiness-20261215'
$archive = Join-Path $releaseFolder 'king-mcp-page-writing-candidate-52278f97c1d4.tar.gz'
ssh root@srv6426612026 'umask 077; mkdir -p /root/khanelsf-mcp-writing-upload'
scp $archive "$archive.sha256" root@srv6426612026:/root/khanelsf-mcp-writing-upload/
ssh root@srv6426612026
```

روی سرور، متغیر Commit را از خروجی محلی جایگزین کنید. دو متغیر cache نیز **فقط پس از تأیید واقعی تنظیم FPM بالا** مقدار بگیرند؛ نمونه زیر فرض validate_timestamps=On و revalidate_freq=2 دارد:

```bash
set -euo pipefail
umask 077
export KING_RELEASE_COMMIT='FULL_40_CHARACTER_APPROVED_LOCAL_COMMIT'
export KING_FPM_CACHE_CONFIRMED='timestamp-validation'
export KING_FPM_CACHE_WAIT_SECONDS=4  # revalidate_freq + 2
export KING_COMPOSER_BIN='/usr/local/bin/composer' # مسیر همان Composer نصب‌شده؛ اگر متفاوت است اصلاح شود.
export KING_DUMP_BIN='/usr/bin/mysqldump' # برای MariaDB از mariadb-dump موجود استفاده شود.
cd /root/khanelsf-mcp-writing-upload
sha256sum --check king-mcp-page-writing-candidate-52278f97c1d4.tar.gz.sha256
mkdir -m 0700 unpacked
tar -xzf king-mcp-page-writing-candidate-52278f97c1d4.tar.gz -C unpacked
cd unpacked
sha256sum --check SHA256SUMS
bash ops/deploy.sh
```

اگر FPM OPcache واقعاً خاموش است، به‌جای دو مقدار cache بالا، `KING_FPM_CACHE_CONFIRMED=disabled` و `KING_FPM_CACHE_WAIT_SECONDS=0` بگذارید. فرض cache را برای عبور از gate وارد نکنید. اسکریپت سرویس مشترک را تغییر نمی‌دهد و این gate جای تأیید مسئول سرور نیست.

ترتیب اجرا: کنترل SHA و source baseline و dependency/DB → snapshot فایل‌های هدف و env خصوصی → maintenance کینگ و قفل مدیریت MCP همین نصب → dump کامل transaction-consistent دیتابیس کینگ → کپی payload با مجوزهای اصلاح‌شده → autoload و پاک‌سازی cache → فقط Migration جدید → تنظیم دو کلید Page Writing → cache و انتظار OPcache → خروج King از maintenance. backup در `/var/backups/khanelsf-mcp-writing/release-XXXXXXXX` چاپ می‌شود و Commit/manifest نیز آنجا ثبت می‌شوند. dump credential از config همان برنامه در فایل موقت 0600 گرفته و پس از dump حذف می‌شود؛ در argv/history چاپ نمی‌شود.

APP_KEY، credential دیتابیس، Installation ID، APP_URL، Originهای مجاز موجود، OAuth فعال، Bearer قبلی، policy رکورد، Emergency Disable و رسانه‌ها جایگزین یا rotate نمی‌شوند. در خطا بعد از down، سایت King بسته می‌ماند؛ اسکریپت در شکست بکاپ ادامه نمی‌دهد. هیچ DB restore، seed، migrate:fresh یا migrate:rollback عمومی وجود ندارد. Hash نامنطبق را با حذف verify دور نزنید؛ diff همان فایل را با hotfix سرور تطبیق دهید و بسته جدید بسازید.

## تنظیمات دقیق فعال‌سازی

helper فقط این دو کلید را در env فعلی اضافه/به‌روز می‌کند؛ scopeهای افزوده قبلی را نیز حفظ می‌کند:

```dotenv
KING_MCP_PAGE_WRITING_ENABLED=true
KING_MCP_PAGE_WRITING_SCOPES=pages:drafts:read,pages:create,pages:write,pages:validate,pages:preview,references:read
```

هفت scope خواندنی قبلی (`site:read,catalog:read,pages:read,templates:read,media:read,actions:read,links:read`) توسط config موجود حفظ می‌شوند. `pages:drafts:read` برای Draft موجود مستقل از pages:read لازم است. این سقف، مجوز خودکار به اتصال قبلی نمی‌دهد.

| کنترل | تنظیم واقعی این سورس |
| --- | --- |
| سقف ابزار نصب | `config/king-mcp.php: tools=null`؛ همه ابزارهای فعال قابل عرضه‌اند، ولی token.allowed_tools و scope لازم‌اند. env خیالی برای allowed_tools اضافه نکنید |
| ابزارهای جدید قابل انتخاب | `create_page,update_page,add_block,update_block,remove_block,reorder_blocks,validate_page,preview_page,list_page_references` |
| ابزارهای خواندنی | همان ۱۳ ابزار؛ schema/media/targets همچنان scope خواندن خودشان را لازم دارند |
| سیاست فعلی OAuth رکورد | `oauth.record_grants=null` در config یعنی همه رکوردهای داخل scope؛ این دسترسی وسیع را با allowlist محدود اشتباه نگیرید. بسته همین مبنای موجود را حفظ می‌کند؛ policy دستی ناشناخته روی سرور موجب توقف verify می‌شود |
| Pilot محدود، در صورت انتخاب مالک | همان config می‌تواند grant object با `pages` برای صفحات خواندنی، `page_writes` برای صفحات موجود قابل تغییر، `media` و نوع مقصدها مانند `page/form/project` داشته باشد. کلید غایب/آرایه خالی deny است؛ wildcard یا null داخل هر kind وجود ندارد. این گزینه env یا انتخاب رکورد جدید در Wizard نیست |
| امن‌ترین شروع محتوایی | یک Draft تازه بسازید؛ برای ویرایش صفحات موجود ابتدا IDهای تأییدشده را در page_writes محدود کنید. `page_writes=[]` تغییر صفحات موجود را می‌بندد؛ media/targetهای لازم باید جداگانه allowlist شوند |

IDهای grant باید واقعی و از discovery موجود یا پنل همان سایت باشند؛ عدد نمونه وارد نکنید. در grant محدود، Draft تازه فقط در همان خانواده سازنده و با scope مناسب از Page Tools قابل دسترسی است؛ get_page در allowlist محدود ممکن است نیازمند grant تازه باشد. برای کوتاه‌ترین مسیر با policy فعلی null، ابتدا فقط Draft جدید طراحی و در پنل بازبینی کنید؛ انتشار خودکار در هیچ حالتی وجود ندارد. تغییر policy یا مجوز بعداً رضایت مجدد می‌خواهد.

## رضایت مجدد و شروع طراحی با Codex

۱. مدیر فعال در `https://khanelsf.ir/admin/ai-integrations` وارد شود و «مدیریت دسترسی» همان اتصال Codex را باز کند. scopeهای تازه و ابزارهای لازم را صریح انتخاب کند؛ این موارد پیش‌انتخاب نیستند. برای جریان کامل این مرحله، ۱۳ scope فهرست‌شده بالا و در صورت نیاز همه ۲۲ ابزار قابل انتخاب‌اند. اختیار انتشار وجود ندارد.

۲. با عبور از مرحله مجوزها، اعتبارنامه‌های OAuth قبلی همان اتصال باطل و دعوت ۲۰دقیقه‌ای آماده می‌شود. تنظیم Bearer مستقل قبلی را حذف نکنید. در مرحله راهنمای ویزارد بمانید تا login تازه انجام شود.

۳. روی کامپیوتر مدیر، با **نام واقعی همان سرور OAuth** در Codex:

```bash
codex mcp logout SERVER_NAME
codex mcp login SERVER_NAME --oauth-client-registration dcr --scopes site:read,catalog:read,pages:read,pages:drafts:read,templates:read,media:read,actions:read,links:read,pages:create,pages:write,pages:validate,pages:preview,references:read
```

در مرورگر مدیر King رضایت تازه را تأیید کنید. این دستور ورود به MCP است، نه logout حساب اصلی Codex. گزینه Authenticate در نسخه دسکتاپ قبلی مالک نمایش داده نشد؛ همان روش CLI پذیرفته‌شده استفاده می‌شود. پارامترهای `login/logout`، `--scopes` و `--oauth-client-registration dcr` با help CLI نصب‌شده و [مستندات رسمی OpenAI](https://learn.chatgpt.com/docs/cli/reference) تطبیق داده شدند. اگر CLI دیگری انتخاب می‌شود، help همان executable معیار است؛ Auth جدید یا مسیر CIMD در King اضافه نشده است.

۴. Codex/اتصال MCP را reload کنید یا گفتگو تازه باز کنید تا `tools/list` جدید خوانده شود. نمایش Connected به‌تنهایی مجوز Write را ثابت نمی‌کند؛ باید ابزارهای Page Writing در فهرست اتصال حاضر باشند. یک `get_site_context` موفق، مرحله تأیید اتصال در پنل را تکمیل می‌کند. سپس list_block_types/get_block_schema → انتخاب media/CTA → create_page با dry_run → بررسی diff → create_page واقعی با کلید یکتا → validate_page → preview_page. صفحه واقعی یا Draft در این بررسی ساخته نشده است؛ اولین ساخت، مرحله بعد و با درخواست مالک انجام می‌شود.

Preview نیازمند session مرورگر مدیر فعال است. تغییر صفحه منتشرشده کپی Draft مستقل می‌سازد و صفحه اصلی را تغییر نمی‌دهد. برای اولین کار واقعی، شروع با Draft تازه کوتاه‌تر از fork/merge صفحه عمومی است؛ انتشار نهایی تصمیم دستی مدیر می‌ماند.

## Rollback مختص King

در همان پوشه unpacked و با متغیرهای OPcache تأییدشده بالا:

```bash
export KING_ROLLBACK_BACKUP='/var/backups/khanelsf-mcp-writing/release-EXACT_DIRECTORY_PRINTED'
bash ops/rollback.sh
```

این دستور maintenance و قفل خود King را می‌گیرد، فقط خانواده‌ها/credentialهای دارای ابزارهای این مرحله را در Installation فعلی باطل می‌کند، Page Writing را false می‌گذارد و scope اضافی را از env.before همان بکاپ برمی‌گرداند. سپس فایل‌های قبلی را از snapshot واقعی برمی‌گرداند؛ فایل‌های تازه quarantine می‌شوند. Bearer خواندنی و OAuth خواندنی مستقل حفظ می‌شوند. helper از stdin زیر www-data اجرا می‌شود و upload خصوصی /root برای آن باز نمی‌شود.

دو جدول افزایشی و Draft/Revisionهای ساخته‌شده باقی می‌مانند؛ rollback محتوای سایت، restore کامل DB، حذف جدول یا downgrade dependency انجام نمی‌دهد. env کامل روی env فعلی کپی نمی‌شود؛ تغییرات بعدی DB/APP_KEY/Origin حفظ می‌شوند. اگر سورس پس از نصب دستی تغییر کرده باشد، restore برای جلوگیری از overwrite متوقف می‌شود. هیچ reload سرویس مشترک یا دستوری برای CRM وجود ندارد. برای بازگشت اضطراری همان سورس جدید، می‌توان ابتدا فقط feature flag را false و config cache کینگ را بازسازی کرد؛ قفل/maintenance این اسکریپت برای انتظار پایان mutationهای درحال اجرا حفظ شده است.

نتیجه: کد موجود برای انتقال کنترل‌شده آماده است؛ مانع توسعه تازه‌ای شناسایی نشده است. اجازه اجرای Deploy، کنترل واقعی baseline/DB و وضعیت OPcache هنوز لازم‌اند. پذیرش MySQL/Production این مرحله با تست SQLite تاریخی جایگزین نشده است.
