# King CMS — ارزیابی ارتقای Framework و امنیت وابستگی‌ها

تاریخ ارزیابی: ۲۰۲۶-۱۲-۱۲، منطقه زمانی Asia/Tehran. پروژه بررسی‌شده: `D:\khanelsf\khanelsf`.

## تصمیم پیشنهادی

**وضعیت فعلی برای فعال‌سازی Remote MCP روی Production همچنان No-Go است.** Laravel 11 از دوره پشتیبانی امنیتی خارج شده و Audit تازه، ۱۰۰ زوج package/advisory در ۲۶ پکیج ثبت کرده است: ۹۸ مورد Production و ۲ مورد Development. این اعداد شمار یافته‌های وابستگی هستند و به معنای اثبات ۱۰۰ مسیر بهره‌برداری مستقل در سایت نیستند.

برای رفع فوری بدهی امنیتی، **Option A به‌عنوان پل کوتاه‌مدت** پیشنهاد می‌شود: Laravel 12.77.0، Filament 3.3.61، Livewire 3.8.14، Laravel MCP 1.4.0 و افزونه جلالی 4.10.0. Solver، نصب ایزوله و Audit این مجموعه موفق بود و هر ۳۲ تست MCP با ۲۵۵ assertion گذشت. این پیشنهاد مجوز استقرار نیست؛ پذیرش ماژول‌ها و Staging هنوز لازم است. پشتیبانی امنیتی Laravel 12 فقط تا ۲۴ فوریه ۲۰۲۷، یعنی **۷۴ روز** پس از تاریخ ارزیابی، باقی است.

**Option B مقصد بلندمدت** است: Laravel 13.46.0، Filament 5.12.5، Livewire 4.4.12، MCP 1.4.0 و Jalali 6.0.0. Solver و نصب آن موفق و Audit آن صفر بود، اما سورس فعلی در آغاز boot با ناسازگاری نوع property در Resourceهای Filament متوقف شد. این مسیر پروژه مهاجرت پنل و تست کامل است؛ تعویض ساده lock محسوب نمی‌شود. Laravel 13 تا ۱۷ مارس ۲۰۲۸، حدود **۴۶۱ روز**، پشتیبانی امنیتی دارد. اگر تیم بتواند پیش از استقرار، این مهاجرت و همه معیارهای پذیرش را کامل کند، رفتن مستقیم به B از دو بار استقرار جلوگیری می‌کند؛ شواهد فعلی برای ترجیح آن به‌عنوان اصلاح فوری کافی نیست. [سیاست رسمی Laravel](https://laravel.com/docs/13.x/releases)

## ۱. دامنه، روش و حفظ وضعیت پروژه

این مرحله ممیزی بود. بررسی شامل `composer.json`، `composer.lock`، inventory نصب واقعی، سورس ماژول‌ها، تست‌ها، گزارش فاز دوم MCP، metadata رسمی Packagist، Advisoryهای رسمی و راهنماهای ارتقا شد. هیچ اتصال عملیاتی به Production، اجرای migration واقعی، فعال‌سازی Remote، تغییر تنظیمات Codex یا نمایش اعتبارنامه انجام نشد.

در شروع، ۲۱ مسیر دارای تغییر قبلی بودند: ۱۳ modified و ۸ untracked مربوط به فاز Remote MCP. این وضعیت مبنای حفاظت قرار گرفت؛ تغییر قبلی با تغییر این ممیزی اشتباه گرفته نمی‌شود. آزمایش‌ها در مسیر ignored زیر اجرا شدند:

`storage/framework/testing/framework-upgrade-assessment/`

نسخه‌های source/config/tests/migrations به sandbox کپی شدند؛ `.env` عملیاتی کپی نشد. تست‌ها با SQLite حافظه‌ای، کلید مصنوعی، session/cache آرایه‌ای و mail آزمایشی اجرا شدند. vendor و سورس مورد استفاده کاندیداها مستقل بود. در baseline کامل، نگاشت autoload به سورس و vendor اصلی برگشت؛ DB و متغیرهای تست ایزوله ماندند ولی جداسازی مسیر فایل کامل نبود. اثر فایل نمونه PDF در بخش تست افشا و بازگردانی شد. scripts و plugins Composer در آزمایش نصب اجرا نشدند. بنابراین نصب موفق، معادل تأیید hookهای واقعی Deployment نیست.

شواهد محلی: `initial-state.json`، `source-hashes.json`، `inventory.json`، `audit-all.json`، `audit-prod.json`، `advisory-analysis.json`، پوشه `metadata/` و خروجی‌های هر case در sandbox. این شواهد موقت و ignored هستند؛ خلاصه قابل نگهداری و جدول کامل یافته‌ها در همین گزارش آمده است.

## ۲. زیرساخت و وابستگی‌های فعلی

### محیط تأییدشده Local

| جزء | مشاهده واقعی | نتیجه |
| --- | --- | --- |
| PHP CLI | 8.4.23، Windows، `C:\php84\php.exe` | نسخه FPM سرور از آن قابل استنتاج نیست |
| Composer | 2.8.8 | برای audit و حل وابستگی ایزوله استفاده شد |
| Laravel | 11.54.0 | پایان پشتیبانی امنیتی رسمی: ۱۲ مارس ۲۰۲۶ |
| Filament | 3.3.52 | شاخه 3 هنوز security support دارد، این patch دارای Advisory است |
| Livewire | 3.8.0، وابستگی غیرمستقیم Production | patch امنیتی لازم است |
| Laravel MCP | 0.9.7، وابستگی مستقیم Production | هدف 1.4.0، ارتقای major قرارداد SDK |
| PHP packages | ۱۲۹ Production + ۳۴ Development = ۱۶۳ | نسخه نصب‌شده همه با lock منطبق بود |
| Node / npm | 20.19.4 / 10.8.2 | Node 20 پایان پشتیبانی؛ CI جدید با Node 24 LTS پیشنهاد می‌شود |
| Frontend | Vite 5، Tailwind 3، laravel-vite-plugin 1 | مهاجرت Filament 5 نیازمند بازبینی theme/build جداگانه است |

Laravel 11 خارج از support است، حتی اگر برای یک Advisory خاص patch در شاخه 11 دیده شود. Filament 3 از ۱ اوت ۲۰۲۶ در دوره security-only است و تا ۱ ژانویه ۲۰۲۸ اصلاح امنیتی دارد؛ Filament 4 تا ۱۵ ژانویه ۲۰۲۸. تاریخ ثابت پایان پشتیبانی Filament 5 در منبع بررسی‌شده اعلام نشده و به انتشار 6 وابسته است. برای Livewire و افزونه جلالی تاریخ EOL تضمین‌شده پیدا نشد؛ «نصب‌شدنی» با «دارای قرارداد پشتیبانی تا تاریخ معین» یکسان نیست. [Laravel](https://laravel.com/docs/13.x/releases)، [Filament](https://filamentphp.com/docs/4.x/introduction/version-support-policy)، [Node](https://nodejs.org/en/about/previous-releases)

PHP 8.4 در سطح شاخه تا ۳۱ دسامبر ۲۰۲۸ security support دارد؛ patch محلی 8.4.23 آخرین patch نیست. API رسمی در زمان بررسی 8.4.28 با تاریخ ۱۹ نوامبر ۲۰۲۶ را برگرداند. مبنای استقرار پیشنهادی، آخرین patch تأییدشده 8.4، حداقل 8.4.28 در زمان این گزارش است؛ PHP 8.5 نیز مسیر قابل ارزیابی دارد، اما تست این ممیزی با 8.4.23 انجام شد. [سیاست PHP](https://www.php.net/supported-versions.php)، [نسخه‌های رسمی 8.4](https://www.php.net/releases/index.php?json&version=8.4)

manifest فعلی `php ^8.2` می‌گوید، اما lock فعلی هم با `symfony/clock` و `symfony/string` حداقل `>=8.4.1` دارد. بنابراین اختلاف minimum اعلام‌شده و پلتفرم مؤثر از قبل وجود دارد؛ این محدودیت فقط نتیجه ارتقای پیشنهادی نیست. برای Spatie، Spreadsheet، Jalali و کتابخانه‌های عمومی تاریخ پشتیبانی قراردادی مستقل احراز نشد؛ ارزیابی سازگاری این گزارش بر constraint رسمی نسخه انتخابی، Solver، Audit و تست تکیه دارد. برای MCP نیز باقی‌ماندن روی 0.x با وجود patch شاخه 1 پیشنهاد نمی‌شود؛ EOL تقویمی تضمین‌شده برای آن ساخته نشده است.

### احراز هویت، پرداخت و فرم‌ها

Sanctum، Passport، Cashier یا بسته فروشگاهی مستقل در lock وجود ندارد. guardهای `web` و `client` از نوع session و provider مدل User هستند. `app/Services/ClientAuthenticator.php` و `ClientAuthResponse.php` احراز هویت سفارشی و OTP را پشتیبانی می‌کنند. MCP policy/token مستقل خود را دارد. بنابراین advisory مربوط به Laravel TokenGuard به‌صرف وجود bearer در MCP قابل تعمیم نیست.

Cart، Checkout، Orders و زرین‌پال داخلی‌اند؛ `ZarinpalApiClient` و `ZarinpalGraphqlClient` از Laravel HTTP Client استفاده می‌کنند. Filament Forms/Actions/Tables، Livewire و Form Builder سفارشی لایه فرم را تشکیل می‌دهند. ارتقای Guzzle، Symfony، validation و session به این مسیرها می‌رسد، حتی وقتی پکیج مستقیم «payment» در Composer نداریم.

### نسخه پیشنهادی پکیج‌های اصلی

نسخه‌ها نتیجه واقعی Solver در تاریخ ارزیابی هستند. اجرای آینده باید Audit و Solver تازه داشته باشد؛ این گزارش درخواست pin دائمی به patch امروز نیست. فهرست همه پکیج‌ها و تغییرات هر کاندیدا در پیوست آمده است.

| پکیج | فعلی | A حل‌شده | B حل‌شده |
| --- | --- | --- | --- |
| `laravel/framework` | v11.54.0 | v12.77.0 | v13.46.0 |
| `filament/filament` | v3.3.52 | v3.3.61 | v5.12.5 |
| `filament/spatie-laravel-media-library-plugin` | v3.3.52 | v3.3.61 | v5.12.5 |
| `livewire/livewire` | v3.8.0 | v3.8.14 | v4.4.12 |
| `laravel/mcp` | v0.9.7 | v1.4.0 | v1.4.0 |
| `mokhosh/filament-jalali` | v3.5.0 | v4.10.0 | v6.0.0 |
| `spatie/laravel-medialibrary` | 11.23.0 | 11.23.17 | 11.23.17 |
| `spatie/laravel-pdf` | 2.13.1 | 2.13.1 | 2.13.1 |
| `spatie/image` | 3.9.4 | 3.9.10 | 3.9.10 |
| `chrome-php/chrome` | v1.16.1 | v1.17.1 | v1.17.1 |
| `barryvdh/laravel-dompdf` | v3.1.2 | v3.1.2 | v3.1.2 |
| `dompdf/dompdf` | v3.1.5 | v3.1.6 | v3.1.6 |
| `phpoffice/phpspreadsheet` | 3.10.7 | 3.10.10 | 3.10.10 |
| `guzzlehttp/guzzle` | 7.15.3 | 7.18.0 | 8.7.0 |
| `guzzlehttp/psr7` | 2.13.0 | 2.13.7 | 3.6.1 |
| `nesbot/carbon` | 3.13.2 | 3.15.2 | 3.15.2 |
| `league/commonmark` | 2.10.0 | 2.10.12 | 2.10.12 |
| `league/csv` | 9.28.0 | 9.31.1 | 9.31.1 |
| `league/flysystem` | 3.35.2 | 3.36.0 | 3.36.0 |
| `symfony/http-foundation` | v7.4.16 | v7.4.26 | v8.2.1 |
| `symfony/http-kernel` | v7.4.16 | v7.4.26 | v8.2.1 |
| `symfony/filesystem` | v7.4.18 | v8.2.1 | v8.2.1 |
| `symfony/html-sanitizer` | v7.4.14 | v7.4.26 | v8.2.1 |
| `symfony/yaml` | v7.4.13 | v8.1.14 | v8.2.1 |
| `nikic/php-parser` | v5.8.0 | v5.8.0 | v5.8.0 |
| `laravel/tinker` | v2.11.1 | v2.11.1 | v3.2.0 |
| `phpunit/phpunit` | 11.5.55 | 11.5.58 | 11.5.58 |

## ۳. ممیزی امنیتی رسمی و تحلیل کاربرد

### روش قابل تکرار

manifest/lock به sandbox کپی شد. Composer با home و cache اختصاصی، منبع canonical رسمی Packagist و بدون plugin/script اجرا شد؛ `audit --locked --format=json` برای همه و جداگانه `--no-dev` برای Production اجرا شد. هیچ Advisory ignore، فیلتر شدت یا منبع mirror جایگزین اعمال نشد. audit فعلی exit code برابر 1 و JSON معتبر داد؛ کاندیداهای A و B هر دو exit code برابر 0 و advisories خالی داشتند. [مرجع Composer Audit](https://getcomposer.org/doc/03-cli.md#audit)، [API رسمی Advisory](https://packagist.org/api/security-advisories/)

| تفکیک | نتیجه |
| --- | --- |
| همه | ۱۰۰ زوج در ۲۶ پکیج |
| Production | ۹۸ زوج در ۲۵ پکیج |
| Development-only | ۲ زوج high در `symfony/yaml` |
| مستقیم / غیرمستقیم | ۴۵ / ۵۵ زوج؛ این طبقه‌بندی مستقل از prod/dev است |
| شدت داده رسمی | ۱ critical، ۱۴ high، ۵۶ medium، ۱۵ low، ۱۴ بدون مقدار شدت |
| حداقل رفع همان Advisory | ۵۵ patch، ۹ minor، ۳۶ major |
| پکیج abandoned | موردی گزارش نشد |
| کاندیدا A / B | هر دو audit تمام prod+dev: صفر Advisory شناخته‌شده |

طبقه patch/minor/major با Composer Semver و نسخه‌های stable واقعی Packagist نسبت به نسخه فعلی محاسبه شد. «اولین نسخه خارج از affected range» در پیوست، حداقل رفع **همان ردیف** است؛ تضمین رفع مجموع Advisoryها یا support آن شاخه نیست. برای نمونه Laravel 11.56.1 یک هشدار را رفع می‌کند ولی جواب ۳۶ یافته Framework و پایان support نیست. مقدار null شدت با «نامشخص» حفظ شده و به low تبدیل نشده است.

### تحلیل Advisoryهای مهم در سورس King

| خانواده | یافته و نسخه اصلاح | ارتباط با King و اقدام لازم |
| --- | --- | --- |
| Laravel TokenGuard | critical، فعلی 11.54.0؛ patch شاخه فعلی 11.56.1؛ هدف A/B بالاتر از بازه آسیب‌پذیر | guardهای مشاهده‌شده session هستند؛ MCP از مقایسه hash و grant مستقل استفاده می‌کند. بهره‌برداری در King اثبات نشد. وجود هر route/API guard دیگر در نصب‌های مشتری باید بررسی شود؛ هیچ ignore صادر نشده |
| Laravel validation / request / URL | مجموعه ۳۶ یافته، شامل high در numeric exponent validation و حملات منابع؛ برخی اصلاح‌ها فقط در 12/13 موجودند؛ A=12.77.0 و B=13.46.0 Audit صفر | فرم عمومی، calculator، checkout، signed URL و host/proxy روی سطح Framework قرار دارند. قابلیت تازه‌ای مثل JsonSchema ممکن است در King 11 اصلاً فراخوانی نشده باشد؛ هر ردیف باید به call site نگاشت شود |
| Filament | RichEditor غیرفعال XSS تا 3.3.52، اصلاح 3.3.53؛ هشدارهای mounted action، relationship state و دیگر موارد تا patchهای 3.3.59 | پنل از RichEditor، Actions، فرم و relation manager استفاده دارد؛ نقش محدود، جعل action، disabled/hidden state و خروجی HTML باید تست شوند. هدف یکدست 3.3.61 یا 5.12.5 |
| Livewire | DOM XSS، فعلی 3.8.0؛ اصلاح 3.8.3 / 4.3.4 | state و تعامل سمت مرورگر؛ server-side authorization bypass ادعا نشده. تست PHP به‌تنهایی کافی نیست؛ browser regression لازم است |
| Laravel MCP | redirect SSRF در HTTP **client** برای نسخه‌های کمتر از 1.2.1؛ هدف 1.4.0 | ۱۳ ابزار King سرور read-only هستند؛ outbound MCP client در مسیر فعلی شناسایی نشد. سناریوی advisory با server bearer متفاوت است؛ SDK با وجود این باید به شاخه اصلاح‌شده منتقل شود |
| PhpSpreadsheet | چهار یافته، سه high؛ فعلی 3.10.7، اصلاح شاخه 3 از 3.10.8؛ هدف 3.10.10 | `ProductWorkbookReader` فقط XLSX با سقف 10MiB، ۳۰۰۰ zip entry و 100MiB unpacked می‌خواند و externalLinks/embeddings/macros را محدود می‌کند؛ این‌ها جای patch parser را نمی‌گیرند. `NetworkLocationImportService` از `IOFactory::load` استفاده می‌کند و دامنه قالب‌ها بازتر است |
| Chrome PHP | high، ساخت ناامن پوشه موقت profile؛ کمتر از 1.17.1؛ هدف 1.17.1 | PDF پیش‌فرض از Chrome است. سناریو به کاربر محلی دیگر با دسترسی temp و userDataDir پیش‌فرض مربوط است؛ چندکاربره‌بودن Production معلوم نیست. ادعای تصاحب قطعی سرور نمی‌شود |
| Dompdf | شش یافته، فعلی 3.1.5؛ هدف 3.1.6 | بسته نصب است؛ جریان اصلی مشاهده‌شده PDF از Spatie/Chrome استفاده می‌کند و call site مستقیم Barryvdh پیدا نشد. استفاده غیرمستقیم یا نصب دیگر باید جدا بررسی شود |
| Symfony HttpFoundation | شش یافته؛ از جمله high ReDoS پردازش Cache-Control؛ نخستین patch آن 7.4.19، هدف A=7.4.26 / B=8.2.1 | Request عمومی به parser هدر می‌رسد؛ این مورد به auth یا فایل ورودی خاص وابسته نیست. proxy/host و URL normalization نیز برای MCP و لینک‌ها مهم‌اند |
| Symfony Kernel/Routing | دو/سه یافته، patchهای 7.4.23 و 7.4.24؛ هدف 7.4.26 / 8.2.1 | route و path normalization، authorization و آرشیوهای پویا، callback پرداخت، sitemap؛ cross-module regression لازم است |
| Sanitizer / Mailer / Mime | چهار/دو/یک یافته؛ اصلاح‌های 7.4.22 تا 7.4.24، target بالاتر | متن غنی Page Builder، ایمیل فرم و رسید، HTML و recipient validation؛ محتوای ذخیره‌شده را بدون تست mass-rewrite نکنید |
| Filesystem / Flysystem | high در Symfony Filesystem و low در Flysystem؛ target A/B در پیوست | media، upload، backup/restore و path restriction حساس‌اند؛ permission و symlink را همراه upgrade بررسی کنید |
| Guzzle / PSR7 | پنج/یک یافته؛ اصلاح Guzzle تا 7.17.4 و PSR7 از 2.13.4؛ A=7.18.0/2.13.7، B=8.7.0/3.6.1 | زرین‌پال، ویدئو و دانلود/HTTP؛ B دو major اضافه دارد. redirect، proxy، encoding، retry و عدم افشای credential را با fake gateway تست کنید |
| CommonMark / CSV / Carbon | پنج/یک/دو یافته؛ target 2.10.12 / 9.31.1 / 3.15.2 | markdown و HTML، CSV exports/imports، تاریخ جلالی و صورتحساب. user-controlled formatها و ورودی بزرگ باید محدود و آزموده شوند |
| Symfony YAML | دو high؛ dev-only فعلی 7.4.13؛ A=8.1.14 / B=8.2.1 | سطح اجرای developer/CI با YAML نامطمئن؛ با --no-dev از artifact عملیاتی حذف می‌شود، اما CI نیز باید patch شود |

بازبینی مستقل متن Advisoryهای حساس انجام شد: [TokenGuard](https://github.com/laravel/framework/security/advisories/GHSA-f9x3-7vq9-cph6)، [Filament](https://github.com/advisories/GHSA-m9cv-24rx-8mv7)، [Livewire](https://github.com/advisories/GHSA-g3hc-697w-wm82)، [MCP](https://github.com/laravel/mcp/security/advisories/GHSA-xm6v-m5jf-fqcc)، [Spreadsheet XML](https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-rxj4-h86g-25gc)، [ODS](https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-j2w7-387v-m2rq)، [Chrome](https://github.com/chrome-php/chrome/security/advisories/GHSA-4685-2jw3-3x6c)، [Symfony Header](https://symfony.com/cve-2026-108082).

دو اختلاف منبع باید حفظ شوند: متن MCP از release 1.2.0 در شرح patch نام می‌برد اما فیلد patched و feed حداقل 1.2.1 را می‌دهند؛ مبنای محافظه‌کارانه این گزارش 1.2.1 و هدف 1.4.0 است. متن رسمی TokenGuard حداقل شاخه 13 را 13.29.0 نشان می‌دهد؛ در صورت تفاوت snapshot feed، هدف 13.46.0 بالاتر از هر دو است. درباره XML scanner، XXE/SSRF به PHP قدیمی‌تر از 8 یا گزینه LIBXML_NOENT وابسته است؛ DoS همچنان موضوع بررسی PHP 8 است. این موارد با «بهره‌برداری قطعی در King» برابر نیستند.

### جمع‌بندی Advisory به تفکیک پکیج

| پکیج / فعلی | محیط؛ نوع | تعداد | شدت‌ها | هدف A / B |
| --- | --- | --- | --- | --- |
| `chrome-php/chrome` v1.16.1 | P؛ مستقیم | 1 | high:1 | v1.17.1 / v1.17.1 |
| `dompdf/dompdf` v3.1.5 | P؛ غیرمستقیم | 6 | medium:4, low:2 | v3.1.6 / v3.1.6 |
| `filament/actions` v3.3.52 | P؛ غیرمستقیم | 3 | نامشخص:3 | v3.3.61 / v5.12.5 |
| `filament/filament` v3.3.52 | P؛ مستقیم | 3 | نامشخص:3 | v3.3.61 / v5.12.5 |
| `filament/forms` v3.3.52 | P؛ غیرمستقیم | 5 | نامشخص:4, high:1 | v3.3.61 / v5.12.5 |
| `filament/infolists` v3.3.52 | P؛ غیرمستقیم | 1 | نامشخص:1 | v3.3.61 / v5.12.5 |
| `filament/notifications` v3.3.52 | P؛ غیرمستقیم | 1 | نامشخص:1 | v3.3.61 / v5.12.5 |
| `filament/tables` v3.3.52 | P؛ غیرمستقیم | 2 | نامشخص:2 | v3.3.61 / v5.12.5 |
| `guzzlehttp/guzzle` 7.15.3 | P؛ غیرمستقیم | 5 | low:3, medium:2 | 7.18.0 / 8.7.0 |
| `guzzlehttp/psr7` 2.13.0 | P؛ غیرمستقیم | 1 | medium:1 | 2.13.7 / 3.6.1 |
| `laravel/framework` v11.54.0 | P؛ مستقیم | 36 | medium:28, high:3, low:4, critical:1 | v12.77.0 / v13.46.0 |
| `laravel/mcp` v0.9.7 | P؛ مستقیم | 1 | medium:1 | v1.4.0 / v1.4.0 |
| `league/commonmark` 2.10.0 | P؛ غیرمستقیم | 5 | medium:3, low:1, high:1 | 2.10.12 / 2.10.12 |
| `league/csv` 9.28.0 | P؛ غیرمستقیم | 1 | medium:1 | 9.31.1 / 9.31.1 |
| `league/flysystem` 3.35.2 | P؛ غیرمستقیم | 1 | low:1 | 3.36.0 / 3.36.0 |
| `livewire/livewire` v3.8.0 | P؛ غیرمستقیم | 1 | medium:1 | v3.8.14 / v4.4.12 |
| `nesbot/carbon` 3.13.2 | P؛ غیرمستقیم | 2 | medium:2 | 3.15.2 / 3.15.2 |
| `phpoffice/phpspreadsheet` 3.10.7 | P؛ مستقیم | 4 | high:3, medium:1 | 3.10.10 / 3.10.10 |
| `symfony/filesystem` v7.4.18 | P؛ غیرمستقیم | 1 | high:1 | v8.2.1 / v8.2.1 |
| `symfony/html-sanitizer` v7.4.14 | P؛ غیرمستقیم | 4 | medium:2, low:2 | v7.4.26 / v8.2.1 |
| `symfony/http-foundation` v7.4.16 | P؛ غیرمستقیم | 6 | medium:4, low:1, high:1 | v7.4.26 / v8.2.1 |
| `symfony/http-kernel` v7.4.16 | P؛ غیرمستقیم | 2 | high:1, low:1 | v7.4.26 / v8.2.1 |
| `symfony/mailer` v7.4.15 | P؛ غیرمستقیم | 2 | medium:2 | v7.4.26 / v8.2.1 |
| `symfony/mime` v7.4.16 | P؛ غیرمستقیم | 1 | medium:1 | v7.4.26 / v8.2.1 |
| `symfony/routing` v7.4.15 | P؛ غیرمستقیم | 3 | medium:3 | v7.4.26 / v8.2.1 |
| `symfony/yaml` v7.4.13 | D؛ غیرمستقیم | 2 | high:2 | v8.1.14 / v8.2.1 |

## ۴. مقایسه واقعی مسیرهای ارتقا

### نتیجه Composer Solver و نصب

| آزمایش | نتیجه | دلیل / شاهد |
| --- | --- | --- |
| A با Jalali فعلی 3.5.0 | exit 2 | نیاز `illuminate/contracts ^10|^11` با Laravel 12 ناسازگار است |
| A با Jalali 4.10.0 | exit 0 | Laravel 12 + Filament 3 + Livewire 3 + MCP 1.4 حل شد |
| B با Filament 3.3.61 و Jalali 4.10.0 | exit 2 | افزونه تقویم حداکثر contracts 12 را می‌پذیرد |
| B با Filament 5 / Livewire 4 / Jalali 6 | exit 0 | مجموعه مدرن حل شد |
| نصب واقعی vendor ایزوله A / B | هر دو exit 0 | با dev؛ بدون scripts/plugins، vendor مستقل |
| شبیه‌سازی install --no-dev A / B | هر دو exit 0 | فقط dry-run؛ نصب تمیز artifact Production هنوز انجام نشده |
| Audit تمام وابستگی‌های A / B | هر دو exit 0 | بدون ignore، advisory خالی |

Filament 3.3.61 طبق metadata واقعاً Laravel 13 را می‌پذیرد؛ این گزارش ادعا نمی‌کند «Laravel 13 الزاماً با Filament 3 ناسازگار است». مانع ترکیب بررسی‌شده، **افزونه جلالی** است. حذف/جایگزینی تقویم یا نگهداری fork می‌تواند مسیر B با Filament 3 را ممکن کند، ولی آن مسیر در این ممیزی پیاده‌سازی و تأیید نشده و هزینه نگهداری دارد. Jalali 6 از Filament 4/5 و Laravel 13 پشتیبانی می‌کند. [metadata Filament](https://repo.packagist.org/p2/filament/filament.json)، [metadata Jalali](https://repo.packagist.org/p2/mokhosh/filament-jalali.json)

| معیار | Option A | Option B |
| --- | --- | --- |
| Framework | 12.77.0 | 13.46.0 |
| پنل / Livewire | 3.3.61 / 3.8.14 | 5.12.5 / 4.4.12 |
| MCP / Jalali | 1.4.0 / 4.10.0 | 1.4.0 / 6.0.0 |
| PHP حداقل Framework | 8.2 | 8.3 |
| PHP حداقل lock واقعی حل‌شده | **8.4.1** | **8.4.1** |
| PHP مبنای استقرار پیشنهادی | آخرین patch 8.4، حداقل 8.4.28 امروز | همان؛ ارزیابی 8.5 به‌صورت gate جدا |
| پایان security Laravel | 2027-02-24 | 2028-03-17 |
| فرصت از تاریخ گزارش | ۷۴ روز | ۴۶۱ روز |
| تعداد بسته prod/dev در lock | ۱۳۰ / ۳۳ | ۱۳۹ / ۳۳ |
| تغییر نسخه/اضافه/حذف نسبت به پایه | ۱۰۲ | ۱۲۳ |
| تغییرات احتمالی سورس | متوسط؛ تقویم، request/validation، تست‌های واقعی | زیاد؛ همه موارد A به‌علاوه پنل، schema، Livewire4، theme، HTTP majorها |
| وضعیت runtime فعلی کپی سورس | MCP suite موفق | fatal هنگام boot؛ هیچ تست MCP اجرا نشد |
| migration | بررسی incremental schema و migration بسته‌ها؛ اجبار به rewrite داده مشاهده نشد | همان؛ UI migration با data migration یکسان نیست؛ schema واقعی باید diff شود |
| regression/deployment | متوسط تا زیاد، عمر کوتاه branch | زیاد، نیازمند staging و مهاجرت UI کامل |
| rollback | release قبلی و DB سازگار، با شرط عدم ورود داده ناسازگار | حساس‌تر به assets، state فرم، media و session/cache؛ rollback rehearsal لازم |

حداقل 8.4.1 از مجموع constraintهای lock، از جمله برخی Symfony 8 و Spatie Image، به دست آمده است؛ استفاده از PHP 8.2 صرفاً با استناد به minimum لاراول برای این lock اشتباه است. هیچ `--ignore-platform-reqs` برای تأیید سازگاری استفاده نشد.

### Breaking changeهای نیازمند اقدام

در A باید تغییرات Laravel 11→12 شامل container/default parameter، validation، رفتار schema introspection و شناسه UUID در صورت استفاده از trait مربوط، بررسی شوند. Carbon پروژه از قبل major 3 است؛ «مهاجرت تازه از Carbon 2» برای این پروژه فرض نمی‌شود. Jalali major باید با override منتشرشده و تبدیل تاریخ در حسابداری/پروژه‌ها آزموده شود. [راهنمای Laravel 12](https://laravel.com/docs/12.x/upgrade)

در B گذر Filament 3→4→5 شامل تغییر Form به Schema، namespace کامپوننت‌های layout و Get/Set، انواع propertyهای navigation، API Actions، theme با Tailwind 4.1 و تغییر پیش‌فرض‌های file disk/visibility و filter است. Livewire 4 تغییرات config، component key و binding رویدادهایی مانند `.blur`/`.change` دارد؛ اتکای فعلی به تعامل فوری باید browser-test شود. Guzzle 8 و PSR7 3 نیز باید در HTTP gatewayها بررسی شوند. [Filament 4](https://filamentphp.com/docs/4.x/upgrade-guide)، [Filament 5](https://filamentphp.com/docs/5.x/upgrade-guide)، [Livewire 4](https://livewire.laravel.com/docs/4.x/upgrading)

Laravel 13 تغییراتی در RequestForgeryProtection، cache serialization/کلیدهای پیش‌فرض، routing و رفتار upsert در MySQL دارد. `app/Services/CheckoutIdempotency.php` واقعاً از `upsert` استفاده می‌کند؛ تست SQLite جای تست MySQL Staging را نمی‌گیرد. callbacks پرداخت، modal form و MCP باید با CSRF/origin و proxy واقعی دوباره تأیید شوند. named argumentهای Framework نیز قرارداد پایداری کامل ندارند. [راهنمای Laravel 13](https://laravel.com/docs/13.x/upgrade)

خطای واقعی B بدون اصلاح سورس:

```text
Type of App\Filament\Resources\CategoryResource::$navigationGroup must be UnitEnum|string|null
(as in class Filament\Resources\Resource)
app/Filament/Resources/CategoryResource.php:17
```

این فقط نخستین مانع boot است؛ اصلاح یک property به معنای اتمام مهاجرت ۳۷ Resource نیست. در بررسی سورس، ۱۸۴ فایل PHP زیر `app/Filament`، ۳۷ Resource اصلی، ۳۵ فایل دارای کاربرد جلالی، ۶۱ فایل با الگوهای API فرم/layout Filament 3 و ۳۰ Blade دارای wire/livewire شناسایی شدند. این شمارش‌ها اندازه سطح بازبینی‌اند، نه تعداد فایل‌هایی که قطعاً باید تغییر کنند.

## ۵. تأثیر بر ماژول‌های King و فایل‌های احتمالی اصلاح

سطح A/B برآورد ریسک مهاجرت است؛ جز boot failure B، الزام تغییر خط مشخص هنوز با پیاده‌سازی اثبات نشده است. مسیرها نسبت به ریشه پروژه‌اند.

| ماژول | A / B | فایل‌ها و موضوع بازبینی / آزمون پذیرش |
| --- | --- | --- |
| Page Builder | متوسط / بسیار زیاد | `app/Filament/Resources/PageResource.php`، `app/Filament/Forms/Components/BlockBuilder.php`؛ load/save، reorder، clone، validation و حفظ JSON ناشناخته |
| Template Editor | متوسط / بسیار زیاد | `app/Filament/Resources/TemplateResource.php`، `app/Services/TemplateService.php`، `TemplateDuplicator.php`؛ schema، scope، preview و ارث‌بری context |
| Registry و catalog | متوسط / زیاد | `app/CMS/Blocks/BlockRegistry.php`، `app/CMS/Capabilities/SourceSchemaReader.php`؛ حفظ type/template/metadata، تطبیق parser با namespaceهای تازه Filament؛ `nikic/php-parser` فعلاً exact 5.8.0 |
| Hydrator و normalizer | متوسط / زیاد | `app/CMS/Blocks/BlockEditorHydrator.php` و `Contracts/BlockNormalizer.php`؛ round-trip و idempotence؛ هیچ mass-normalize محتوا بدون snapshot |
| Action Foundation | متوسط / زیاد | `app/CMS/Actions/Normalizers/ActionDestinationNormalizer.php`، `Validation/`، `Resolution/`، `Filament/ActionPickerService.php`؛ URL، internal entity، modal form و عدم تغییر مقصد |
| Media Foundation | متوسط / زیاد | `app/Services/ServiceMediaService.php`، `ProductMediaService.php`، Resourceهای Media؛ Media ID، conversions، Alt، public/private disk و URLهای قبلی؛ تغییر پیش‌فرض visibility نباید رسانه را ناخواسته افشا کند |
| Hero | متوسط / زیاد | `app/CMS/Blocks/Hero/HeroDataNormalizer.php`، `HeroMediaResolver.php` و viewهای Hero؛ Hero legacy/v2، breakpoint و media fallback |
| Content Tabs | متوسط / زیاد | `app/CMS/Blocks/ContentTabs/ContentTabsDataNormalizer.php` و schema/viewها؛ Default/Steps، keyboard، mobile، state و actions |
| Pricing Cards | متوسط / زیاد | `app/CMS/Blocks/Pricing/PricingCardsDataNormalizer.php`؛ Pricing Models، واحد پول، null/zero و modal destination |
| Feature Grid | متوسط / زیاد | `app/CMS/Blocks/FeatureGrid/FeatureGridDataNormalizer.php`؛ Horizontal/Bento، nested item و ترتیب موبایل |
| FAQ | متوسط / زیاد | `app/CMS/Blocks/Faq/FaqDataNormalizer.php`؛ Split، accordion/ARIA، sanitize و JSON-LD |
| CTA | متوسط / زیاد | `app/CMS/Blocks/CTA/CTADataNormalizer.php`؛ Blueprint روشن/تیره، عرض و modal lazy attribution |
| Service Hierarchy | متوسط / زیاد | `app/Services/ServiceQueryService.php`، `ServiceArchiveContextBuilder.php`، `ServiceTemplateRuntime.php`، `app/Http/Controllers/ServiceController.php`؛ parent/child، canonical، archive template و لینک‌ها |
| Blog / Posts | متوسط / زیاد | `app/Models/Post.php` و Resource/controller مربوط؛ انتشار، slug، pagination، HTML sanitization و media |
| Projects | متوسط / زیاد | `app/Services/ProjectTemplateContextBuilder.php`، `ProjectServiceResolver.php`، `ProjectGalleryDiscoveryService.php`؛ service relation، gallery، filter و preview |
| Products / Shop | زیاد / زیاد | `app/Services/ProductTemplateRuntime.php`، `ProductPricingService.php`، `ShopArchiveService.php`، `ProductImport/ProductWorkbookReader.php`؛ قیمت/موجودی، import مخرب، فیلتر و Media |
| Cart / Checkout | زیاد / بسیار زیاد | `app/Http/Controllers/CartController.php`، `CheckoutController.php`، `app/Services/CartService.php`، `CheckoutIdempotency.php`؛ transaction، concurrency، session، repeat submission و MySQL upsert |
| Orders | زیاد / زیاد | `app/Services/OrderPaymentService.php`، `PublicOrderAccess.php`، `PublicAccountNavigation.php`؛ authorization، total، receipt و signed/opaque access |
| Payment Gateway | زیاد / بسیار زیاد | `app/Services/ZarinpalApiClient.php`، `ZarinpalGraphqlClient.php`، `ZarinpalPaymentGateway.php`، `app/Http/Controllers/ZarinpalPaymentController.php`؛ fake gateway، retry، double callback، amount mismatch و rollback transaction |
| Form Builder | زیاد / بسیار زیاد | `app/Services/FormSchema.php`، `FormSchemaIdentityManager.php`، `FormSubmissionService.php`، `FormAttributionSession.php` و Filament Resource؛ field identity، conditional validation، upload و modal/page parity |
| Calculator | زیاد / زیاد | `app/Services/Calculators/`، `CalculatorSubmissionReport.php`؛ precision، eligibility، numeric exponent/DoS، stored answer snapshot و PDF |
| Authentication / OTP | زیاد / زیاد | `config/auth.php`، `app/Services/ClientAuthenticator.php`، `ClientAuthResponse.php` و routeهای login؛ rate limit، expiry، session fixation و جداسازی نقش client/admin |
| Jalali / مالی | زیاد / بسیار زیاد | `app/Support/PersianDate.php`، `MonthResolver.php`، `InvoiceNumberGenerator.php`، `ClientProjectCycleResolver.php`، override `resources/views/vendor/filament-jalali/jalali-date-time-picker.blade.php`؛ مرز ماه/سال، timezone، null و اعداد فارسی |
| PDF / import / backup | زیاد / زیاد | `config/laravel-pdf.php`، `app/Providers/ChromePdfDiagnosticsServiceProvider.php`، `NetworkLocationImportService.php`، `BackupRestoreService.php`؛ تغییر signature driver، Chrome timeout/sandbox/temp، path safety و فرمت مخرب |
| SEO | متوسط / زیاد | `app/Services/SeoService.php`، `SitemapService.php`، routeها و viewهای SEO؛ canonical، robots، redirect، sitemap و structured data |
| MCP Local / Remote | زیاد / زیاد | `app/Mcp/`، `app/Providers/KingMcpServiceProvider.php`، `config/king-mcp.php`، CLI مدیریت token؛ ماتریس امنیت بخش بعد الزامی است |

## ۶. سازگاری Remote MCP و قرارداد SDK

SDK هدف واقعی 1.4.0 با سورس رسمی بررسی شد. `KingPageBuilderServer` همچنان به `Server` با tools/capabilities و pagination متکی است؛ `ReadTool::toArray()`، `Request::all()`، Response structured/error و factoryهای استفاده‌شده برقرارند. در SDK جدید برخی helperهای session از Request و پارامتر صریح session در HttpTransport حذف شده‌اند؛ provider کینگ transport را مستقیم instantiate نمی‌کند و از `Mcp::web` استفاده دارد. بنابراین نبود شکست در A با اجرای تست اثبات شد، اما نمی‌توان APIهای خارجی مصرف‌نشده را ثابت فرض کرد. [metadata SDK](https://repo.packagist.org/p2/laravel/mcp.json)، [سورس Server 1.4](https://raw.githubusercontent.com/laravel/mcp/v1.4.0/src/Server.php)

SDK جدید middlewareهای `AddWwwAuthenticateHeader` و `AddAuthorizationFramingHeaders` را اضافه می‌کند؛ framing به routeهای OAuth مربوط است، در حالی که King OAuth/Passport route ثبت نکرده است. پاسخ 401 ممکن است header challenge SDK بگیرد؛ client integration باید status/header را بسنجد. خطاهای JSON-RPC در transport جدید می‌توانند HTTP 400/404/500 داشته باشند؛ initialized notification همچنان 202 است. تست صرف وجود tools کافی نیست.

| موضوع | قرارداد امنیتی که باید حفظ شود | شاهد / gate |
| --- | --- | --- |
| ابزارها | دقیقاً ۱۳ ابزار discovery/read، بدون write/publish | `KingPageBuilderServer` و discovery؛ tools/list و callهای مجاز/نامجاز |
| Streamable HTTP | initialize، initialized، tools/list/call، negotiation و خطای سازگار؛ state/session ضروری فرض نشود | suite A موفق؛ آزمون HTTPS مستقل در بخش تست |
| Token | secret تصادفی، ذخیره hash، audience + installation + owner/issuer + expiry/revocation | `McpTokenService.php` و مدل `KingMcpToken.php`؛ هیچ تبدیل به token ضعیف یا auth عمومی SDK |
| Middleware و transport | remote پیش‌فرض خاموش، HTTPS، raw Host و canonical origin، proxy صریح CIDR؛ رد ambiguity | `McpAccessPolicy.php`، `McpAccess.php` و provider؛ TLS مستقیم/پراکسی معتبر/جعل forwarded |
| Scope / tool allowlist | deny-by-default، scope و subset مستقل token | tool غیرمجاز حتی با token معتبر رد شود |
| Record restriction | scope در سطح رکورد، عدم افشای draft/disabled یا شناسه خارج از مجوز | response و SQL guardهای read-only، نسبت parent/child و media |
| Rate limiting | محدودسازی token/client با رفتار 429 پایدار | cache واقعی Staging و proxy headers تأیید شود |
| Audit | metadata کافی، بدون raw credential و بدون تغییر CMS | `McpSecurityAudit.php`؛ logهای rotate/revoke/error بدون secret |
| Rotation / revocation | serialization مدیریت token، commit و delivery یکپارچه، token قبلی بی‌اعتبار | CLI `ManageKingMcpToken.php`؛ تست race، failure و secret-file خارج پروژه |
| Emergency Disable | marker قبل از انتظار lock، revoke همه remoteها، resume بدون احیای token سابق | تست lifecycle و crash/failure؛ emergency هرگز برای عبور deploy حذف نشود |
| Migration | `2026_12_12_000001_add_remote_identity_to_king_mcp_tokens.php`، ستون‌های افزایشی issuer/audience/replacement | روی DB واقعی اجرا نشده؛ schema و index و سازگاری نسخه قبلی در Staging |
| Local | loopback workflow و policy محلی پابرجا؛ remote enable جایگزین local نیست | tests Local و Remote هر دو در suite ۳۲تایی |
| Read-only | بدون روش نوشتن محتوا، حفظ deny SQL mutation و عدم تغییر قبل/بعد CMS | عدم تغییر کد ابزارها؛ DB fixtures و harness؛ محدودیت read-only در token کافی نیست، policy و query نیز لازم‌اند |

خط مبنا ۳۲ تست / ۲۵۵ assertion فاز دوم باید بعد از **هر مجموعه نهایی وابستگی و هر اصلاح مهاجرت** دوباره اجرا شود. A همین baseline را گذراند. B پیش از آغاز تست متوقف شد؛ برای B هیچ تأیید سازگاری runtime صادر نمی‌شود. موفقیت Local TLS fixture نیز تأیید اتصال واقعی Production نیست.

## ۷. محیط Production و پیش‌نیاز استقرار

در این ممیزی دسترسی مجاز و قابل استفاده‌ای برای shell/پنل Production وجود نداشت. نسخه PHP-FPM، CLI سرور، DB، Redis، reverse proxy، worker، Chromium و extensionهای Production **تأییدنشده** هستند. از Local یا header وب نسخه آن‌ها استنتاج نشد و `.env` یا سرور تغییر نکرد.

پیش از انتخاب artifact باید نسخه FPM و CLI یکسان و سازگار، `composer check-platform-reqs --no-dev` روی سرور هدف، DB/driver واقعی، charset/collation/sql_mode، InnoDB/transaction، session/cache backend و queue workers ثبت شود. extensions مورد نیاز lock باید با محیط واقعی تطبیق داده شوند؛ گروه‌های مهم شامل mbstring، intl، fileinfo، bcmath، curl، openssl، PDO/driver، DOM/XML، zip و gd/exif برای تصویر و Spreadsheet هستند. Local این مجموعه‌های مورد استفاده را دارد؛ وجود همه آن‌ها روی FPM تأیید نشده است.

PHP پایین‌تر از 8.4.1 برای lockهای حل‌شده کافی نیست. security patch روز PHP نیز شرط جداست. Composer build باید روی پلتفرم هدف/معادل آن با CA معتبر اجرا شود؛ Node روی سرور runtime لازم نیست اگر assets از CI تحویل شوند. Chromium binary، temp permissions، محدودیت process، font فارسی و تنظیم sandbox واقعی PDF باید تست شوند؛ `no_sandbox` را برای رفع خطای فرضی فعال نکنید.

برای MCP نیاز به HTTPS واقعی، عبور Authorization بدون log خام، reverse proxy شناخته‌شده، APP_URL دقیق همان نصب، installation identity یکتا، cache مشترک rate limit در صورت چند worker و مسیر امن audit/marker/secret-file است. این‌ها با اجرای Laravel یا دیتابیس روی کامپیوتر Codex ارتباطی ندارند؛ PHP و DB روی سرور نصب King اجرا می‌شوند.

## ۸. شواهد تست، خط مبنا و تفکیک Regression

| آزمون | نتیجه واقعی | حدود استنتاج |
| --- | --- | --- |
| baseline فعلی، PHPUnit 11.5.55، PHP 8.4.23 | ۱۶۴۲ تست، ۱۵۸۷۸ assertion؛ ۱۵۷۶ pass، ۳۹ failure، ۱۶ error، ۱۱ skipped؛ exit 1؛ 22:04، 496MiB | اجرای کامل روی وابستگی فعلی با DB حافظه‌ای؛ baseline سبز نیست |
| MCP روی A، PHPUnit 11.5.58 | **۳۲ تست، ۲۵۵ assertion، همگی موفق**؛ exit 0؛ 01:24، 104MiB | قرارداد فعلی King با SDK 1.4 و Laravel12 در همین fixture تأیید شد |
| نمونه ماژولی A | ۲۳ method انتخابی با data provider = **۲۷ تست، ۸۶۸ assertion**؛ ۲۶ pass و یک failure تاریخی Registry؛ exit 1؛ 02:34، 200MiB | هر ۲۷ نام و نتیجه با subset baseline منطبق و assertion کل همان ۸۶۸ بود؛ در این subset failure جدید دیده نشد |
| HTTPS fixture روی A | exit 0، TLS certificate verified، Streamable HTTP، ۱۳ ابزار، identity مطابق، قبل/بعد CMS بدون تغییر و credential در audit دیده نشد | دامنه مصنوعی و DB مصنوعی، نه khanelsf.ir؛ ۵۰ block type پاسخ fixture است و اثبات Production نیست |
| MCP روی B | fatal در CategoryResource؛ exit 255، پیش از اجرای تست | صفر تست موفق قابل انتساب؛ نیازمند مهاجرت سورس پنل |
| Frontend build کپی A | Vite 5.4.21، exit 0، ۲۳ module، 13.45s | با node_modules موجود و Node20؛ clean npm ci/Node24 یا theme Filament5 را تأیید نمی‌کند |
| تلاش اول baseline | محدودیت پیش‌فرض 128MiB در ExtendedCompilerEngine به OOM رسید | خطای محیط اجرای آزمایش؛ rerun با memory_limit=1G فقط برای process تست انجام و کامل شد؛ ini سرور تغییر نکرد |
| تلاش گسترده ماژولی A | در سقف ۴۸۰ ثانیه متوقف شد و JUnit کامل نداد | موفق محسوب نشد؛ به‌جای ادعای پوشش کامل، نمونه محدود بالا با log/JUnit کامل اجرا شد |

fixture HTTPS مسیر initialize، notifications/initialized، tools/list، get_site_context، list_pages، list_block_types و get_block_schema را بررسی کرد. client آزمون stdlib پایتون بود و Laravel/DB محلی برای client لازم نداشت. این نتیجه جای پذیرش پراکسی واقعی سرور را نمی‌گیرد.

انتخاب نمونه A شامل Activity Wizard، Block Builder/Registry، Calculator Report/Scoring، Checkout/Idempotency، Client Auth، Commerce، Tabs، CTA، FAQ، FeatureGrid، Form، Hero، Pricing، Product Import، SEO، Service Archive/Hierarchy و زرین‌پال manual بود. فهرست دقیق ۲۳ method در `A-compatible/smoke-selection.json` و JUnit در `A-compatible/smoke-tests.xml` قرار دارد. اجرای کامل همه ۱۶۴۲ تست روی A و هر آزمون runtime روی B هنوز gate آینده است؛ «عدم regression در ۲۷ تست» به همه ماژول‌ها تعمیم داده نمی‌شود.

۱۱ skipped شامل شش تست concurrency واقعی InnoDB، یک migration MySQL، یک shop filter MariaDB و سه زرین‌پال Sandbox بودند. بنابراین concurrency/DB واقعی و پرداخت واقعی تأیید نشده‌اند. build فقط درباره assets موجود است؛ هشدار chunk بزرگ‌تر از 500kB و caniuse-lite قدیمی مشاهده شد و هیچ وابستگی JS تغییر نکرد.

در baseline، ۵۵ issue (۳۹ failure + ۱۶ error) شامل هر شش مورد تاریخی است؛ **۴۹ مورد دیگر** نیز در همین اجرای پیش از upgrade ثبت شدند. این‌ها نیازمند triage محصول/fixture/محیط‌اند؛ از مشاهده baseline نمی‌توان علت همه را ثابت کرد. پیوست ج نام کامل issueها را ثبت می‌کند. به‌ویژه media validation، Hero theme، Revision و Footer در baseline error دارند؛ تا تعیین تکلیف نباید ادعای بی‌خطر بودن ارتقا برای این مسیرها کرد.

**محدودیت جداسازی baseline:** probe بدون boot نشان داد `Tests\TestCase` و `InvoicePdfGenerator` در baseline از ریشه اصلی بارگذاری شده‌اند؛ autoload کپی vendor، نگاشت مورد انتظار را اعمال نکرد. محیط تست DB/credential قبل از bootstrap اجبار شده بود، اما نوشتن مشتق فایل نمونه به `output/pdf/invoice-sample.pdf` در تست `InvoicePdfFoundationTest.php:35` به ریشه اصلی رسید. این فایل در آغاز clean بود؛ نسخه بازتولیدشده در sandbox نگه‌داری و فایل اصلی byte-for-byte از همان نسخه Git آغازین بازیابی شد. کنترل نهایی هیچ تغییر پایدار PDF نشان نداد. سورس محصول و composer/lock/vendor registry تغییر نکردند. اجرای بعدی باید در checkout/container با autoload و base_path اثبات‌شده و filesystem مستقل باشد؛ این کاستی harness را نباید با regression Framework اشتباه گرفت.

شواهد: `current-baseline-output-1G.txt`، `current-baseline.xml`، `test-comparison.json`، `A-compatible/mcp-tests-output.txt`، `A-compatible/mcp-tests.xml`، `A-compatible/smoke-output.txt`، `A-compatible/smoke-tests.xml`، `A-compatible/https-output.txt` و `B-modern/mcp-tests-output.txt` در sandbox.

SHA-256 lockهای آزمایشی:

- A: `1937c58ad6cc4cfbd575943570d79154e841e0b2d6ca9d6afca9fd956ec57270`
- B: `e224f5447081f6337a4447325b89742c9c0adc39d0b62c04fa88e967fc9a6f60`


### شش شکست تاریخی توسعه بلوک‌ها

این شش مورد در `docs/cta-blueprint-phase-5.md` پیش از این ارزیابی ثبت شده‌اند؛ نباید به‌عنوان regression تازه Framework شمرده شوند. همچنین baseline کامل ممکن است شکست‌های دیگری داشته باشد؛ «فقط شش شکست موجود است» فرض معتبر نیست.

| تست تاریخی | علت ثبت‌شده |
| --- | --- |
| `BlockFoundationTest::test_registry_resolves_the_explicit_hero_definition_and_metadata` | انتظار ثابت قدیمی از فهرست Registry |
| `BlockFoundationTest::test_page_builder_keeps_the_current_hero_block_schema_and_data_shape` | انتظار schema تخت Hero قدیمی |
| `BlockFoundationTest::test_template_builder_keeps_the_current_hero_block_schema` | همان تفاوت schema قدیمی |
| `BlockBuilderEditorTest::test_registered_static_and_dynamic_blocks_render_as_canvas_cards_with_inspectors` | انتظار markup قدیمی `<small>hero</small>` |
| `CTAV2Test::test_image_cta_uses_a_viewport_surface_with_a_bounded_inner_container` | regex جایگاه container و branch موجود full_width_content |
| `CTAV2Test::test_modal_form_action_is_lazy_and_fragment_contains_cta_attribution` | assertDontSee سراسری email با modal ثبت‌نام checkout موجود برخورد دارد |

هیچ‌یک در این ممیزی اصلاح یا ignore نشد. معیار تفکیک regression، مقایسه **نام تست، ورودی و پیام خطا در محیط یکسان** است؛ کم‌کردن عدد ۶ از مجموع شکست‌ها روش معتبری نیست. خطای محیطی مثل محدودیت حافظه نیز باید از خطای محصول جدا ثبت شود.

## ۹. برنامه اجرایی مرحله‌ای و قابل برگشت

| مرحله | اقدام در اجرای آینده، پس از تصمیم کاربر | gate خروج و Rollback |
| --- | --- | --- |
| ۰. حفاظت | snapshot نسخه فعلی، ۲۱ تغییر قبلی، DB/media، schema، asset manifest و تنظیمات بدون افشای secrets؛ تعیین owner هر نصب | backup قابل restore؛ تغییرهای قبلی در شاخه مستقل محفوظ |
| ۱. baseline | اجرای کامل PHP suite روی وابستگی فعلی و DB معادل Production؛ ثبت شش مورد تاریخی و سایر failures مستقل؛ browser flow فعلی | فهرست قبول‌شده failures با علت و evidence؛ هیچ failure جدید با برچسب «قدیمی» پنهان نشود |
| ۲. محیط ایزوله | شاخه/checkout مستقل، DB anonymized، cache/queue/mail/storage جدا؛ پلتفرم PHP هدف، CI Node LTS | اثبات عدم تماس به payment/SMS/mail واقعی یا نوشتن روی Production |
| ۳. dependency | A یا B با constraints بررسی‌شده و lock تازه، install کامل، platform check، Audit prod+dev؛ بدون ignore | lock review و SBOM؛ بازگشت به manifest/lock/vendor همان release، نه ترکیب نسخه‌ها |
| ۴. سورس | برای A تقویم/API regression؛ برای B ابتدا property types و Schema migration، سپس Livewire/theme/media/actions؛ 3→4→5 را در commitهای قابل بازگشت نگه دارید | boot/route cache/config cache موفق، catalog و JSON round-trip بدون loss |
| ۵. داده | فقط migration افزایشیِ لازم پس از schema diff؛ backup و dry-run روی clone، token incremental migration | بدون destructive migration یا rewrite بلوک‌ها؛ نسخه قبلی بتواند schema افزوده را تحمل کند |
| ۶. تست | unit/feature، MySQL concurrency/checkout، browser admin/client، PDF/import، SEO و همه بلوک‌ها؛ MCP ۳۲/۲۵۵ و TLS fixture | هیچ regression توضیح‌داده‌نشده؛ هیچ کاهش assertions یا حذف guard برای سبزشدن |
| ۷. artifact | clean install از lock با `--no-dev --prefer-dist --optimize-autoloader` در image معادل سرور، اجرای scripts بازبینی‌شده، `check-platform-reqs --no-dev` و audit نهایی؛ `npm ci` و build در CI | vendor dev در artifact نباشد؛ Laravel MCP و middleware آن در require/runtime حاضر باشند؛ smoke boot پس از no-dev |
| ۸. Staging | همان PHP-FPM/DB/proxy، بازدید archive و صفحات، save/reopen تمام انواع بلوک، upload، OTP، fake payment، queue/cache، Persian PDF و MCP مستقل | تست auth denial، record restriction، rate limit و log redaction؛ staging data از production جدا |
| ۹. Rollback rehearsal | جابه‌جایی release/asset اتمیک، restart PHP/queue، cache namespace سازگار، restore تمرینی DB/media | اندازه‌گیری زمان بازگشت و حفظ سفارش‌های جدید؛ DB restore کور بعد از سفارش واقعی مجاز نیست |
| ۱۰. Production | فقط با تأیید نهایی، window مشخص، backup سالم، artifact hash، health checks و monitoring؛ Remote همچنان disabled تا پذیرش امنیتی مستقل | rollback threshold برای 5xx، auth، payment duplicate، data loss؛ سپس فعال‌سازی remote با token/site یکتا در گام جدا |

برای چند سایت King، یک compatibility matrix نسخه King/DB/PHP/lock نگهداری شود؛ نصب قدیمی مستقیماً schema destructive دریافت نکند. کانفیگ و اعتبارنامه هر سایت مستقل است. rollout ابتدا staging، سپس یک نصب کم‌ریسک و در ادامه سایر سایت‌ها باشد. نصب vendor به‌صورت in-place روی release فعال و اجرای `composer update` روی Production پیشنهاد نمی‌شود.

### معیارهای پذیرش امنیتی و عملکردی

1. Audit رسمی prod+dev بدون Advisory شناخته‌شده حل‌نشده؛ هر یافته جدید ارزیابی شود و در این مسیر با ignore حذف نشود. Audit صفر جای penetration test یا code review نیست.
2. PHP و وابستگی‌ها روی شاخه دارای support، آخرین patch معتبر، platform check واقعی FPM/CLI و نصب تمیز `--no-dev` موفق باشند.
3. MCP دقیقاً ۱۳ ابزار خواندنی، ۳۲ تست / حداقل همان ۲۵۵ assertion، HTTPS مستقیم/پراکسی، deny spoofed host/origin/forwarded، grant/record guard، revoke/rotate/emergency و عدم تغییر CMS را تأیید کند.
4. JSON بلوک‌های فعلی قبل/بعد از save/reopen شامل unknown keys و media/action IDs حفظ شود؛ Hero، Tabs Default/Steps، Pricing Models، Horizontal/Bento، Split FAQ و Blueprint روشن/تیره رگرسیون نداشته باشند.
5. Checkout idempotency و concurrency با DB واقعی، callback تکراری، mismatch مبلغ، authorization سفارش/فرم/فایل و OTP rate limit/expiry پوشش داده شوند.
6. فایل مخرب XLSX/ODS/XML، zip expansion، path traversal، HTML/URL ورودی نامطمئن، PDF و CSV در محیط امن آزموده شوند؛ به Production payload مخرب ارسال نشود.
7. browser smoke روی پنل، صفحات عمومی و client portal، accessibility و RTL/mobile، asset version و Persian font/PDF موفق باشد.
8. backup/restore، release rollback و سازگاری migration تمرین شوند؛ لاگ هیچ token، session یا credential خام نداشته باشد. emergency disable MCP در حین rollback کار کند.

### سیاست Rollback

کد، vendor و assets یک release واحدند و با هم برمی‌گردند. migrations افزایشی تا زمان اطمینان باقی بمانند؛ `migrate:rollback` خودکار روی داده عملیاتی توصیه نمی‌شود. در صورت ورود سفارش، پرداخت یا فرم پس از deploy، restore snapshot قدیمی باعث حذف داده می‌شود؛ باید reconciliation و برنامه حفظ writeهای جدید داشته باشیم. media و private/public visibility نیز در rollback کنترل شوند. توکن revoke‌شده نباید با restore قدیمی مجدداً معتبر شود؛ remote پیش از بازگشت disabled و revocation/audience پس از restore دوباره تأیید شود. صف‌ها و OPcache با نسخه release همگام و cacheهای ناسازگار جدا شوند.

## ۱۰. نتیجه و کار باقی‌مانده

انتخاب پیشنهادی، A برای اصلاح فوری و B به‌عنوان برنامه الزامی بعدی پیش از پایان عمر Laravel 12 است. A از نظر dependency و MCP شواهد بهتری دارد؛ B از نظر افق support مناسب‌تر است و اکنون به مهاجرت واقعی پنل نیاز دارد. هیچ کاندیدایی صرفاً با Audit صفر آماده Production اعلام نمی‌شود. موارد باز شامل رفع/تعیین تکلیف baseline، regressionهای ماژولی، پلتفرم واقعی سرور، clean no-dev artifact، browser/Staging و rollback rehearsal است.

در این مرحله ارتقای محصول، تغییر lock/vendor اصلی، migration واقعی یا فعال‌سازی Remote انجام نشد. تنها خروجی پایدار جدید، همین گزارش است. شواهد حفاظت و نتایج نهایی زیر ثبت شده‌اند.

کنترل نهایی SHA-256 روی ۱۴۵۶ فایل source/config/tests/migrations/scripts هیچ تغییر نسبت به ابتدای ممیزی نشان نداد. هش `composer.json`، `composer.lock` و `vendor/composer/installed.json` نیز دقیقاً با شروع برابر است. مقایسه Git نشان داد هر ۲۱ وضعیت قبلی حفظ شده و تنها مسیر جدید خارج از آن‌ها همین گزارش است؛ `output/pdf/invoice-sample.pdf` مجدداً clean است. بررسی عدم درج مقادیر محرمانه محلی در متن گزارش هیچ تطابقی نداد؛ مقدار secret چاپ یا ذخیره در گزارش نشد. این کنترل، hash تمام فایل‌های vendor نیست؛ در کنار روش اجرای Composer محدود به sandbox، عدم تغییر فایل‌های شاخص وابستگی را مستند می‌کند. نتیجه ماشینی در `final-integrity.json` نگهداری شد.

## پیوست الف — ماتریس کامل وابستگی‌های نصب‌شده و کاندیداها

P=Production و D=Development. «مستقیم» نسبت به composer.json فعلی است؛ `livewire/livewire` در کاندیداها صریح شده تا انتخاب major قابل کنترل باشد. همه نسخه‌های فعلی با inventory نصب مطابقت داشتند. ردیف تازه یعنی در lock فعلی وجود ندارد؛ حذف یعنی در آن کاندیدا انتخاب نشده است. metadata نسخه و constraintها از [Packagist رسمی](https://repo.packagist.org/packages.json) و lockهای واقعی است؛ این جدول برای همه پکیج‌ها تاریخ EOL مستقل ادعا نمی‌کند.

| پکیج | فعلی | محیط / مستقیم | PHP constraint فعلی | A | B |
| --- | --- | --- | --- | --- | --- |
| `anourvalar/eloquent-serialize` | 1.3.11 | P / خیر | ^8.0 | 1.3.13 P | 1.3.13 P |
| `barryvdh/laravel-dompdf` | v3.1.2 | P / بله | ^8.1 | v3.1.2 P | v3.1.2 P |
| `beberlei/assert` | v3.3.4 | P / خیر | ^7.1 \|\| ^8.0 | v3.3.4 P | v3.3.4 P |
| `blade-ui-kit/blade-heroicons` | 2.7.0 | P / خیر | ^8.0 | 2.7.0 P | 2.7.0 P |
| `blade-ui-kit/blade-icons` | 1.10.1 | P / خیر | ^7.4\|^8.0 | 1.11.0 P | 1.11.0 P |
| `brick/math` | 0.14.8 | P / خیر | ^8.2 | 0.14.8 P | 1.0.0 P |
| `carbonphp/carbon-doctrine-types` | 3.2.0 | P / خیر | ^8.1 | 3.2.1 P | 3.2.1 P |
| `chillerlan/php-qrcode` | — | تازه | — | حذف | 5.0.5 P |
| `chillerlan/php-settings-container` | — | تازه | — | حذف | 3.3.0 P |
| `chrome-php/chrome` | v1.16.1 | P / بله | ^7.4.15 \|\| ^8.0.2 | v1.17.1 P | v1.17.1 P |
| `chrome-php/wrench` | v1.9.2 | P / خیر | ^7.4.15 \|\| ^8.0.2 | v1.10.0 P | v1.10.0 P |
| `composer/class-map-generator` | — | تازه | — | حذف | 1.9.0 P |
| `composer/pcre` | 3.4.0 | P / خیر | ^7.4 \|\| ^8.0 | 3.4.0 P | 3.4.0 P |
| `composer/semver` | 3.4.4 | P / خیر | ^5.3.2 \|\| ^7.0 \|\| ^8.0 | 3.6.0 P | 3.6.0 P |
| `danharrin/date-format-converter` | v0.3.1 | P / خیر | ^7.2\|^8.0 | v0.3.1 P | v0.3.1 P |
| `danharrin/livewire-rate-limiting` | v2.2.1 | P / خیر | ^8.0 | v2.3.0 P | v2.3.0 P |
| `dflydev/dot-access-data` | v3.0.3 | P / خیر | ^7.1 \|\| ^8.0 | v3.0.3 P | v3.0.3 P |
| `doctrine/dbal` | 4.4.4 | P / خیر | ^8.2 | 4.6.0 P | حذف |
| `doctrine/deprecations` | 1.1.6 | P / خیر | ^7.1 \|\| ^8.0 | 1.2.0 P | حذف |
| `doctrine/inflector` | 2.1.0 | P / خیر | ^7.2 \|\| ^8.0 | 2.1.1 P | 2.1.1 P |
| `doctrine/lexer` | 3.0.1 | P / خیر | ^8.1 | 3.0.3 P | 3.0.3 P |
| `dompdf/dompdf` | v3.1.5 | P / خیر | ^7.1 \|\| ^8.0 | v3.1.6 P | v3.1.6 P |
| `dompdf/php-font-lib` | 1.0.2 | P / خیر | ^7.1 \|\| ^8.0 | 1.0.2 P | 1.0.2 P |
| `dompdf/php-svg-lib` | 1.0.2 | P / خیر | ^7.1 \|\| ^8.0 | 1.0.2 P | 1.0.2 P |
| `dragonmantank/cron-expression` | v3.6.0 | P / خیر | ^8.2\|^8.3\|^8.4\|^8.5 | v3.6.1 P | v3.6.1 P |
| `egulias/email-validator` | 4.0.4 | P / خیر | >=8.1 | 4.0.5 P | 4.0.5 P |
| `evenement/evenement` | v3.0.2 | P / خیر | >=7.0 | v3.0.2 P | v3.0.2 P |
| `fakerphp/faker` | v1.24.1 | D / بله | ^7.4 \|\| ^8.0 | v1.24.1 D | v1.24.1 D |
| `filament/actions` | v3.3.52 | P / خیر | ^8.1 | v3.3.61 P | v5.12.5 P |
| `filament/filament` | v3.3.52 | P / بله | ^8.1 | v3.3.61 P | v5.12.5 P |
| `filament/forms` | v3.3.52 | P / خیر | ^8.1 | v3.3.61 P | v5.12.5 P |
| `filament/infolists` | v3.3.52 | P / خیر | ^8.1 | v3.3.61 P | v5.12.5 P |
| `filament/notifications` | v3.3.52 | P / خیر | ^8.1 | v3.3.61 P | v5.12.5 P |
| `filament/query-builder` | — | تازه | — | حذف | v5.12.5 P |
| `filament/schemas` | — | تازه | — | حذف | v5.12.5 P |
| `filament/spatie-laravel-media-library-plugin` | v3.3.52 | P / بله | ^8.1 | v3.3.61 P | v5.12.5 P |
| `filament/support` | v3.3.52 | P / خیر | ^8.1 | v3.3.61 P | v5.12.5 P |
| `filament/tables` | v3.3.52 | P / خیر | ^8.1 | v3.3.61 P | v5.12.5 P |
| `filament/widgets` | v3.3.52 | P / خیر | ^8.1 | v3.3.61 P | v5.12.5 P |
| `filp/whoops` | 2.18.4 | D / خیر | ^7.1 \|\| ^8.0 | 2.19.4 D | 2.19.4 D |
| `fruitcake/php-cors` | v1.4.0 | P / خیر | ^8.1 | v1.4.0 P | v1.4.0 P |
| `graham-campbell/result-type` | v1.1.4 | P / خیر | ^7.2.5 \|\| ^8.0 | v1.2.0 P | v1.2.0 P |
| `guzzlehttp/guzzle` | 7.15.3 | P / خیر | ^7.2.5 \|\| ^8.0 | 7.18.0 P | 8.7.0 P |
| `guzzlehttp/promises` | 2.5.2 | P / خیر | ^7.2.5 \|\| ^8.0 | 2.6.2 P | 3.2.0 P |
| `guzzlehttp/psr7` | 2.13.0 | P / خیر | ^7.2.5 \|\| ^8.0 | 2.13.7 P | 3.6.1 P |
| `guzzlehttp/uri-template` | v1.0.10 | P / خیر | ^7.2.5 \|\| ^8.0 | v1.0.11 P | v2.0.1 P |
| `hamcrest/hamcrest-php` | v3.0.0 | D / خیر | ^7.4\|^8.0 | v3.0.0 D | v3.0.0 D |
| `illuminate/json-schema` | v12.72.0 | P / خیر | ^8.1 | حذف | حذف |
| `khaled.alshamaa/ar-php` | v7.0.0 | P / بله | >=5.6.0 | v7.0.0 P | v7.0.0 P |
| `kirschbaum-development/eloquent-power-joins` | 4.3.3 | P / خیر | ^8.2 | 4.3.6 P | 4.3.6 P |
| `laravel/framework` | v11.54.0 | P / بله | ^8.2 | v12.77.0 P | v13.46.0 P |
| `laravel/mcp` | v0.9.7 | P / بله | ^8.2 | v1.4.0 P | v1.4.0 P |
| `laravel/pint` | v1.29.1 | D / بله | ^8.2.0 | v1.32.3 D | v1.32.3 D |
| `laravel/prompts` | v0.3.23 | P / خیر | ^8.1 | v0.3.29 P | v0.3.29 P |
| `laravel/sail` | v1.61.0 | D / بله | ^8.0 | v1.72.0 D | v1.72.0 D |
| `laravel/serializable-closure` | v2.0.15 | P / خیر | ^8.1 | v2.2.0 P | v2.2.0 P |
| `laravel/tinker` | v2.11.1 | P / بله | ^7.2.5\|^8.0 | v2.11.1 P | v3.2.0 P |
| `league/commonmark` | 2.10.0 | P / خیر | ^7.4 \|\| ^8.0 | 2.10.12 P | 2.10.12 P |
| `league/config` | v1.2.0 | P / خیر | ^7.4 \|\| ^8.0 | v1.2.0 P | v1.2.0 P |
| `league/csv` | 9.28.0 | P / خیر | ^8.1.2 | 9.31.1 P | 9.31.1 P |
| `league/flysystem` | 3.35.2 | P / خیر | ^8.0.2 | 3.36.0 P | 3.36.0 P |
| `league/flysystem-local` | 3.31.0 | P / خیر | ^8.0.2 | 3.35.3 P | 3.35.3 P |
| `league/mime-type-detection` | 1.17.0 | P / خیر | ^7.4 \|\| ^8.0 | 1.17.0 P | 1.17.0 P |
| `league/uri` | 7.8.1 | P / خیر | ^8.1 | 7.10.1 P | 7.10.1 P |
| `league/uri-components` | — | تازه | — | حذف | 7.10.1 P |
| `league/uri-interfaces` | 7.8.1 | P / خیر | ^8.1 | 7.10.1 P | 7.10.1 P |
| `livewire/livewire` | v3.8.0 | P / خیر | ^8.1 | v3.8.14 P | v4.4.12 P |
| `maennchen/zipstream-php` | 3.2.2 | P / خیر | None | 3.2.2 P | 3.2.2 P |
| `markbaker/complex` | 3.0.2 | P / خیر | ^7.2 \|\| ^8.0 | 3.0.2 P | 3.0.2 P |
| `markbaker/matrix` | 3.0.1 | P / خیر | ^7.1 \|\| ^8.0 | 3.0.1 P | 3.0.1 P |
| `masterminds/html5` | 2.11.0 | P / خیر | >=7.4 | 2.13.0 P | 2.13.0 P |
| `mockery/mockery` | 1.6.14 | D / بله | >=7.3 | 1.6.15 D | 1.6.15 D |
| `mokhosh/filament-jalali` | v3.5.0 | P / بله | ^8.1 | v4.10.0 P | v6.0.0 P |
| `monolog/monolog` | 3.10.0 | P / خیر | >=8.1 | 3.13.0 P | 3.13.0 P |
| `morilog/jalali` | v3.5.0 | P / خیر | ^7.1 \| ^8.0 | v3.5.0 P | v3.5.0 P |
| `myclabs/deep-copy` | 1.13.4 | D / خیر | ^7.1 \|\| ^8.0 | 1.14.0 D | 1.14.0 D |
| `nesbot/carbon` | 3.13.2 | P / خیر | ^8.1 | 3.15.2 P | 3.15.2 P |
| `nette/php-generator` | — | تازه | — | حذف | v4.2.4 P |
| `nette/schema` | v1.3.6 | P / خیر | 8.1 - 8.5 | v1.4.0 P | v1.4.0 P |
| `nette/utils` | v4.1.5 | P / خیر | 8.2 - 8.5 | v4.1.6 P | v4.1.6 P |
| `nikic/php-parser` | v5.8.0 | P / بله | >=7.4 | v5.8.0 P | v5.8.0 P |
| `nunomaduro/collision` | v8.9.4 | D / بله | ^8.2.0 | v8.9.6 D | v8.9.6 D |
| `nunomaduro/termwind` | v2.4.0 | P / خیر | ^8.2 | v2.4.1 P | v2.4.1 P |
| `openspout/openspout` | v4.32.0 | P / خیر | ~8.3.0 \|\| ~8.4.0 \|\| ~8.5.0 | v4.33.0 P | v4.33.0 P |
| `paragonie/constant_time_encoding` | — | تازه | — | حذف | v3.1.5 P |
| `phar-io/manifest` | 2.0.4 | D / خیر | ^7.2 \|\| ^8.0 | 2.0.4 D | 2.0.4 D |
| `phar-io/version` | 3.2.1 | D / خیر | ^7.2 \|\| ^8.0 | 3.2.1 D | 3.2.1 D |
| `phpoffice/phpspreadsheet` | 3.10.7 | P / بله | ^8.1 | 3.10.10 P | 3.10.10 P |
| `phpoption/phpoption` | 1.9.5 | P / خیر | ^7.2.5 \|\| ^8.0 | 1.10.0 P | 1.10.0 P |
| `phpunit/php-code-coverage` | 11.0.12 | D / خیر | >=8.2 | 11.0.12 D | 11.0.12 D |
| `phpunit/php-file-iterator` | 5.1.1 | D / خیر | >=8.2 | 5.1.1 D | 5.1.1 D |
| `phpunit/php-invoker` | 5.0.1 | D / خیر | >=8.2 | 5.0.1 D | 5.0.1 D |
| `phpunit/php-text-template` | 4.0.1 | D / خیر | >=8.2 | 4.0.1 D | 4.0.1 D |
| `phpunit/php-timer` | 7.0.1 | D / خیر | >=8.2 | 7.0.1 D | 7.0.1 D |
| `phpunit/phpunit` | 11.5.55 | D / بله | >=8.2 | 11.5.58 D | 11.5.58 D |
| `pragmarx/google2fa` | — | تازه | — | حذف | v9.1.0 P |
| `pragmarx/google2fa-qrcode` | — | تازه | — | حذف | v4.0.0 P |
| `psr/cache` | 3.0.0 | P / خیر | >=8.0.0 | 3.0.0 P | حذف |
| `psr/clock` | 1.0.0 | P / خیر | ^7.0 \|\| ^8.0 | 1.0.0 P | 1.0.0 P |
| `psr/container` | 2.0.2 | P / خیر | >=7.4.0 | 2.0.2 P | 2.0.2 P |
| `psr/event-dispatcher` | 1.0.0 | P / خیر | >=7.2.0 | 1.0.0 P | 1.0.0 P |
| `psr/http-client` | 1.0.3 | P / خیر | ^7.0 \|\| ^8.0 | 1.0.3 P | 1.0.3 P |
| `psr/http-factory` | 1.1.0 | P / خیر | >=7.1 | 1.1.0 P | 1.1.0 P |
| `psr/http-message` | 2.0 | P / خیر | ^7.2 \|\| ^8.0 | 2.0 P | 2.0 P |
| `psr/log` | 3.0.2 | P / خیر | >=8.0.0 | 3.0.2 P | 3.0.2 P |
| `psr/simple-cache` | 3.0.0 | P / خیر | >=8.0.0 | 3.0.0 P | 3.0.0 P |
| `psy/psysh` | v0.12.23 | P / خیر | ^8.0 \|\| ^7.4 | v0.12.24 P | v0.12.24 P |
| `ralouphie/getallheaders` | 3.0.3 | P / خیر | >=5.6 | 3.0.3 P | حذف |
| `ramsey/collection` | 2.1.1 | P / خیر | ^8.1 | 2.1.1 P | 2.1.1 P |
| `ramsey/uuid` | 4.9.3 | P / خیر | ^8.0 | 4.10.0 P | 4.10.0 P |
| `ryangjchandler/blade-capture-directive` | v1.1.1 | P / خیر | ^8.1 | v1.1.1 P | v1.1.1 P |
| `sabberworm/php-css-parser` | v9.4.0 | P / خیر | ^7.2.0 \|\| ~8.0.0 \|\| ~8.1.0 \|\| ~8.2.0 \|\| ~8.3.0 \|\| ~8.4.0 \|\| ~8.5.0 | v9.5.0 P | v9.5.0 P |
| `scrivo/highlight.php` | — | تازه | — | حذف | v9.18.1.10 P |
| `sebastian/cli-parser` | 3.0.2 | D / خیر | >=8.2 | 3.0.2 D | 3.0.2 D |
| `sebastian/code-unit` | 3.0.3 | D / خیر | >=8.2 | 3.0.3 D | 3.0.3 D |
| `sebastian/code-unit-reverse-lookup` | 4.0.1 | D / خیر | >=8.2 | 4.0.1 D | 4.0.1 D |
| `sebastian/comparator` | 6.3.3 | D / خیر | >=8.2 | 6.3.3 D | 6.3.3 D |
| `sebastian/complexity` | 4.0.1 | D / خیر | >=8.2 | 4.0.1 D | 4.0.1 D |
| `sebastian/diff` | 6.0.2 | D / خیر | >=8.2 | 6.0.2 D | 6.0.2 D |
| `sebastian/environment` | 7.2.1 | D / خیر | >=8.2 | 7.2.1 D | 7.2.1 D |
| `sebastian/exporter` | 6.3.2 | D / خیر | >=8.2 | 6.3.2 D | 6.3.2 D |
| `sebastian/global-state` | 7.0.2 | D / خیر | >=8.2 | 7.0.2 D | 7.0.2 D |
| `sebastian/lines-of-code` | 3.0.1 | D / خیر | >=8.2 | 3.0.1 D | 3.0.1 D |
| `sebastian/object-enumerator` | 6.0.1 | D / خیر | >=8.2 | 6.0.1 D | 6.0.1 D |
| `sebastian/object-reflector` | 4.0.1 | D / خیر | >=8.2 | 4.0.1 D | 4.0.1 D |
| `sebastian/recursion-context` | 6.0.3 | D / خیر | >=8.2 | 6.0.3 D | 6.0.3 D |
| `sebastian/type` | 5.1.3 | D / خیر | >=8.2 | 5.1.3 D | 5.1.3 D |
| `sebastian/version` | 5.0.2 | D / خیر | >=8.2 | 5.0.2 D | 5.0.2 D |
| `spatie/color` | 1.8.0 | P / خیر | ^7.3\|^8.0 | 1.8.0 P | حذف |
| `spatie/image` | 3.9.4 | P / خیر | ^8.2 | 3.9.10 P | 3.9.10 P |
| `spatie/image-optimizer` | 1.8.1 | P / خیر | ^7.3\|^8.0 | 1.10.1 P | 1.10.1 P |
| `spatie/invade` | 2.1.0 | P / خیر | ^8.0 | 2.2.0 P | 2.2.0 P |
| `spatie/laravel-medialibrary` | 11.23.0 | P / بله | ^8.2 | 11.23.17 P | 11.23.17 P |
| `spatie/laravel-package-tools` | 1.93.1 | P / خیر | ^8.1 | 1.93.3 P | 1.93.3 P |
| `spatie/laravel-pdf` | 2.13.1 | P / بله | ^8.2 | 2.13.1 P | 2.13.1 P |
| `spatie/shiki-php` | — | تازه | — | حذف | 2.4.0 P |
| `spatie/temporary-directory` | 2.3.1 | P / خیر | ^8.0 | 2.4.0 P | 2.4.0 P |
| `staabm/side-effects-detector` | 1.0.5 | D / خیر | ^7.4 \|\| ^8.0 | 1.0.5 D | 1.0.5 D |
| `symfony/clock` | v8.1.0 | P / خیر | >=8.4.1 | v8.2.0 P | v8.2.0 P |
| `symfony/console` | v7.4.17 | P / خیر | >=8.2 | v7.4.26 P | v8.2.1 P |
| `symfony/css-selector` | v8.1.0 | P / خیر | >=8.4.1 | v8.2.1 P | v8.2.1 P |
| `symfony/deprecation-contracts` | v3.7.1 | P / خیر | >=8.1 | v3.8.1 P | v3.8.1 P |
| `symfony/error-handler` | v7.4.15 | P / خیر | >=8.2 | v7.4.26 P | v8.2.1 P |
| `symfony/event-dispatcher` | v8.1.2 | P / خیر | >=8.4.1 | v8.2.1 P | v8.2.1 P |
| `symfony/event-dispatcher-contracts` | v3.7.1 | P / خیر | >=8.1 | v3.8.1 P | v3.8.1 P |
| `symfony/filesystem` | v7.4.18 | P / خیر | >=8.2 | v8.2.1 P | v8.2.1 P |
| `symfony/finder` | v7.4.14 | P / خیر | >=8.2 | v7.4.26 P | v8.2.1 P |
| `symfony/html-sanitizer` | v7.4.14 | P / خیر | >=8.2 | v7.4.26 P | v8.2.1 P |
| `symfony/http-foundation` | v7.4.16 | P / خیر | >=8.2 | v7.4.26 P | v8.2.1 P |
| `symfony/http-kernel` | v7.4.16 | P / خیر | >=8.2 | v7.4.26 P | v8.2.1 P |
| `symfony/mailer` | v7.4.15 | P / خیر | >=8.2 | v7.4.26 P | v8.2.1 P |
| `symfony/mime` | v7.4.16 | P / خیر | >=8.2 | v7.4.26 P | v8.2.1 P |
| `symfony/polyfill-ctype` | v1.37.0 | P / خیر | >=7.2 | v1.37.0 P | v1.37.0 P |
| `symfony/polyfill-deepclone` | — | تازه | — | حذف | v1.44.1 P |
| `symfony/polyfill-intl-grapheme` | v1.41.0 | P / خیر | >=7.2 | v1.44.1 P | v1.44.1 P |
| `symfony/polyfill-intl-idn` | v1.38.1 | P / خیر | >=7.2 | v1.43.0 P | v1.43.0 P |
| `symfony/polyfill-intl-normalizer` | v1.42.0 | P / خیر | >=7.2 | v1.43.0 P | v1.43.0 P |
| `symfony/polyfill-mbstring` | v1.38.2 | P / خیر | >=7.2 | v1.44.1 P | v1.44.1 P |
| `symfony/polyfill-php80` | v1.37.0 | P / خیر | >=7.2 | v1.43.0 P | v1.43.0 P |
| `symfony/polyfill-php82` | — | تازه | — | حذف | v1.43.0 P |
| `symfony/polyfill-php83` | v1.41.0 | P / خیر | >=7.2 | v1.44.1 P | حذف |
| `symfony/polyfill-php84` | — | تازه | — | v1.43.0 P | v1.43.0 P |
| `symfony/polyfill-php85` | v1.41.0 | P / خیر | >=7.2 | v1.44.0 P | v1.44.0 P |
| `symfony/polyfill-php86` | — | تازه | — | حذف | v1.44.1 P |
| `symfony/polyfill-time` | — | تازه | — | v1.42.0 P | v1.42.0 P |
| `symfony/polyfill-uuid` | v1.37.0 | P / خیر | >=7.2 | v1.43.0 P | حذف |
| `symfony/process` | v7.4.13 | P / خیر | >=8.2 | v7.4.26 P | v8.2.1 P |
| `symfony/routing` | v7.4.15 | P / خیر | >=8.2 | v7.4.26 P | v8.2.1 P |
| `symfony/service-contracts` | v3.7.1 | P / خیر | >=8.1 | v3.8.1 P | v3.8.1 P |
| `symfony/string` | v8.1.2 | P / خیر | >=8.4.1 | v8.2.1 P | v8.2.1 P |
| `symfony/translation` | v8.1.4 | P / خیر | >=8.4.1 | v8.1.14 P | v8.2.1 P |
| `symfony/translation-contracts` | v3.7.1 | P / خیر | >=8.1 | v3.8.1 P | v3.8.1 P |
| `symfony/uid` | v7.4.9 | P / خیر | >=8.2 | v7.4.26 P | v8.2.1 P |
| `symfony/var-dumper` | v7.4.15 | P / خیر | >=8.2 | v7.4.26 P | v8.2.1 P |
| `symfony/yaml` | v7.4.13 | D / خیر | >=8.2 | v8.1.14 P | v8.2.1 P |
| `thecodingmachine/safe` | v3.4.0 | P / خیر | ^8.1 | حذف | حذف |
| `theseer/tokenizer` | 1.3.1 | D / خیر | ^7.2 \|\| ^8.0 | 1.3.1 D | 1.3.1 D |
| `tijsverkoyen/css-to-inline-styles` | v2.4.0 | P / خیر | ^7.4 \|\| ^8.0 | v2.4.0 P | v2.4.0 P |
| `ueberdosis/tiptap-php` | — | تازه | — | حذف | 2.2.1 P |
| `vlucas/phpdotenv` | v5.6.4 | P / خیر | ^7.2.5 \|\| ^8.0 | v5.8.1 P | v5.8.1 P |
| `voku/portable-ascii` | 2.1.1 | P / خیر | >=7.1.0 | 2.1.1 P | 2.1.1 P |

## پیوست ب — تمام Advisoryهای ثبت‌شده

این جدول همه ۱۰۰ زوج را با عنوان، شدت رسمی، بازه آسیب‌پذیر، نخستین نسخه stable خارج از بازه، و لینک منبع نگه می‌دارد. تحلیل کاربرد هر خانواده در بخش ۳ آمده است؛ اثبات exploit و تأیید عدم اثر برای تک‌تک مسیرهای همه نصب‌ها انجام نشده است. هیچ ردیفی حذف یا ignore نشده. «همان major» اگر خالی باشد، طبق نسخه‌های stable موجود راه رفع در major فعلی پیدا نشد. حداقل رفع یک ردیف با مجموعه امن نهایی یکسان نیست؛ targetهای A/B هر دو جدا audit شدند.

| ID / منبع | پکیج فعلی؛ محیط/نوع | شدت | عنوان | affectedVersions | اولین رفع / همان major | نوع تغییر |
| --- | --- | --- | --- | --- | --- | --- |
| [PKSA-pf3y-zxjt-c8x3](https://github.com/chrome-php/chrome/security/advisories/GHSA-4685-2jw3-3x6c) | `chrome-php/chrome` 1.16.1؛ P/مستقیم | high | Temporary browser profile directory claimed by another local user in chrome-php/chrome | <1.17.1 | 1.17.1 / 1.17.1 | minor |
| [PKSA-cv56-2228-pzr6](https://github.com/advisories/GHSA-j8qw-6jw8-r297) | `dompdf/dompdf` 3.1.5؛ P/غیرمستقیم | medium | Dompdf: Embedded SVG images can leak existence of files and directories within the filesystem | <3.1.6 | 3.1.6 / 3.1.6 | patch |
| [PKSA-6r8f-nxsb-67bq](https://github.com/advisories/GHSA-f5gf-2cj8-52g2) | `dompdf/dompdf` 3.1.5؛ P/غیرمستقیم | medium | Dompdf: Denial of Service (DoS) via Resource Exhaustion using Oversized Image Bitmaps | <3.1.6 | 3.1.6 / 3.1.6 | patch |
| [PKSA-gh7h-hhy4-byg7](https://github.com/advisories/GHSA-8hg6-c449-896m) | `dompdf/dompdf` 3.1.5؛ P/غیرمستقیم | medium | Dompdf: Uncontrolled resource consumption based on declared BMP dimensions | <3.1.6 | 3.1.6 / 3.1.6 | patch |
| [PKSA-mwt3-h9tv-kx78](https://github.com/advisories/GHSA-cx96-42px-69fm) | `dompdf/dompdf` 3.1.5؛ P/غیرمستقیم | medium | Dompdf: Local file read due to improper file path validation in SVG images encoded as data-URI | <3.1.6 | 3.1.6 / 3.1.6 | patch |
| [PKSA-hp6n-n4kz-21wk](https://github.com/advisories/GHSA-7x2p-4jvh-6384) | `dompdf/dompdf` 3.1.5؛ P/غیرمستقیم | low | Dompdf: File existence oracle via font-face stylesheet declaration | <3.1.6 | 3.1.6 / 3.1.6 | patch |
| [PKSA-mckv-s5hg-868k](https://github.com/advisories/GHSA-wvh6-f5jh-8gw4) | `dompdf/dompdf` 3.1.5؛ P/غیرمستقیم | low | Dompdf: Chroot Validation Bypass | <3.1.6 | 3.1.6 / 3.1.6 | patch |
| [PKSA-tpx2-95gx-cb2w](https://github.com/filamentphp/filament/security/advisories/GHSA-qvqf-qc49-v7f8) | `filament/actions` 3.3.52؛ P/غیرمستقیم | نامشخص | Mounted action authorization can be bypassed | >=3.0.0,<3.3.59\|>=4.0.0,<4.17.1\|>=5.0.0,<5.12.1 | 3.3.59 / 3.3.59 | patch |
| [PKSA-1pqh-tc6v-njnt](https://github.com/filamentphp/filament/security/advisories/GHSA-hg8c-74fp-56wv) | `filament/actions` 3.3.52؛ P/غیرمستقیم | نامشخص | CreateAction relationship data can be applied to an existing record | >=3.0.0,<3.3.58\|>=4.0.0,<4.17.0\|>=5.0.0,<5.12.0 | 3.3.58 / 3.3.58 | patch |
| [PKSA-r75t-g5cb-68p7](https://github.com/filamentphp/filament/security/advisories/GHSA-48v4-qfrc-cp5m) | `filament/actions` 3.3.52؛ P/غیرمستقیم | نامشخص | Disabled action schemas can still persist submitted state | >=3.0.0,<3.3.58\|>=4.0.0,<4.17.0\|>=5.0.0,<5.12.0 | 3.3.58 / 3.3.58 | patch |
| [PKSA-q7p6-368s-19tg](https://github.com/filamentphp/filament/security/advisories/GHSA-f8rw-5vfc-g5x5) | `filament/filament` 3.3.52؛ P/مستقیم | نامشخص | Queued email verification may allow users to verify addresses they do not control | >=3.0.77,<3.3.59\|>=4.0.0,<4.17.1\|>=5.0.0,<5.12.1 | 3.3.59 / 3.3.59 | patch |
| [PKSA-75ty-vbr6-frrn](https://github.com/filamentphp/filament/security/advisories/GHSA-55rq-957v-cqc2) | `filament/filament` 3.3.52؛ P/مستقیم | نامشخص | Malformed login input can disclose registered email addresses | >=3.0.0,<3.3.59\|>=4.0.0,<4.17.1\|>=5.0.0,<5.12.1 | 3.3.59 / 3.3.59 | patch |
| [PKSA-xfy2-36jt-8btn](https://github.com/filamentphp/filament/security/advisories/GHSA-9f9v-vm6w-3wx6) | `filament/filament` 3.3.52؛ P/مستقیم | نامشخص | Tenant name tooltips can be used for XSS | >=3.0.0,<3.3.57\|>=4.0.0,<4.15.2\|>=5.0.0,<5.10.2 | 3.3.57 / 3.3.57 | patch |
| [PKSA-4k7r-snr5-8hd7](https://github.com/filamentphp/filament/security/advisories/GHSA-qv43-q4qj-j3gv) | `filament/forms` 3.3.52؛ P/غیرمستقیم | نامشخص | Hidden pivot attributes may be exposed in relationship UI state | >=3.0.0,<3.3.59\|>=4.0.0,<4.17.1\|>=5.0.0,<5.12.1 | 3.3.59 / 3.3.59 | patch |
| [PKSA-f4c1-zmsk-7bvz](https://github.com/filamentphp/filament/security/advisories/GHSA-qvqf-qc49-v7f8) | `filament/forms` 3.3.52؛ P/غیرمستقیم | نامشخص | Mounted action authorization can be bypassed | >=3.0.0,<3.3.59 | 3.3.59 / 3.3.59 | patch |
| [PKSA-td9n-qp6m-qm98](https://github.com/filamentphp/filament/security/advisories/GHSA-p7xm-2qqv-j6pp) | `filament/forms` 3.3.52؛ P/غیرمستقیم | نامشخص | Crafted repeated item keys can affect validation and disabled fields | >=3.0.0,<3.3.58\|>=4.0.0,<4.17.0\|>=5.0.0,<5.12.0 | 3.3.58 / 3.3.58 | patch |
| [PKSA-916y-546d-gdfz](https://github.com/filamentphp/filament/security/advisories/GHSA-q2ph-j76w-c7qx) | `filament/forms` 3.3.52؛ P/غیرمستقیم | نامشخص | FileUpload filenames with client-controlled extensions can be used for XSS | >=3.0.0,<3.3.56\|>=4.0.0,<4.15.0\|>=5.0.0,<5.10.0 | 3.3.56 / 3.3.56 | patch |
| [PKSA-n7tx-gkfb-14yj](https://github.com/advisories/GHSA-m9cv-24rx-8mv7) | `filament/forms` 3.3.52؛ P/غیرمستقیم | high | Filament: Disabled RichEditor field state can be used for XSS | >=3.0.0,<=3.3.52 | 3.3.53 / 3.3.53 | patch |
| [PKSA-3465-jx7t-h74m](https://github.com/filamentphp/filament/security/advisories/GHSA-qvqf-qc49-v7f8) | `filament/infolists` 3.3.52؛ P/غیرمستقیم | نامشخص | Mounted action authorization can be bypassed | >=3.0.0,<3.3.59 | 3.3.59 / 3.3.59 | patch |
| [PKSA-8gdx-rksd-rnc6](https://github.com/filamentphp/filament/security/advisories/GHSA-qx7h-xx2w-hx75) | `filament/notifications` 3.3.52؛ P/غیرمستقیم | نامشخص | Notification payload processing can cause resource exhaustion | >=3.0.0,<3.3.59\|>=4.0.0,<4.17.1\|>=5.0.0,<5.12.1 | 3.3.59 / 3.3.59 | patch |
| [PKSA-xr2x-4r3c-vyzp](https://github.com/filamentphp/filament/security/advisories/GHSA-qvqf-qc49-v7f8) | `filament/tables` 3.3.52؛ P/غیرمستقیم | نامشخص | Mounted action authorization can be bypassed | >=3.0.0,<3.3.59\|>=4.0.0,<4.17.1\|>=5.0.0,<5.12.1 | 3.3.59 / 3.3.59 | patch |
| [PKSA-c22q-2jy3-vw17](https://github.com/filamentphp/filament/security/advisories/GHSA-qv43-q4qj-j3gv) | `filament/tables` 3.3.52؛ P/غیرمستقیم | نامشخص | Hidden pivot attributes may be exposed in relationship UI state | >=3.0.0,<3.3.59\|>=4.0.0,<4.17.1\|>=5.0.0,<5.12.1 | 3.3.59 / 3.3.59 | patch |
| [PKSA-3vmw-783p-b41f](https://github.com/guzzle/guzzle/security/advisories/GHSA-q8xj-qg45-4pvq) | `guzzlehttp/guzzle` 7.15.3؛ P/غیرمستقیم | low | Response header lines misread as separate headers in guzzlehttp/guzzle | <7.17.4\|>=8.0.0,<8.6.4 | 7.17.4 / 7.17.4 | minor |
| [PKSA-qbjw-g7cw-56zd](https://github.com/guzzle/guzzle/security/advisories/GHSA-fhrc-5gm6-wm85) | `guzzlehttp/guzzle` 7.15.3؛ P/غیرمستقیم | low | Proxy credentials disclosed to tunneled origins by the stream handler in guzzlehttp/guzzle | >=7.3.0,<7.17.1\|>=8.0.0,<8.6.1 | 7.17.1 / 7.17.1 | minor |
| [PKSA-3rbx-zm6m-g9fw](https://github.com/guzzle/guzzle/security/advisories/GHSA-q8h8-pjjq-cq2h) | `guzzlehttp/guzzle` 7.15.3؛ P/غیرمستقیم | medium | Malformed proxy URL can silently bypass the configured proxy in guzzlehttp/guzzle | <7.16.5\|>=8.0.0,<8.5.4 | 7.16.5 / 7.16.5 | minor |
| [PKSA-ts7w-qjfc-3p2g](https://github.com/guzzle/guzzle/security/advisories/GHSA-hpvq-6rrx-pc47) | `guzzlehttp/guzzle` 7.15.3؛ P/غیرمستقیم | medium | Malformed bracketed host can bypass host-based checks in guzzlehttp/guzzle | <7.16.3 | 7.16.3 / 7.16.3 | minor |
| [PKSA-w3q2-571g-f8mk](https://github.com/guzzle/guzzle/security/advisories/GHSA-gqx6-m769-3x35) | `guzzlehttp/guzzle` 7.15.3؛ P/غیرمستقیم | low | URI fragments disclosed in stream handler request targets in guzzlehttp/guzzle | <7.16.3\|>=8.0.0,<8.5.2 | 7.16.3 / 7.16.3 | minor |
| [PKSA-hrz5-55gq-w5ft](https://github.com/guzzle/psr7/security/advisories/GHSA-jwvc-hj95-82hh) | `guzzlehttp/psr7` 2.13.0؛ P/غیرمستقیم | medium | Host Confusion via Incomplete Bracketed Host Validation in guzzlehttp/psr7 | <2.13.4 | 2.13.4 / 2.13.4 | patch |
| [PKSA-t3j2-z489-s8s7](https://github.com/laravel/framework/security/advisories/GHSA-4829-mfp9-g3rr) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Operator injection in the two-argument form of whereRelation(), wherePivot() and whereNot() | >=13.0.0,<13.46.0\|<12.77.0 | 12.77.0 / — | major |
| [PKSA-3hwq-8887-7jyg](https://github.com/laravel/framework/security/advisories/GHSA-mgcq-m6gm-6rf9) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | TrustProxies accepts non-path X-Forwarded-Prefix values, allowing generated URLs and password reset links to point to another host | <12.76.0\|>=13.0.0,<13.46.0 | 12.76.0 / — | major |
| [PKSA-5dj2-fd25-jhbd](https://github.com/laravel/framework/security/advisories/GHSA-95r9-r7qm-3h5q) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Memory exhaustion in validation message formatting via placeholders in wildcard array keys | <12.76.0\|>=13.0.0,<13.46.0 | 12.76.0 / — | major |
| [PKSA-wc5q-4dzj-9kcd](https://github.com/laravel/framework/security/advisories/GHSA-584h-q53v-xhgf) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Unvalidated X-Forwarded-Prefix from trusted proxies allows URL injection into generated URLs and password-reset mail | <12.76.0\|>=13.0.0,<13.46.0 | 12.76.0 / — | major |
| [PKSA-xdzw-wz88-g4fr](https://github.com/laravel/framework/security/advisories/GHSA-ghf7-h74p-xxrm) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Unescaped Vite asset tag attributes with trusted X-Forwarded-Prefix allow HTML injection in framework | <12.76.0\|>=13.0.0,<13.46.0 | 12.76.0 / — | major |
| [PKSA-h3t8-9js4-fnmt](https://github.com/laravel/framework/security/advisories/GHSA-fm9p-5jp3-v552) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Open redirect bypass in RedirectResponse::enforceSameOrigin() via backslash URL parser mismatch | <12.76.0\|>=13.0.0,<13.46.0 | 12.76.0 / — | major |
| [PKSA-8xww-thk8-8pd2](https://github.com/laravel/framework/security/advisories/GHSA-c7rh-m4h3-jw44) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Distinct validation rule bypass with invalid UTF-8 array keys | <12.75.0\|>=13.0.0,<13.45.0 | 12.75.0 / — | major |
| [PKSA-72qz-99bg-gc1h](https://github.com/laravel/framework/security/advisories/GHSA-jrc9-gpx2-4p3r) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Denial of Service using the `distinct` validation rule | <12.75.0\|>=13.0.0,<13.45.0 | 12.75.0 / — | major |
| [PKSA-9k58-88tz-n56v](https://github.com/laravel/framework/security/advisories/GHSA-w89r-9vfr-qfrm) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Input validation bypass using `distinct` empty keys | <12.75.0\|>=13.0.0,<13.45.0 | 12.75.0 / — | major |
| [PKSA-7567-ypy7-f3yn](https://github.com/laravel/framework/security/advisories/GHSA-c25c-x5r7-2v5m) | `laravel/framework` 11.54.0؛ P/مستقیم | high | Numeric validation can exhaust resources via extreme exponent input | <12.74.0\|>=13.0.0,<13.44.1 | 12.74.0 / — | major |
| [PKSA-sgm8-1xcp-bj7c](https://github.com/laravel/framework/security/advisories/GHSA-ww2c-pqp9-rvrq) | `laravel/framework` 11.54.0؛ P/مستقیم | low | Cross-Origin Auth Token Leakage Through Broadcasting JSONP Callback | <12.53.0 | 12.53.0 / — | major |
| [PKSA-ckqv-7yzv-gvdp](https://github.com/laravel/framework/security/advisories/GHSA-vfxr-r8f8-gfmp) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Sanctum guard can resolve the lowest-ID user when evaluated inside an eager-loaded Eloquent relation definition | <12.73.0 | 12.73.0 / — | major |
| [PKSA-sr9t-nhyt-2gqs](https://github.com/laravel/framework/security/advisories/GHSA-ch34-gjmh-c4hp) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Fluent Rule::exists() and Rule::unique() where() values can be interpreted as reserved predicates instead of literal values | <12.73.0\|>=13.0.0,<13.43.0 | 12.73.0 / — | major |
| [PKSA-16fm-tg19-kz9f](https://github.com/laravel/framework/security/advisories/GHSA-h84h-g58v-xg2h) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Quadratic regex backtracking in the decimal validation rule can cause denial of service | <12.73.0\|>=13.0.0,<13.43.0 | 12.73.0 / — | major |
| [PKSA-4zx3-v5y3-4kd2](https://github.com/laravel/framework/security/advisories/GHSA-hxc4-wvjf-r59p) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | File validation bypass via empty input field colliding with an upload in Request::all() | <12.73.0\|>=13.0.0,<13.43.0 | 12.73.0 / — | major |
| [PKSA-c3qv-pyjx-rn63](https://github.com/laravel/framework/security/advisories/GHSA-hv67-wfqj-w9xv) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | XSS via unescaped Stringable values in Blade component attribute bag | <12.73.0\|>=13.0.0,<13.43.0 | 12.73.0 / — | major |
| [PKSA-zqv1-wb2k-m778](https://github.com/laravel/framework/security/advisories/GHSA-cgwv-q695-mj8g) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Unbounded $ref chain resolution in Illuminate\JsonSchema\Deserializer allows denial of service | <12.73.0\|>=13.0.0,<13.43.0 | 12.73.0 / — | major |
| [PKSA-nrwf-drgv-dtyn](https://github.com/laravel/framework/security/advisories/GHSA-wwq3-m3j5-wv66) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Validation exists rule can be bypassed with integer or boolean input on MySQL/MariaDB | <12.73.0\|>=13.0.0,<13.43.0 | 12.73.0 / — | major |
| [PKSA-3x2y-3rbt-8qtd](https://github.com/laravel/framework/security/advisories/GHSA-9966-43cq-4mpr) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Unescaped bound attributes on Blade dynamic components that resolve to class-based components | <12.73.0\|>=13.0.0,<13.43.0 | 12.73.0 / — | major |
| [PKSA-zz6c-99qn-3hnd](https://github.com/laravel/framework/security/advisories/GHSA-5xc4-gpwg-p8wq) | `laravel/framework` 11.54.0؛ P/مستقیم | low | Markdown secured encoding bypassed when Blade views are cached | <12.73.0\|>=13.0.0,<13.43.0 | 12.73.0 / — | major |
| [PKSA-2jm5-zg8t-gmsk](https://github.com/laravel/framework/security/advisories/GHSA-559m-v249-7qw2) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | IP Spoofing via Host Header in TrustProxies Middleware Forge/Vapor Auto-Detection | <12.73.0\|>=13.0.0,<13.43.0 | 12.73.0 / — | major |
| [PKSA-qvhs-ry2j-51w5](https://github.com/laravel/framework/security/advisories/GHSA-6pxv-c29g-cc5h) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Eloquent mass-assignment guard bypass via attribute-name normalization mismatch | <12.73.0\|>=13.0.0,<13.43.0 | 12.73.0 / — | major |
| [PKSA-nbbk-znnv-3y2b](https://github.com/laravel/framework/security/advisories/GHSA-cq3g-fj94-c8p3) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Empty array key validation bypass | <12.73.0\|>=13.0.0,<13.43.0 | 12.73.0 / — | major |
| [PKSA-ttj4-387d-f4dg](https://github.com/laravel/framework/security/advisories/GHSA-v5ch-g375-82r6) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Temporary signed URL expiration bypass | <12.72.0\|>=13.0.0,<13.41.0 | 12.72.0 / — | major |
| [PKSA-z7tc-rpn4-1cc2](https://github.com/laravel/framework/security/advisories/GHSA-6rv8-qj5v-p8ch) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Temporary signed URL expiration bypass via unencoded numeric-keyed route parameters | <12.72.0\|>=13.0.0,<13.41.0 | 12.72.0 / — | major |
| [PKSA-6gnv-zb3x-x4nv](https://github.com/laravel/framework/security/advisories/GHSA-f3ph-5p6j-34xr) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Nested sometimes validation rules skipped when value is __missing__ | <12.72.0\|>=13.0.0,<13.43.0 | 12.72.0 / — | major |
| [PKSA-xggw-63vc-6cjz](https://github.com/laravel/framework/security/advisories/GHSA-cvfq-f547-rv2g) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Denial of service in email validation via oversized Unicode domains | <12.72.0\|>=13.0.0,<13.43.0 | 12.72.0 / — | major |
| [PKSA-yxbx-3c9s-cjt9](https://github.com/laravel/framework/security/advisories/GHSA-63hm-g96r-2m2q) | `laravel/framework` 11.54.0؛ P/مستقیم | low | Task Output Injection - Concurrency Process | <12.71.0\|>=13.0.0,<13.40.0 | 12.71.0 / — | major |
| [PKSA-273f-gxck-7gpy](https://github.com/laravel/framework/security/advisories/GHSA-8h64-cpq2-9h2g) | `laravel/framework` 11.54.0؛ P/مستقیم | high | Denial of service via crafted JSON request body | <12.74.0\|>=13.0.0,<13.38.0 | 12.74.0 / — | major |
| [PKSA-d5tc-s1qs-h781](https://github.com/laravel/framework/security/advisories/GHSA-jh5r-qr3c-85q8) | `laravel/framework` 11.54.0؛ P/مستقیم | low | XSS in Debug Page Information | <12.69.0\|>=13.0.0,<13.30.0 | 12.69.0 / — | major |
| [PKSA-b41t-wbzk-9q51](https://github.com/laravel/framework/security/advisories/GHSA-f9x3-7vq9-cph6) | `laravel/framework` 11.54.0؛ P/مستقیم | critical | Token-based API guard Auth Bypass | <10.50.4\|>=11.0.0,<11.56.1\|>=12.0.0,<12.68.0\|>=13.0.0,<13.27.0 | 11.56.1 / 11.56.1 | minor |
| [PKSA-7fhc-d1t3-wccc](https://github.com/laravel/framework/security/advisories/GHSA-h2hg-mfj4-rg7q) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | `in` / `Rule::in` validation rule bypass via loose comparison | <12.67.0\|>=13.0.0,<13.26.0 | 12.67.0 / — | major |
| [PKSA-4wqj-2k6d-zyg3](https://github.com/laravel/framework/security/advisories/GHSA-gvpq-g4gw-8p4x) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Storage Signed URL Mode Confusion | <12.67.0\|>=13.0.0,<13.26.0 | 12.67.0 / — | major |
| [PKSA-gzfy-jkc7-87gz](https://github.com/laravel/framework/security/advisories/GHSA-hmj2-jgmw-v4m4) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | SQL Injection in Laravel PostgreSQL Query Grammar | <12.67.0\|>=13.0.0,<13.24.0 | 12.67.0 / — | major |
| [PKSA-m5cs-t1y6-qpcs](https://github.com/laravel/framework/security/advisories/GHSA-crmm-hgp2-wgrp) | `laravel/framework` 11.54.0؛ P/مستقیم | medium | Temporary Signed URL Path Confusion | <12.61.1\|>=13.0.0,<13.12.0 | 12.61.1 / — | major |
| [PKSA-mdq4-51ck-6kdq](https://github.com/laravel/framework/security/advisories/GHSA-5vg9-5847-vvmq) | `laravel/framework` 11.54.0؛ P/مستقیم | high | Laravel CRLF injection in default email rule | >=9.0.0,<10.0.0\|>=10.0.0,<11.0.0\|>=11.0.0,<12.0.0\|>=12.0.0,<12.60.0\|>=13.0.0,<13.10.0 | 12.60.0 / — | major |
| [PKSA-dy2g-9q4m-kp74](https://github.com/laravel/mcp/security/advisories/GHSA-xm6v-m5jf-fqcc) | `laravel/mcp` 0.9.7؛ P/مستقیم | medium | MCP client follows redirects from the remote MCP server, enabling SSRF | <1.2.1 | 1.2.1 / — | major |
| [PKSA-2bmm-q557-5vc9](https://github.com/thephpleague/commonmark/security/advisories/GHSA-jj45-w5cj-2hc8) | `league/commonmark` 2.10.0؛ P/غیرمستقیم | medium | Inefficient regular expressions allow denial of service, especially with PCRE JIT disabled | <=2.10.8 | 2.10.9 / 2.10.9 | patch |
| [PKSA-m1cp-gj4q-vmzp](https://github.com/thephpleague/commonmark/security/advisories/GHSA-h4px-59g8-q37c) | `league/commonmark` 2.10.0؛ P/غیرمستقیم | low | `max_delimiters_per_line` undercounted long delimiter runs | >=2.6.0,<2.10.8 | 2.10.8 / 2.10.8 | patch |
| [PKSA-r8hh-2rbv-9n38](https://github.com/thephpleague/commonmark/security/advisories/GHSA-8q9g-2c37-97xp) | `league/commonmark` 2.10.0؛ P/غیرمستقیم | medium | Excessive backtracking in AttributesExtension attribute list parsing | >=2.0.0,<2.10.8 | 2.10.8 / 2.10.8 | patch |
| [PKSA-m2dq-1fhr-29b1](https://github.com/thephpleague/commonmark/security/advisories/GHSA-97jj-33gv-5xf9) | `league/commonmark` 2.10.0؛ P/غیرمستقیم | medium | DisallowedRawHtml bypassed when a disallowed tag name ends the raw-HTML literal: `<script` alone survives the shipped GFM defaults, giving stored XSS to anyone who can post Markdown | >=1.3.0,<=2.10.1 | 2.10.2 / 2.10.2 | patch |
| [PKSA-m4t9-vsgq-8khn](https://github.com/thephpleague/commonmark/security/advisories/GHSA-3q6v-r5mr-hxv8) | `league/commonmark` 2.10.0؛ P/غیرمستقیم | high | Quadratic-time denial of service in the GitHub Flavored Markdown Table extension block-start scan | >=2.0.0,<=2.10.1 | 2.10.2 / 2.10.2 | patch |
| [PKSA-kwst-yd6p-pksp](https://github.com/thephpleague/csv/security/advisories/GHSA-m9j4-54gj-jvf8) | `league/csv` 9.28.0؛ P/غیرمستقیم | medium | CharsetConverter - Denial of Service through unbounded buffering of invalid multibyte sequences | >=9.22,<9.28\|>=9.28.0,<9.28.1\|>=9.29.0,<9.29.1 | 9.28.1 / 9.28.1 | patch |
| [PKSA-w9tt-7782-78jx](https://github.com/advisories/GHSA-cxf4-7mrp-vvpr) | `league/flysystem` 3.35.2؛ P/غیرمستقیم | low | Flysystem: WhitespacePathNormalizer's control-character (CorruptedPathDetected) check is bypassed by malformed UTF-8 in the path, affecting every adapter | <=3.35.2 | 3.35.3 / 3.35.3 | patch |
| [PKSA-bgw4-5zmg-2njg](https://github.com/advisories/GHSA-g3hc-697w-wm82) | `livewire/livewire` 3.8.0؛ P/غیرمستقیم | medium | Livewire DOM-based cross-site scripting during client-side state handling | >=4.0.0-beta.1,<=4.3.3\|>=3.0.0-beta.1,<=3.8.2 | 3.8.3 / 3.8.3 | patch |
| [PKSA-f7y1-63y2-26n7](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-2v85-79j8-g549) | `nesbot/carbon` 3.13.2؛ P/غیرمستقیم | medium | isoFormat() and translatedFormat() take quadratic time in the length of the format string | >=2.0.0,<=3.15.1 | 3.15.2 / 3.15.2 | minor |
| [PKSA-4m8w-st5d-6d84](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-5m4p-gmwq-gpww) | `nesbot/carbon` 3.13.2؛ P/غیرمستقیم | medium | CarbonInterval::fromString() takes quadratic time in the number of parts (CPU exhaustion from a long duration string) | >=1.25.0,<=3.15.1 | 3.15.2 / 3.15.2 | minor |
| [PKSA-dxd5-wy68-pq29](https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-j2w7-387v-m2rq) | `phpoffice/phpspreadsheet` 3.10.7؛ P/مستقیم | high | ODS Reader: Unbounded number-rows-repeated → CPU & Memory Exhaustion (DoS) | >=4.0.0,<=5.9.0\|>=3.3.0,<=3.10.7\|>=2.2.0,<=2.4.7\|>=2.0.0,<=2.1.18\|<=1.30.6 | 3.10.8 / 3.10.8 | patch |
| [PKSA-r15m-kszr-8n8q](https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-2phh-27fw-q4gc) | `phpoffice/phpspreadsheet` 3.10.7؛ P/مستقیم | medium | SSRF whitelist bypass via unre-validated HTTP redirect in Drawing::setPath external image loading | >=4.0.0,<=5.9.0\|>=3.3.0,<=3.10.7\|>=2.2.0,<=2.4.7\|>=2.0.0,<=2.1.18\|<=1.30.6 | 3.10.8 / 3.10.8 | patch |
| [PKSA-zb3c-6qhx-m249](https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-rxj4-h86g-25gc) | `phpoffice/phpspreadsheet` 3.10.7؛ P/مستقیم | high | XmlScanner Bypass via Double-Encoded unentity() TOCTOU Allows XXE and Denial of Service | >=4.0.0,<=5.9.0\|>=3.3.0,<=3.10.7 | 3.10.8 / 3.10.8 | patch |
| [PKSA-96jv-mtjg-g2v8](https://github.com/PHPOffice/PhpSpreadsheet/security/advisories/GHSA-3x94-m842-937c) | `phpoffice/phpspreadsheet` 3.10.7؛ P/مستقیم | high | XmlScanner Bypass via ISO-2022 Escape Sequences Allows XXE and Denial of Service | >=4.0.0,<=5.9.0\|>=3.3.0,<=3.10.7\|>=2.2.0,<=2.4.7\|>=2.0.0,<=2.1.18\|<=1.30.6 | 3.10.8 / 3.10.8 | patch |
| [PKSA-455j-x2ky-s2n8](https://symfony.com/cve-2026-135803) | `symfony/filesystem` 7.4.18؛ P/غیرمستقیم | high | CVE-2026-135803: Filesystem Path Treats Any Prefix Before "://" as a Root, Letting Paths Escape Their Base Directory | >=5.4.0,<5.4.56\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.50\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11 | 7.4.23 / 7.4.23 | patch |
| [PKSA-8dv1-1nwm-344v](https://symfony.com/cve-2026-133756) | `symfony/html-sanitizer` 7.4.14؛ P/غیرمستقیم | medium | CVE-2026-133756: HtmlSanitizer Doesn't Check Meta Refresh URLs Whose Time Follows a Vertical Tab or a Unicode Space: Incomplete Fix for CVE-2026-121373 | >=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.51\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.24\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.12 | 7.4.24 / 7.4.24 | patch |
| [PKSA-wwnc-rwy3-v11m](https://github.com/symfony/symfony/security/advisories/GHSA-q8jq-xrf4-v5j8) | `symfony/html-sanitizer` 7.4.14؛ P/غیرمستقیم | low | HtmlSanitizer Does Not URL-Sanitize srcset and imagesrcset: Media Scheme and Host Allow-List Bypass | >=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.50\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11 | 7.4.23 / 7.4.23 | patch |
| [PKSA-4z5q-y2w8-bwqq](https://github.com/symfony/symfony/security/advisories/GHSA-wm2w-4mgj-vw33) | `symfony/html-sanitizer` 7.4.14؛ P/غیرمستقیم | medium | HtmlSanitizer MetaRefreshAttributeSanitizer Matches Only a Narrow Subset of the Browser Refresh Grammar: Incomplete Fix for CVE-2026-48761 | >=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.50\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11 | 7.4.23 / 7.4.23 | patch |
| [PKSA-n87g-t5cn-m1yq](https://symfony.com/cve-2026-118517) | `symfony/html-sanitizer` 7.4.14؛ P/غیرمستقیم | low | CVE-2026-118517: HtmlSanitizer allowLinkHosts() / allowMediaHosts() Bypass via URLs Without a Well-Formed Authority: Incomplete Fix for CVE-2026-45066 | >=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.50\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11 | 7.4.23 / 7.4.23 | patch |
| [PKSA-nxjs-s6hn-vb6m](https://github.com/symfony/symfony/security/advisories/GHSA-xg2q-4rrq-657q) | `symfony/http-foundation` 7.4.16؛ P/غیرمستقیم | medium | The "private_ranges" Trusted Proxies Shortcut Trusts Clients Presenting an IPv4-Mapped, 6to4, Teredo or NAT64 Address as Reverse Proxies | >=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11 | 7.4.23 / 7.4.23 | patch |
| [PKSA-7b9s-mkdg-qfhs](https://symfony.com/cve-2026-133748) | `symfony/http-foundation` 7.4.16؛ P/غیرمستقیم | medium | CVE-2026-133748: NoPrivateNetworkHttpClient With Custom Subnets Lets IPv4-Mapped Addresses Through | >=2.0.0,<3.0.0\|>=3.0.0,<4.0.0\|>=4.0.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.57\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.50\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11 | 7.4.23 / 7.4.23 | patch |
| [PKSA-qgp8-6q73-5w6n](https://symfony.com/cve-2026-135802) | `symfony/http-foundation` 7.4.16؛ P/غیرمستقیم | medium | CVE-2026-135802: Generated URLs Can Point to a Host Chosen by the Client | >=2.0.0,<2.1.0\|>=2.1.0,<2.2.0\|>=2.2.0,<2.3.0\|>=2.3.0,<2.4.0\|>=2.4.0,<2.5.0\|>=2.5.0,<2.6.0\|>=2.6.0,<2.7.0\|>=2.7.0,<2.8.0\|>=2.8.0,<3.0.0\|>=3.0.0,<3.1.0\|>=3.1.0,<3.2.0\|>=3.2.0,<3.3.0\|>=3.3.0,<3.4.0\|>=3.4.0,<4.0.0\|>=4.0.0,<4.1.0\|>=4.1.0,<4.2.0\|>=4.2.0,<4.3.0\|>=4.3.0,<4.4.0\|>=4.4.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.56\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.50\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11 | 7.4.23 / 7.4.23 | patch |
| [PKSA-mfk7-7n9q-vfyt](https://symfony.com/cve-2026-135801) | `symfony/http-foundation` 7.4.16؛ P/غیرمستقیم | low | CVE-2026-135801: Path Rules Enforced in Front of PHP Can Be Bypassed by Appending the Path to the Script Name | >=5.4.50,<5.4.56\|>=6.4.29,<6.4.50\|>=7.3.7,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11 | 7.4.23 / 7.4.23 | patch |
| [PKSA-24ph-xkrh-y79j](https://symfony.com/cve-2026-118514) | `symfony/http-foundation` 7.4.16؛ P/غیرمستقیم | medium | CVE-2026-118514: HEAD Requests Bypass the methods Option of security.access_control Rules and Firewalls: Incomplete Fix for CVE-2026-45075 | >=2.0.0,<3.0.0\|>=3.0.0,<4.0.0\|>=4.0.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.56\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.50\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11 | 7.4.23 / 7.4.23 | patch |
| [PKSA-xmwy-rmx5-m7h4](https://symfony.com/cve-2026-108082) | `symfony/http-foundation` 7.4.16؛ P/غیرمستقیم | high | CVE-2026-108082: ReDoS in HeaderUtils::split() Reachable Through the Cache-Control Request Header | >=5.4.1,<5.4.54\|>=6.0.1,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.46\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.19\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.7 | 7.4.19 / 7.4.19 | patch |
| [PKSA-k1tg-4k6j-w4xf](https://symfony.com/cve-2026-133743) | `symfony/http-kernel` 7.4.16؛ P/غیرمستقیم | high | CVE-2026-133743: Inline Fragments Let Untrusted Forwarded Headers Change the URLs of asset() and absolute_url(): Incomplete Fix for CVE-2026-123339 | >=2.0.0,<3.0.0\|>=3.0.0,<4.0.0\|>=4.0.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.57\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.51\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.24\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.12 | 7.4.24 / 7.4.24 | patch |
| [PKSA-3gxv-7xhq-mgmz](https://github.com/symfony/symfony/security/advisories/GHSA-wg5q-m2ww-f3c9) | `symfony/http-kernel` 7.4.16؛ P/غیرمستقیم | low | Inline Fragments Let Untrusted Forwarded Headers Set the Host, Scheme and Port of the URLs Generated for the Main Request | >=2.8.44,<3.0.0\|>=3.4.14,<4.0.0\|>=4.0.14,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.56\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.50\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11 | 7.4.23 / 7.4.23 | patch |
| [PKSA-vqxj-j8fm-1q3k](https://symfony.com/cve-2026-133751) | `symfony/mailer` 7.4.15؛ P/غیرمستقیم | medium | CVE-2026-133751: Mailer's require_tls Can Be Bypassed by a Man in the Middle | >=7.3.0,<7.4.0\|>=7.4.0,<7.4.24\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.12 | 7.4.24 / 7.4.24 | patch |
| [PKSA-9r8k-3vgs-8f3v](https://symfony.com/cve-2026-133755) | `symfony/mailer` 7.4.15؛ P/غیرمستقیم | medium | CVE-2026-133755: Mailer Trusts Replies That a Man in the Middle Injects Right After STARTTLS | >=7.3.0,<7.4.0\|>=7.4.0,<7.4.24\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.12 | 7.4.24 / 7.4.24 | patch |
| [PKSA-wtxr-p26d-nn42](https://symfony.com/cve-2026-45070) | `symfony/mime` 7.4.16؛ P/غیرمستقیم | medium | CVE-2026-45070: Email Header Injection via Non-Token Characters in Mime Parameter Names | >=2.0.0,<3.0.0\|>=3.0.0,<4.0.0\|>=4.0.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.55\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.49\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.22\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.10 | 7.4.22 / 7.4.22 | patch |
| [PKSA-pbtx-4qgh-mmkh](https://symfony.com/cve-2026-133746) | `symfony/routing` 7.4.15؛ P/غیرمستقیم | medium | CVE-2026-133746: UrlGenerator Can Still Generate URLs to Another Host: Incomplete Fix for CVE-2026-45065 | >=2.0.0,<3.0.0\|>=3.0.0,<4.0.0\|>=4.0.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.57\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.51\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.24\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.12 | 7.4.24 / 7.4.24 | patch |
| [PKSA-2vy6-qchn-f13r](https://symfony.com/cve-2026-133754) | `symfony/routing` 7.4.15؛ P/غیرمستقیم | medium | CVE-2026-133754: UrlGenerator Lets Host Placeholder Values Send Generated URLs to Another Host | >=2.0.0,<3.0.0\|>=3.0.0,<4.0.0\|>=4.0.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.57\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.51\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.24\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.12 | 7.4.24 / 7.4.24 | patch |
| [PKSA-y8c5-1b7f-r1gj](https://symfony.com/cve-2026-118516) | `symfony/routing` 7.4.15؛ P/غیرمستقیم | medium | CVE-2026-118516: Host Placeholders Can Match the Start of the Path in Compiled URL Matchers, Bypassing Path-Based Access Control | >=4.1.0,<4.2.0\|>=4.2.0,<4.3.0\|>=4.3.0,<4.4.0\|>=4.4.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.56\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.50\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11 | 7.4.23 / 7.4.23 | patch |
| [PKSA-nktx-f1n1-b4yd](https://github.com/symfony/symfony/security/advisories/GHSA-hwfg-qwvh-2wfx) | `symfony/yaml` 7.4.13؛ D/غیرمستقیم | high | Exponential and Quadratic Parse Times in the YAML Parser Let a Single Document Hold a Process | >=2.0.0,<3.0.0\|>=3.0.0,<4.0.0\|>=4.0.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.56\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.50\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.23\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.11 | 7.4.23 / 7.4.23 | patch |
| [PKSA-xz3r-9gp4-4m1z](https://symfony.com/cve-2026-109413) | `symfony/yaml` 7.4.13؛ D/غیرمستقیم | high | CVE-2026-109413: Unbounded Recursion in the YAML Inline Lexer Lets a Single Document Crash the Process | >=2.0.0,<3.0.0\|>=3.0.0,<4.0.0\|>=4.0.0,<5.0.0\|>=5.0.0,<5.1.0\|>=5.1.0,<5.2.0\|>=5.2.0,<5.3.0\|>=5.3.0,<5.4.0\|>=5.4.0,<5.4.54\|>=6.0.0,<6.1.0\|>=6.1.0,<6.2.0\|>=6.2.0,<6.3.0\|>=6.3.0,<6.4.0\|>=6.4.0,<6.4.45\|>=7.0.0,<7.1.0\|>=7.1.0,<7.2.0\|>=7.2.0,<7.3.0\|>=7.3.0,<7.4.0\|>=7.4.0,<7.4.18\|>=8.0.0,<8.1.0\|>=8.1.0,<8.1.6 | 7.4.18 / 7.4.18 | patch |

## پیوست ج — issueهای baseline پیش از ارتقا

این فهرست از JUnit کامل وابستگی فعلی استخراج شده است؛ نوع failure یعنی assertion ناموفق و error یعنی exception. داده و token یا HTML کامل آزمون در گزارش کپی نشده است. شش مورد تاریخی در بخش ۸ توضیح داده شده‌اند؛ علت بقیه هنوز باید تعیین تکلیف شود.

| تست | نوع | پیام کوتاه / دسته مشاهده |
| --- | --- | --- |
| `AdminSalesNavigationTest::test_sales_navigation_has_the_five_entries_in_order_without_a_separate_shop_group` | failure | عدم تطابق آرایه مورد انتظار |
| `AdminSalesNavigationTest::test_denied_order_permission_hides_orders_and_keeps_the_other_sales_entries` | failure | عدم تطابق آرایه مورد انتظار |
| `BackupFoundationTest::test_pending_backup_is_polled_and_has_no_download_action` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `BackupFoundationTest::test_completed_transition_changes_status_and_enables_download` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `BlockBuilderEditorTest::test_registered_static_and_dynamic_blocks_render_as_canvas_cards_with_inspectors` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `BlockFoundationTest::test_registry_resolves_the_explicit_hero_definition_and_metadata` | failure | عدم تطابق آرایه مورد انتظار |
| `BlockFoundationTest::test_page_builder_keeps_the_current_hero_block_schema_and_data_shape` | failure | Hero field [title] is missing. |
| `BlockFoundationTest::test_template_builder_keeps_the_current_hero_block_schema` | failure | Hero field [title] is missing. |
| `BlogCollectionFoundationTest::test_adapter_maps_real_post_fields_without_queries_or_blog_specific_dto` | failure | عدم تطابق آرایه مورد انتظار |
| `BlogCollectionFoundationTest::test_category_archive_eager_loads_media_once_for_multiple_posts` | failure | Failed asserting that actual size 6 matches expected size 1. |
| `BlogCollectionFoundationTest::test_search_eager_loads_media_once_for_multiple_results` | failure | Failed asserting that actual size 6 matches expected size 1. |
| `CTAV2Test::test_image_cta_uses_a_viewport_surface_with_a_bounded_inner_container` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `CTAV2Test::test_modal_form_action_is_lazy_and_fragment_contains_cta_attribution` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `CalculatorWeightedConfigurationTest::test_editor_preserves_weighted_metadata_and_submission_uses_the_weighted_engine` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `ClientProjectTaskDeliveryTest::test_generation_and_reconciliation_are_idempotent_and_cancelled_work_is_retained` | error | Illuminate\Validation\ValidationException: برای این مقدار فقط عدد صحیح مجاز است؛ بخش اعشاری را حذف کنید. |
| `ConstructionCalculatorTest::test_calculator_form_renders_definition_questions_and_contact_fields` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `ConstructionCalculatorTest::test_page_markers_render_as_real_initially_hidden_steps` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `ConstructionCalculatorTest::test_calculator_submission_stores_result_and_creates_attributed_lead` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `GalleryModuleTest::test_galleries_index_loads_and_published_gallery_loads` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `GalleryModuleTest::test_disabled_galleries_return_404_hide_menu_links_and_admin_navigation` | failure | Expected response status code [404] but received 200. |
| `GalleryModuleTest::test_disabled_and_noindex_galleries_are_excluded_from_sitemap` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `GalleryModuleTest::test_video_gallery_renders_safe_embed_or_external_link` | failure | Expected response status code [200] but received 404. |
| `HeroNormalizedRenderingTest::test_hero_three_legacy_and_v2_render_with_stats_icon_and_media_parity` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `HeroV2AuditCommandTest::test_json_audit_detects_versions_media_identity_and_templates_without_writes` | error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `HeroV2EditorTest::test_hero_one_appearance_transitions_show_only_the_active_mode_and_preserve_effect_state` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `HeroV2EditorTest::test_hero_two_hides_independent_primary_destination_in_page_and_template_editors` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `HeroViewLoadingTest::test_theme_sections_follow_the_same_builder_item_without_a_full_render` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `HeroViewLoadingTest::test_dotted_theme_settings_persist_reload_and_render_on_frontend` | error | ErrorException: Undefined array key "hero_1_theme" |
| `HeroViewLoadingTest::test_paths_theme_settings_persist_reload_and_render_on_frontend` | error | ErrorException: Undefined array key "hero_1_theme" |
| `HeroViewLoadingTest::test_rapid_theme_changes_persist_only_the_last_livewire_state` | error | ErrorException: Undefined array key "hero_1_theme" |
| `LeadGenerationFoundationTest::test_crm_placeholders_are_replaced_by_real_resources` | failure | عدم تطابق رشته مورد انتظار |
| `MenuManagementUxTest::test_menu_renderer_excludes_inactive_and_disabled_source_items` | failure | عدم تطابق آرایه مورد انتظار |
| `PageRevisionHistoryTest::test_first_changed_save_creates_baseline_and_new_revision_while_no_op_save_does_not_duplicate` | error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `PageRevisionHistoryTest::test_edit_page_exposes_the_rtl_history_slide_over_with_separate_tabs` | error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `PageRevisionHistoryTest::test_revision_restore_updates_editor_only_then_appends_immutable_restore_revision` | error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `PageRevisionHistoryTest::test_revision_queries_are_isolated_to_the_page_being_edited` | error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `PageRevisionHistoryTest::test_revision_list_query_omits_snapshot_and_is_bounded` | error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `PageRevisionHistoryTest::test_session_operations_undo_redo_and_branching_preserve_block_identity` | error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `PageRevisionHistoryTest::test_structural_builder_actions_create_checkpoints_and_field_typing_is_coalesced` | error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `ProductFilamentFoundationTest::test_admin_can_save_a_product_specification_from_filament` | failure | داده جدول با انتظار assertion تطابق ندارد |
| `ProjectCollectionFoundationTest::test_adapter_maps_real_project_fields_without_queries_or_project_specific_dto` | failure | عدم تطابق آرایه مورد انتظار |
| `PublicRoutesTest::test_frontend_layout_includes_the_canonical_custom_font_styles` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `PublicRoutesTest::test_hero_three_split_stats_template_renders` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `ServiceBlocksTemplateRuntimeTest::test_visual_project_cards_keep_one_two_three_and_five_items_in_the_same_grid` | failure | عدم تطابق آرایه مورد انتظار |
| `ServiceCollectionFoundationTest::test_adapter_maps_service_to_model_free_nullable_item_without_queries` | failure | عدم تطابق آرایه مورد انتظار |
| `ServiceOfferingFeaturesTest::test_contract_overrides_and_future_cycles_preserve_feature_and_work_history` | failure | عدم تطابق آرایه مورد انتظار |
| `ServiceRecipePreviewIntegrationTest::test_admin_can_preview_all_service_lifecycle_states_through_the_same_runtime` | failure | عدم تطابق رشته مورد انتظار |
| `SettingsServiceTest::test_font_css_cannot_be_injected_through_name_or_file_value` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
| `SiteFooterSchemaCompatibilityTest::test_v1_and_normalized_data_keep_the_same_runtime_and_html_without_writing_the_template` | error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `SiteFooterSchemaCompatibilityTest::test_composition_controls_preserve_identity_order_settings_and_out_of_scope_data_after_save_reload` | error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `SiteFooterSchemaCompatibilityTest::test_unknown_version_and_element_fail_save_without_changing_the_stored_document` | error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `SiteFooterTemplateTest::test_draft_preview_seed_and_scoped_responsive_contract_are_available` | error | Illuminate\Database\Eloquent\ModelNotFoundException: No query results for model [App\Models\Template]. |
| `TemplateBuilderTest::test_gallery_single_template_fully_replaces_default_gallery_layout` | failure | Expected response status code [200] but received 404. |
| `TemplateBuilderTest::test_gallery_category_template_applies_to_galleries_in_that_category` | failure | Expected response status code [200] but received 404. |
| `TestimonialsSliderTest::test_multiple_items_render_first_active_navigation_indicators_and_accessibility_contract` | failure | assertion خروجی HTML/asset با انتظار فعلی تطابق ندارد |
