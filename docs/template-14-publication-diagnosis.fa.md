# عیب‌یابی انتشار قالب آرشیو خدمات ۱۴

## نتیجه و حد قطعیت

**مشکل Atomicity در مسیر ذخیره فعلی پیدا نشد.** سناریوی خطای گزارش‌شده در محیط HTTP محلی، با محدودیت حافظه **۱۲۸MiB** و همان سند ۱۱‌بلوکی پشتیبان قالب ۱۴ بازتولید شد: پاسخ **500 با بدنه خالی**، مودال بزرگ خالی Livewire و نبود خطای متناظر در Laravel Log. خطای اصلی و سپس خطای خودِ Exception Handler، هر دو Memory Exhaustion بودند.

با **۲۵۶MiB** همان ذخیره موفق شد. این شاهد، کمبود حافظه PHP را به توضیح اصلی قابل‌بازتولید تبدیل می‌کند؛ اما **مقدار واقعی PHP-FPM و پاسخ خطادار Production هنوز خوانده نشده‌اند**. تشخیص نهایی Production نیاز به تطبیق همین دو مورد دارد؛ از بازتولید محلی، مقدار حافظه سرور حدس قطعی زده نمی‌شود.

مدیر تأیید کرد قالب‌های قبلی را **پیش از تلاش انتشار، دستی Draft و غیرپیش‌فرض کرده بود**. بنابراین نبود قالب فعال، حاصل غیرفعال‌کردن قبلی قالب‌هاست و به شکست Transaction نسبت داده نمی‌شود.

## وضعیت Production — فقط خواندنی

در ابتدا و انتهای بررسی، MCP هر سه قالب **۶، ۱۳ و ۱۴** را Draft، غیرپیش‌فرض و با اولویت صفر برگرداند. نسخه/اثرانگشت هر سه در ابتدا و انتها یکسان بود. هیچ ابزار نوشتن MCP اجرا نشد.

خواندن سند و Revisionهای فعلی ۱۳ و ۱۴ با `forbidden` مواجه شد. در سیاست موجود MCP، Draft مشتق از یک قالب منتشرشده، پس از Draft شدن قالب منبع، دیگر شرایط دسترسی قبلی را ندارد. سیاست یا مجوز تغییر نکرد.

بازتولید از **آخرین بازخوانی محفوظ قالب ۱۴، Revision 320** در `output/services-archive-three-sections/draft-template-14.json` استفاده کرد. این سند آخرین نسخه قابل خواندن قبلی است و ادعای تطابق کامل با ویرایش‌های بعدی مدیر ندارد. شناسه رسانه و فرم فقط در دیتابیس آزمایشی ساخته/نگاشت شدند؛ هیچ فایل یا رسانه Production ایجاد نشد.

[شاهد خواندن Production و برابری ابتدا/انتها](../output/template-publication-diagnosis/production-read-only.json)

## مسیر ذخیره و Transaction

1. `EditTemplate` از مسیر استاندارد `EditRecord::save()` استفاده می‌کند.
2. فرم واقعی اعتبارسنجی و Dehydrate می‌شود؛ Hookهای beforeValidate/afterValidate/beforeSave از Filament اجرا می‌شوند.
3. `mutateFormDataBeforeSave()` ابتدا BlockEditorSaveManager و سپس TemplatePublicationValidator را اجرا می‌کند. انتشار شرطی به وجود بلوک معتبر، Schema، Renderer و شناسه‌ها وابسته است.
4. `handleRecordUpdate()` به `PagePersistence::updateTemplate()` می‌رود.
5. این سرویس در **DB::transaction با سه تلاش**، همان رکورد را `lockForUpdate` می‌گیرد، UPDATE را اجرا می‌کند و **Revision را در همان Transaction** ثبت می‌کند. خطای ثبت Revision باعث Rollback می‌شود.
6. سپس afterSave، Notification و تولید پاسخ Livewire اجرا می‌شوند.

در این مسیر هیچ عملیات دیگری برای Draft کردن یا برداشتن is_default قالب‌های قبلی وجود ندارد. status و is_default دو فیلد همان UPDATE هستند، نه دو ذخیره مستقل. چند قالب منتشرشده/پیش‌فرض می‌توانند هم‌زمان وجود داشته باشند؛ Resolver با اولویت، زمان به‌روزرسانی و شناسه انتخاب می‌کند. تغییر پیش‌فرض جدید به‌تنهایی قالب قبلی را غیرفعال نمی‌کند.

Transaction عمومی پنل Filament در Provider فعال نشده است، ولی **Transaction صریح PagePersistence، UPDATE و Revision را پوشش می‌دهد**. Hook اختصاصی afterSave در EditTemplate وجود ندارد که قالب قبلی را تغییر دهد. بنابراین افزودن Transaction دوم یا تغییر منطق انتخاب قالب، اصلاح موجه این خطا نیست.

مسیرهای اصلی:

- `app/Filament/Resources/TemplateResource/Pages/EditTemplate.php:28`
- `app/Filament/Resources/Concerns/ValidatesTemplatePublication.php:10`
- `app/CMS/Application/Pages/PagePersistence.php:68`
- `app/Services/Revisions/RevisionService.php:73`
- `app/Services/TemplateService.php:49`

## بازتولید هدفمند

یک تست واقعی Livewire/Template Editor با SQLite حافظه‌ای، **۱ تست و ۱۸ assertion** موفق داشت:

- انتشار سند ۱۱‌بلوکی، ثبت Revision انتشار و انتخاب قالب جدید موفق شد.
- با پرتاب Exception کنترل‌شده هنگام ایجاد Revision، پس از UPDATE، هم تغییرات قالب جدید و هم Revision برگشتند.
- قالب قبلی منتشرشده و پیش‌فرض، بدون تغییر و همچنان منتخب باقی ماند.
- Validation عادی با عنوان خالی، **HTTP 200 و JSON معتبر با error bag** برگرداند؛ مودال خطای HTTP نیست.

[شاهد تست فرم و Rollback](../output/template-publication-diagnosis/local-editor-evidence.json)

برای مشاهده رفتار واقعی مرورگر، سرور PHP محلی روی 127.0.0.1:8097 با **SQLite و Storage جداگانه** راه‌اندازی شد؛ فرم اصلی Template Editor، JavaScript واقعی Livewire و مسیر POST واقعی اجرا شدند. هیچ POST به Production ارسال نشد.

| داده و حافظه | نتیجه شبکه | اوج حافظه درخواست موفق | نتیجه دیتابیس |
| --- | --- | --- | --- |
| ۸ بلوک، سقف ۱۲۸MiB | 200 application/json؛ حدود ۴۹٫۶KB ورودی | ۱۲۴MiB | موفق |
| ۱۱ بلوک، سقف ۱۲۸MiB | **500 text/html، بدنه صفر بایت**؛ حدود ۶۲٫۸KB ورودی | سقف ۱۲۸MiB تمام شد | قالب جدید Draft ماند؛ Revision جدید ثبت نشد؛ قالب قبلی فعال ماند |
| ۱۱ بلوک، سقف ۲۵۶MiB | 200 application/json؛ حدود ۶۲٫۸KB ورودی، ۵۵۷KB خروجی | **۱۴۴MiB** | Published + پیش‌فرض؛ Revision ثبت شد |
| ۱۱ بلوک، سقف ۵۱۲MiB | 200 application/json | **۱۴۴MiB** | موفق |

زمان سمت سرور در اجراهای موفق حدود ۱٫۳ تا ۲٫۸ ثانیه بود. عدد ۱۴۴MiB، اندازه فایل JSON نیست؛ مصرف ساخت، Clone، اعتبارسنجی و رندر فرم Filament/Livewire است. خود سند منبع ۲۷٬۶۹۷ بایت بود. افزایش از ۸ به ۱۱ بلوک در همین نمونه، اوج حافظه را از ۱۲۴ به ۱۴۴MiB رساند.

در اجرای ۱۲۸MiB، اولین Fatal در `Filament/Forms/Components/Concerns/Cloneable.php:23` و Fatal دوم داخل `Illuminate/Foundation/Exceptions/Handler.php:1` رخ داد. Handler نیز حافظه کافی نداشت؛ پاسخ خالی و نبود خطای Laravel در این اجرا واقعاً مشاهده شد. محل تخصیص نهایی به‌تنهایی اثبات نشت حافظه در Cloneable نیست.

نمای UI پس از تلاش ناموفق ممکن است همچنان وضعیت انتخاب‌شده Published را نشان دهد؛ **بازخوانی دیتابیس** نشان داد ذخیره نشده است.

- [پاسخ واقعی ۱۲۸MiB](../output/template-publication-diagnosis/local-network-128m-evidence.json)
- [پاسخ واقعی ۲۵۶MiB](../output/template-publication-diagnosis/local-network-256m-evidence.json)
- [مقایسه هشت‌بلوک با ۱۲۸MiB](../output/template-publication-diagnosis/local-network-8-blocks-128m-evidence.json)
- [وضعیت دیتابیس پس از شکست](../output/template-publication-diagnosis/after128-database.json)
- [وضعیت دیتابیس پس از موفقیت](../output/template-publication-diagnosis/after256-database.json)
- [خطاهای PHP](../output/template-publication-diagnosis/php-stderr-128m.txt)
- [اندازه‌گیری حافظه و زمان](../output/template-publication-diagnosis/local-request-metrics.json)
- [تصویر مودال خالی محلی](../output/template-publication-diagnosis/local-network-128m.png)
- [تصویر پس از ذخیره موفق محلی](../output/template-publication-diagnosis/local-network-256m.png)

در اولین بارگذاری سرد پنل محلی با max_execution_time=30 نیز Timeout دیده شد. آزمایش‌های مقایسه حافظه با زمان ۱۲۰ ثانیه و Viewهای گرم انجام شدند تا خطای حافظه از Timeout جدا شود. این Timeout مربوط به GET سرد محلی است و به‌عنوان علت قطعی ذخیره Production گزارش نمی‌شود.

## کوچک‌ترین اقدام پیشنهادی

1. مقدار **واقعی memory_limit همان Pool PHP-FPM سایت** و Status/Response درخواست خطادار livewire/update را بررسی کنید؛ خروجی PHP CLI برای تعیین مقدار FPM کافی نیست.
2. PHP-FPM/Nginx error log یا journal همان زمان را برای `Allowed memory size`، `Maximum execution time` و `upstream` بررسی کنید. نبود خطا در Laravel Log، در صورت Fatal شدن Handler، خطای PHP را رد نمی‌کند.
3. اگر FPM روی ۱۲۸MiB است و خطای حافظه تأیید شد، کوچک‌ترین اصلاح عملیاتی پیشنهادی **۲۵۶MiB برای Pool همین سایت** و Reload همان سرویس FPM است. این مقدار برای همین نمونه محلی بررسی شد؛ ظرفیت کلی Pool نیز باید با حافظه سرور متناسب باشد.
4. برای این مورد تغییر Transaction، قالب‌ها، MCP، vendor یا Schema پیشنهاد نمی‌شود. بهینه‌سازی مصرف حافظه فرم می‌تواند کار مستقل و محدود بعدی باشد؛ در این بررسی سورس اصلاح نشد.
5. سقف 32k موجود در snippet OAuth پروژه فقط در locationهای OAuth استفاده می‌شود؛ به‌خودی‌خود مدرک محدودیت Livewire نیست. بدون مشاهده 413 و تنظیم location واقعی سرور، این سقف تغییر نکند.

نمونه تنظیم در **Pool واقعی همان سایت، فقط پس از تأیید تشخیص**:

```ini
php_admin_value[memory_limit] = 256M
```

سپس Reload سرویس واقعی PHP-FPM سایت؛ هیچ دستور روی Production اجرا نشده است. برای جابه‌جایی قالب نیز بهتر است ابتدا قالب جدید با اولویت مناسب منتشر و خروجی آن تأیید شود، سپس درباره غیرفعال‌کردن قبلی تصمیم گرفته شود؛ Draft کردن قالب قبلی پیش از موفقیت جدید ضروری نیست.

## تغییرات و حفاظت

فقط فایل‌های بررسی در `output/template-publication-diagnosis/` و این گزارش ایجاد شدند. سورس CMS، Vendor، Build، Schema، MCP و قالب‌های Production دست‌نخورده‌اند. تست گسترده، Migration روی دیتابیس توسعه اصلی یا Production و استقرار انجام نشد. Migration فقط روی SQLite جداگانه و تازه آزمایش HTTP انجام شد. سرور آزمایشی متوقف و فایل Cookie محلی حذف شد.

