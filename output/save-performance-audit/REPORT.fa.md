# ممیزی عملکرد Save در King CMS

تاریخ: ۲۰۲۶/۱۲/۱۶، منطقه زمانی Asia/Tehran. نسخه مخزن: `5974d3a923ffef80099fd33e9cee093b7beb3d8d`.

**نتیجه اصلی:** کندی شدید Template Editor در بازتولید محلی عمدتاً از بازسازی مکرر schema فرم، به‌ویژه در مرحله dehydration فیلدهای مخفی، ناشی می‌شود. عامل دوم، رندر تمام inspectorهای بلوک‌ها و ارسال HTML حجیم است. زمان Normalizerها، Publication Validator و نوشتن دیتابیس در این نمونه بسیار کوچک‌تر است.

این نتیجه درباره کد و snapshot محلی اندازه‌گیری شده است. روی Production درخواست Save اجرا نشد، دیتابیس آن خوانده یا تغییر داده نشد و تطابق نسخه مستقر با این commit تأیید نشده است. بنابراین علت غالب در این کد اثبات شده؛ وجود عامل اضافه در Production، مثل lock، I/O یا صف PHP-FPM، رد نشده است.

**دامنه و روش اندازه‌گیری**

- هیچ فایل موجود در سورس، vendor، تنظیمات یا معماری تغییر نکرد. فقط ابزار و گزارش در همین پوشه `output/save-performance-audit/` ایجاد شد. در پایان `git diff --exit-code` بدون اختلاف بود.
- runtime واقعی: PHP 8.4.23؛ Laravel **11.54.0**؛ Filament **3.3.52**؛ Livewire **3.8.0**؛ Spatie Media Library **11.23.0**. مقدار `Application::VERSION` نیز Laravel 11.54.0 را تأیید می‌کند. **vendor محلی با composer.lock هماهنگ نیست**؛ lock نسخه‌های Laravel 13.46.0، Filament 3.3.62، Livewire 3.8.14 و Media Library 11.23.17 را مشخص می‌کند. زمان‌های این گزارش متعلق به نسخه‌های نصب‌شده‌اند و benchmark نسخه lock محسوب نمی‌شوند. این اختلاف باید در تطبیق با Production بررسی شود؛ در این مأموریت هیچ install/update انجام نشد. نسخه‌ها و hash فایل‌های کلیدی در [versions.json](versions.json) ثبت شده‌اند.
- مقایسه خواندنی با source رسمی Filament در commit ثبت‌شده lock، `bb2df090b9b634e1b743910b7ab15e43cfd67213`، نشان داد سازوکار کلیدی همچنان وجود دارد: [getBlocks و پیمایش child container در Builder](https://github.com/filamentphp/forms/blob/bb2df090b9b634e1b743910b7ab15e43cfd67213/src/Components/Builder.php#L814)، [جست‌وجوی root برای فیلد غیرdehydrated](https://github.com/filamentphp/forms/blob/bb2df090b9b634e1b743910b7ab15e43cfd67213/src/Components/Concerns/HasState.php#L159) و [hasDehydratedComponent بازگشتی](https://github.com/filamentphp/forms/blob/bb2df090b9b634e1b743910b7ab15e43cfd67213/src/Concerns/HasState.php#L75). این تطبیق، شاهد تداوم مسیر است؛ به‌معنای برابری تمام کد یا زمان اجرا نیست. Builder نسخه lock همچنین رسیدگی به unsafe keys اضافه دارد.
- پایگاه داده فقط SQLite `:memory:` بود؛ پیش از migration و هر write، نام محیط و اتصال با assertion بررسی شد. تمام رکوردها و Revisionها با پایان هر فرایند از بین رفتند. وابستگی جدیدی نصب نشد و suite عمومی اجرا نشد.
- داده مبنا: snapshot موجود [template-6-source.json](../services-template-6-draft-12/template-6-source.json)، قالب خدمات `service_index` با شش بلوک: Hero، سه Feature Grid، Text Image و `template_content_grid`. برای اندازه‌های متفاوت، از همین بلوک‌ها نمونه ساخته شد؛ شناسه‌ها فقط در دیتابیس حافظه‌ای جدید شدند. نسخه ۱۲بلوکی، دو تکرار از همین ترکیب است.
- مقصدهای Page/Form موجود در snapshot با رکوردهای مصنوعی منتشرشده بازسازی شدند تا Validation واقعی عبور کند. یک Save موفق اولیه برای canonical baseline انجام شد؛ سپس Save دوم اندازه‌گیری شد. خطاهای validation بررسی شدند؛ تغییر متن و رسانه نیز در رکورد ذخیره‌شده assert شدند. بدون تغییر، Revision جدید ساخته نشد؛ تغییر متن و رسانه هر کدام یک Revision ساختند.
- درخواست واقعیِ تست HTTP به `/livewire/update` با snapshot امضاشده، `updates` و `calls.save` ارسال شد؛ hydration، فراخوانی Save، validation، persistence، render و ساخت JSON پاسخ اجرا شدند. از مرورگر واقعی استفاده نشد؛ middlewareهای احراز هویت و CSRF در شرایط Production، شبکه و DOM morph در این عدد اندازه‌گیری نشده‌اند. هیچ bypass اختصاصی برای validation یا authorization به harness افزوده نشد؛ محدودیت‌های معمول محیط تست Laravel برقرارند.
- profiler با parser از پیش نصب‌شده، فقط تعریف کلاس‌ها را در حافظه فرایند تست با زمان‌سنج و شمارنده می‌پوشاند؛ فایل‌های اصلی دست‌نخورده‌اند. زمان migration، boot، mount اولیه و Save آماده‌سازی در عدد Save نیست. اجرای جداگانه بدون این instrumentation هم کندی را بازتولید کرد.
- اعداد، نمونه‌های محدود محلی‌اند، نه میانگین، p95 یا SLA. ویوهای کامپایل‌شده گرم هستند. در اجرای بدون instrumentation، اجرای نهایی رسانه و Page، cacheهای درخواستِ رسانه پس از آماده‌سازی reset شدند؛ در نمونه‌های اولیه ممکن است گرم مانده باشند. این تفاوت چند کوئری را توضیح می‌دهد؛ هزینه اصلی schema همچنان برقرار است.
- تعداد و زمان SQL از `DB::listen / QueryExecuted` است؛ دستورهای کنترلی مستقیم PDO مثل BEGIN/COMMIT و زمان برقراری اتصال، لزوماً query جداگانه در این شمارنده نیستند. زمان کل persistence مرز تراکنش را هم در بر می‌گیرد.
- اندازه Request/Response تعداد بایت JSON بدنه بدون compression و header است، نه ترافیک اندازه‌گیری‌شده روی سیم. Snapshot کامل همراه patch ارسال می‌شود؛ کوچک بودن تغییر، فرم را کوچک نمی‌کند.

**اندازه‌گیری سناریوها**

| ویرایشگر / سناریو | بلوک | کل Save، ms | تعداد SQL | مجموع SQL، ms | Request، byte | Response، byte | ساخت schema |
|---|---:|---:|---:|---:|---:|---:|---:|
| Template، بدون تغییر | ۱ | 1,448.52 | 76 | 5.96 | 6,666 | 357,250 | 63 |
| Template، بدون تغییر | ۶ | 21,313.80 | 1,225 | 100.12 | 40,664 | 2,933,882 | 1,201 |
| Template، تغییر یک متن Hero | ۶ | 22,058.09 | 1,240 | 110.18 | 40,753 | 2,933,469 | 1,213 |
| Template، انتخاب تصویر موجود برای Hero | ۶ | 20,174.70 | 1,244 | 97.63 | 40,779 | 2,934,272 | 1,213 |
| Template، بدون تغییر | ۱۲ | 74,987.69 | 4,315 | 360.04 | 79,168 | 5,734,664 | 4,273 |
| Template، بدون instrumentation | ۶ | 21,807.82 | 1,229 | 108.56 | 40,664 | 2,933,882 | اندازه‌گیری نشد |
| Page Builder، بدون تغییر | ۵ | 4,915.97 | 41 | 4.20 | 40,302 | 2,904,398 | مسیر Template فراخوانی نشد |

Page Builder از پنج بلوک مشترک اول snapshot استفاده می‌کند؛ بلوک legacy مخصوص Template در آن قرار نگرفت. مقایسه Page با Template آزمایش با ترکیب کاملاً یکسان نیست. بااین‌حال نبود factory پویا و باقی ماندن هزینه dehydration و HTML حجیم در آن مشخص است.

تغییر متن/رسانه عامل چندثانیه‌ای اضافه‌ای نشان نداد؛ در هر سه حالت شش‌بلوکی، همان پردازش تقریباً کامل فرم اجرا می‌شود. اختلاف چندثانیه‌ای میان نمونه‌ها برای رتبه‌بندی متن و رسانه کافی نیست. انتخاب رسانه در این آزمایش، انتخاب یک رسانه موجود محلی بود؛ upload، conversion، کتابخانه بزرگ و ذخیره‌ساز remote اندازه‌گیری نشدند.

**تفکیک مرحله‌ها — تغییر یک متن در قالب شش‌بلوکی**

| مرحله | زمان، ms | توضیح |
|---|---:|---|
| بازسازی component از snapshot | 18.57 | شامل hydration پراپرتی‌ها، 17.75 ms |
| اعمال patch و hook تغییر | 175.05 | پیش از Save |
| `EditRecord::save()` | 18,983.19 | شامل مراحل فرم و persistence زیر |
| `Form::getState()` | 18,969.94 | تقریباً تمام هزینه متد Save |
| validation فرم | 798.57 | زیرمجموعه getState |
| hookهای قبل dehydration | 181.93 | زیرمجموعه getState |
| `dehydrateState()` | 17,383.09 | زمان بیرونی؛ recursion دوبار جمع نشده است |
| mutation داده dehydrated | 260.51 | شامل canonicalization Action Picker |
| ذخیره روابط فرم | 173.21 | پیمایش فرم، حتی بدون رابطه جدید |
| بارگذاری مجدد روابط | 172.45 | پیمایش مجدد فرم |
| `BlockEditorSaveManager::prepare()` | 0.95 | کل blocks |
| `TemplatePublicationValidator::validate()` | 0.52 | قالب منتشرشده خدمات |
| `PagePersistence::updateTemplate()` | 10.70 | تراکنش، guard، update، fresh و Revision |
| guard رسانه | 5.68 | داخل persistence؛ زمان مستقل قابل جمع نیست |
| ثبت/مقایسه Revision | 2.98 | داخل persistence |
| رندر مجدد component | 2,842.52 | HTML فرم و inspectorها |
| ساخت snapshot پاسخ | 2.66 | شامل serialization پراپرتی‌ها |
| کل HTTP در harness | 22,058.09 | با routing، hookها و JSON پاسخ |

ردیف‌های تو در تو قابل جمع با والد نیستند؛ مثلاً schemaسازی داخل زمان getState و dehydration است. زمان باقی‌مانده بیرون مراحل اصلی حدود ۳۶ ms است. در نمونه بدون تغییر نیز schemaسازی 16,759.58 ms، حدود ۷۹٪ کل درخواست، و رندر 3,237.51 ms بود. خود persistence آن نمونه فقط 7.77 ms طول کشید.

**علت اصلی و زنجیره دقیق فراخوانی**

```text
Browser: Livewire commit (snapshot + updates + calls.save)
  → web middleware / LogLivewireRequests
  → Livewire HandleRequests::handleUpdate
  → HandleComponents::fromSnapshot / hydrate / updateProperties
  → Filament EditRecord::save / authorizeAccess
  → Form::getState
      → validate / beforeDehydrate
      → dehydrateState
          → فیلد hidden یا غیرdehydrated
          → rootContainer::hasDehydratedComponent(statePath)
          → پیمایش مجدد درخت و Builder child containers
          → Builder::getBlock → getBlocks → schema closure
          → TemplateResource::blockDefinitions → ساخت دوباره schemaها
      → mutateDehydratedState / ActionPicker::dehydrate
      → saveRelationships / loadStateFromRelationships
  → EditTemplate::mutateFormDataBeforeSave
      → SaveManager::prepare → hydrateV2 → normalize + identity
      → validateTemplatePublication
  → PagePersistence::updateTemplate
      → transaction → lock template → GuardsBlockMediaReferences::save
      → lock referenced media → Eloquent update/events
      → fresh → RevisionService → commit
  → notification / rememberData
  → Livewire render → dehydrate hook → snapshot → JSON response
  → Browser receive / Livewire DOM morph / Alpine & editors
```

مسئولیت‌های اصلی و محل شاهد:

| فایل / متد | شاهد و نقش |
|---|---|
| [TemplateResource::form](../../app/Filament/Resources/TemplateResource.php#L110) و [blockDefinitions](../../app/Filament/Resources/TemplateResource.php#L502) | `blocks(fn ... blockDefinitions(...))` هر بار schema انواع مجاز و موجود را تازه می‌سازد؛ محدود به نوع بلوک در حال بررسی نیست. انواع legacy نیز ساخته و سپس filter می‌شوند. |
| [Builder::getBlocks/getChildComponentContainers](../../vendor/filament/forms/src/Components/Builder.php#L876) | برای هر بلوک `hasBlock()` و `getBlock()`، هر کدام از مسیر `getBlocks()` عبور می‌کنند؛ containerها clone می‌شوند. |
| [HasChildComponents::getChildComponents](../../vendor/filament/forms/src/Components/Concerns/HasChildComponents.php#L39) | schema closure بدون cache ارزیابی می‌شود. |
| [Component HasState::dehydrateState](../../vendor/filament/forms/src/Components/Concerns/HasState.php#L173) و [Container hasDehydratedComponent](../../vendor/filament/forms/src/Concerns/HasState.php#L81) | برای statePath یک فیلد غیرdehydrated، جست‌وجو از ریشه آغاز می‌شود تا وجود component دیگری با همان مسیر بررسی شود؛ این رفتار حفظ state را تأمین می‌کند، ولی factory پویا را بارها تحریک می‌کند. |
| [block-builder-editor.blade.php](../../resources/views/filament/forms/components/block-builder-editor.blade.php#L43) | همه inspectorها و گروه‌های Content/Design/Advanced در loop رندر می‌شوند؛ `x-show` فقط نمایش مرورگر را کنترل می‌کند. انتخاب یک بلوک مانع تولید HTML سایر بلوک‌ها نیست. |

برای شش بلوکِ بدون تغییر، `blockDefinitions` و `getBlocks` هر کدام ۱۲۰۱ بار، `BlockRegistry::find` تعداد ۶۱۳۰۹ بار و `AbstractBlock::filamentBlock` تعداد ۹۶۰۸ بار اجرا شدند؛ متد اخیر فقط ساختار هشت نوعی را که از آن ارث می‌برند می‌شمارد، نه کل تعریف‌های inline و overrideشده. این شمارش‌ها مربوط به یک درخواست اندازه‌گیری‌شده‌اند، نه mount و آماده‌سازی.

دو برابر شدن ترکیب شش‌بلوکی، تعداد factory را ۳٫۵۶ برابر و زمان را حدود ۳٫۵ برابر کرد. این با اسکن‌های تکراری درخت در برابر افزایش فیلدهای hidden سازگار است؛ رشد مشاهده‌شده فراتر از خطی است. هزینه اصلی، تکرار ساخت objectهای schema در PHP است، نه حجم JSONِ خود snapshot یا زمان SQL.

**Normalizerها، Validation و Action Referenceها**

- [BlockEditorHydrator::hydrateV2](../../app/CMS/Blocks/BlockEditorHydrator.php#L32) در Save تمام بلوک‌ها را می‌بیند، normalizerهای registry را resolve می‌کند، خروجی canonical را محدود و IDها را بررسی می‌کند. patch کوچک، این مرز را محدود به بلوک تغییرکرده نمی‌کند. `hydrateV2` در `mutateFormDataBeforeFill` برای load هم وجود دارد؛ در Save مورد اندازه‌گیری، فراخوانی آن یک بار بود و load اولیه در زمان Save حساب نشد.
- [Publication Validator](../../app/CMS/Templates/TemplatePublicationValidator.php#L19) برای targetهای مقررِ منتشرشده، schema version، template، view، قابلیت context، block ID و canonical بودن را بررسی می‌کند. [trait فراخواننده](../../app/Filament/Resources/Concerns/ValidatesTemplatePublication.php) برای همه نوع‌های Template این مرحله را اجرا نمی‌کند. خدمات مورد بررسی مشمول آن است.
- در هر Save شش‌بلوکی: HeroDataNormalizer **۱ بار**؛ FeatureGridDataNormalizer **۶ بار**، یعنی دو بار برای هر یک از سه بلوک؛ TextImageDataNormalizer **۲ بار**. جمع **۹ فراخوانی واقعی DataNormalizer** و حدود 0.71 ms برای حالت بدون تغییر. متدهای wrapper بلوک و DataNormalizer یک عملیات واحدند و دوبار در این جمع شمرده نشده‌اند.
- HeroBlock قرارداد `BlockNormalizer` را پیاده نمی‌کند؛ بنابراین Publication Validator آن را دوباره normalize نمی‌کند. `template_content_grid` نیز استثنای legacy است. «همه بلوک‌ها دقیقاً دوبار normalize می‌شوند» گزاره صحیحی نیست. در نمونه ۱۲بلوکی مجموع ۱۸، و در Page پنج‌بلوکی مجموع ۵ فراخوانی بود.
- validation ساختاری فرم نزدیک 0.8 s هزینه دارد؛ بخش زیادی از آن هم پیمایش componentهاست. [ActionPickerService::validationMessage](../../app/CMS/Actions/Filament/ActionPickerService.php#L127) و [ReferenceTargetPicker](../../app/CMS/Actions/Filament/ReferenceTargetPicker.php#L25) هر دو availability یک مقصد را بررسی می‌کنند؛ سپس label هنگام render دوباره resolve می‌شود. در نمونه پایه، همان Page سه SELECT مشابه و همان Form دو exists و یک label lookup داشت. این تکرار واقعی و قابل افزایش با تعداد referenceهاست.
- `ActionDestinationValidator` و adapterهای canonicalization دوباره کار می‌کنند، ولی هزینه محلی آن‌ها کوچک است. URL سفارشی از نظر ساختار بررسی می‌شود؛ برای اعتبارسنجی به URL خارجی HTTP زده نمی‌شود. مسیر Save از resolverهای انتخاب/availability داخلی استفاده می‌کند؛ اجرای عمومی تمام runtime resolverهای دکمه‌ها در آن مشاهده نشد.

**SQL، Media Usage، تراکنش و Eventها**

| موضوع | یافته |
|---|---|
| تفسیر تعداد SQL | در نمونه پایه ۱۲۱۳ از ۱۲۲۵ کوئری مربوط به settings بود. `SettingsService::requestCacheEnabled()` در `runningUnitTests()` عمداً false است. این تعداد را نباید N+1 اثبات‌شده Production دانست؛ محیط عادی cache درون‌درخواست دارد. حتی با این کوئری‌ها مجموع SQL فقط 100.12 ms بود. |
| SQL غیرsettings | پایه: ۱۲ کوئری؛ تغییر متن: ۱۵؛ رسانه نهایی: ۱۹؛ Page: ۲۰. اختلاف شامل fresh، lookup، guard، Revision و cache سرد رسانه است. query SQL و hash bindings بدون افشای مقدار در فایل‌های نتیجه ثبت شده‌اند. |
| بدون تغییر | update SQL و Revision جدید در نمونه canonical پایه ایجاد نشد، اما validation، dehydration، scan رسانه، fresh، خواندن آخرین Revision و render همچنان اجرا شدند. صرف جلوگیری از UPDATE مشکل اصلی را حل نمی‌کند. |
| Model Events / Observers | Template و Page observer اختصاصی پرهزینه یا listener مربوط به Sitemap ندارند. [GuardsBlockMediaReferences::save](../../app/Models/Concerns/GuardsBlockMediaReferences.php#L12) override مستقیم save و تراکنش است. در اجرای رسانه، Template یک saving/updating/updated/saved و Revision یک create داشت؛ هیچ update به مدل Media انجام نشد. حتی Save بدون dirty بودن هم می‌تواند saving/saved را dispatch کند. |
| Media Usage قالب | Template از `HasSharedMediaUsages` استفاده نمی‌کند؛ Save آن `media_usages` را پاک/بازسازی نمی‌کند. IDهای داخل blocks توسط guard خوانده و lock می‌شوند. اسکن سراسری dependencyهای حذف رسانه، بخشی از Save عادی Template نیست. |
| Media Usage برگه | [EditPage::afterSave](../../app/Filament/Resources/PageResource/Pages/EditPage.php#L368) همیشه `syncFeaturedImage()` را اجرا می‌کند. [پیاده‌سازی](../../app/Filament/Resources/Concerns/UsesMediaLibraryImages.php#L72) برای ID عادی حتی با انتخاب ثابت، delete/create usage و clear legacy collection دارد؛ sentinel حفظ رسانه legacy استثناست. برای مقدار خالی هم delete/clear اجرا می‌شود. در نمونه بدون تصویر، این مسیر انجام شد ولی غالب نبود. |
| Hero media lookup | [HeroMediaResolver::resolveSourceId](../../app/CMS/Blocks/Hero/HeroMediaResolver.php#L15) تمام collection رسانه را با `get()` می‌گیرد و برای URLهای متفاوت scan می‌کند. cache scoped از query برای هر URL جلوگیری می‌کند، ولی هزینه تقریباً متناسب با تعداد رسانه × URL متفاوت باقی می‌ماند. در نمونه نهایی انتخاب رسانه فقط یک asset داشت و هزینه آن کوچک بود. |
| فهرست رسانه | [UsesMediaLibraryImages::mediaLibraryImageItems](../../app/Filament/Resources/Concerns/UsesMediaLibraryImages.php#L16) تمام تصاویر قابل استفاده را می‌گیرد؛ `isReusableImage()` برای هر مورد `Storage::exists` دارد. cache استاتیکِ کلاس‌ها از بارگیری مجدد در همان کلاس جلوگیری می‌کند، ولی یک cache مشترک میان همه مصرف‌کنندگان نیست. storage remote می‌تواند این مسیر را به I/O خارجی تبدیل کند؛ محیط Production و کتابخانه بزرگ در این ممیزی اندازه‌گیری نشد. |
| Template transactions | [PagePersistence::updateTemplate](../../app/CMS/Application/Pages/PagePersistence.php#L68) ابتدا Template را `lockForUpdate()` می‌کند؛ guard داخل آن تراکنش تو در تو و lock مرتب‌شده رسانه‌ها دارد؛ Revision تا قبل از commit ثبت می‌شود. سه attempt مجاز است، نه اینکه هر Save سه بار اجرا شود. |
| Page transactions | [EditPage::handleRecordUpdate](../../app/Filament/Resources/PageResource/Pages/EditPage.php#L261) یک transaction و SELECT قفل‌دار دارد و [PagePersistence::update](../../app/CMS/Application/Pages/PagePersistence.php#L26) همان Page را دوباره داخل transaction قفل می‌کند؛ guard لایه دیگری است. این قفل دوم تکراری است، ولی زمان persistence محلی فقط 5.12 ms بود. |
| اندازه‌گیری lock | SQLite حافظه‌ای انتظار lock و رفتار InnoDB را بازتولید نمی‌کند؛ هیچ نتیجه‌ای درباره lock wait واقعی Production ادعا نمی‌شود. Panel فعلی `databaseTransactions()` را فعال نکرده؛ در کد موجود، زمان طولانی getState قبل از transaction persistence است. |
| Revision | [RevisionService](../../app/Services/Revisions/RevisionService.php#L63) snapshot و checksum را مقایسه می‌کند؛ اولین ذخیره baseline می‌سازد، ذخیره بدون تغییر پس از baseline Revision تازه نمی‌سازد. هنگام تغییر، max revision و INSERT اضافه می‌شوند. این عملیات برای history لازم است و در نمونه علت اصلی نیست. |

**Cache، Sitemap، jobها و پاسخ مرورگر**

در زنجیره Save Template/Page، invalidation فراگیر cache یا بازسازی Sitemap پیدا نشد. [SitemapService::urls](../../app/Services/SitemapService.php#L26) با درخواست Sitemap اجرا می‌شود؛ listener روی Save این دو مدل برای آن ثبت نشده است. بنابراین هزینه Sitemap به این Save نسبت داده نمی‌شود.

در اجرای نهایی رسانه و Page هیچ رویداد `JobProcessing` دیده نشد؛ queue تست `sync` بود. `Http::preventStrayRequests()` و `assertNothingSent()` نیز در اجراهای نهایی عبور کردند. این شاهد به Laravel HTTP client و queue instrumentشده محدود است؛ source review مسیر فراخوانی، cURL یا shell خارجی دیگری برای Save عادی پیدا نکرد. انتخاب رسانه موجود، upload/conversion رسانه را اجرا نمی‌کند.

Page Builder مسیر اضافه [SessionHistory::capture](../../app/Services/EditorHistory/SessionHistory.php#L41) در `updatedData` و `dehydrate` دارد؛ داده کامل encode/decode و برای مقایسه بررسی می‌شود. در نمونه پنج‌بلوکی بدون تغییر، capture فقط حدود 1.16 ms بود. با تاریخچه پر و cache remote این عدد قابل تعمیم نیست. `EditPage::boot/dehydrate` همچنین query listener، نگهداری bindings، محاسبه duplicateها و چند log دارد؛ این instrumentation موجود فقط Page است، نه علت مشترک Template. harness برای ایزوله کردن زمان، خروجی logger را null کرده بود؛ هزینه دیسک log Production در اعداد نیست.

رندر پس از Save برای نمونه شش‌بلوکی حدود ۲٫۸ تا ۳٫۲ ثانیه بود. HTML پاسخ به‌تنهایی حدود 2,715,479 بایت است، در حالی که snapshot پاسخ حدود 35,190 بایت است. در حالت ۱۲بلوکی HTML به 5,310,572 بایت رسید. Livewire برای render معمول، HTML کامل component را در `effects.html` قرار می‌دهد؛ این کد مسیر `skipRender()` ندارد و پس از Save نیز `form->fill()` کامل اختصاصی فراخوانی نمی‌کند. مسئله، ساخت دوباره schema طی پیمایش و سپس render معمول Livewire است، نه refill صریح کل فرم بعد از Save.

مرحله مرورگر شامل دانلود بدنه، JSON parse، DOM morph، Alpine، RichEditor و listenerهاست. هزینه آن اندازه‌گیری نشد، اما تعداد زیاد inspectorهای پشت `x-show` و HTML چندمگابایتی، عامل قابل دفاع برای تأخیر اضافه در شبکه و UI است. این قسمت باید با trace واقعی مرورگر تأیید شود.

یک محدودیت عملی دیگر: اجرای اولیه با memory_limit پیش‌فرض CLI برابر 128 MiB هنگام render به OOM خورد. اجراهای موفق با سقف موقت 512 MiB انجام شدند و peak کل فرایند شش‌بلوکی حدود 132–136 MiB و ۱۲بلوکی 172 MiB بود؛ peak شامل boot، mount و baseline هم هست، نه فقط Save. limit سرویس Production بررسی نشده و memory به‌عنوان علت قطعی Production معرفی نمی‌شود.

**پیشنهادها به ترتیب اولویت — صرفاً طرح، هیچ‌کدام اجرا نشده‌اند**

| اولویت | اقدام پیشنهادی | اثر مورد انتظار و شاهد | ریسک برای معماری Freeze‌شده |
|---|---|---|---|
| P0 | جلوگیری از بازسازی schemaهای یکسان در یک درخواست/نمونه Builder، با factory cache محدود و clone صحیح containerها | بیشترین اثر؛ در نمونه پایه 16.76 s داخل factory و در متن 17.38 s در dehydration مصرف شد. این زمان‌ها بودجه هدف هستند، نه وعده کاهش دقیق. | متوسط: cache باید target، انواع موجود، context/editor flags و تغییر نوع را پوشش دهد. component دارای state، model یا closure نباید بین درخواست‌ها یا کاربران مشترک شود. schema انواع قدیمی موجود باید حفظ شود. تغییر vendor یا دورزدن hidden-state rules پیشنهاد نمی‌شود. |
| P1 | کوچک کردن render inspectorها و mount کنترل‌شده محتوای UI بلوک انتخابی، با حفظ state و validation تمام سند | کاهش حدود ۲٫۸–۳٫۲ s رندر محلی و پاسخ نزدیک ۳ MB؛ مرورگر نیز احتمالاً سبک‌تر می‌شود. پس از P0 این سهم غالب‌تر خواهد شد. | متوسط تا زیاد: active selection فعلاً Alpine است؛ lazy شدن نباید فیلدهای ذخیره‌نشده، hidden data، Action Picker، uploads یا خطاهای بلوک غیرفعال را حذف کند. |
| P2 | lookupهای reference درون یک درخواست batch/memoize شوند؛ media index یک‌باره و pagination برای pickerها بررسی شود | حذف بررسی تکراری Page/Form؛ مهار رشد کتابخانه رسانه و `Storage::exists`. در fixture کوچک اثر مستقیم کم است. | کم تا متوسط: کلید cache باید publication، actor/context و null/ناموجود را درست تفکیک کند. lock و بررسی وجود رسانه هنگام write باید باقی بماند؛ ambiguous URL match نباید به اولین نتیجه تبدیل شود. |
| P3 | حذف قفل/خواندن تکراری Page با نگه داشتن یک مرز persistence و کوتاه نگه داشتن transaction | اثر کوچک در اندازه‌گیری فعلی؛ ممکن است در contention مفید باشد. | متوسط: retry، serialization رسانه/حذف، atomic Revision و تضمین concurrency نباید تضعیف شوند. بدون شاهد Production بازطراحی transaction اولویت ندارد. |
| P4 | syncFeaturedImage فقط در صورت تغییر انتخاب مؤثر؛ پرهیز از کارهای زائد پس از canonical no-op؛ بازبینی logهای تشخیصی موجود | کاهش delete/create usage، خواندن و I/O غیرضروری؛ اثر مستقیم کوچک در نمونه فعلی. | کم تا متوسط: baseline Revision، حفظ legacy media، rollback و ثبت رخداد معتبر باید باقی بمانند. صرف raw-state comparison پیش از Validation مناسب نیست. |
| P5 | ادغام یا reuse نتیجه Normalizer فقط در همان مرز معتبر و همان داده، در صورت نیاز بعدی | حذف چند فراخوانی واقعی ولی صرفه‌جویی فعلی در حد زیر چند ms؛ اولویت عملکردی پایین. | متوسط تا زیاد: Publication Validator نباید canonical بودن را کورکورانه فرض کند؛ ID repair، legacy migration و frozen-region integrity نباید تغییر کنند. Normalizer بلوک‌های خارج scope را نمی‌توان بدون قرارداد کنار گذاشت. |

برای تأیید نهایی Production، یک trace خواندنی از Save واقعی مدیر کافی است: `Waiting/TTFB`، `Content Download`، طول بدنه‌ها، فاصله response تا پایان morph، زمان درخواست در middleware موجود، SQL/lock wait و مشخصات deployment همان درخواست. این ممیزی به‌جای ایجاد Save روی Production، محدودیت اندازه‌گیری آن را صریح نگه داشته است. تغییر معماری، خاموش‌کردن Validation/امنیت، نصب profiler یا job جدید برای نتیجه فعلی لازم نیست.

**فایل‌های قابل بازبینی و بازتولید**

- [summary.json](summary.json): مرحله‌ها، شمارنده‌ها، دسته‌بندی SQL، رویدادها و نام فایل هر نمونه.
- [measurements.md](measurements.md): جدول ماشینی اندازه‌گیری‌ها؛ عدد شمارنده در اجرای plain اندازه‌گیری نشده است.
- `result-*.json`: زمان‌های inclusive/self/outermost، SQLهای بدون مقدار bindings و hash هر مجموعه bindings. زمان‌های recursive inclusive را با هم جمع نکنید. instrumentation رویدادها فقط در نمونه‌های نهایی رسانه و Page فعال بود.
- [SavePerformanceAuditTest.php](SavePerformanceAuditTest.php) و [profile-bootstrap.php](profile-bootstrap.php): harness محدود و profiler فقط در حافظه.

اجرای اختیاری از ریشه مخزن، با تنظیمات تست موجود؛ پیش از migration، اتصال حافظه‌ای assert می‌شود:

```powershell
$env:AUDIT_BLOCKS = '6'
$env:AUDIT_MODE = 'unchanged' # text / media نیز قابل استفاده‌اند
$env:AUDIT_EDITOR = 'template'
$env:AUDIT_INSTRUMENT = '1' # برای اجرای بدون instrumentation: 0
php -d memory_limit=512M vendor/phpunit/phpunit/phpunit --configuration phpunit.xml --do-not-cache-result output/save-performance-audit/SavePerformanceAuditTest.php
php output/save-performance-audit/summarize.php
```

این دستور پروفایل محلی را دوباره اجرا می‌کند و فایل نتیجه همان سناریو را جایگزین می‌کند. fixture رسانه در زیرپوشه `media` همین پوشه ساخته می‌شود؛ هیچ فایل رسانه اصلی استفاده یا ویرایش نمی‌شود. برای Page فقط پنج بلوک اول fixture مشترک معتبرند. تغییر تعداد/نوع بلوک و حجم کتابخانه، آزمایش جدید محسوب می‌شود.
