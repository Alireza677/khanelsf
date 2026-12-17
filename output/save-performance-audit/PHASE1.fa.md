# King CMS — بهینه‌سازی Save، فاز اول

**نتیجه:** بازسازی تعریف‌های یکسان در Template Editor حذف شد. در Before/After تازه و هم‌شرایط، Save بدون تغییرِ شش‌بلوکی **۷۴٫۵۹٪** و دوازده‌بلوکی **۷۶٫۱۱٪** سریع‌تر شد. `blockDefinitions()` در هر درخواست از ۱۲۰۱ و ۴۲۷۳ بار به **یک بار** رسید. کاهش زمان واقعی HTTP و dehydration هم اندازه‌گیری شد؛ نتیجه صرفاً کاهش شمارنده نیست.

اصلاح فقط در لایه فرم و ساخت Schema انجام شد. Registry، Contract، Save Manager، Publication Validator، Revision، Persistence، view و معماری Inspectorها تغییر نکردند. هیچ Composer install/update، تغییر vendor یا عملیات روی Production انجام نشد. این نتایج محلی‌اند و انتشار روی Production جزو این مأموریت نبود.

**روش اصلاح**

۱. `TemplateResource` برای Builder همین فرم، memoization را به‌صورت opt-in فعال می‌کند. کلید شامل target، مجموعه مرتب‌شده نوع بلوک‌های موجود، context ثابت Template و دو flag مربوط به Hero editor است. تغییر متن، ترتیب یا تعداد تکرار یک نوع، Schema را عوض نمی‌کند؛ ورود/خروج یک نوع، تغییر target یا flags آن را باطل می‌کند. خود `blockDefinitions()` و قواعد انتخاب و حفظ Legacy آن دست‌نخورده‌اند.

۲. کش روی نمونه `BlockBuilder` است؛ static، singleton یا cache مشترک کاربران وجود ندارد. هویت Request، Livewire owner، نمونه Record، مسیر منطقی container و operation نیز کنترل می‌شوند. containerهای میانی Filament مرتب بازسازی می‌شوند؛ هویت آن‌ها به‌عنوان کلید انتخاب نشده، چون وابستگی معنایی Schema نیست. تغییر factory از طریق `blocks/schema/childComponents` و clone شدن Builder کش را پاک می‌کند. Formهای Page که opt-in ندارند مسیر قبلی را طی می‌کنند.

۳. cached definition فقط prototypeِ bindنشده است و مستقیماً به هیچ container داده نمی‌شود. `getBlock(name)` تنها نوع درخواستی را کپی و در container تازه bind می‌کند؛ به‌جای clone کردن تمام تعریف‌های picker برای هر lookup. picker همچنان تعریف‌های لازم خود را دریافت می‌کند. متد `getChildComponentContainers()` خود Filament override نشده؛ hydration/dehydration، اسکن hidden state، relationship traversal و رسیدگی به unsafe keys در نسخه lock همچنان متعلق به Filament هستند.

۴. کپی‌کردن ساده با `getClone()` کافی نبود: callbackهای PHP که به `$this` متصل‌اند همچنان می‌توانند به prototype اصلی اشاره کنند، و Actionها mutable هستند. helper محلی `BlockSchemaPrototype` یک copy plan می‌سازد، clone استاندارد Filament و reset مسیرها را حفظ می‌کند، callbackهای متصل به خود Component/Action را به نسخه کپی‌شده bind می‌کند و Actionها و back-referenceهای آن‌ها را مستقل کپی می‌کند. graphهای حلقوی معمول `ActionContainer ↔ Action` با identity map محدود به همان کپی مدیریت می‌شوند. callbackهای تنظیماتیِ مستقل از component و callbackهای دریافت‌کننده `Get/Set` همچنان به‌طور عادی ارزیابی می‌شوند؛ state یا نتیجه validation کش نمی‌شود.

**فایل‌های تغییرکرده**

| فایل | نقش |
|---|---|
| [BlockBuilder.php](../../app/Filament/Forms/Components/BlockBuilder.php) | کش اختیاری محدود به Builder/Request، invalidation و lookup و clone نوع درخواستی |
| [BlockSchemaPrototype.php](../../app/Filament/Forms/Components/BlockSchemaPrototype.php) | helper جدید برای کپی مستقل component، callback و Action |
| [TemplateResource.php](../../app/Filament/Resources/TemplateResource.php) | فقط فعال‌سازی کش با کلید وابستگی‌های همین factory |
| [BlockBuilderSchemaCacheTest.php](../../tests/Feature/BlockBuilderSchemaCacheTest.php) | چهار تست جدید رفتار و استقلال کش و persistence |
| [CachedBlockBuilderComponent.php](../../tests/Fixtures/CachedBlockBuilderComponent.php) | fixture فرم با hidden field، validation وابسته به آیتم و Action mutable |
| [SavePerformanceAuditTest.php](SavePerformanceAuditTest.php) و [profile-bootstrap.php](profile-bootstrap.php) | برچسب Before/After و خروجی جدا، مسیر baseline فقط در حافظه، hash محتوای ذخیره‌شده |
| [phase1/compare.php](phase1/compare.php) | تولید آفلاین جدول و JSON مقایسه و بررسی hash مرزهای دست‌نخورده |

**شرایط Before/After**

همان harness ممیزی، همان snapshot با SHA-256 برابر `78181e308722a5e04dfa749051d62bdf321b1d99eab130974fbc1ee97abae416`، SQLite `:memory:`، queue همگام، logger خنثی، PHP با سقف حافظه موقت 512 MiB، ویوهای گرم و cacheهای رسانه resetشده استفاده شدند. در هر فرایند یک Save موفق برای canonical baseline انجام شد و Save دوم اندازه‌گیری شد. migration، boot و Save آماده‌سازی در زمان گزارش‌شده نیستند.

Baseline اولیه در فایل‌های قبلی حفظ شد. برای مقایسه اصلی، پنج سناریوی متناظر دوباره Before شدند: حالت `AUDIT_CACHE_MODE=before`، فقط در autoloader تشخیصی و حافظه فرایند تست، `BlockBuilder::getChildComponents/getBlock` را به مسیر parent پیش از اصلاح برمی‌گرداند. این حالت در کد محصول یا تنظیمات Production وجود ندارد. تمام validation، authorization و persistence در هر دو حالت یکسان‌اند. اجرای Before نیازمند instrumentation است؛ harness برچسب Before بدون آن را رد می‌کند.

Before تازه از ممیزی اولیه سریع‌تر بود؛ مثلاً ۱۶٫۳۲ به‌جای ۲۱٫۳۱ ثانیه. بنابراین درصد مقایسه هم‌شرایط جدا از درصد نسبت به ممیزی قبلی ارائه شده است. اعداد تک‌نمونه‌اند؛ میانگین، p95 یا SLA نیستند.

**مقایسه اصلی — میلی‌ثانیه**

| سناریو | ممیزی اولیه | Before تازه | After | کاهش نسبت به Before تازه | کاهش نسبت به ممیزی اولیه |
|---|---:|---:|---:|---:|---:|
| ۱ بلوک، بدون تغییر | 1,448.52 | 899.24 | 401.69 | 55.33٪ | 72.27٪ |
| ۶ بلوک، بدون تغییر | 21,313.80 | 16,324.82 | 4,148.14 | 74.59٪ | 80.54٪ |
| ۱۲ بلوک، بدون تغییر | 74,987.69 | 60,412.83 | 14,431.96 | 76.11٪ | 80.75٪ |
| ۶ بلوک، تغییر متن | 22,058.09 | 17,081.04 | 4,279.14 | 74.95٪ | 80.60٪ |
| ۶ بلوک، انتخاب رسانه موجود | 20,174.70 | 17,308.25 | 4,717.89 | 72.74٪ | 76.61٪ |

| سناریو | اجرای blockDefinitions قبل → بعد | dehydration قبل، ms | dehydration بعد، ms |
|---|---:|---:|---:|
| ۱ بلوک، بدون تغییر | 63 → 1 | 437.95 | 71.79 |
| ۶ بلوک، بدون تغییر | 1,201 → 1 | 12,690.49 | 1,807.91 |
| ۱۲ بلوک، بدون تغییر | 4,273 → 1 | 52,633.13 | 8,291.18 |
| ۶ بلوک، تغییر متن | 1,213 → 1 | 13,303.32 | 1,862.85 |
| ۶ بلوک، تغییر رسانه | 1,213 → 1 | 13,389.14 | 2,004.32 |

dehydration زمان outermost است؛ recursion دوبار جمع نشده است. برای ۱۲ بلوک، خود `blockDefinitions()` بعد از اصلاح فقط حدود 10.02 ms مصرف کرد. زمان باقی‌مانده به معنی بازسازی دوباره factory نیست؛ پیمایش ریشه، کپی بلوک در lookupها و تولید فرم هنوز انجام می‌شوند.

**ماتریس کامل After**

هر ۹ ترکیب اندازه/تغییر اجرا شد. Before تازه برای پنج سناریوی جدول بالا وجود دارد؛ برای متن و رسانه در اندازه ۱ و ۱۲، مقایسه درصدی تازه ادعا نمی‌شود.

| تعداد بلوک | بدون تغییر، ms | تغییر یک متن، ms | تغییر رسانه موجود، ms | blockDefinitions در هر کدام |
|---:|---:|---:|---:|---:|
| ۱ | 401.69 | 412.79 | 495.71 | 1 |
| ۶ | 4,148.14 | 4,279.14 | 4,717.89 | 1 |
| ۱۲ | 14,431.96 | 15,694.92 | 14,637.78 | 1 |

کنترل بدون instrumentation برای ۶ بلوک، بدون تغییر: **5,477.34 ms**. ممیزی قبلیِ بدون instrumentation برابر 21,807.82 ms بود. این کنترل مستقل، کاهش واقعی زمان را تأیید می‌کند؛ تفاوت نمونه plain و profile نیز یادآور نوسان زمانی محیط و محدودیت تک‌نمونه بودن است. برای plain، تعداد factory و زمان مرحله‌ای اندازه‌گیری نشده است.

**حفظ رفتار و داده**

- در تمام پنج جفت اندازه‌گیری‌شده، اندازه Request و Response بایت‌به‌بایت از نظر طول برابر ماند. برای مثال ۶ بلوک بدون تغییر: Request برابر 40,664 و Response برابر 2,933,882 بایت؛ ۱۲ بلوک: 79,168 و 5,734,664 بایت. طول برابر به‌تنهایی اثبات برابری محتوا نیست؛ تست‌های داده و hashهای زیر نیز بررسی شدند.
- در دو جفت تغییر متن و رسانه شش‌بلوکی، SHA-256 سند ذخیره‌شده پس از حذف IDهای تصادفی بلوک دقیقاً برابر Before بود. hash در نمونه‌های اولیه Beforeِ بدون تغییر ثبت نشده؛ برای آن‌ها ادعای hash comparison نمی‌شود.
- همه Saveهای بدون تغییر، صفر Revision تازه؛ متن/رسانه، یک Revision تازه داشتند. تست جدید همچنین برابر بودن snapshot آخرین Revision با blocks ذخیره‌شده و عدم ساخت Revision در Save بعدی بدون تغییر را assert می‌کند.
- در نمونه شش‌بلوکی، DataNormalizerها همان ۹ فراخوانی قبلی و در ۱۲بلوکی همان ۱۸ فراخوانی را دارند؛ این مرزها تغییر نکردند. کنترل‌های canonicalization، media reference، publication و امنیت دست‌نخورده‌اند.
- SQL شش‌بلوکی بدون تغییر از ۱۲۲۹ به ۲۹ کوئری و ۱۲بلوکی از ۴۳۱۹ به ۴۷ رسید. این کاهش تا حد زیادی حذف خواندن settings حین factoryهای تکراری است؛ `SettingsService` در محیط تست عمداً request-cache ندارد. این تعداد را نباید کاهش SQL Production به همین نسبت معرفی کرد. عامل اصلی، حذف ساخت مکرر objectهای Schema در PHP است.

**تست‌های هدفمند**

۸ تست، **۱۸۷ assertion**، همگی موفق؛ مجموع زمان اجرای نهایی این تست‌ها حدود ۲۵ ثانیه. suite عمومی اجرا نشد.

| مجموعه / تست انتخابی | نتیجه |
|---|---|
| `BlockBuilderSchemaCacheTest` — ۴ تست / ۴۱ assertion | یک build در context ثابت؛ invalidation برای target، نوع موجود، flags، factory، clone و Request؛ استقلال nested field و Action و back-reference؛ required closure وابسته به هر آیتم؛ حفظ داده hidden؛ تغییر نوع یک بلوک با حفظ همسایه؛ Save/reload و Revision |
| `TemplateBlockPickerTest` — ۱ تست / ۴۳ assertion | تغییر target، حفظ Legacy موجود، جلوگیری از add/clone ناسازگار و ذخیره و reload صحیح |
| `BlockBuilderEditorTest::test_page_and_template_preserve_builder_actions_save_shape_and_reload` — ۱ تست / ۷۴ assertion | add، clone، delete، reorder، شکل Save و reload در Page و Template |
| `ProductTemplateEditorIntegrationTest::test_product_block_settings_save_and_hydrate_after_reload` — ۱ تست / ۱۳ assertion | تنظیمات context محصول و حفظ شناسه‌ها پس از Save/reload |
| `SiteFooterTemplateTest::test_selector_and_editor_use_the_existing_template_and_shared_media_foundations` — ۱ تست / ۱۶ assertion | schema فوتر و Actionها و انتخاب رسانه در context دیگر |

۹ benchmark After، پنج Before تازه و یک کنترل plain نیز با بررسی خطاهای فرم، Revision و assertionهای ذخیره موفق شدند. Pint روی پنج فایل کد/تست تغییرکرده و `git diff --check` موفق بودند. [boundary-verification.json](phase1/boundary-verification.json) برابر بودن hash فایل‌های vendor و مرزهای مهم ممیزی را ثبت می‌کند؛ `git diff` برای vendor، Composer، `app/CMS`، مدل‌ها و viewها نیز بدون تغییر بود.

**ریسک‌ها و محدودیت‌های باقی‌مانده**

۱. **حافظه افزایش یافته است.** peak کل فرایند harness برای شش‌بلوکی بدون تغییر از 136 به 180 MiB و برای ۱۲بلوکی از 172 به 210 MiB رسید؛ نمونه یک‌بلوکی از 96 به 136 MiB. کنترل plain شش‌بلوکی 174 MiB بود. این peak شامل boot، mount، Save آماده‌سازی و stateهای نگه‌داشته‌شده توسط ابزار تست است؛ اندازه‌گیری memory یک درخواست مستقل FPM نیست. نگهداری prototype/copy plan و چرخه‌های callbackها هزینه حافظه دارند. پیش از استقرار، headroom حافظه worker باید در staging هم‌نسخه بررسی شود؛ از این اندازه‌گیری نمی‌توان سازگاری با limit 128 MiB را نتیجه گرفت. سقف سرویس Production تغییر نکرده است.

۲. helper کپی از reflection ویژگی‌های تنظیماتی Component/Action استفاده می‌کند. این helper محلی و محدود به همین opt-in است، اما تغییرات آینده Filament یا افزودن component سفارشی با referenceهای mutable جدید نیازمند تست‌های همین استقلال و callback است. clone استاندارد و state-path reset حفظ شده‌اند؛ graphهای Action معمول نیز تست شدند.

۳. کلید کش باید هم‌زمان با افزودن وابستگی جدید به factory به‌روز شود. اکنون وابستگی‌های شکل factory موجود را پوشش می‌دهد. مقدار field و نتیجه validation کش نشده؛ cache مشترک کاربران/درخواست‌ها هم وجود ندارد.

۴. **vendor محلی همچنان با lock متفاوت است:** runtime نصب‌شده Laravel 11.54.0، Filament 3.3.52، Livewire 3.8.0 و Media Library 11.23.0؛ lock به‌ترتیب 13.46.0، 3.3.62، 3.8.14 و 11.23.17. نسخه‌ها تغییر نکردند. آزمون اجرایی نسخه lock و Production انجام نشده؛ مقایسه سورس مسیرهای کلیدی نسخه lock در گزارش ممیزی موجود است. این نتایج را benchmark نسخه 13.46 یا Production معرفی نکنید.

۵. UI و HTML عمداً همان‌اند. رندر شش‌بلوکی بدون تغییر هنوز حدود 2,061 ms و ۱۲بلوکی حدود 5,478 ms است. اسکن hidden-state از ریشه و ساخت کپی‌ها نیز باقی است؛ dehydration در ۱۲ بلوک هنوز حدود 8.29 s زمان دارد. رشد فراتر از خطی کل Save کاملاً حل نشده است. network، DOM morph و lock wait Production اندازه‌گیری نشده‌اند.

**مرحله بعد**

ابتدا تطبیق runtime و سنجش CPU/حافظه و Save روی staging هم‌نسخه انجام شود. سپس فاز دومِ مصوب، یعنی کوچک کردن رندر Inspectorها با حفظ state و validation تمام سند، سهم حدود ۲ تا ۵٫۵ ثانیه رندر و پاسخ ۲٫۹ تا ۵٫۷ MB را هدف بگیرد. پس از آن، پیمایش‌های باقی‌مانده hidden-state باید جداگانه profile شوند؛ تغییر آن‌ها نیازمند اثبات حفظ قواعد Filament است و در این فاز انجام نشده است.

**بازتولید و شواهد**

گزارش ممیزی اولیه و نتیجه‌های آن دست‌نخورده‌اند. خروجی جدید در [phase1/comparison.json](phase1/comparison.json)، [phase1/comparison.md](phase1/comparison.md)، پوشه‌های `phase1/before` و `phase1/after` قرار دارد. فایل‌های JSON شامل زمان‌های مرحله‌ای، SQL با bindings هش‌شده، رویدادها، اندازه‌ها، Revision و hash fixture هستند. برای مثال:

```powershell
$env:AUDIT_BLOCKS = '6'
$env:AUDIT_MODE = 'unchanged' # text یا media
$env:AUDIT_EDITOR = 'template'
$env:AUDIT_INSTRUMENT = '1'
$env:AUDIT_CACHE_MODE = 'before'
$env:AUDIT_RUN = 'before'
php -d memory_limit=512M vendor/phpunit/phpunit/phpunit --configuration phpunit.xml --do-not-cache-result output/save-performance-audit/SavePerformanceAuditTest.php
$env:AUDIT_CACHE_MODE = 'after'
$env:AUDIT_RUN = 'after'
php -d memory_limit=512M vendor/phpunit/phpunit/phpunit --configuration phpunit.xml --do-not-cache-result output/save-performance-audit/SavePerformanceAuditTest.php
php output/save-performance-audit/phase1/compare.php
```

این اجرا فقط برای دیتابیس حافظه‌ای تست مجاز است و خروجی همان سناریو را بازنویسی می‌کند. حالت plain فقط با cache mode برابر after و `AUDIT_INSTRUMENT=0` اجرا شود. هیچ دستور deployment، تغییر دیتابیس واقعی یا migration Production در این جریان وجود ندارد.
