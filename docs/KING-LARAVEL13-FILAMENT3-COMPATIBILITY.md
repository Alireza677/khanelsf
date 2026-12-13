# King CMS — اعتبارسنجی Option C: Laravel 13 و معماری Filament 3

تاریخ: ۲۰۲۶-۱۲-۱۲، Asia/Tehran. پروژه اصلی: `D:\khanelsf\khanelsf`.

## ۱. تصمیم و حدود اعتبار

**تصمیم برای ورود مستقیم به مهاجرت Repository اصلی با وضعیت فعلی: No-Go.** در عین حال، **امکان فنی Option C اثبات شد** و C2 بهترین کاندیدای بررسی‌شده برای مرحله اصلاح محدود بعدی است: Laravel13 + Filament3 + Livewire3 + MCP1.4 با fork مستقل از 3.5 و Jalaliday3.1.1. نیازی به مهاجرت اجباری معماری پنل به Filament5 مشاهده نشد.

علت No-Go، conflict حل‌نشده Composer یا شکست تقویم/MCP نیست: وابستگی‌ها بدون bypass حل شدند، Composer/NPM Audit صفر است، تقویم و ۳۲/۲۵۵ MCP و HTTPS موفق‌اند. اما مجموعه کامل C2 هنوز **۶ issue اضافه نسبت به baseline هم‌شرایط** دارد؛ دو ناسازگاری واقعی migration/bootstrap و تطبیق تست‌ها/قرارداد validation باید پیش از تغییر اصلی تعیین تکلیف شوند. این گزارش نتیجه را به Go عملیاتی تبدیل نمی‌کند. هیچ مهاجرت Filament5 آغاز نشد.

این ارزیابی، آمادگی ورود به پروژه مهاجرت را بررسی می‌کند. هیچ استقرار، فعال‌سازی Remote روی Production، تغییر داده عملیاتی یا ارتقای Repository اصلی انجام نشده است. نتایج محیط مصنوعی، تأیید وضعیت واقعی سرور خانه LSF نیستند.

## ۲. حفاظت و اثبات جداسازی

Sandbox بیرون از Repository اصلی و با فایل‌های واقعی مستقل ساخته شد:

`D:\khanelsf\king-option-c-20261212`

- `candidate/`: سورس کپی‌شده، Composer manifest/lock، vendor، public، storage، bootstrap/cache و تنظیمات مصنوعی مستقل.
- `legacy/`: کاندیدای دوم و منتخب فنی، با fork حداقلی از 3.5 و Jalaliday جدید؛ تمام source/vendor/storage و autoload آن نیز مستقل‌اند.
- `baseline/`: نسخه فعلی محصول با vendor فعلی، با جداسازی صحیح و همان PHP آزمون C، برای مقایسه دوباره نتایج قبلی.
- `php84/`: PHP قابل‌حمل 8.4.28 با php.ini و extensionهای خودش؛ PHP نصب‌شده کامپیوتر تغییر نکرد.
- `tmp/`، `composer-home/`، `composer-cache/`، `npm-cache/` و `evidence/`: مسیرهای ابزار و شواهد مستقل.

هیچ junction، symlink یا hardlink به Repository اصلی برای source/vendor/storage استفاده نشد. `.env` واقعی کپی نشد؛ کلید و هویت مصنوعی، SQLite `:memory:` به‌صورت پیش‌فرض، mail آرایه‌ای، cache/session آرایه‌ای و صف sync به‌صورت صریح تعیین شدند. در provider آزمایش، `Http::preventStrayRequests()` برقرار است؛ درخواست mockنشده Laravel HTTP مسدود می‌شود. هیچ credential واقعی در گزارش یا sandbox درخواست نشد.

**پیش از تست‌ها**، probe مسیرهای Composer classmap و PSR-4، Reflection کلاس‌های TestCase، InvoicePdfGenerator، SDK و افزونه، همه فایل‌های includeشده، base_path، storage/public/database/config، دیسک‌ها و cacheها را کنترل کرد. ۱۴۰۰ ورودی classmap و مسیرهای namespace بررسی و هیچ خروج از sandbox پیدا نشد. یک فایل probe در ریشه همان sandbox است و جزو سورس محصول نیست. provider نیز در هر boot، base_path مورد انتظار، SQLite و mail آرایه‌ای را بررسی می‌کند. استثنای محدود concurrency فقط فایل موجود با نام `king_p2_<16hex>_testing.sqlite` در `tmp/` همین sandbox است؛ سایر مسیرها و driverهای DB رد می‌شوند. baseline مستقل هم probe مجزا دارد. شواهد: `evidence/isolation.json` و `baseline-isolation.json`.

آزمایش HTTPS از پوشه موقت مستقل مشترک PHP/Python و TLS fixture استفاده کرد؛ شبکه Production و دیتابیس واقعی وارد آن نشدند. آزمون مرورگر با profile مستقل Chrome، فایل محلی، غیرفعال‌کردن background networking و هدایت نام میزبان‌ها به loopback اجرا شد؛ به حساب یا profile مرورگر کاربر متکی نبود.

کنترل نهایی روی **1529 فایل حفاظت‌شده**، شامل سورس، bootstrap/config/routes/resources/tests/scripts/migrations/docs قبلی و composer.json/lock، vendor registry و PDF نمونه، هیچ تغییر اصلی نشان نداد. تمام وضعیت‌های Git پیشین حفظ شدند و تنها مسیر جدید، همین گزارش است. فایل PDF نمونه اصلی byte-for-byte با شروع برابر است؛ کاستی جداسازی ممیزی قبلی تکرار نشد. هیچ مقدار محرمانه واقعی محلی در متن گزارش یافت نشد. نتیجه `evidence/final-integrity.json` ثبت شده است. این کنترل، hash کل درخت vendor نیست؛ main vendor توسط هیچ Composer command این مرحله تغییر داده نشد.

## ۳. علت ناسازگاری و دامنه وابستگی تقویم

`mokhosh/filament-jalali 3.5.0` فعلی، Filament `^3.0` و Illuminate Contracts `^10|^11` می‌خواهد. آخرین شاخه رسمی سازگار با Filament 3 که در metadata بررسی شد، **4.10.0** است و contracts آن `^10|^11|^12` است. نسخه رسمی 6.0.0، Laravel 13 را می‌پذیرد ولی Filament `^4|^5` می‌خواهد. در نتیجه هیچ‌کدام از این نسخه‌های رسمی، ترکیب Laravel 13 + Filament 3 را با constraint منتشرشده حل نمی‌کنند. Solver تازه نیز برای ترکیب رسمی exit 2 داد؛ Laravel Framework جایگزین illuminate/contracts است و نمی‌تواند هم‌زمان contracts 12 مستقل را کنار خود نصب کند. [metadata رسمی افزونه](https://repo.packagist.org/p2/mokhosh/filament-jalali.json)

Filament **3.3.62** و Livewire **3.8.14** در حل تازه انتخاب شدند؛ patch Filament نسبت به گزارش قبل جلو رفته است. خود Filament/Livewire مانع Laravel 13 نبودند. از alias، `replace`، `provide`، package impersonation، `--ignore-platform-reqs` یا رفع اجباری conflict استفاده نشد.

### کاربردهای واقعی در King

۹۷ فراخوانی macro افزونه در **۳۵ فایل** app وجود دارد: DatePicker/DateTimePicker برای تاریخ فعالیت، انتشار محتوا، قرارداد پروژه، سررسید فاکتور، برنامه کار و فیلتر سفارش؛ TextColumn/TextEntry برای نمایش تاریخ در پنل. فهرست دقیق فایل‌ها در پیوست است.

چهار فایل مستقیماً Morilog را مصرف می‌کنند:

| فایل | مسئولیت مستقل از Date Picker |
| --- | --- |
| `app/Support/PersianDate.php` | نمایش فارسی، ارقام، تبدیل شمسی/میلادی و timezone |
| `app/Services/MonthResolver.php` | مرز ماه جلالی برای گزارش و دوره |
| `app/Services/InvoiceNumberGenerator.php` | سال جلالی در شماره فاکتور |
| `app/Services/ClientProjectCycleResolver.php` | دوره‌های نیمه‌باز، anchor و مرز ماه پروژه |

۲۳ فایل app نیز مستقیماً PersianDate را import می‌کنند. این کتابخانه در C به‌صورت dependency مستقیم `morilog/jalali ^3.5` ثبت شد تا نیاز حسابداری به عمر افزونه UI وابسته نماند. نسخه حل‌شده 3.5.0 با Carbon 3 سازگار است. [metadata Morilog](https://repo.packagist.org/p2/morilog/jalali.json)

فرم‌های عمومی نیز کد اختصاصی `resources/js/components/jalali-date.js` و `form-date-pickers.js` دارند. افزونه پنل، تمام پیاده‌سازی تاریخ سایت نیست؛ تست‌های FormDateField و حسابداری باید مستقل از macroهای Filament اجرا شوند.

### آیا فقط constraint است؟

برای **Laravel 13 و APIهای PHP مصرف‌شده**، مانع رسمی Composer قطعی است؛ تست‌های این ارزیابی شکست runtime مستقلی در API افزونه صرفاً به علت Laravel 13 نشان ندادند. با این حال ارتقای افزونه از 3.5 به 4.10 تفاوت واقعی دارد: موتور JavaScript از jalaliday به `@calidy/dayjs-calendarsystems` تغییر کرده، payload ترجمه ماه/روز اضافه شده، formatterها از پیش‌فرض‌های Table/Infolist و ارقام locale استفاده می‌کنند و امضای پارامتر bool در macro `jalali()` تغییر معنا داده است. فراخوانی‌های فعلی King بدون آرگومان‌اند؛ تفسیر `jalali(false)` در کد آینده باید بازبینی شود.

Override فعلی `resources/views/vendor/filament-jalali/jalali-date-time-picker.blade.php` هنوز payload قدیمی را دارد. در آزمایش اول C1 مبتنی بر 4.10، سه مقدار ترجمه و سه property مربوط به ماه/روز اضافه شد، readOnly در trigger لحاظ شد و `wire:ignore` و کلیدهای پایدار فعلی King حفظ شدند. آزمون مرورگر نشان داد fallback نام ماه فارسی حتی با payload قدیمی نیز در این locale کار می‌کند؛ بنابراین **ادعای خرابی قطعی UI صرفاً از روی diff رد شد**. هم‌ترازکردن payload، حفظ قرارداد ترجمه صریح است و به‌تنهایی اثبات bug قبلی نیست. کاندیدای منتخب C2 به قرارداد 3.5 متکی است؛ override اصلی را با تنها اصلاح trigger مربوط به readOnly حفظ می‌کند و به payload جدید 4.10 نیاز ندارد.

قالب نمایش پیش‌فرض و فارسی‌شدن ارقام در 4.10 با 3.5 فرق دارد؛ ذخیره‌سازی همچنان Gregorian است. **C2 این تغییر نمایش را وارد نمی‌کند**: macroهای PHP همان 3.5 باقی می‌مانند، ستون‌های تقویم قالب/ارقام قبلی را حفظ می‌کنند و PersianDate همچنان خروجی با ارقام فارسی می‌دهد. تبدیل یا بازنویسی تاریخ‌های ذخیره‌شده لازم نیست.

## ۴. راهکارهای بررسی‌شده به ترتیب اولویت

| راهکار | بررسی واقعی | نتیجه |
| --- | --- | --- |
| A. نسخه رسمی افزونه فعلی | stableهای Packagist، کد provider/JS/view و Solver تازه | 4.10 با F3 حداکثر Laravel12؛ 6 با Laravel13 نیازمند F4/5. ترکیب رسمی هدف حل نشد |
| B. جایگزین نگهداری‌شده | metadata رسمی `ariaieboy/filament-jalali` و `derakht/filament-jalali` | Ariaieboy 1.2.0 شاخه F3 حداکثر contracts12؛ نسخه‌های جدید شاخه F4/F5 هستند. Derakht شاخه F3 بررسی‌شده نیز حداکثر12. جایگزین stable کم‌تغییر با پشتیبانی صریح ترکیب هدف تأیید نشد |
| C. adapter بومی با DatePicker و Morilog | بررسی DateTimePicker Filament، macroها، JS و نیاز state/timezone/RTL | تبدیل سمت سرور کوچک است، ولی native picker مرورگر تقویم شمسی نمی‌دهد؛ پیاده‌سازی دوباره UI، keyboard، زمان، min/max و entangle کم‌هزینه‌تر از fork نیست. این مسیر پیاده‌سازی یا تأیید نشد |
| D. fork محدود | دو آزمایش مستقل C1 و C2 با نام واقعی مستقل، provenance و تست عملی | C1 مبتنی بر 4.10 به دلیل ابهام مجوز تجاری JS تأیید نشد؛ C2 مبتنی بر PHP فعلی 3.5 و Jalaliday جدید، مسیر منتخب فنی است |

[metadata Ariaieboy](https://repo.packagist.org/p2/ariaieboy/filament-jalali.json)، [metadata Derakht](https://repo.packagist.org/p2/derakht/filament-jalali.json)، [سورس رسمی Mokhosh](https://github.com/mokhosh/filament-jalali). فهرست بررسی‌شده ادعای جست‌وجوی تمام افزونه‌های موجود دنیا نیست؛ اطلاعات کلی صفحه plugin جای constraint شاخه مشخص را نگرفت.

### fork منتخب

در C1 بسته **`king-cms/filament3-jalali 1.0.0`** از Mokhosh 4.10.0 با commit `1990f6ff0a1acecc49ce4a8e68e45b267451e85c` ساخته و آزمایش شد. این مجموعه از نظر Composer، Boot و MCP موفق بود، اما مجوز MIT لایه PHP به تمام JavaScript تعمیم‌پذیر نیست: `@calidy/dayjs-calendarsystems 1.11.3` در مجوز خود استفاده غیرتجاری را از استفاده تجاری جدا کرده و برای مورد تجاری دریافت مجوز جداگانه می‌خواهد. مدرکی برای استفاده و توزیع چندسایتی آن در دسترس نبود؛ بنابراین C1 برای مهاجرت/توزیع تأیید نشد. [مجوز Calidy](https://github.com/calidy-com/dayjs-calendarsystems/blob/main/LICENSE.md)، [شرایط تجاری](https://github.com/calidy-com/dayjs-calendarsystems/blob/main/LICENSE_COMMERCIAL.md)

در C2 بسته **`king-cms/filament3-jalali-legacy 1.0.1`** از همان PHP و source UI نسخه فعلی 3.5.0 ساخته شد. ref رسمی `ab965d91f3f75d6786cac6c0d2a4e420b5cd2b3a` از lock اصلی استخراج و archive رسمی دریافت شد؛ هر پنج فایل PHP/JS source بررسی‌شده با نسخه نصب‌شده، با نرمال‌سازی newline، برابر بودند. SHA-256 archive در `upstream-source-verification.json` ثبت شده است. این یک patch رسمی Mokhosh نیست؛ نگهداری Laravel13 با King است.

namespace و شناسه asset/view قدیمی برای حفظ call siteها و URL عمومی نگه داشته شد. بسته رسمی Mokhosh هم‌زمان نصب نیست و هیچ replace/provide/alias اعلام نشده است. PHP افزونه تغییر عملکردی نکرد؛ نسخه و constraints در **هویت مستقل fork**، مسئولیت تست و پشتیبانی King را اعلام می‌کنند و پشتیبانی upstream را جعل نمی‌کنند.

**صرف نگه‌داشتن JS قدیمی نیز پذیرفته نشد:** Jalaliday 2.3.0، هم در build بازتولیدشده و هم در compiled اصلی کپی‌شده از پروژه، چهار golden مربوط به ۱۴۰۳/۱۲/۳۰، ۱۴۰۴/۰۱/۰۱، تعداد روزهای اسفند و حرکت مرز سال را رد کرد. این مشاهده مربوط به artifact محلی است و از آن درباره نسخه deployed سایت ادعایی نمی‌شود. به‌روزرسانی dependency رسمی به **Jalaliday 3.1.1** با Dayjs سازگار، بدون بازنویسی source UI، هر ۳۰ بررسی همان مرورگر را گذراند. دو لایه PHP و UI اکنون روی goldenهای مشخص شمسی/میلادی توافق دارند.

Jalaliday 3.1.1، Dayjs و کد پایه افزونه مجوز MIT دارند؛ فایل noticeهای ثالث نیز در fork نگه داشته شد. fork نهایی به Calidy وابسته نیست. [مخزن رسمی Jalaliday](https://github.com/farnabaz/jalaliday)، [metadata نسخه 3.1.1](https://registry.npmjs.org/jalaliday/3.1.1)

در زنجیره build اولیه، NPM Audit یک یافته moderate در esbuild <=0.24.2 گزارش کرد؛ سناریوی آن dev server است و exploit در سایت اثبات نشد. در fork آزمایشی، esbuild به 0.28.2 منتقل و به devDependency تبدیل شد، build واقعی موفق شد و NPM Audit نهایی صفر است. dependencyهای runtime JS در C2 فقط Dayjs و Jalaliday هستند. [Advisory رسمی esbuild](https://github.com/advisories/GHSA-67mh-4wv8-2f99)

PHP source افزونه در C2 با 3.5 یکسان است؛ تغییرات package شامل هویت و constraintهای Composer، NPM manifest/lock، rebuild فایل compiled و provenance/noticeهاست. دستکاری مستقیم vendor انجام نشد؛ Composer با path repository و `symlink:false` بسته مستقل را نصب کرد. `filament:assets` فایل public را از همان vendor sandbox منتشر کرد. fork برای انتشار چندسایتی به مخزن و release immutable نیاز دارد؛ path package آزمایش artifact قابل استقرار عمومی نیست.

Composer Audit نام fork جدید را به Advisoryهای Mokhosh وصل نمی‌کند؛ برای پوشاندن این نقطه کور، feed رسمی نام اصلی نیز جدا دریافت شد و در snapshot بررسی‌شده Advisory ثبت‌شده‌ای برای آن گزارش نشد. این کنترل باید در CI آینده حفظ شود. Audit صفر تضمین نبود آسیب‌پذیری ناشناخته یا مناسب‌بودن مجوز همه dependencyها نیست.

## ۵. نسخه‌ها، lock، Audit و Runtime

| جزء | نسخه حل‌شده C2 |
| --- | --- |
| `laravel/framework` | v13.46.0 |
| `filament/filament` | v3.3.62 |
| `filament/spatie-laravel-media-library-plugin` | v3.3.62 |
| `livewire/livewire` | v3.8.14 |
| `laravel/mcp` | v1.4.0 |
| `king-cms/filament3-jalali-legacy` | 1.0.1 |
| `morilog/jalali` | v3.5.0 |
| `spatie/laravel-medialibrary` | 11.23.17 |
| `spatie/laravel-pdf` | 2.13.1 |
| `chrome-php/chrome` | v1.17.1 |
| `phpoffice/phpspreadsheet` | 3.10.10 |
| `nesbot/carbon` | 3.15.2 |
| `guzzlehttp/guzzle` | 8.7.0 |
| `guzzlehttp/psr7` | 3.6.1 |
| `symfony/http-foundation` | v8.2.1 |
| `symfony/http-kernel` | v8.1.14 |
| `symfony/routing` | v8.1.14 |
| `phpunit/phpunit` | 11.5.58 |
| JS: `dayjs` | 1.11.23 |
| JS: `jalaliday` | 3.1.1 |
| JS: `esbuild` | 0.28.2 (build/dev) |

131 پکیج Production و 33 پکیج Development در lock منتخب آزمایشی انتخاب شدند.

PHP 8.4.28 از archive رسمی Windows دانلود شد و SHA-256 آن با metadata رسمی تطبیق داشت:

`c1f9280588b7b6ad7b518969022f0b0175f106fab9d0639ad0e4ce7cd47ac1ed`

از extensionهای همان archive و php.ini داخل sandbox استفاده شد؛ نسخه Local قبلی 8.4.23 و PHP سرور تغییر نکردند. `check-platform-reqs` موفق بود. حداقل lock را باید با خود lock سنجید؛ `php ^8.4` در manifest آزمایشی شرط امنیت patch را خودکار enforce نمی‌کند. [انتشار رسمی Windows PHP](https://windows.php.net/downloads/releases/releases.json)

Composer Solver و نصب واقعی C2، audit کامل prod+dev و audit جداگانه --no-dev همگی exit 0 داشتند؛ JSON هر دو audit دارای advisories خالی است. هیچ ignore، فیلتر شدت، alias یا platform bypass استفاده نشد. scripts/plugins در install اجرا نشدند.

[Composer lock آزمایشی C2](D:/khanelsf/king-option-c-20261212/legacy/composer.lock)

SHA-256: `731ba00aabdcf584fa82a53dcf16083b8609f8d883a797b44291043a713609a5`

شواهد در `evidence/legacy-final-solver.txt`، `legacy-final-install.txt`، `legacy-final-audit-all.txt`، `legacy-final-audit-prod.txt`، `legacy-final-platform.txt` و `legacy-current-npm-audit.txt` هستند. NPM Audit هم runtime و build dependencyها را بررسی کرد و صفر بود. [manifest fork](D:/khanelsf/king-option-c-20261212/legacy/packages/king-filament3-jalali-legacy/composer.json) و [NPM lock](D:/khanelsf/king-option-c-20261212/legacy/packages/king-filament3-jalali-legacy/package-lock.json) برای بازبینی مستقل باقی مانده‌اند.

Artisan about و route:list موفق بودند؛ `config:cache` و `route:cache` نیز واقعاً ساخته شدند و سپس پیش از تست‌ها پاک شدند. providerها و routeهای پنل زیر Laravel13 ثبت و اجرا شدند. تست HTTP با administrator مصنوعی، `/admin` و فرم ایجاد Page و Template را با پاسخ 200 و Livewire snapshot بارگذاری کرد. این مشاهده، browser E2E کامل پنل نیست.

یک تلاش نصب با optimized autoload بیش از زمان عادی در مرحله تولید autoload ماند و متوقف شد. نصب با autoloader استاندارد، بدون scripts/plugins، کامل شد و probe بعدی همه مسیرها را تأیید کرد. بنابراین optimized production artifact هنوز یک gate جداست؛ این وقفه به‌عنوان نصب موفق اولیه پنهان نشده است.

## ۶. قرارداد تقویم و آزمون‌های واقعی

C2: مجموعه مستقل تقویم و runtime، **۱۰ تست / ۸۹ assertion، همگی موفق**. شامل هفت تست تقویم و سه تست پنل/فیلتر/CSRF است. حذف سه assertion مخصوص payload نسخه 4.10، ناشی از حفظ قرارداد UI 3.5 است؛ goldenهای تبدیل، validation و ذخیره‌سازی حذف نشدند.

در Chrome headless محلی 132، timezone برابر Asia/Tehran و جهت RTL بود. **۳۰ بررسی موتور واقعی rebuilt موفق شد**؛ این harness متدهای واقعی component را اجرا می‌کند، اما $watch/$refs را کنترل می‌کند و E2E شبکه Livewire نیست. فایل‌های `legacy-calendar.xml`، `legacy-calendar.txt` و `legacy-calendar-browser.json` شواهد هستند. خروجی compiled اصلی پروژه نیز جدا کپی و با همان آزمون بررسی شد: ۲۶/۳۰ موفق و چهار شکست کبیسه/مرز سال داشت؛ `old-calendar-browser.json` این تفاوت را ثبت می‌کند. نسخه deployed Production در این مرحله خوانده نشد.

| قابلیت | شاهد عملی | محدودیت |
| --- | --- | --- |
| انتخاب شمسی و بازگشت Gregorian | موتور واقعی compiled در Chrome، انتخاب روز دوم ۱۴۰۳/۰۱ و state برابر 2024-03-21 | harness component مستقل؛ کلیک کامل فرم Livewire در مرورگر انجام نشد |
| نمایش فارسی | ماه/روز فارسی، TextColumn و TextEntry با قرارداد قبلی، PersianDate با ارقام فارسی | ستون‌های 3.5 ارقام لاتین قبلی را حفظ می‌کنند؛ تغییر پیش‌فرض 4.10 وارد C2 نشد |
| تبدیل و ذخیره/بازخوانی | goldenهای دوطرفه، fill/save/reload فرم و سطر SQLite | هیچ داده واقعی تبدیل نشد |
| تاریخ‌وساعت، null و timezone | UTC ↔ Asia/Tehran، ثانیه، تغییر روز، null/empty | timezone PHP و config در test هماهنگ شدند؛ پذیرش timezoneهای دیگر gate مستقل است |
| min/max و validation | رد ورودی Gregorian نامعتبر و خارج محدوده در سرور؛ رد انتخاب در موتور JS | UI شرط کافی برای validation سرور نیست |
| کبیسه و مرزها | ۱۳۹۹/۱۲/۳۰، ۱۴۰۳/۱۲/۳۰، ۱۴۰۴/۰۱/۰۱، شهریور/مهر | goldenهای مشخص؛ همه سال‌ها و تمام browserها پوشش داده نشدند |
| فیلتر تاریخ | فیلتر واقعی OrderResource و bindingهای Gregorian query | SQL SQLite؛ semantics و timezone MySQL باید روی staging آزموده شود |
| مالی و حسابداری | تست‌های موجود Month/Cycle/Invoice در مجموعه کامل | نتیجه هر کلاس در بخش رگرسیون؛ موفقیت blanket ادعا نمی‌شود |
| RTL / Livewire | HTML با کلیدهای پایدار، entangle، fill/getState، سمت RTL و مدل کامپوننت JS | harness مرورگر watcher/Livewire network را شبیه‌سازی می‌کند؛ full browser round-trip اجرا نشده |

در ساخت تست جدید، دو اشکال harness اصلاح شدند: تغییر config timezone بدون تغییر timezone پیش‌فرض PHP، و ساخت TextEntry بدون container واقعی Infolist. این‌ها به سورس محصول منتقل نشدند و به‌عنوان bug Laravel13 گزارش نمی‌شوند. نتیجه نهایی تست تقویم با fixture صحیح ملاک است.

## ۷. امنیت و قرارداد MCP

همان ۱۳ ابزار read/discovery حفظ شدند. سورس امنیتی MCP و migration افزایشی token تغییر نکرد. suite شامل Local و Remote، host/origin/forwarded/HTTPS، audience و installation، scope و tool allowlist، record restrictions، token lifecycle، rotation/revocation، emergency disable، audit و read-only است.

C2: **۳۲ تست / ۲۵۵ assertion، exit 0**، با PHPUnit 11.5.58 و PHP 8.4.28. آزمون مستقل HTTPS هم exit 0، TLS certificate verified و ۱۳ ابزار داشت؛ identity مطابق بود، snapshot قبل/بعد CMS ثابت ماند و credential در audit پیدا نشد. نتیجه `real_production_contacted:false` است. شواهد: `legacy-mcp.xml`، `legacy-mcp.txt` و `legacy-https.txt`.

کاتالوگ نهایی C2 نیز جدا در [legacy-block-catalog.json](D:/khanelsf/king-option-c-20261212/evidence/legacy-block-catalog.json) استخراج شد. داده context و Schemaها خروجی واقعی برنامه کپی‌شده‌اند، نه داده یا شناسه‌های Production.

اولین اجرای HTTPS با 503 در preflight fixture متوقف شد: PHP portable، sys_temp_dir اختصاصی داشت ولی tempfile پایتون مسیر دیگری انتخاب می‌کرد. بدون تغییر router یا policy، TMP/TEMP پایتون و PHP به همان مسیر مستقل هدایت و آزمون دوباره اجرا شد. توکن آزمون مصنوعی است و هیچ secret در شواهد خروجی گزارش نشده است.

کاتالوگ از query واقعی `PageBuilderDiscovery` در برنامه bootشده استخراج شد: ۵۰ entry در context page و ۵۰ entry در context template/service_archive، همراه با eligibility و محدودیت هر context. ۵۰ entry به معنی قابل استفاده بودن همه آن‌ها در هر context نیست. فایل `evidence/legacy-block-catalog.json` شامل Schema و templateهای Hero، Content Tabs، Pricing Cards، Feature Grid، FAQ و CTA است. `source_declarations` بودن schema و unresolved expressionها حفظ شده است؛ این snapshot سورس کپی‌شده است و ادعای کاتالوگ Production نیست.

## ۸. تست کامل ماژول‌ها و مقایسه ۵۵ issue قبلی

مجموعه Feature کامل، شامل Page/Template Builder، بلوک‌ها، media، service، form/calculator، shop/checkout/orders، auth، حسابداری، PDF و SEO اجرا شد. سه اجرای کامل در دیتابیس حافظه‌ای جدا انجام شدند. شش شکست قدیمی بلوک‌ها فقط زیرمجموعه‌ای از ۵۵ issue ممیزی قبلی‌اند؛ هیچ test حذف، skip تازه یا assertion ضعیف نشده است.

| اجرا | تست / assertion | pass | failure | error | skipped | exit |
| --- | --- | --- | --- | --- | --- | --- |
| ممیزی قبلی، PHP8.4.23 و جداسازی ناقص مسیر فایل | 1642 / 15878 | 1576 | 39 | 16 | 11 | 1 |
| baseline جدید، PHP8.4.28 و جداسازی کامل | 1642 / 15625 | 1573 | 41 | 16 | 12 | 2 |
| C1 مبتنی بر4.10، کنار گذاشته‌شده به علت مجوز JS | 1642 / 14836 | 1566 | 44 | 20 | 12 | 2 |
| **C2 منتخب فنی** | **1642 / 14858** | **1569** | **41** | **20** | **12** | **2** |

اختلاف assertion ناشی از توقف زودتر برخی تست‌ها در failure/error و تفاوت شرایط/نسخه‌هاست؛ assertionهای تست‌های اصلی دست‌کاری نشدند. هر ۵۵ issue قبلی در baseline جدید و C2 با همان نام و نوع failure/error حاضرند. این تأیید هم‌نامی/هم‌نوعی جای بررسی محتوای پیام را نمی‌گیرد؛ پیوست، پیام اصلی و اثر شرایط را جدا ثبت می‌کند.

دو failure اضافه baseline جدید، workerهای SQLite concurrency بودند که guard اولیه harness فقط memory را می‌پذیرفت. guard به نام/مسیر دقیق فایل مصنوعی داخل sandbox محدود و اصلاح شد؛ هر دو تست هم در baseline و هم C2 جدا عبور کردند و در اجرای کامل C2 نیز pass شدند. این‌ها به‌عنوان regression Laravel شمرده نشدند. C1 یک failure زمان‌مند Checkout نیز داشت: امضای URL با تفاوت یک ثانیه در expires عوض شده بود؛ اجرای مستقل و اجرای کامل C2 آن را گذراندند. این مشاهده اثبات duplicate order نیست؛ freeze time برای این assertion باید در برنامه نگهداری تست لحاظ شود.

۱۲ skipped: شش concurrency واقعی InnoDB، یک migration واقعی MySQL، یک ShopFilter MariaDB، سه Zarinpal Sandbox و یک workbook واقعی LSF که عمداً از storage عملیاتی کپی نشد. تست مصنوعی ۲۳۰ محصول اجرا شد؛ داده ساختگی جای آزمون workbook واقعی جا زده نشد. هیچ پرداخت، پیامک یا ایمیل واقعی ارسال نشد.

| گروه پوشش | تعداد case | pass | failure | error | skipped |
| --- | --- | --- | --- | --- | --- |
| Page/Template/Revision/Editor | 57 | 44 | 6 | 7 | 0 |
| بلوک‌های اخیر | 122 | 112 | 6 | 4 | 0 |
| Media | 50 | 50 | 0 | 0 | 0 |
| Service Archive/Hierarchy | 29 | 28 | 1 | 0 | 0 |
| Form/Calculator | 197 | 193 | 4 | 0 | 0 |
| Shop/Checkout/Orders/Payment | 440 | 425 | 2 | 1 | 12 |
| Authentication | 94 | 92 | 2 | 0 | 0 |
| تاریخ/حسابداری/پروژه | 86 | 85 | 0 | 1 | 0 |
| PDF | 1 | 1 | 0 | 0 | 0 |
| SEO | 29 | 29 | 0 | 0 | 0 |

گروه‌ها همپوشانی دارند و نباید جمع زده شوند. این جدول از JUnit کامل استخراج شد و ادعای موفقیت همه ماژول‌ها نمی‌کند. شواهد: `baseline-full.xml`، `modules-full.xml`، `legacy-full.xml` و `comparison-final.json` در evidence.

### شش issue اضافه در C2

| تست / اثر | علت بررسی‌شده | اقدام لازم |
| --- | --- | --- |
| `AuthValidationLocalizationTest`، data set ایمیل بلند | ورودی همچنان رد و پیام فارسی است، اما Laravel13 خطای email را قبل از max:255 برمی‌گرداند | تصمیم درباره حفظ precedence قبلی؛ `app/Http/Controllers/Client/RegisteredUserController.php:40` و تست localization بررسی شوند؛ این auth bypass نیست |
| `AuthenticatedCheckoutTest::test_modal_csrf_expiration_has_a_safe_json_contract_without_authenticating` | mock قدیمی `ValidateCsrfToken` دیگر middleware فعال web نیست؛ `PreventRequestForgery` در unit mode عبور می‌دهد | binding تست به middleware جدید منتقل شود؛ تست مستقل سخت‌گیر C2 با runningUnitTests=false پاسخ419، code=session_expired، guest و صفر user/order را تأیید کرد؛ نتیجه200 تست قدیمی به Production تعمیم داده نمی‌شود |
| `ServiceDeliveryMigrationCompatibilityTest::test_mysql_ddl_for_all_delivery_phases_has_no_identifiers_over_64_characters` | grammar جدید برای تشخیص نسخه/نوع MySQL به اطلاعات connection نیاز دارد؛ closure عمدی test با پیام «SQL compilation must not connect» متوقف می‌شود | fake connection نسخه سرور مشخص داشته باشد؛ اتصال واقعی مجاز/اجرا نشد و تست همچنان باید طول identifierها را بررسی کند |
| دو تست `test_retry_completes_missing_deliverable_foreign_keys_without_removing_rows` و `test_retry_restores_a_missing_plan_index_and_preserves_project_data` | **ناسازگاری واقعی source**: `Blueprint` در13، Connection را در آرگومان اول می‌خواهد؛ helper فعلی نام جدول می‌دهد | `database/migrations/2026_10_11_100000_create_service_offering_contract_foundation.php:96` و فراخوانی toSql در101 اصلاح/تست شوند؛ مسیر resume DDL بدون حذف داده gate قطعی استقرار است |
| `StandardProductTemplateBootstrapTest::test_empty_database_bootstrap_installs_once_and_never_recreates_a_deleted_template` | **ناسازگاری واقعی source**: `Schema::getTableListing()` در13 نام `main.migrations` می‌دهد، ولی seeder فقط `migrations` را رد می‌کند؛ intent نصب تازه ثبت نمی‌شود | `database/seeders/DatabaseSeeder.php:33` باید listing بدون schema qualifier یا normalization صحیح بگیرد. probe واقعی11/13 تفاوت را نشان داد و `schemaQualified:false` در13 نام قدیمی را برگرداند؛ bootstrap standalone نیز این failure را بازتولید کرد |

در این مرحله این شش مورد با تغییر سورس اصلی، ignore یا تغییر assertion اصلی پنهان نشدند. برای اصلاح محدود بعدی، دو فایل محصول، تست fake MySQL، binding CSRF و تصمیم قرارداد پیام validation محدوده مشخص دارند. تا رفع/تأیید آن‌ها ورود مستقیم به ارتقای اصلی تأیید نمی‌شود. فایل probe `schema-probe.php` هیچ اتصال MySQL نداشت؛ روی دو SQLite حافظه‌ای فقط تفاوت API را نشان داد.


پیوست، هر ۵۵ نام قبلی را با نتیجه و پیام/شرایط اجرای جدید جدا می‌کند. تغییر root و PHP patch، جلوگیری از outbound mockنشده، refresh assets و تفاوت نسخه Filament نیز در تفسیر لحاظ شده است. تفاوت پیام HTML یا UUID تصادفی به‌تنهایی bug تازه نیست؛ در مقابل، تغییر نوع خطا یا مسیر اجرای واقعی به‌عنوان «همان شکست قبلی» بدون توضیح پذیرفته نشده است.

## ۹. فایل‌های لازم در مهاجرت واقعی و هزینه نگهداری

| فایل/گروه | تغییر احتمالی یا gate |
| --- | --- |
| composer.json / lock | Laravel13، F3 patch، LW3 patch، MCP1.4، MediaLibrary و dependencies امن؛ اضافه‌کردن package مستقل fork و Morilog مستقیم، حذف requirement Mokhosh قدیمی |
| محل نگهداری fork مستقل | provenance، مجوز، انتشار immutable، lock build، CI سازگاری و اسکن نام upstream؛ path repository آزمایش برای چند سایت کافی نیست |
| override Blade تقویم | در C2 تنها readOnly trigger، با حفظ view/کلیدهای فعلی؛ payload جدید مخصوص آزمایش کنارگذاشته‌شده C1 بود |
| public assets | refresh واقعی `filament:assets`؛ صرف ارتقای Composer باعث جایگزینی فایل public قدیمی نمی‌شود |
| formatterهای تاریخ پنل | حفظ قالب‌های مورد نیاز با format صریح؛ بررسی calls احتمالی با پارامتر bool قدیمی در افزونه‌های سایت‌های دیگر |
| PHP/Deployment | آخرین security patch 8.4، CLI/FPM/extensions یکسان، clean no-dev و optimized artifact در CI |
| Checkout/HTTP/Cache | تغییرات Laravel13، Guzzle8 و PSR7 3 بدون ارتقای معماری پنل هم وجود دارند؛ regression و MySQL gate لازم‌اند |
| MCP | ۳۲/۲۵۵، HTTPS، site-bound token و fail-closed بعد از lock نهایی؛ هیچ قابلیت write اضافه نشود |
| شکست‌های جدید | فایل‌ها و علت‌های مشخص در نتیجه تست و پیوست؛ قبل از Production باید رفع و تکرار شوند |

این مسیر نیازمند تبدیل Form به Schema، navigation enum migration، Livewire4 یا Tailwind4 پنل نبود. هزینه نگهداری صفر نیست: King مالک سازگاری Laravel13 برای fork، asset build، بررسی تفاوت upstream و ماتریس browser/timezone خواهد شد. حداقل نقش مسئول، CI برای هر patch Laravel/Filament/Livewire/Morilog، اسکن Composer و upstream و NPM، و برنامه خروج از Filament3 لازم است. عدد نفرروز قطعی بدون scope اصلاح failureها قابل دفاع نیست؛ نسبت به B سطح بازنویسی پنل کمتر، ولی ریسک نگهداری تقویم بیشتر از استفاده رسمی است.

## ۱۰. مقایسه A، B و C و gate مهاجرت

| معیار | A | B | C |
| --- | --- | --- | --- |
| Laravel / پنل | 12 / Filament3 | 13 / Filament5 | 13 / Filament3 |
| Livewire | 3 | 4 | 3 |
| تقویم | Mokhosh رسمی 4.10 | Mokhosh رسمی 6 | fork مستقل از PHP/UI 3.5 + Jalaliday 3.1.1 |
| تغییر معماری پنل | محدود | گسترده، boot فعلی fatal بود | در نمونه عملی لازم نشد |
| امنیت Composer در snapshot آزمایش | صفر | صفر | نتیجه بخش ۵ |
| افق Laravel | 2027-02-24، ۷۴ روز | 2028-03-17، ۴۶۱ روز | همان Laravel13 |
| محدودیت مهم پشتیبانی | عمر کوتاه Laravel12 | مهاجرت پنل/Livewire | Filament3 تا 2028-01-01؛ حدود ۳۸۵ روز از امروز، کوتاه‌تر از Laravel13 |
| نگهداری افزونه | upstream رسمی | upstream رسمی | مسئولیت King و مراقبت از هویت جدید package |
| استقرار امروز | No-Go | No-Go | تصمیم مهاجرت در بخش ۱؛ Production همچنان No-Go |

[سیاست Laravel](https://laravel.com/docs/13.x/releases)، [سیاست Filament](https://filamentphp.com/docs/4.x/introduction/version-support-policy). C لزوم برنامه آینده برای خروج از Filament3 را حذف نمی‌کند؛ زمان آن را از مهاجرت فوری Framework جدا می‌کند.

یافته مجوز Calidy درباره A قبلی نیز مرتبط است، چون A همان Mokhosh 4.10 را پیشنهاد می‌کرد. در بسته B نسخه 6 نیز dependency به Calidy 2.1.1 با metadata «SEE LICENSE» وجود دارد؛ مجوز مناسب نسخه نهایی آن باید جدا احراز شود. بنابراین «افزونه رسمی» یا «Audit صفر» معادل تأیید تمام مجوزهای زنجیره نیست. گزارش قبلی تغییر داده نشد؛ این گزارش نتیجه تکمیلی و اصلاح این محدودیت توصیه قبلی است.

در مورد OTP: در `app/Services/ClientAuthenticator.php` credential فاز فعلی password است و OTP به‌عنوان قابلیت قابل افزودن آینده توضیح داده شده است. پیاده‌سازی/تست واقعی OTP یا پیامک در این بررسی پیدا نشد؛ تأیید OTP صادر نمی‌شود و هیچ سرویس پیامکی فراخوانی نشد.

پیش از Production: triage/رفع regressionها، تست MySQL واقعی و concurrency، browser E2E پنل/تقویم/Livewire، OTP/SMS fake و سپس سرویس تست مجاز، payment sandbox مجاز، PDF با Chromium پشتیبانی‌شده، clean no-dev، optimized autoload، asset build روی Node LTS، backup/restore و rollback لازم‌اند. FPM/DB/proxy واقعی سرور در این مرحله بررسی نشدند. هیچ دستور عملیاتی، مجوز انتشار یا فعال‌سازی Remote صادر نشده است.

## پیوست الف — کاربردهای مستقیم macro تقویم

| فایل | macroها و تعداد |
| --- | --- |
| `app/Filament/Actions/ActivityCreationWizardAction.php` | jalali: 1 |
| `app/Filament/Pages/Backups.php` | jalaliDateTime: 1 |
| `app/Filament/Resources/CategoryResource.php` | jalaliDateTime: 1 |
| `app/Filament/Resources/ClientProjectActivityResource.php` | jalali: 3, jalaliDate: 2 |
| `app/Filament/Resources/ClientProjectCycleResource.php` | jalaliDate: 4, jalaliDateTime: 1 |
| `app/Filament/Resources/ClientProjectResource.php` | jalali: 2, jalaliDate: 3, jalaliDateTime: 1 |
| `app/Filament/Resources/ClientProjectWorkItemResource.php` | jalali: 3, jalaliDateTime: 11, jalaliDate: 1 |
| `app/Filament/Resources/CustomerResource.php` | jalaliDateTime: 1 |
| `app/Filament/Resources/FormResource.php` | jalali: 2, jalaliDateTime: 1 |
| `app/Filament/Resources/FormSubmissionResource.php` | jalaliDateTime: 2 |
| `app/Filament/Resources/GalleryCategoryResource.php` | jalaliDateTime: 1 |
| `app/Filament/Resources/GalleryResource.php` | jalali: 1, jalaliDateTime: 1 |
| `app/Filament/Resources/InvoiceResource.php` | jalali: 1, jalaliDateTime: 2, jalaliDate: 2 |
| `app/Filament/Resources/LeadResource.php` | jalaliDateTime: 2 |
| `app/Filament/Resources/MediaResource.php` | jalaliDateTime: 1 |
| `app/Filament/Resources/MenuResource.php` | jalaliDateTime: 1 |
| `app/Filament/Resources/NetworkLocationResource.php` | jalaliDateTime: 1 |
| `app/Filament/Resources/OrderResource.php` | jalaliDateTime: 4, jalali: 2 |
| `app/Filament/Resources/PageResource.php` | jalali: 1, jalaliDateTime: 2 |
| `app/Filament/Resources/PostResource.php` | jalali: 1, jalaliDateTime: 2 |
| `app/Filament/Resources/ProductCategoryResource.php` | jalaliDateTime: 1 |
| `app/Filament/Resources/ProductResource.php` | jalali: 1, jalaliDateTime: 4 |
| `app/Filament/Resources/ProjectCategoryResource.php` | jalaliDateTime: 1 |
| `app/Filament/Resources/ProjectResource.php` | jalali: 4, jalaliDateTime: 2 |
| `app/Filament/Resources/RedirectResource.php` | jalaliDateTime: 2 |
| `app/Filament/Resources/ServiceOfferingVersionResource.php` | jalali: 2, jalaliDateTime: 1 |
| `app/Filament/Resources/ServiceResource.php` | jalali: 1, jalaliDateTime: 2 |
| `app/Filament/Resources/SettingResource.php` | jalaliDateTime: 1 |
| `app/Filament/Resources/SiteUserResource.php` | jalaliDateTime: 2 |
| `app/Filament/Resources/TemplateResource.php` | jalaliDateTime: 1 |
| `app/Filament/Resources/VideoResource.php` | jalali: 1, jalaliDateTime: 2 |
| `app/Filament/Resources/ClientProjectResource/ContractFields.php` | jalaliDate: 1 |
| `app/Filament/Resources/ServiceOfferingResource/RelationManagers/VersionsRelationManager.php` | jalaliDateTime: 1 |
| `app/Filament/Resources/ClientProjectResource/Pages/ViewClientProject.php` | jalali: 1 |
| `app/Filament/Resources/ClientProjectResource/RelationManagers/DeliveryCyclesRelationManager.php` | jalali: 1 |

## پیوست ب — نسخه‌های lock آزمایشی

| پکیج | نسخه | گروه | PHP requirement |
| --- | --- | --- | --- |
| `anourvalar/eloquent-serialize` | 1.3.13 | Production | ^8.0 |
| `barryvdh/laravel-dompdf` | v3.1.2 | Production | ^8.1 |
| `beberlei/assert` | v3.3.4 | Production | ^7.1 \|\| ^8.0 |
| `blade-ui-kit/blade-heroicons` | 2.7.0 | Production | ^8.0 |
| `blade-ui-kit/blade-icons` | 1.11.0 | Production | ^8.2 |
| `brick/math` | 1.0.0 | Production | ^8.2 |
| `carbonphp/carbon-doctrine-types` | 3.2.1 | Production | ^8.1 |
| `chrome-php/chrome` | v1.17.1 | Production | ^7.4.15 \|\| ^8.0.2 |
| `chrome-php/wrench` | v1.10.0 | Production | ^7.4.15 \|\| ^8.0.2 |
| `composer/pcre` | 3.4.0 | Production | ^7.4 \|\| ^8.0 |
| `composer/semver` | 3.6.0 | Production | ^5.3.2 \|\| ^7.0 \|\| ^8.0 |
| `danharrin/date-format-converter` | v0.3.1 | Production | ^7.2\|^8.0 |
| `danharrin/livewire-rate-limiting` | v2.3.0 | Production | ^8.0 |
| `dflydev/dot-access-data` | v3.0.3 | Production | ^7.1 \|\| ^8.0 |
| `doctrine/dbal` | 4.6.0 | Production | ^8.2 |
| `doctrine/deprecations` | 1.2.0 | Production | ^7.4 \|\| ^8.0 |
| `doctrine/inflector` | 2.1.1 | Production | ^7.2 \|\| ^8.0 |
| `doctrine/lexer` | 3.0.3 | Production | ^8.1 |
| `dompdf/dompdf` | v3.1.6 | Production | ^7.1 \|\| ^8.0 |
| `dompdf/php-font-lib` | 1.0.2 | Production | ^7.1 \|\| ^8.0 |
| `dompdf/php-svg-lib` | 1.0.2 | Production | ^7.1 \|\| ^8.0 |
| `dragonmantank/cron-expression` | v3.6.1 | Production | ^8.2\|^8.3\|^8.4\|^8.5 |
| `egulias/email-validator` | 4.0.5 | Production | >=8.1 |
| `evenement/evenement` | v3.0.2 | Production | >=7.0 |
| `filament/actions` | v3.3.62 | Production | ^8.1 |
| `filament/filament` | v3.3.62 | Production | ^8.1 |
| `filament/forms` | v3.3.62 | Production | ^8.1 |
| `filament/infolists` | v3.3.62 | Production | ^8.1 |
| `filament/notifications` | v3.3.62 | Production | ^8.1 |
| `filament/spatie-laravel-media-library-plugin` | v3.3.62 | Production | ^8.1 |
| `filament/support` | v3.3.62 | Production | ^8.1 |
| `filament/tables` | v3.3.62 | Production | ^8.1 |
| `filament/widgets` | v3.3.62 | Production | ^8.1 |
| `fruitcake/php-cors` | v1.4.0 | Production | ^8.1 |
| `graham-campbell/result-type` | v1.2.0 | Production | ^7.2.5 \|\| ^8.0 |
| `guzzlehttp/guzzle` | 8.7.0 | Production | ^7.4 \|\| ^8.0 |
| `guzzlehttp/promises` | 3.2.0 | Production | ^7.4 \|\| ^8.0 |
| `guzzlehttp/psr7` | 3.6.1 | Production | ^7.4 \|\| ^8.0 |
| `guzzlehttp/uri-template` | v2.0.1 | Production | ^7.4 \|\| ^8.0 |
| `khaled.alshamaa/ar-php` | v7.0.0 | Production | >=5.6.0 |
| `king-cms/filament3-jalali-legacy` | 1.0.1 | Production | ^8.4 |
| `kirschbaum-development/eloquent-power-joins` | 4.3.6 | Production | ^8.2 |
| `laravel/framework` | v13.46.0 | Production | ^8.3 |
| `laravel/mcp` | v1.4.0 | Production | ^8.2 |
| `laravel/prompts` | v0.3.29 | Production | ^8.1 |
| `laravel/serializable-closure` | v2.2.0 | Production | ^8.1 |
| `laravel/tinker` | v3.2.0 | Production | ^8.2 |
| `league/commonmark` | 2.10.12 | Production | ^7.4 \|\| ^8.0 |
| `league/config` | v1.2.0 | Production | ^7.4 \|\| ^8.0 |
| `league/csv` | 9.31.1 | Production | ^8.3.0 |
| `league/flysystem` | 3.36.0 | Production | ^8.0.2 |
| `league/flysystem-local` | 3.35.3 | Production | ^8.0.2 |
| `league/mime-type-detection` | 1.17.0 | Production | ^7.4 \|\| ^8.0 |
| `league/uri` | 7.10.1 | Production | ^8.1 |
| `league/uri-interfaces` | 7.10.1 | Production | ^8.1 |
| `livewire/livewire` | v3.8.14 | Production | ^8.1 |
| `maennchen/zipstream-php` | 3.2.2 | Production | — |
| `markbaker/complex` | 3.0.2 | Production | ^7.2 \|\| ^8.0 |
| `markbaker/matrix` | 3.0.1 | Production | ^7.1 \|\| ^8.0 |
| `masterminds/html5` | 2.13.0 | Production | >=7.4 |
| `monolog/monolog` | 3.13.0 | Production | >=8.1 |
| `morilog/jalali` | v3.5.0 | Production | ^7.1 \| ^8.0 |
| `nesbot/carbon` | 3.15.2 | Production | ^8.1 |
| `nette/schema` | v1.4.0 | Production | 8.1 - 8.6 |
| `nette/utils` | v4.1.6 | Production | 8.2 - 8.6 |
| `nikic/php-parser` | v5.8.0 | Production | >=7.4 |
| `nunomaduro/termwind` | v2.4.1 | Production | ^8.2 |
| `openspout/openspout` | v4.33.0 | Production | ~8.3.0 \|\| ~8.4.0 \|\| ~8.5.0 \|\| ~8.6.0 |
| `phpoffice/phpspreadsheet` | 3.10.10 | Production | ^8.1 |
| `phpoption/phpoption` | 1.10.0 | Production | ^7.2.5 \|\| ^8.0 |
| `psr/cache` | 3.0.0 | Production | >=8.0.0 |
| `psr/clock` | 1.0.0 | Production | ^7.0 \|\| ^8.0 |
| `psr/container` | 2.0.2 | Production | >=7.4.0 |
| `psr/event-dispatcher` | 1.0.0 | Production | >=7.2.0 |
| `psr/http-client` | 1.0.3 | Production | ^7.0 \|\| ^8.0 |
| `psr/http-factory` | 1.1.0 | Production | >=7.1 |
| `psr/http-message` | 2.0 | Production | ^7.2 \|\| ^8.0 |
| `psr/log` | 3.0.2 | Production | >=8.0.0 |
| `psr/simple-cache` | 3.0.0 | Production | >=8.0.0 |
| `psy/psysh` | v0.12.24 | Production | ^8.0 \|\| ^7.4 |
| `ramsey/collection` | 2.1.1 | Production | ^8.1 |
| `ramsey/uuid` | 4.10.0 | Production | ^8.0 |
| `ryangjchandler/blade-capture-directive` | v1.1.1 | Production | ^8.1 |
| `sabberworm/php-css-parser` | v9.5.0 | Production | ^7.2.0 \|\| ~8.0.0 \|\| ~8.1.0 \|\| ~8.2.0 \|\| ~8.3.0 \|\| ~8.4.0 \|\| ~8.5.0 \|\| ~8.6.0 |
| `spatie/color` | 1.8.0 | Production | ^7.3\|^8.0 |
| `spatie/image` | 3.9.10 | Production | ^8.4 |
| `spatie/image-optimizer` | 1.10.1 | Production | ^7.4\|^8.0 |
| `spatie/invade` | 2.2.0 | Production | ^8.2 |
| `spatie/laravel-medialibrary` | 11.23.17 | Production | ^8.2 |
| `spatie/laravel-package-tools` | 1.93.3 | Production | ^8.1 |
| `spatie/laravel-pdf` | 2.13.1 | Production | ^8.2 |
| `spatie/temporary-directory` | 2.4.0 | Production | ^8.0 |
| `symfony/clock` | v8.2.0 | Production | >=8.4.1 |
| `symfony/console` | v7.4.26 | Production | >=8.2 |
| `symfony/css-selector` | v8.2.1 | Production | >=8.4.1 |
| `symfony/deprecation-contracts` | v3.8.1 | Production | >=8.1 |
| `symfony/error-handler` | v8.2.1 | Production | >=8.4.1 |
| `symfony/event-dispatcher` | v8.2.1 | Production | >=8.4.1 |
| `symfony/event-dispatcher-contracts` | v3.8.1 | Production | >=8.1 |
| `symfony/filesystem` | v8.2.1 | Production | >=8.4.1 |
| `symfony/finder` | v8.2.1 | Production | >=8.4.1 |
| `symfony/html-sanitizer` | v7.4.26 | Production | >=8.2 |
| `symfony/http-foundation` | v8.2.1 | Production | >=8.4.1 |
| `symfony/http-kernel` | v8.1.14 | Production | >=8.4.1 |
| `symfony/mailer` | v8.1.14 | Production | >=8.4.1 |
| `symfony/mime` | v8.2.1 | Production | >=8.4.1 |
| `symfony/polyfill-ctype` | v1.37.0 | Production | >=7.2 |
| `symfony/polyfill-deepclone` | v1.44.1 | Production | >=8.1 |
| `symfony/polyfill-intl-grapheme` | v1.44.1 | Production | >=7.2 |
| `symfony/polyfill-intl-idn` | v1.43.0 | Production | >=7.2 |
| `symfony/polyfill-intl-normalizer` | v1.43.0 | Production | >=7.2 |
| `symfony/polyfill-mbstring` | v1.44.1 | Production | >=7.2 |
| `symfony/polyfill-php80` | v1.43.0 | Production | >=7.2 |
| `symfony/polyfill-php82` | v1.43.0 | Production | >=7.2 |
| `symfony/polyfill-php84` | v1.43.0 | Production | >=7.2 |
| `symfony/polyfill-php85` | v1.44.0 | Production | >=7.2 |
| `symfony/polyfill-php86` | v1.44.1 | Production | >=7.2 |
| `symfony/polyfill-time` | v1.42.0 | Production | >=8.1 |
| `symfony/polyfill-uuid` | v1.43.0 | Production | >=7.2 |
| `symfony/process` | v8.2.1 | Production | >=8.4.1 |
| `symfony/routing` | v8.1.14 | Production | >=8.4.1 |
| `symfony/service-contracts` | v3.8.1 | Production | >=8.1 |
| `symfony/string` | v8.2.1 | Production | >=8.4.1 |
| `symfony/translation` | v8.1.14 | Production | >=8.4.1 |
| `symfony/translation-contracts` | v3.8.1 | Production | >=8.1 |
| `symfony/uid` | v8.1.14 | Production | >=8.4.1 |
| `symfony/var-dumper` | v8.1.14 | Production | >=8.4.1 |
| `symfony/yaml` | v8.1.14 | Production | >=8.4.1 |
| `tijsverkoyen/css-to-inline-styles` | v2.4.0 | Production | ^7.4 \|\| ^8.0 |
| `vlucas/phpdotenv` | v5.8.1 | Production | ^7.2.5 \|\| ^8.0 |
| `voku/portable-ascii` | 2.1.1 | Production | >=7.1.0 |
| `fakerphp/faker` | v1.24.1 | Development | ^7.4 \|\| ^8.0 |
| `filp/whoops` | 2.19.4 | Development | ^7.1 \|\| ^8.0 |
| `hamcrest/hamcrest-php` | v3.0.0 | Development | ^7.4\|^8.0 |
| `laravel/pint` | v1.32.3 | Development | ^8.3.0 |
| `laravel/sail` | v1.72.0 | Development | ^8.2 |
| `mockery/mockery` | 1.6.15 | Development | >=7.3 |
| `myclabs/deep-copy` | 1.14.0 | Development | ^8.0 |
| `nunomaduro/collision` | v8.9.6 | Development | ^8.2.0 |
| `phar-io/manifest` | 2.0.4 | Development | ^7.2 \|\| ^8.0 |
| `phar-io/version` | 3.2.1 | Development | ^7.2 \|\| ^8.0 |
| `phpunit/php-code-coverage` | 11.0.12 | Development | >=8.2 |
| `phpunit/php-file-iterator` | 5.1.1 | Development | >=8.2 |
| `phpunit/php-invoker` | 5.0.1 | Development | >=8.2 |
| `phpunit/php-text-template` | 4.0.1 | Development | >=8.2 |
| `phpunit/php-timer` | 7.0.1 | Development | >=8.2 |
| `phpunit/phpunit` | 11.5.58 | Development | >=8.2 |
| `sebastian/cli-parser` | 3.0.2 | Development | >=8.2 |
| `sebastian/code-unit` | 3.0.3 | Development | >=8.2 |
| `sebastian/code-unit-reverse-lookup` | 4.0.1 | Development | >=8.2 |
| `sebastian/comparator` | 6.3.3 | Development | >=8.2 |
| `sebastian/complexity` | 4.0.1 | Development | >=8.2 |
| `sebastian/diff` | 6.0.2 | Development | >=8.2 |
| `sebastian/environment` | 7.2.1 | Development | >=8.2 |
| `sebastian/exporter` | 6.3.2 | Development | >=8.2 |
| `sebastian/global-state` | 7.0.2 | Development | >=8.2 |
| `sebastian/lines-of-code` | 3.0.1 | Development | >=8.2 |
| `sebastian/object-enumerator` | 6.0.1 | Development | >=8.2 |
| `sebastian/object-reflector` | 4.0.1 | Development | >=8.2 |
| `sebastian/recursion-context` | 6.0.3 | Development | >=8.2 |
| `sebastian/type` | 5.1.3 | Development | >=8.2 |
| `sebastian/version` | 5.0.2 | Development | >=8.2 |
| `staabm/side-effects-detector` | 1.0.5 | Development | ^7.4 \|\| ^8.0 |
| `theseer/tokenizer` | 1.3.1 | Development | ^7.2 \|\| ^8.0 |

## پیوست ج — تفکیک ۵۵ issue ممیزی پیشین

| نام تست | قبلی → baseline جدید → C2 | پیام اصلی قبلی → C2 |
| --- | --- | --- |
| `AdminSalesNavigationTest::test_sales_navigation_has_the_five_entries_in_order_without_a_separate_shop_group` | failure → failure → failure | عدم تطابق آرایه |
| `AdminSalesNavigationTest::test_denied_order_permission_hides_orders_and_keeps_the_other_sales_entries` | failure → failure → failure | عدم تطابق آرایه |
| `BackupFoundationTest::test_pending_backup_is_polled_and_has_no_download_action` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `BackupFoundationTest::test_completed_transition_changes_status_and_enables_download` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `BlockBuilderEditorTest::test_registered_static_and_dynamic_blocks_render_as_canvas_cards_with_inspectors` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `BlockFoundationTest::test_registry_resolves_the_explicit_hero_definition_and_metadata` | failure → failure → failure | عدم تطابق آرایه |
| `BlockFoundationTest::test_page_builder_keeps_the_current_hero_block_schema_and_data_shape` | failure → failure → failure | Hero field [title] is missing. |
| `BlockFoundationTest::test_template_builder_keeps_the_current_hero_block_schema` | failure → failure → failure | Hero field [title] is missing. |
| `BlogCollectionFoundationTest::test_adapter_maps_real_post_fields_without_queries_or_blog_specific_dto` | failure → failure → failure | عدم تطابق آرایه |
| `BlogCollectionFoundationTest::test_category_archive_eager_loads_media_once_for_multiple_posts` | failure → failure → failure | Failed asserting that actual size 6 matches expected size 1. |
| `BlogCollectionFoundationTest::test_search_eager_loads_media_once_for_multiple_results` | failure → failure → failure | Failed asserting that actual size 6 matches expected size 1. |
| `CTAV2Test::test_image_cta_uses_a_viewport_surface_with_a_bounded_inner_container` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `CTAV2Test::test_modal_form_action_is_lazy_and_fragment_contains_cta_attribution` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `CalculatorWeightedConfigurationTest::test_editor_preserves_weighted_metadata_and_submission_uses_the_weighted_engine` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `ClientProjectTaskDeliveryTest::test_generation_and_reconciliation_are_idempotent_and_cancelled_work_is_retained` | error → error → error | Illuminate\Validation\ValidationException: برای این مقدار فقط عدد صحیح مجاز است؛ بخش اعشاری را حذف کنید. |
| `ConstructionCalculatorTest::test_calculator_form_renders_definition_questions_and_contact_fields` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `ConstructionCalculatorTest::test_page_markers_render_as_real_initially_hidden_steps` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `ConstructionCalculatorTest::test_calculator_submission_stores_result_and_creates_attributed_lead` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `GalleryModuleTest::test_galleries_index_loads_and_published_gallery_loads` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `GalleryModuleTest::test_disabled_galleries_return_404_hide_menu_links_and_admin_navigation` | failure → failure → failure | Expected response status code [404] but received 200. |
| `GalleryModuleTest::test_disabled_and_noindex_galleries_are_excluded_from_sitemap` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `GalleryModuleTest::test_video_gallery_renders_safe_embed_or_external_link` | failure → failure → failure | Expected response status code [200] but received 404. |
| `HeroNormalizedRenderingTest::test_hero_three_legacy_and_v2_render_with_stats_icon_and_media_parity` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `HeroV2AuditCommandTest::test_json_audit_detects_versions_media_identity_and_templates_without_writes` | error → error → error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `HeroV2EditorTest::test_hero_one_appearance_transitions_show_only_the_active_mode_and_preserve_effect_state` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `HeroV2EditorTest::test_hero_two_hides_independent_primary_destination_in_page_and_template_editors` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `HeroViewLoadingTest::test_theme_sections_follow_the_same_builder_item_without_a_full_render` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `HeroViewLoadingTest::test_dotted_theme_settings_persist_reload_and_render_on_frontend` | error → error → error | ErrorException: Undefined array key "hero_1_theme" |
| `HeroViewLoadingTest::test_paths_theme_settings_persist_reload_and_render_on_frontend` | error → error → error | ErrorException: Undefined array key "hero_1_theme" |
| `HeroViewLoadingTest::test_rapid_theme_changes_persist_only_the_last_livewire_state` | error → error → error | ErrorException: Undefined array key "hero_1_theme" |
| `LeadGenerationFoundationTest::test_crm_placeholders_are_replaced_by_real_resources` | failure → failure → failure | عدم تطابق رشته |
| `MenuManagementUxTest::test_menu_renderer_excludes_inactive_and_disabled_source_items` | failure → failure → failure | عدم تطابق آرایه |
| `PageRevisionHistoryTest::test_first_changed_save_creates_baseline_and_new_revision_while_no_op_save_does_not_duplicate` | error → error → error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `PageRevisionHistoryTest::test_edit_page_exposes_the_rtl_history_slide_over_with_separate_tabs` | error → error → error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `PageRevisionHistoryTest::test_revision_restore_updates_editor_only_then_appends_immutable_restore_revision` | error → error → error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `PageRevisionHistoryTest::test_revision_queries_are_isolated_to_the_page_being_edited` | error → error → error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `PageRevisionHistoryTest::test_revision_list_query_omits_snapshot_and_is_bounded` | error → error → error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `PageRevisionHistoryTest::test_session_operations_undo_redo_and_branching_preserve_block_identity` | error → error → error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `PageRevisionHistoryTest::test_structural_builder_actions_create_checkpoints_and_field_typing_is_coalesced` | error → error → error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `ProductFilamentFoundationTest::test_admin_can_save_a_product_specification_from_filament` | failure → failure → failure | عدم تطابق رکورد جدول با assertion |
| `ProjectCollectionFoundationTest::test_adapter_maps_real_project_fields_without_queries_or_project_specific_dto` | failure → failure → failure | عدم تطابق آرایه |
| `PublicRoutesTest::test_frontend_layout_includes_the_canonical_custom_font_styles` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `PublicRoutesTest::test_hero_three_split_stats_template_renders` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `ServiceBlocksTemplateRuntimeTest::test_visual_project_cards_keep_one_two_three_and_five_items_in_the_same_grid` | failure → failure → failure | عدم تطابق آرایه |
| `ServiceCollectionFoundationTest::test_adapter_maps_service_to_model_free_nullable_item_without_queries` | failure → failure → failure | عدم تطابق آرایه |
| `ServiceOfferingFeaturesTest::test_contract_overrides_and_future_cycles_preserve_feature_and_work_history` | failure → failure → failure | عدم تطابق آرایه |
| `ServiceRecipePreviewIntegrationTest::test_admin_can_preview_all_service_lifecycle_states_through_the_same_runtime` | failure → failure → failure | عدم تطابق رشته |
| `SettingsServiceTest::test_font_css_cannot_be_injected_through_name_or_file_value` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |
| `SiteFooterSchemaCompatibilityTest::test_v1_and_normalized_data_keep_the_same_runtime_and_html_without_writing_the_template` | error → error → error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `SiteFooterSchemaCompatibilityTest::test_composition_controls_preserve_identity_order_settings_and_out_of_scope_data_after_save_reload` | error → error → error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `SiteFooterSchemaCompatibilityTest::test_unknown_version_and_element_fail_save_without_changing_the_stored_document` | error → error → error | Illuminate\Validation\ValidationException: رسانه انتخاب‌شده دیگر موجود نیست؛ کتابخانه را تازه‌سازی کنید. |
| `SiteFooterTemplateTest::test_draft_preview_seed_and_scoped_responsive_contract_are_available` | error → error → error | Illuminate\Database\Eloquent\ModelNotFoundException: No query results for model [App\Models\Template]. |
| `TemplateBuilderTest::test_gallery_single_template_fully_replaces_default_gallery_layout` | failure → failure → failure | Expected response status code [200] but received 404. |
| `TemplateBuilderTest::test_gallery_category_template_applies_to_galleries_in_that_category` | failure → failure → failure | Expected response status code [200] but received 404. |
| `TestimonialsSliderTest::test_multiple_items_render_first_active_navigation_indicators_and_accessibility_contract` | failure → failure → failure | assertion خروجی HTML/asset/مقدار |

در ردیف‌های HTML، متن بلند و nonce/UUID به گزارش منتقل نشده است؛ پیام کامل هر اجرا در XML و `comparison-final.json` قابل بازیابی است. یکسانی شرح کوتاه، ادعای یکسانی byte-for-byte پیام HTML نیست. محیط قبلی از source اصلی استفاده می‌کرد؛ baseline جدید و C2 source/vendor/storage مستقل، PHP8.4.28، guard شبکه یکسان و داده مصنوعی داشتند. ۱۲مین skip ناشی از در دسترس نبودن workbook واقعی در محیط مستقل است، نه skip کردن regression.
