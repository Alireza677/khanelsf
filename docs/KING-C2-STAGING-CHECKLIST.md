# King C2 — Staging acceptance and rollback

این سند برنامه اجرای آینده است؛ هیچ اتصال یا تغییری روی سرور در مرحله Integration انجام نشده است. نصب باید ابتدا روی Staging مستقل با داده ناشناس‌سازی‌شده و مقصدهای ارتباطی کنترل‌شده پذیرفته شود. Remote MCP به‌صورت پیش‌فرض غیرفعال بماند.

## پیش‌شرط‌های محیط

- PHP CLI و PHP-FPM هر دو از شاخه 8.4 باشند؛ نسخه آزموده‌شده 8.4.28 است. مسیر binary، php.ini و extensionهای CLI/FPM جداگانه ثبت شوند. `composer check-platform-reqs --no-dev` باید روی runtime واقعی موفق باشد.
- extensionهای موردنیاز Lock و محصول بررسی شوند: PDO و driver دیتابیس، mbstring، intl، DOM/XML/SimpleXML/XMLReader/XMLWriter، ctype، fileinfo، tokenizer، filter، iconv، session، OpenSSL، curl، GD، ZIP و امکانات لازم برای اجرای subprocessهای Backup/PDF. فهرست واقعی Platform Requirements مرجع پذیرش است؛ وجود extension در CLI جای FPM را نمی‌گیرد.
- Composer 2.11.4 و Node 24.24.0/npm 11.21.3 ابزارهای آزموده‌شده Build هستند. نصب از Lock انجام شود؛ `composer update` یا `npm update` بخشی از استقرار نیست. در صورت تحویل artifact دارای assets، Node فقط در Build runner لازم است.
- Laravel 13.46.0، Filament 3.3.62، Livewire 3.8.14، MCP 1.4.0 و پکیج نسبی `packages/king-filament3-jalali-legacy` نسخه 1.0.1 حفظ شوند. پوشه پکیج، Source/Compiled، LICENSE/NOTICE، provenance و Lockهای آن در release بمانند؛ symlink=false برقرار باشد.
- نسخه و تنظیمات دیتابیس سرور ابتدا با دسترسی مجاز استخراج شوند. آزمون Integration روی MariaDB 11.4.14 و InnoDB انجام می‌شود؛ این عدد ادعای نسخه Production نیست. engine، sql_mode، charset/collation، timezone، lower_case_table_names و رفتار TIMESTAMP با محیط هدف مقایسه شوند.

## جداسازی و اسرار

- Staging دیتابیس، storage، hostname، queue و حساب‌های مستقل داشته باشد. اتصال به DB، email، SMS، درگاه پرداخت و storage عملیاتی Production ممنوع باشد؛ گیرنده‌ها و gatewayها از نوع آزمایشی کنترل‌شده باشند.
- هیچ `.env`، credential، token، dump یا cache محیط آزمایش از artifact دریافت نشود. APP_KEY نصب موجود حفظ شود؛ کلید مصنوعی آزمون جایگزین آن نشود. اسرار خارج از Git و artifact از روش مصوب سرور تأمین شوند.
- `KING_MCP_REMOTE_ENABLED=false` و Remote MCP غیرفعال باشد. فعال‌سازی آینده نیازمند پذیرش مستقل HTTPS، هویت installation، allowlist proxy/origin، token محدود read-only و ممیزی دسترسی است.
- checksum artifact و manifest فایل‌ها پیش از استخراج بررسی و source commit دقیق ثبت شود.

## فایل‌ها، وب‌سرور و پردازش‌ها

- Nginx document root فقط `public/` باشد؛ دسترسی HTTP به `.env`، `.git`، config، database، storage خصوصی، backup و vendor مسدود باشد. مسیر upload/private و URL عمومی media تفکیک شوند.
- HTTPS معتبر، redirect، Host مورد انتظار، proxyهای مورد اعتماد صریح، cookieهای امن و محدودیت اندازه درخواست/آپلود بررسی شوند. از wildcard trust برای proxy استفاده نشود.
- حساب PHP-FPM فقط مجوزهای لازم برای `storage` و `bootstrap/cache` داشته باشد؛ مجوز عمومی 777 استفاده نشود. `public/storage` فقط به disk عمومی همان نصب اشاره کند. دسترسی فایل‌های خصوصی و backup مستقل آزموده شود.
- پس از تنظیم env واقعی Staging، install بدون dev، platform check، package discovery، Filament Assets، Frontend assets و سپس config/route cache اجرا شوند. cache هیچ محیط دیگری کپی نشود؛ OPcache/FPM مطابق روش سرور reload شود.
- queue workerهای Staging با تنظیمات همان release اجرا شوند؛ queue عملیاتی Production مصرف نشود. timeout/retry و jobهای Backup/Restore بررسی شوند. restart worker پس از تعویض release انجام شود.
- Scheduler فقط پس از بازبینی taskهای برنامه و مقصدهای ارتباطی روی Staging فعال شود؛ اجرای `schedule:run` و jobهای زمان‌دار با لاگ مستقل تأیید شود. این سند Scheduler جدیدی ایجاد نمی‌کند.

## Backup، schema و Migration Ledger

1. پیش از هر migration، checkpoint کد/Lock/assets، backup سازگار DB و storage و یک restore drill موفق روی DB مجزای Staging تهیه شود. binaryهای dump/import و مجوزها روی همان سرور بررسی شوند.
2. شمارش و نام migrationهای ledger، FKها، Indexها، nullable/default، precision/scale ستون‌های مالی و نمونه‌های ناشناس‌سازی‌شده ثبت شوند. schema قبل از upgrade با انتظار کد مقایسه شود.
3. اجرای migration روی clone دارای داده و نصب تازه جداگانه آزموده شود. نصب نیمه‌تمام، FK/Index مفقود و retry بدون حذف داده بررسی شود. migration ثبت‌شده در ledger با schema ناقص خودکار retry نمی‌شود؛ repair نیازمند طرح بررسی‌شده است.
4. هنگام migration، workerها و نویسندگان هم‌زمان مطابق طرح maintenance کنترل شوند. برنامه rollback و معیار توقف پیش از شروع روشن باشد.
5. پس از migration، ledger/schema قبل و بعد، تعداد رکوردهای کلیدی، Media/Action Reference، snapshot قرارداد، Revision و مقادیر مالی دقیق مقایسه شوند. query و error log بررسی شوند.
6. restore عملیاتی شامل database و storage هم‌زمان و حفاظت داده runtime مانند jobs/backup state طبق قرارداد Backup باشد. موفقیت fixture SQL به‌تنهایی پذیرش restore واقعی سرور نیست.

## Smoke و پذیرش

- Login مدیر، Dashboard، Page Builder و Template Editor با شبکه و assets واقعی Staging باز شوند.
- صفحه آزمایشی ساخته شود؛ ترتیب بلوک، media picker، Action، Save/Reload، baseline/no-op/revision/restore و تاریخ جلالی بررسی شوند. پس از آزمون، پاک‌سازی داده آزمایشی مطابق مجوز همان Staging انجام شود.
- Preview و خروجی عمومی Content Tabs Default/Steps، Pricing Models، Horizontal Cards، Bento Grid، Split FAQ و CTA Blueprint روشن/تیره بررسی شوند؛ draft/disabled و لینک نامعتبر عمومی نشوند.
- فرم، Calculator/Stepper، Submission/Lead/Attribution، media خصوصی، دانلود Backup، auth/CSRF و Checkout idempotence/locking در شرایط کنترل‌شده آزموده شوند؛ تراکنش بانکی واقعی ایجاد نشود.
- مجموعه اصلی 1642 تست با Baseline ثبت‌شده تطبیق داده شود؛ فهرست 27 مشکل تاریخی نگهداری شود. در Integration فعلی 26 مورد با همان علت شکست دارند و مورد Testimonials به تفاوت CRLF/LF حساس است؛ موفقیت آن به معنای توسعه رفع بدهی نیست. هیچ fail تازه یا تبدیل pass به skip پذیرفته نیست. ده تست دائمی Upgrade جداگانه نیز باید موفق باشند.
- 32 تست MCP با حداقل 255 assertion، HTTPS مستقل، تقویم، Auditهای Composer/NPM و Build باید موفق باشند. در Integration فعلی Workbook موجود در Git روی دیتابیس ایزوله آزموده و موفق شد؛ سه skip درگاه Zarinpal Sandbox باقی است و بدون اجرای مجاز، موفق اعلام نشود.
- آزمون تعاملی محلی پنل به علت خرابی ابزار دسترسی مرورگر کامل نشده است. پیش از Staging Go، Save/Reload ترتیب بلوک و Media/Action، Revision Restore، Template Editor و مشاهده و تعامل با Preview تمام قالب‌های جدید باید در مرورگر واقعی تکمیل و ثبت شوند. موفقیت PHPUnit و Chrome headless جای این پذیرش تعاملی را نمی‌گیرد.

## Rollback و معیار تصمیم

- Branch ادغام و Remote Push خودکار انجام نشود؛ artifact آزمایش‌شده با checksum ثابت مبنای پذیرش باشد.
- در شکست boot/auth، داده/precision/reference، migration یا regression امنیتی، استقرار متوقف شود. log و snapshot حفظ و retry کور انجام نشود.
- rollback به release قبلی باید کد، vendor از Lock همان نسخه، assets و config متناسب را با checkpoint داده هماهنگ کند. صرف downgrade Composer یا اجرای کور `migrate:rollback` تضمین سازگاری داده نیست.
- در صورت تغییر ناسازگار schema، DB و storage از checkpoint سازگار و آزموده‌شده بازیابی شوند. بازگشت cache، worker، FPM و health check نیز بخشی از rollback است.
- Staging Go فقط مجوز ورود این candidate به پذیرش Staging است. Production Go تصمیمی جدا پس از شواهد محیط واقعی، restore drill و برنامه اجرا/بازگشت تأییدشده است.
