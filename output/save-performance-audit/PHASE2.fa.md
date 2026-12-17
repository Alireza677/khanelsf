# King CMS — بهینه‌سازی Save، فاز دوم

تاریخ تکمیل: ۲۰۲۶/۱۲/۱۷، Asia/Tehran. مبنا: گزارش‌های [ممیزی](REPORT.fa.md) و [فاز اول](PHASE1.fa.md). نسخه پایه مخزن: `5974d3a923ffef80099fd33e9cee093b7beb3d8d`، همراه تغییرات محلی فاز اول.

**نتیجه:** رندر Inspector به بلوک انتخاب‌شده محدود شد و cloneهای تکراری هنگام جست‌وجوی hidden-state کاهش یافتند. در نمونه نهایی، Save بدون تغییرِ شش‌بلوکی **1,411.05 ms** و دوازده‌بلوکی **1,829.69 ms** بود. کنترل بدون instrumentation به‌ترتیب **1,057.01** و **1,945.65 ms** شد. پاسخ شش‌بلوکی از حدود ۲٫۹۳ MB به **۰٫۴۵ MB** و دوازده‌بلوکی از ۵٫۷۳ MB به **۰٫۵۵ MB** رسید.

این نتیجه محلی است؛ **آماده بازبینی و آزمون staging است، اما تأیید انتشار مستقیم Production نیست.** runtime مستقر تأیید نشد. رفتار اصلی Template Editor در Chrome واقعیِ متصل به fixture محلی بررسی شد؛ upload واقعی پیوست و آزمون مرورگری Page Builder هنوز باید در staging انجام شوند. هیچ deployment، تغییر vendor یا Composer، تغییر قرارداد بلوک، Schema Version، CMS Core، Revision یا Persistence انجام نشد.

**اصلاح 2A — رندر Inspector انتخاب‌شده**

- `block-builder-editor.blade.php` فقط container انتخاب‌شده را برای Inspector رندر می‌کند. canvas همه بلوک‌ها را نگه می‌دارد. schema و state تمام سند همچنان در فرم حضور دارند؛ حذف HTML بلوک غیرفعال، فیلد آن را از validation یا dehydration حذف نمی‌کند. این اصلاح صرفاً تعویض `x-show` با `x-if` نیست.
- `InteractsWithBlockInspectors` انتخاب را در پراپرتی مستقل `blockInspectorSelections` نگه می‌دارد؛ این پراپرتی داخل `data` یا سند ذخیره‌شده نیست. کلید هر Builder از state path آن ساخته می‌شود و مقدار انتخاب در برابر containerهای موجود بررسی می‌شود. مقدار آغازین فرم خالی از clear صریح انتخاب متمایز است؛ اولین Add نیز Inspector قابل استفاده دارد.
- انتخاب همان بلوک درخواست جدید نمی‌فرستد. انتخاب بلوک دیگر یک درخواست Livewire لازم دارد و تغییرات deferred همراه همان درخواست منتقل می‌شوند. انتخاب‌های سریع هنگام درخواست جاری به آخرین انتخاب محدود می‌شوند. تب‌های Content، Design و Advanced در Inspector باقی هستند و تغییر تب درخواست سرور ندارد. DOM مخفی همه Inspectorها نگهداری نمی‌شود؛ انتخاب بلوک دیگر هزینه یک round trip دارد.
- هنگام upload فیلد یا پیوست در انتظار RichEditor، جابه‌جایی به تعویق می‌افتد. پیش از درخواست انتخاب، یک Alpine tick برای flush تغییرات ویرایشگر در نظر گرفته شده است. خطای درخواست، انتخاب قبلی را برمی‌گرداند.
- خطاهای تمام بلوک‌ها در summary قابل کلیک و روی کارت بلوک مشخص می‌شوند. لینک خطا Inspector مربوط را باز می‌کند و گروه دارای خطا انتخاب می‌شود؛ inline error استاندارد حفظ شده است. summary برای focus پس از خطای validation آماده شده است.
- اسکریپت‌های image picker، Iconsax و content inserter از `@once` خام به `@assets` استاندارد Livewire منتقل شدند. اگر اولین Inspector این ابزارها را نداشته باشد، assets هنگام اولین mount بعدی نیز به مرورگر تحویل داده می‌شوند و در جابه‌جایی‌های بعدی دوباره ارسال نمی‌شوند. این مورد برای رندر انتخابی ضروری بود؛ ویدیو picker از قبل داده را مستقیم در Alpine داشت.
- زیرساخت مشترک در Create/Edit هر دو Page و Template فعال است. Add، Clone، Delete، Reorder و guards قبلی آن‌ها حفظ شده‌اند.

**اصلاح 2B — علت باقی‌ماندن dehydration و راهکار**

یک بار ساختن definitions، به‌معنای یک بار ساختن container هر آیتم نبود. Filament برای فیلد غیرdehydrated از ریشه `hasDehydratedComponent(path)` را صدا می‌زد. هر جست‌وجو دوباره به Builder می‌رسید؛ `hasBlock()` و `getBlock()` cloneهای تازه می‌ساختند و `BlockSchemaPrototype` دوباره graph فیلدها، Actionها و closureهای bound را کپی می‌کرد. جست‌وجو در آیتم‌های خواهر با مسیرهای متفاوت نیز تکرار می‌شد. بنابراین رشد هزینه با تعداد بلوک‌ها همچنان شدید بود.

`BlockEditorForm` یک Form محلی و محدود به این ویرایشگرهاست:

1. اجرای اصلی `dehydrateState()` را به parent واگذار می‌کند. فقط در طول همان pass، containerهای جست‌وجوی Builder قابل استفاده مجدد هستند؛ validation، hydration، relationship traversal و خود dehydration از cache نتیجه استفاده نمی‌کنند.
2. در جست‌وجو، شاخه‌ای که absolute state path آن نمی‌تواند پیشوند مسیر موردنظر باشد کنار گذاشته می‌شود. این بر ترکیب استاندارد مسیر فرزند با مسیر container در Filament متکی است. pathهای تکراری و layoutهای بدون state path حذف نمی‌شوند؛ `isDehydrated()` و قواعد hidden همچنان روی state زنده ارزیابی می‌شوند. container سفارشی به متد خودش واگذار می‌شود.
3. cache از `WeakMap` روی همان Form استفاده می‌کند. تغییر raw state در callbackهای `Get/Set` آن را باطل می‌کند؛ generation تعریف، مسیر، operation و کلید وابستگی factory نیز کنترل می‌شوند. در `finally`، حتی هنگام exception، تمام containerهای موقت و reference به state آزاد می‌شوند. هیچ state یا نتیجه validation، lookup یا authorization بین درخواست‌ها cache نشده است.
4. `BlockBuilder::hasBlock()` در مسیر opt-in فاز اول فقط وجود نام prototype را بررسی می‌کند و برای یک پرسش boolean، component کامل نمی‌سازد. `getChildComponentContainers()` برای ساخت واقعی همچنان parent Filament را فراخوانی می‌کند؛ منطق unsafe keys نسخه vendor جایگزین نشده است.

`BlockSchemaPrototype` تغییر نکرد. استقلال cloneها و callbackهای آن حفظ شد؛ مصرف آن با کاهش تعداد کپی‌ها کم شد، نه با اشتراک component mutable یا حذف rebinding.

| شمارنده در Save بدون تغییر | ۶ بلوک، Phase 1 تازه | ۶ بلوک، Phase 2 | ۱۲ بلوک، Phase 1 تازه | ۱۲ بلوک، Phase 2 |
|---|---:|---:|---:|---:|
| `blockDefinitions` | 1 | 1 | 1 | 1 |
| `getBlock` | 1,200 | 78 | 4,272 | 156 |
| اجرای واقعی متد container در Builder vendor | 99 | 11 | 177 | 11 |
| clone ریشه توسط `BlockSchemaPrototype` | 1,213 | 91 | 4,285 | 169 |
| DataNormalizer | 9 | 9 | 18 | 18 |

عدد ۱۱ مربوط به کل HTTP اندازه‌گیری‌شده است، شامل پیمایش‌های ضروری فرم و render؛ به‌معنای یک container مشترک برای همه بلوک‌ها نیست. هر آیتم همچنان container مستقل خود را دارد. مشکل اصلی cloning و پیمایش تکراری بود؛ normalizerها هدف این فاز نبودند.

**روش اندازه‌گیری و تفکیک مراحل**

همان snapshot قبلی با SHA-256 برابر `78181e308722a5e04dfa749051d62bdf321b1d99eab130974fbc1ee97abae416`، SQLite `:memory:`، queue همگام، logger خنثی، سقف موقت CLI برابر 512 MiB، cacheهای رسانه resetشده و ویوهای گرم استفاده شد. یک Save موفق canonical برای آماده‌سازی انجام و Save دوم از `/livewire/update` اندازه‌گیری شد. boot، migration، mount و Save آماده‌سازی در زمان Save نیستند. harness پیش از write اتصال حافظه‌ای را assert می‌کند.

برای baseline تازه، autoloader تشخیصی فقط در حافظه، `BlockBuilder` و prototype فاز اول را از کپی‌های [baseline](phase2/baseline) می‌خواند؛ viewهای مربوط نیز به کپی مبنا اشاره می‌کنند. در حالت `2a` فقط lookup بهینه dehydration و `hasBlock` جدید در حافظه غیرفعال می‌شوند. این سوییچ‌ها در کد محصول وجود ندارند. Before/2A به instrumentation نیاز دارند. پراپرتی presentation جدید در baseline تازه هم وجود دارد؛ سربار snapshot آن حدود ۵۰ بایت است.

اعداد **تک‌نمونه روی ماشین مشترک** هستند، نه میانگین یا p95. نوسان محسوس بود؛ فایل‌های اجراهای میانی هم حفظ شده‌اند. درصدهای زیر مقایسه همان نمونه‌ها هستند، نه تضمین کاهش در هر درخواست. Request/Response بایت JSON بدون compression و header است. زمان dehydration از نوع outermost است؛ ردیف‌های recursive جمع نشده‌اند. middleware و شبکه Production، FPM و DOM morph در اعداد harness نیستند.

| بدون تغییر، ms | Phase 1 تازه: Save / dehydration / render | فقط 2A: Save / dehydration / render | Phase 2 کامل: Save / dehydration / render |
|---|---:|---:|---:|
| Template، ۱ بلوک | 717.31 / 134.89 / 401.56 | 1,524.61 / 316.17 / 958.38 | 603.90 / 39.29 / 385.13 |
| Template، ۶ بلوک | 5,002.74 / 2,474.59 / 2,173.98 | 3,779.71 / 2,863.01 / 467.54 | 1,411.05 / 299.21 / 581.93 |
| Template، ۱۲ بلوک | 13,981.20 / 8,502.90 / 4,662.67 | 14,292.72 / 12,919.03 / 573.13 | 1,829.69 / 496.85 / 552.13 |
| Page، ۵ بلوک | 3,575.59 / 1,117.75 / 2,235.42 | 2,517.46 / 1,788.45 / 434.10 | 1,464.37 / 254.25 / 704.48 |

**نتیجه مستقل 2A:** تولید HTML و render کم شد، اما هزینه root search باقی ماند. در نمونه ۱۲بلوکی، کل Save با 2A تنها حتی کمی بیشتر از baseline تازه بود؛ بهبود زمان کل از این نمونه ادعا نمی‌شود. schema counter و clone counter نیز با 2A تقریباً همان بودند. تغییر زمان dehydration در دو نمونه الگوریتم یکسان، محدودیت نوسان زمانی را نشان می‌دهد.

**نتیجه مستقل 2B:** با HTML یکسانِ 2A و 2B، dehydration دوازده‌بلوکی از 12,919.03 به 496.85 ms و شش‌بلوکی از 2,863.01 به 299.21 ms رسید. کاهش شمارنده clone با کاهش واقعی HTTP همراه است. رندر 2B سهم جداگانه‌ای از همین UI کوچک‌تر است؛ اختلاف رندر نمونه‌ها را اثر بهینه‌سازی dehydration معرفی نمی‌کنیم.

**مقایسه Original / Phase 1 / Phase 2**

| سناریو | Original، ms | Phase 1 تاریخی، ms | Phase 2، ms | کاهش نسبت به Phase 1 تاریخی |
|---|---:|---:|---:|---:|
| ۱ بلوک، بدون تغییر | 1,448.52 | 401.69 | 603.90 | 50.34٪ کندتر |
| ۶ بلوک، بدون تغییر | 21,313.80 | 4,148.14 | 1,411.05 | 65.98٪ |
| ۱۲ بلوک، بدون تغییر | 74,987.69 | 14,431.96 | 1,829.69 | 87.32٪ |
| ۶ بلوک، متن | 22,058.09 | 4,279.14 | 1,463.71 | 65.79٪ |
| ۶ بلوک، رسانه موجود | 20,174.70 | 4,717.89 | 1,100.92 | 76.67٪ |

نسبت به **Phase 1 تازه**، کاهش شش‌بلوکی 71.79٪ و دوازده‌بلوکی 86.91٪ است. حالت یک‌بلوکی نسبت به baseline تازه 15.81٪ بهتر و نسبت به نمونه تاریخی کندتر است؛ کاهش همه اندازه‌ها ادعا نمی‌شود. یک بلوک از حذف Inspectorهای غیرفعال سودی ندارد و در این اندازه سهم هزینه ثابت و نوسان بیشتر است. نتیجه فعلی برای ادعای نبود regression زمانی یک‌بلوکی در همه محیط‌ها کافی نیست.

| سناریو نهایی | Save، ms | dehydration، ms | render، ms | Request، B | Response، B | peak کل فرایند، MiB |
|---|---:|---:|---:|---:|---:|---:|
| Template ۱، بدون تغییر | 603.90 | 39.29 | 385.13 | 6,832 | 358,746 | 136 |
| Template ۱، متن | 768.89 | 57.26 | 483.34 | 6,921 | 358,333 | 136 |
| Template ۱، رسانه | 730.79 | 41.75 | 504.09 | 6,947 | 358,686 | 138 |
| Template ۶، بدون تغییر | 1,411.05 | 299.21 | 581.93 | 40,830 | 447,538 | 156 |
| Template ۶، متن | 1,463.71 | 275.71 | 567.52 | 40,919 | 447,125 | 158 |
| Template ۶، رسانه | 1,100.92 | 241.05 | 469.34 | 40,945 | 447,478 | 160 |
| Template ۱۲، بدون تغییر | 1,829.69 | 496.85 | 552.13 | 79,334 | 551,623 | 174 |
| Template ۱۲، متن | 1,698.24 | 438.95 | 538.26 | 79,423 | 551,210 | 174 |
| Template ۱۲، رسانه | 1,824.68 | 482.21 | 573.35 | 79,449 | 551,563 | 176 |
| Page ۵، بدون تغییر | 1,464.37 | 254.25 | 704.48 | 40,468 | 498,969 | 106 |
| Page ۵، متن | 1,034.68 | 187.76 | 501.85 | 40,557 | 498,793 | 106 |
| Page ۵، رسانه | 2,038.31 | 382.23 | 573.53 | 40,583 | 499,371 | 108 |

Page از پنج بلوک مشترک استفاده می‌کند؛ legacy `template_content_grid` مخصوص Template در آن نیست. سناریوی رسانه، انتخاب asset موجود است، نه upload یا conversion.

کنترل نهایی بدون instrumentation برای Templateهای ۱/۶/۱۲بلوکی: **1,015.20 / 1,057.01 / 1,945.65 ms**. زمان مرحله‌ای و شمارنده در plain اندازه‌گیری نشده است. هدف «نزدیک یک ثانیه» برای ۶ بلوک و «نزدیک دو ثانیه» برای ۱۲ بلوک در کنترل محلی نزدیک شد؛ هیچ SLA یا p95 تضمین نشده است. نمونه یک‌بلوکی plain نیز نوسان هزینه ثابت را نشان می‌دهد.

HTML شش‌بلوکی از 2,715,479 به **378,474 B** و دوازده‌بلوکی از 5,310,572 به **440,282 B** رسید. کاهش کل پاسخ نسبت به baseline تازه **84.75٪ / 90.38٪** است. snapshot کامل سند و patch همچنان ارسال می‌شوند؛ Request عمداً کوچک نشده و اندکی metadata انتخاب/assets به آن اضافه شده است. SQL بدون تغییر در نمونه ۶/۱۲ از 29/47 به **16/20** رسید؛ مجموع SQL نهایی حدود **1.99 / 2.57 ms** است. حذف render سایر pickerها lookupهایشان را نیز کم می‌کند؛ settings-cache محیط تست همچنان با Production متفاوت است.

**حافظه و عمر referenceها**

peak نهایی شش‌بلوکی از 180 MiB در گزارش فاز اول به **156 MiB** و دوازده‌بلوکی از 210 به **174 MiB** رسید؛ نسبت به baseline تازه 178/208 MiB نیز کمتر است. یک‌بلوکی در نمونه profile همان 136 MiB ماند. peak شامل boot، mount، baseline و stateهای نگه‌داشته‌شده توسط ابزار تست است؛ memory مصرفی یک درخواست مستقل FPM نیست و سازگاری با limit برابر 128 MiB اثبات نشده است.

برای تشخیص مستقل، فقط در [اجراهای memory](phase2/memory-2b) cloneهای استاندارد با WeakMap رصد شدند؛ این instrumentation اضافی سربار دارد و زمان آن در جدول عملکرد استفاده نشده است:

| تشخیص clone در کل HTTP | Phase 1، ۶ بلوک | Phase 2، ۶ بلوک | Phase 1، ۱۲ بلوک | Phase 2، ۱۲ بلوک |
|---|---:|---:|---:|---:|
| clone استاندارد ساخته‌شده | 128,689 | 16,972 | 456,566 | 33,608 |
| نمونه‌های مشاهده‌شده پس از render | 2,442 | 1,662 | 5,614 | 2,156 |

ردیف دوم شمارش مطلق همه componentهای زنده نیست؛ فقط cloneهای مشاهده‌شده را نشان می‌دهد و می‌تواند garbage منتظر GC را هم شامل شود. در نمونه ۱۲بلوکی، حافظه استفاده‌شده پس از render، بدون گردکردن allocator، حدود 167.2 به 113.5 MiB کاهش یافت. کاهش graphهای موقت، closureهای self-bound و چرخه‌های Action، فشار GC را کم می‌کند. copy plan و prototype همچنان فقط در عمر Builder معتبرند؛ graphها برای رفع ظاهری memory با component mutable مشترک جایگزین نشده‌اند. cache جست‌وجو در پایان pass آزاد می‌شود؛ در کد محصول `gc_collect_cycles()` یا cache سراسری اضافه نشده است.

**حفظ داده، تست‌ها و مرورگر**

**۱۶ تست هدفمند / ۳۰۳ assertion، همگی موفق.** suite عمومی اجرا نشد. Pint روی فایل‌های جدید و اجزای تغییرکرده منتخب، lint و `git diff --check` عبور کردند.

| مجموعه | پوشش |
|---|---|
| `BlockInspectorPerformanceTest`، ۶ تست | یک Inspector، انتقال هم‌زمان patch و انتخاب، رفت‌وبرگشت state، ورودی انتخاب نامعتبر، اولین Add، clear، validation بلوک غیرفعال، تحویل assets در اولین mount بعدی و عدم ارسال مجدد، برابری hidden/duplicate/sibling paths با Form استاندارد، Get/Set، پاک‌شدن cache پس از exception |
| `BlockBuilderSchemaCacheTest`، ۴ تست | استقلال field/Action/back-reference، invalidation factory/target/type/flags/request/clone، hidden state، تغییر نوع، Save/reload، Revision؛ انتخاب Inspector به‌تنهایی Revision تازه نمی‌سازد |
| سه تست منتخب `BlockBuilderEditorTest` | تب‌ها و ساختار مشترک، Add/Clone/Delete/Reorder، Save shape و reload در Page و Template |
| `TemplateBlockPickerTest`، یک تست | تغییر target، حفظ legacy موجود و guards افزودن/clone |
| دو تست منتخب Product و Footer | context محصول، شناسه‌ها، schema فوتر، Action و media foundations |

تست مستقل [JavaScript](phase2/inspector-client-test.mjs) با کد همان `x-data` و mock شبکه، شش رفتار را بررسی کرد: انتخاب تکراری بدون درخواست، آخرین انتخاب هنگام درخواست جاری، انتظار upload فیلد، انتظار پیوست Trix، بازگشت پس از خطای شبکه و clear. این تست جایگزین lifecycle واقعی Alpine/Upload نیست.

همه benchmarkها error bag خالی داشتند. بدون تغییر صفر Revision تازه و متن/رسانه یک Revision تازه ساختند. مقایسه آفلاین، hash سند ذخیره‌شده پس از حذف IDهای تصادفی را در تمام جفت‌های دارای hash، از جمله ۹ سناریوی تاریخی Template و چهار baseline تازه، برابر یافت. DataNormalizerها ۹/۱۸ بار باقی ماندند؛ Publication Validator، canonicalization، authorization و Media Guards حذف یا bypass نشدند. harness همچنان `Http::preventStrayRequests()` و assertion عدم ارسال HTTP خارجی دارد.

**مرورگر واقعی:** پس از خطاهای اولیه capture، Chrome تعاملی از مسیر Computer Use در `127.0.0.1:57662` و دیتابیس مستقل `browser_testing.sqlite` بررسی شد. ورود با کاربر fixture، رفت‌وبرگشت Hero/Feature Grid با متن و RichEditor ذخیره‌نشده، سه تب، خطای عنوان Hero در زمان فعال‌بودن بلوک دیگر، لینک خطا و inline error، بازکردن و انتخاب Action Picker و انتخاب `pixel.png` موجود از Media Picker انجام شد. Save و reload، متن و RichEditor را حفظ کردند. [شاهد دیتابیس محلی](phase2/browser/persisted-verification.json) title، HTML، `source_id=1`، شش بلوک و دو Revision موجود پس از این تعامل‌ها را ثبت می‌کند. این تعامل، benchmark زمان morph یا آزمون authentication/CSRF Production نیست؛ شرایط معمول محیط testing Laravel برقرارند.

تأیید کامل browser matrix برای Page، upload واقعی پیوست، upload هم‌زمان با تعویض سریع، و اولین mount دیرهنگام picker در مرورگر انجام نشد. اصلاح تکمیلی assets و focus summary پس از دور اصلی مرورگر اضافه شد؛ تحویل assets در PHP assert شد و بازبینی مرورگری این دو مورد باقی است. صف انتخاب در تست JS پوشش دارد؛ برای انتشار، بررسی مرورگری staging لازم است. یک فرمان تست خودکار مرورگر از خط فرمان توسط بازبینی خودکار ابزار با پیام `blocked by policy` رد شد؛ آن روش ادامه نیافت و بررسی اصلی با ابزار تعاملی انجام شد.

**فایل‌های مربوط به این فاز**

- [BlockEditorForm.php](../../app/Filament/Forms/BlockEditorForm.php): Form محلی، جست‌وجوی مسیر و cache موقت containerهای جست‌وجو.
- [BlockBuilder.php](../../app/Filament/Forms/Components/BlockBuilder.php): `hasBlock` بدون clone، اتصال به search scope و انتخاب معتبر Inspector.
- [InteractsWithBlockInspectors.php](../../app/Filament/Resources/Concerns/InteractsWithBlockInspectors.php) و Create/Edit در [Template](../../app/Filament/Resources/TemplateResource/Pages/EditTemplate.php) و [Page](../../app/Filament/Resources/PageResource/Pages/EditPage.php): presentation state و ساخت Form محلی. تغییر صفحات به افزودن trait محدود است؛ persistence آن‌ها تغییر نکرد.
- [block-builder-editor.blade.php](../../resources/views/filament/forms/components/block-builder-editor.blade.php): رندر انتخابی، صف انتخاب، upload guard، خطا و keyboard selection.
- [media-library-url-picker](../../resources/views/filament/forms/components/media-library-url-picker.blade.php)، [iconsax-icon-picker](../../resources/views/filament/forms/components/iconsax-icon-picker.blade.php) و [media-library-content-inserter](../../resources/views/filament/forms/components/media-library-content-inserter.blade.php): فقط استفاده از assets مدیریت‌شده Livewire.
- [تست جدید Inspector](../../tests/Feature/BlockInspectorPerformanceTest.php)، [fixture](../../tests/Fixtures/CachedBlockBuilderComponent.php) و تست‌های Builder/Cache: رفتار و استقلال state. تغییر `TemplateResource` و فایل prototype در diff کلی مخزن متعلق به فاز اول است.
- harness، profiler، [compare.py](phase2/compare.py)، [comparison.json](phase2/comparison.json)، [comparison.md](phase2/comparison.md)، نمونه‌های before/2A/2B/plain و ابزار fixture مرورگر در `phase2/`. تغییر قالب‌بندی بعضی اسکریپت‌های تشخیصی قبلی نیز محلی است؛ گزارش‌ها و JSONهای نتایج فاز اول بازنویسی نشده‌اند.

**Runtime، ریسک‌ها و وضعیت انتشار**

runtime محلی همان PHP 8.4.23، Laravel **11.54.0**، Filament **3.3.52**، Livewire **3.8.0** و Media Library **11.23.0** است. lock به‌ترتیب Laravel **13.46.0**، Filament **3.3.62**، Livewire **3.8.14** و Media Library **11.23.17** دارد. هیچ install/update انجام نشد.

SSH خواندنی به مقصد تنظیم‌شده پروژه به‌علت نبود authentication قابل استفاده برقرار نشد؛ فرمانی روی سرور اجرا نشد. `get_site_context` از connector کینگ موفق بود، اما نسخه PHP، vendor و commit مستقر را ارائه نمی‌کند. runtime واقعی Production و staging بنابراین **تأیید نشده** است. [boundary-verification.json](phase2/boundary-verification.json) یکسان‌بودن hash مرزهای مهم CMS، guards و فایل‌های vendor با ممیزی اولیه و عدم تغییر prototype فاز اول را ثبت می‌کند. diff برای vendor، Composer، `app/CMS` و مدل‌ها خالی است.

ریسک اصلی، lifecycle مرورگر هنگام حذف و ساخت دوباره Inspector و سازگاری Form محلی با runtime مستقر است. جست‌وجوی مسیر به قرارداد استاندارد absolute state path متکی است؛ افزودن component با مسیرهای غیرمعمول یا schema وابسته به state جدید باید همین تست‌های برابری را همراه داشته باشد. cache factory فاز اول نیز همچنان باید وابستگی‌های جدید را در کلید پوشش دهد. مصرف حافظه کاهش یافته، ولی headroom worker واقعی هنوز بررسی نشده است.

پیمایش فرم، validation کامل، ساخت containerهای لازم، HTML بلوک انتخابی و snapshot کل سند باقی هستند. رشد شدید نمونه ۶→۱۲ کاهش یافته، اما پیچیدگی کاملاً خطی برای هر نوع بلوک یا اندازه‌ای اثبات نشده است. کتابخانه بزرگ رسانه، storage remote، FPM queue، lock wait و شبکه Production در این فاز اندازه‌گیری نشدند.

**گام بعد برای انتشار:** ابتدا مشخص‌کردن vendor/commit واقعی و اجرای همین تست‌های محدود روی staging هم‌نسخه، سپس بررسی مرورگری Page/Template شامل upload واقعی و جابه‌جایی سریع و سنجش headroom حافظه worker. پس از آن تصمیم انتشار مستقل گرفته شود. هیچ استقرار خودکار انجام نشده است.

**بازتولید محدود**

از ریشه مخزن؛ فقط دیتابیس حافظه‌ای تست. `AUDIT_STAGE=phase1` baseline کپی‌شده را در حافظه و `2a` فقط رندر جدید را فعال می‌کند. این دو به `AUDIT_INSTRUMENT=1` نیاز دارند. `2b` کد فعلی است؛ plain فقط با `2b` اجرا شود. `AUDIT_RUN` پوشه خروجی را مشخص می‌کند و اجرای دوباره همان نام، نتیجه همان سناریو را بازنویسی می‌کند.

```powershell
$env:AUDIT_PHASE = 'phase2'
$env:AUDIT_STAGE = '2b' # phase1 / 2a / 2b
$env:AUDIT_RUN = 'review-2b'
$env:AUDIT_CACHE_MODE = 'after'
$env:AUDIT_INSTRUMENT = '1' # plain: 0، فقط برای 2b
$env:AUDIT_EDITOR = 'template' # page با پنج بلوک مشترک
$env:AUDIT_BLOCKS = '12'
$env:AUDIT_MODE = 'unchanged' # text / media
php -d memory_limit=512M vendor/phpunit/phpunit/phpunit --configuration phpunit.xml --do-not-cache-result output/save-performance-audit/SavePerformanceAuditTest.php
node output/save-performance-audit/phase2/inspector-client-test.mjs
python output/save-performance-audit/phase2/compare.py
```

`compare.py` پوشه‌های ثابت `phase1`، `final-2a`، `final-2b` و `final-plain` را می‌خواند؛ پوشه review جدید را خودکار وارد مقایسه نهایی نمی‌کند. [run-manifest.json](phase2/run-manifest.json) hash سورس و ۲۷ فایل اندازه‌گیری منتخب و حالت اجرای آن‌ها را ثبت می‌کند. اندازه‌گیری memory جداگانه با `AUDIT_MEMORY=1` انجام می‌شود و برای مقایسه زمان محصول استفاده نشود. ابزار browser فقط fixture محلی و loopback دارد و جزو کد deploy نیست.

سرویس محلی fixture در پایان متوقف شد. پاک‌سازی خودکار پروفایل headless موقت با پیام `blocked by policy` رد شد؛ پوشه `phase2/browser/chrome-profile` باقی مانده و جزو خروجی لازم برای deploy نیست. پروفایل عادی Chrome هدف پاک‌سازی نبود.
