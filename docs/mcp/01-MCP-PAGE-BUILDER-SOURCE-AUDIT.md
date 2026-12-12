# King CMS — MCP-0: Source Audit

تاریخ ممیزی: 2026-12-02، Asia/Tehran. مبنا: commit `680a0f764ced59f4ceb6ffe79e1a1a3b9d506880` و Working Tree پاک در شروع. این سند وضعیت سورس است؛ گواهی وضعیت دیتابیس، تنظیمات نصب یا Production نیست.

## نتیجه معماری

King زیرساخت مناسبی برای Adapter فقط‌خواندنی دارد، اما API مستقل و یکپارچهٔ نوشتن Page هنوز ندارد. MCP باید در Application Layer، با DTO و Authorization صریح، به Registry، Normalizer، Runtime و سرویس‌های موجود متصل شود. فراخوانی مستقیم `Page::update()` از Tool، بازسازی فرم Livewire برای ذخیره، یا ساخت Renderer موازی، قرارداد فعلی را حفظ نمی‌کند.

در این ممیزی هیچ پکیجی نصب نشد، Application بوت نشد، Artisan، Migration، Seeder، اتصال دیتابیس، تغییر محتوا، استقرار یا تغییر تنظیمات انجام نشد. بررسی‌ها شامل خواندن سورس/lock/metadata نصب‌شده، PHP CLI، AST و اجرای مستقل متدهای metadata و Normalizer روی ورودی خالی بود. Validator فوتر فقط در Container حافظه‌ای ساخته شد. جزئیات اجرای Probe در کاتالوگ آمده است. آزمون‌های DB اجرا نشده‌اند.

## محیط و وابستگی‌ها

| موضوع | واقعیت و شاهد |
|---|---|
| Laravel | `composer.json`: `^11.0`؛ `composer.lock` و `vendor/composer/installed.json`: **v11.54.0** |
| PHP | نیاز مستقیم پروژه `^8.2`؛ CLI این محیط **8.4.23 NTS**، `C:/php84/php.exe`؛ نسخه PHP وب‌سرور/Production بررسی نشد |
| حد عملی lock فعلی | تعدادی Symfony 8.1، از جمله clock/css-selector/event-dispatcher/string/translation، در همین `composer.lock` نیاز `PHP >=8.4.1` دارند. بنابراین root constraint برابر `^8.2` به‌معنی قابل نصب بودن lock فعلی روی PHP8.2 نیست؛ CLI8.4.23 شرط را تأمین می‌کند |
| Filament | نیاز `^3.2`؛ lock و vendor: **v3.3.52**؛ Livewire **v3.8.0** |
| Media | `spatie/laravel-medialibrary` **11.23.0**، پلاگین Filament **3.3.52**؛ مدل سفارشی `App\Models\Media` |
| دیگر نیازهای مستقیم | `barryvdh/laravel-dompdf ^3.1` (3.1.2)، `chrome-php/chrome ^1.16` (1.16.1)، `khaled.alshamaa/ar-php ^7.0` (7.0.0)، `laravel/tinker ^2.9` (2.11.1)، `mokhosh/filament-jalali 3.5.0`، `phpoffice/phpspreadsheet ^3.3` (3.10.7)، `spatie/laravel-pdf ~2.13.1` (2.13.1) |
| Development | Faker، Pint، Sail، Mockery، Collision و PHPUnit؛ مقادیر constraint در `composer.json`؛ وجودشان مجوز اجرای ابزار توسعه از MCP نیست |
| Extensions | `php -m`: `json`, `mbstring`, `pdo_mysql`, `pdo_sqlite`, `intl`, `curl`, `fileinfo`, `gd` و موارد دیگر موجود؛ برای FPM/وب تأیید نشده |
| Frontend | `package.json`: Vite 5، Tailwind 3.4، Laravel Vite plugin، Three؛ این ممیزی build اجرا نکرد |
| API | `bootstrap/app.php::withRouting()` فقط web/console/health را ثبت می‌کند. فایل `routes/api.php` یا API عمومی مدیریت محتوا وجود ندارد. JSON endpointهای عملیاتی وب وجود دارند؛ معادل API امن Page Builder نیستند |
| Sanctum / Passport | در require، lock، vendor metadata، guardها و `User` موجود نیستند؛ `HasApiTokens` ندارد |
| AI/MCP | پکیج، `routes/ai.php`، Server/Tool یا سرویس AI/MCP در سورس/lock یافت نشد؛ connectorهای محیط چت جزو King نیستند |

### سازگاری پکیج رسمی Laravel MCP

سازگاری **وابسته به نسخه** است. نتیجه را از عنوان مستندات Laravel 11 یا نتیجهٔ cacheشدهٔ جستجو استنتاج نکنید؛ در این بررسی، محتوای تازهٔ فایل رسمی با snippet جستجو تفاوت داشت.

| نسخه رسمی بررسی‌شده | نتیجه برای این Repository |
|---|---|
| `laravel/mcp v1.3.0` | **ناسازگار با Laravel 11.54.0**؛ نیاز به Illuminate `^12.41.1\|^13.0` دارد. نیاز PHP `^8.2` به‌تنهایی کافی نیست. [composer.json نسخه v1.3.0](https://raw.githubusercontent.com/laravel/mcp/v1.3.0/composer.json) |
| `laravel/mcp v0.5.0` | **سازگار در سطح constraints بررسی‌شده**: Illuminate `^11.45.3` و PHP `^8.1`؛ dependency آن `illuminate/json-schema ^12.41.1` است. [composer.json نسخه v0.5.0](https://raw.githubusercontent.com/laravel/mcp/v0.5.0/composer.json) |
| `illuminate/json-schema v12.41.1` | با وجود شمارهٔ 12، dependency آن `illuminate/contracts ^10.50.0\|^11.47.0\|^12.40.2` است؛ Laravel 11.54 این شرط را تأمین می‌کند. [سورس رسمی dependency](https://raw.githubusercontent.com/illuminate/json-schema/v12.41.1/composer.json) |

بنابراین «MCP رسمی مطلقاً ناسازگار است» و «آخرین نسخه را می‌توان مستقیم نصب کرد» هر دو نادرست‌اند. مسیر بدون ارتقای framework می‌تواند یک نسخهٔ دقیق از شاخهٔ سازگار باشد؛ انتخاب نسخه و بررسی نگهداری/امنیت آن باید در فاز اجرا و با حل کامل Composer در محیط ایزوله انجام شود. اینجا نصب یا solver آزمایشی اجرا نشد و سازگاری تمام ترکیب‌های transitive یا transport/client تضمین نشده است. پین قدیمی انتخاب خودکار این ممیزی نیست؛ ارتقای framework گزینهٔ جدا با دامنه و regression مستقل است.

مکان `routes/ai.php` و auto-loading آن در [McpServiceProvider v0.5.0](https://raw.githubusercontent.com/laravel/mcp/v0.5.0/src/Server/McpServiceProvider.php) مشخص است؛ آن را با API نسخه‌های دیگر مخلوط نکنید.

## Authentication و Authorization واقعی

- `config/auth.php`: دو guard نشست‌محور `web` و `client` روی provider مدل `User`؛ `web` پیش‌فرض است. هیچ guard توکن MCP وجود ندارد.
- `User::canAccessPanel()` نیازمند `isAdmin() && isActive()` است. `AdminPanelProvider::panel()` از middlewareهای `AuthenticateAdmin`, `AuthenticateAdminSession` و CSRF استفاده می‌کند. مسیر ورود مدیر نیز foundation اختصاصی دارد؛ استفاده از session مدیر به‌عنوان token عمومی MCP مناسب نیست.
- Policyهای CRM، سفارش، ویدئو، catalog و service offering وجود دارند (`app/Policies/`، ثبت catalog در `ShopServiceProvider`). **`PagePolicy`, `TemplatePolicy`, `MediaPolicy` و scopeهای محتوایی MCP پیدا نشدند.** `PageResource` override مجوزهای CRUD ندارد؛ gate سطح panel و رفتار پایهٔ Filament، جایگزین policy مستقل Application نیست.
- `routes/web.php:212` گروه Preview را با `auth` محافظت می‌کند؛ `Admin\PreviewController::authorizePreview():300` فقط `is_admin` را بررسی می‌کند. بررسی Active بودن مشابه panel در این متد نیست. نباید این route را endpoint توکنی آماده معرفی کرد.
- Rate limitهای وب برای auth و عملیات دیگر وجود دارند؛ limiter برای MCP یا سهمیه برحسب Tool موجود نیست.

## چرخهٔ Page از UI تا نمایش

1. `PageResource::form():48`: title/slug/template، `BlockBuilder::make('blocks')`، تصویر شاخص، SEO و انتشار. نامک لازم، unique و حداکثر 255؛ عنوان لازم و حداکثر 255. ساخت slug در callback UI و فقط وقتی خالی است انجام می‌شود.
2. قالب فیلد `Page.template` رشتهٔ `default|landing` است؛ `home` فقط روی رکورد قدیمی پذیرفته/حفظ می‌شود. **این رشته شناسهٔ `Template` model یا BlockTemplate نیست.** انتخاب homepage از `SettingsService::homepagePageId()` است.
3. `ManagesBlockEditorIdentity::mutateFormDataBeforeFill()` با `hydrateV2()` وضعیت فرم را آماده می‌کند؛ شناسه‌های تعمیرشده با خواندن در DB ثبت نمی‌شوند. `usesHeroV2Editor()` اکنون `true` است. comment «future-v2 not connected» در `BlockEditorHydrator` قدیمی است؛ caller واقعی مرجع است.
4. اعتبارسنجی فیلدها از Filament است. `WarnsAboutMultiplePageHeadings::afterValidate()` فقط هشدار می‌دهد؛ چند H1 مانع ذخیره نمی‌شود.
5. `mutateFormDataBeforeCreate/Save()` → `BlockEditorSaveManager::prepare(..., true)` → Normalizerهای Registry + Hero/CTA → هویت یکتا → reconciliation رسانه/selector/stat/social هیرو. جزئیات در [ممیزی مرز نوشتن](03-PAGE-BUILDER-WRITE-BOUNDARY-AUDIT.md).
6. Create از `Filament\Resources\Pages\CreateRecord` ارث می‌برد؛ `CreatePage::afterCreate()` تصویر شاخص را sync می‌کند. Edit در `EditPage::handleRecordUpdate():261` تراکنش، `lockForUpdate`، update و Revision دارد. `afterSave()` تصویر شاخص را جداگانه sync می‌کند.
7. `Page::save()` از trait `GuardsBlockMediaReferences` عبور می‌کند: رسانه‌های ID-based ثبت‌شده را lock و وجود ارجاع‌های تازه را کنترل می‌کند. این guard اعتبارسنجی کل Page/Block نیست.
8. `PageController::show()` فقط `Page::published()` را برحسب slug می‌خواند و `page.blade.php` را همراه `SeoService::forPage()` می‌دهد. صفحهٔ بلوکی از `partials/page-blocks.blade.php` می‌گذرد؛ Registry اولویت دارد و سپس fallback legacy با نام View وجود دارد. type ناشناخته با view موجود می‌تواند رندر شود؛ این رفتار مجوز نوشتن type دلخواه نیست.
9. صفحهٔ بدون بلوک از `content` و تصویر شاخص legacy استفاده می‌کند. اضافه‌کردن اولین بلوک، شاخهٔ نمایش را عوض می‌کند؛ حذف آخرین بلوک می‌تواند محتوای legacy را دوباره نمایان کند.
10. `HomeController::__invoke()` انتخاب homepage تنظیمات/slug قدیمی را جداگانه حل می‌کند. `ContactController` مسیر contact را دارد. `PageResource::publicUrl()` و `Page::resolveNavigationUrl()` برای home/contact استثنا دارند؛ Tool نباید URL را با اتصال رشته‌ها بسازد.

### Schema و publication

| داده | تعریف واقعی |
|---|---|
| `pages` پایه | migration `2026_05_30_000000_create_cms_tables`: id، title، slug unique، content longText nullable، template با default `default`، status رشته index با default `draft`، seo_title، seo_description، seo_keywords، timestamps |
| افزودنی‌ها | `2026_06_11_000000_add_seo_core_fields_to_pages_and_posts`: seo_image nullable، robots_index/follow default true؛ `...000001_add_published_at_to_pages`: timestamp nullable؛ `...000002_add_blocks_to_pages`: JSON nullable |
| متن SEO | migration `2026_06_25_000000_expand_content_text_columns` در MySQL/MariaDB، seo_description را LONGTEXT nullable می‌کند؛ سقف UI همچنان 160 است |
| casts | `Page::casts()`: blocks array، published_at datetime، robots boolean |
| انتشار | UI گزینه‌های `draft\|published\|archived` دارد؛ `scopePublished()` نیازمند status=published و published_at خالی یا <=now است. status enum/check در migration پایه نیست. Publish Action مستقل، approval و job انتشار لازم نیست/وجود ندارد؛ query زمان انتشار را اعمال می‌کند |
| بلوک | array مرتب از `{type, data}`؛ بلوک‌های نرمال‌شده `data.{block_id,schema_version,template,content,settings}` دارند. بلوک‌های inline هنوز فیلدهای flat دارند؛ به اجبار همه را canonical معرفی نکنید |
| شناسه | `BlockIdentityManager::ensureUniqueBlockIds()` ULID معتبر case-insensitive را حفظ و شناسهٔ مفقود/خراب/تکراری را تعمیر می‌کند. Array index و UUID داخلی Builder شناسهٔ پایدار کسب‌وکار نیستند |

### Preview، SEO، history و cache

- Preview Page همان **رکورد ذخیره‌شده** را در `Admin\PreviewController::page()` می‌خواند، `isPreview=true` و `noindex,nofollow` می‌دهد. Preview وضعیت ذخیره‌نشدهٔ Livewire، artifact نسخه‌دار یا URL capability کوتاه‌عمر موجود نیست. بازکردن لینک Preview به‌خودی‌خود draft sandbox ایجاد نمی‌کند.
- `SeoService::forPage():29` عنوان، description، canonical، robots، OG image و WebPage schema را می‌سازد. fallback description از `content` می‌آید، نه استخراج متن بلوک‌ها؛ برای Page بلوکی باید SEO صریح توصیه شود. `seo_title max70`, `seo_description max160`, `seo_keywords max255` محدودیت فرم‌اند؛ تصویر اجتماعی URL و تصویر شاخص رابطهٔ media است.
- `PageRevisionSnapshot::FIELDS` عنوان، slug، content، blocks، template و SEO/robots را شامل می‌شود؛ **status، published_at و تصویر شاخص/media usage را ندارد**. `RevisionService::recordPageSave()` baseline را هنگام اولین update و snapshot بعدی را فقط در تغییر checksum می‌سازد. Create اولیه در hook فعلی Revision نمی‌سازد.
- `EditPage` restore را در فرم اعمال می‌کند و تا Save پایدار نمی‌شود؛ restore status/publication را برنمی‌گرداند. `SessionHistory` و `CacheEditorHistoryStore` undo/redo موقت برحسب user/page/session دارند؛ TTL پیش‌فرض config چهار ساعت، limit 60 و maxBytes شش MiB است. این history با audit trail durable MCP متفاوت است.
- در مسیر Page cache عمومی HTML یا invalidator مخصوص Page پیدا نشد. `SettingsService::$requestCache` cache درون‌پردازشی تنظیمات است و `set()` همان کلید را invalidate می‌کند؛ history نیز cache دارد. `SitemapService::urls()` داده را query می‌کند. حذف cache عمومی/پاک‌سازی سراسری برای MCP پیشنهاد نمی‌شود؛ cache جدید آینده باید scope نصب/مجوز/نسخه داشته باشد. رفتار CDN/production از سورس اثبات نشده است.

## موجودی واقعی بلوک‌ها و catalog

**۳۳ کلید Registry، ۸ بلوک inline در PageResource، ۱۲ declaration inline در TemplateResource؛ در مجموع ۴۹ type متمایز.** چهار کلید faq/gallery/testimonials/custom_html در هر دو فرم declaration مستقل دارند. Page picker حداکثر ۱۵ type دارد: شش ثبت‌شدهٔ عمومی + business_network_map مشروط + هشت inline. همهٔ ۳۳ تعریف، Page block نیستند.

فایل [کاتالوگ JSON](02-BLOCK-CAPABILITY-CATALOG.json) شامل تمام این تعریف‌ها، metadata واقعی، version/targets/templates/capabilities، فیلدها و constraintهای AST، defaultهای UI، نتیجهٔ normalize ورودی خالی، normalizer/runtime/renderer، media/action، محدودیت‌ها و شواهد است. `null` version برای inline به‌معنی نبود قرارداد نسخه‌دار صریح است. JSON یک snapshot ممیزی است؛ schema runtime جدید یا کاتالوگ آمادهٔ اعتماد برای نوشتن نیست.

| خانواده | typeها و دامنه |
|---|---|
| عمومی Registry | hero، cta، text_image، form، feature_grid، pricing_cards؛ در Page و Template editor استفاده می‌شوند |
| ماژولی | business_network_map؛ ثبت ثابت، eligibility وابسته به ModuleService؛ وضعیت نصب خوانده نشد |
| پوسته | site_header، site_footer؛ فقط Target اختصاصی Template، نه محتوای Page |
| پروژه | project_header/overview/metrics/services/gallery/story و related_projects؛ فقط project_single؛ project_discovery_grid فقط project_discovery_index |
| محصول | product_header/overview/specifications/gallery/documents/related/summary/details؛ فقط product_single |
| خدمت | service_header/overview/benefits/process/deliverables/projects/gallery و related_services؛ فقط service_single و context مدل Service |
| Page inline | stats_section، faq، gallery، testimonials، featured_projects، featured_products، featured_galleries، custom_html |
| Template inline افزوده | template_archive_header، template_shop_complete، template_content_grid، template_single_header/content/meta/gallery، template_add_to_cart؛ محدودیت Target از `TemplateBlock::forTemplateTargets()` |

### پاسخ واقعی به نیازهای طراحی AI

| نیاز | آنچه اکنون وجود دارد | محدودیت |
|---|---|---|
| Hero | `hero` با default/hero_1/hero_2/hero_3؛ رسانه، selector، دو CTA، stats/social، background treatment/effect | eligibility در UI به context/template وابسته؛ Service/Project header مدل‌محور قابل درج عمومی در Page نیست |
| متن کنار تصویر | `text_image`: دو ستون، چپ/راست، equal/text_wide/image_wide، ratio و vertical alignment | رسانه ID-based؛ arbitrary CSS یا responsive breakpoint دلخواه ندارد |
| کارت‌ها | `feature_grid`: static/dynamic، default/icon_list، actions، image/video و layout responsive | منابع dynamic واقعی posts/projects/videos هستند؛ products/services منبع dynamic این بلوک نیستند |
| FAQ | inline `faq` با پرسش/پاسخ rich text و style مشترک | Registry/Normalizer نسخه‌دار اختصاصی ندارد |
| مراحل | `service_process` با vertical/horizontal و connected-steps | مراحل از `context.content.process` مدل Service؛ Process block عمومی با repeater مراحل برای Page وجود ندارد. نمایش دستی با feature_grid ممکن است ولی process معنایی نیست |
| قیمت | `pricing_cards` با cards، amount، currency، period، featured، features و action | قیمت نمایشی static؛ اتصال مستقیم به قیمت محصول/خدمت یا transaction ندارد |
| CTA | `cta classic/image`، hero CTA، item actions؛ Action Foundation | action معتبر ساختاری با موجود/منتشر/مجاز بودن مقصد یکسان نیست؛ Runtime باید مقصد را حل کند |
| محصولات/پروژه‌ها/خدمات | featured_products/projects inline؛ خانواده‌های Template؛ related services و archiveهای collection | Page عمومی Service context ندارد؛ برای فهرست خدمات block عمومی اختصاصی در picker نیست |
| فواصل/رنگ/چیدمان | enumهای هر Block؛ feature_grid ستون desktop1–6/tablet1–4/mobile1–2 و gap/card_padding0–96؛ Hero effects؛ پس‌زمینه‌های مشخص | Global style schema مشترک کامل، CSS آزاد و arbitrary breakpoint نداریم؛ هر renderer محدودیت خود را دارد |

### Catalog بدون Source of Truth دوم

از Registry به‌طور مستقیم key/label/version/templates/capabilities/target استخراج می‌شود. schema فنی اکنون عمدتاً Filament PHP با closure، helper، شرط visibility، query گزینه‌ها و defaultهای متفاوت از Normalizer است. استخراج AST برای ممیزی مفید است اما اثبات‌کنندهٔ JSON Schema کامل نیست. `BlockDefinition` متد JSON Schema ندارد.

پیشنهاد: ابتدا Reader مشترک metadata + adapter توصیف فیلدهای موجود، همراه `completeness` و `source_hash`؛ در refactor آینده contract فنی **در مالکیت خود Block** تعریف و Filament و MCP از آن مصرف کنند. Normalizer و نسخه‌بندی حذف/کپی نشوند. metadata افزایشی فقط design_intents، use_when، requires_context، composition_hints، limitations و مثال‌های canonical قابل validation باشد. نوع/enum/default/required نباید در فایل توصیفی دستی تکرار و مرجع نوشتن شود. inlineها تا پیش از استخراج قرارداد مشترک read-only توصیف یا در write allowlist محدود باشند.

## Foundationهای مرتبط و مرز MVP

| Foundation / شاهد | قابل استفاده | MVP و تعویق |
|---|---|---|
| `Template`, `TemplateService::findTemplateFor/explainMatch/viewOrFallback` | published template matching برحسب specificity سپس priority/زمان/id | فهرست/توضیح فقط‌خواندنی MVP؛ تغییر templateهای سایت و matching بعداً. PageController فعلی از TemplateService برای Page استفاده نمی‌کند |
| `TemplateRecipeRegistry`, `TemplateRecipeInstantiator::makeDraft/createDraft` | چهار recipe: project_case_study، product-industrial-v1، product-standard-v1، service-professional-v1؛ ساخت **Template draft** با IDهای تازه | list MVP؛ اجرای recipe و تبدیل به Page خارج MVP؛ recipe عمومی Page موجود نیست |
| Shared Hero | `partials/presentations/hero.blade.php`، `ServiceHeaderRuntime` و project_header view | reuse نمایش؛ DTO ارائه، Block type/schema جدید نیست. Hero عمومی rendererهای خودش را هم دارد |
| Shared Media | `Media`, `MediaUsage`, `HasSharedMediaUsages`, `BlockMediaReferences`, `MediaDependencyService`, `CanonicalMediaPathGenerator` | search/get رسانهٔ reusable عمومی؛ پیوست ID موجود در write بعدی. upload/replace/delete و URL import بعداً |
| Action Foundation | Registry، `ActionDestinationNormalizer/Validator`، RuntimeActionResolver، ActionPresentation | list type و targets امن MVP؛ action در write بعدی با validation/resolution مشترک |
| Internal Links | `InternalLinkSearchRegistry`, `InternalLinkSearchService::searchResults`, Sources برای page/project/product/service | جستجو/مرور مقصد مجاز MVP؛ ثبت source عمومی arbitrary ممنوع |
| Navigation | `NavigationSourceRegistry`, `MenuItem`, `Navigation` component، ServiceNavigationSource | context حداقلی و مقصد لینک MVP؛ تغییر Menu/header/footer انتخاب‌شده بعداً |
| SEO | SeoService/SeoData، SeoIndexComponents، PageHeadingAudit | خواندن/گزارش MVP؛ ویرایش SEO در draft service بعدی؛ حفظ هشدار H1 به‌عنوان advisory |
| Forms | FormBlock، FormBlockRuntime، FormActionResolver، فرم‌های published | شناخت/ارجاع به فرم فعال؛ ساخت فرم، submission، lead، مشتری و calculators مستقل خارج MVP |
| Service hierarchy | Service.parent/children، validation چرخه در `Service::booted`، ServiceQueryService، ServiceArchiveContextBuilder | link/read عمومی محدود؛ تغییر Service/parent/تجاری خارج Page write؛ هیچ دورزدن validation مدل مجاز نیست |
| Shared Collection | `CollectionPresentation`, Blog/Project/Service/Video adapters، `partials/presentations/collection*`, template_content_grid | توضیح و reuse runtime؛ query/collection arbitrary توسط Client ارائه نشود |

## عدم انطباق مستندات با سورس و محدودیت ممیزی

- `README.md` هنوز vendor را نصب‌نشده معرفی می‌کند؛ vendor و installed metadata واقعاً موجودند.
- `docs/reference-block-architecture.md` مرزها و normalizer/identity/save boundary را ثبت کرده و مبنای اصلی حفظ معماری است.
- `docs/KING-FOOTER-SYSTEM-SOURCE-AUDIT-AND-IMPLEMENTATION-PLAN.md` برخی وضعیت‌های تاریخی را دارد؛ اکنون trait انتشار `site_footer` را هم به Validator می‌فرستد و composition v2 واقعاً موجود است. Roadmap قدیمی را قابلیت جاری تلقی نکرده‌ایم.
- `docs/hero-v2-rollout.md`, `docs/feature-grid-responsive-layout.md`, `docs/cta-v2-audit.md`, `docs/audits/media-dependencies-and-replacement.md`, `docs/menu-management-unification-audit-2026-10-26.md`, `docs/product-standard-template-implementation.md` با callerها و Viewها تطبیق داده شدند؛ conflictها به نفع سورس حل شدند.
- مثال action در سند قدیمی CTA هنوز `type=url` و کلیدهای url/form_id دارد؛ contract جاری `ActionDestination` از `custom_url`/reference_id/value و schema_version استفاده می‌کند. Rollout flag تاریخی Hero نیز رفتار caller فعلی `usesHeroV2Editor()=true` را عوض نمی‌کند.
- سند جامع King با فصل **AI Assistance & Agent Foundation** و فایل Freeze Rules مستقل در مخزن پیدا نشد. کاربر ادامه بدون آن سند را تأیید کرد؛ تطبیق لفظ‌به‌لفظ با فصل ناموجود ادعا نمی‌شود. قیود صریح درخواست و قراردادهای قابل مشاهده حفظ می‌شوند.
- Probe مستقل `ProjectDiscoveryGridBlock::normalize([])` در خطوط 66–67 هشدار undefined key می‌دهد و برای columns/image_ratio مقدار null به دست می‌آورد. علت: بررسی fallback در شرط و سپس خواندن کلید غایب در شاخهٔ true. این مشاهده محدود به ورودی خالی است؛ در فرم با defaultهای حاضر لزوماً رخ نمی‌دهد. در این فاز اصلاح نشد.
- Query-free بودن کل Rendererهای legacy برقرار نیست: `featured_projects/products/galleries.blade.php` query مستقیم دارند و View composerهای runtime هم data را آماده می‌کنند. مهاجرت بلوک‌های جدید باید query را در runtime/context نگه دارد؛ MCP نباید ادعای purity کل pipeline کند یا query تازه به View اضافه کند.
- وجود migration/تست، اجرای آن روی نصب را اثبات نمی‌کند. داده، schema live، وجود رسانه، محتوای صفحهٔ «خدمات مهندسی و مدیریت»، و دسترسی production بررسی نشده‌اند.

گزارش‌های بعدی: [مرز نوشتن](03-PAGE-BUILDER-WRITE-BOUNDARY-AUDIT.md)، [ابزارها](04-MCP-TOOL-INVENTORY.md)، [امنیت](05-MCP-SECURITY-ARCHITECTURE.md)، [Roadmap و گزارش مدیریتی](06-MCP-IMPLEMENTATION-ROADMAP.md).

## کنترل تحویل

JSON با parser مستقل بازخوانی شد؛ ۳۳ کلید Registry و ۲۰ declaration inline با سورس تطبیق داده شدند و union برابر ۴۹ type است. ۷۱۲ declaration فیلد شامل فیلدهای شرطی/تکراری/helper گسترش‌یافته ثبت شده‌اند؛ این عدد تعداد فیلد متمایز یا فیلد قابل مشاهده در یک فرم نیست. ۵۵ fingerprint فایل شاهد، مسیر renderer/runtime، نام/خط متدهای reflection، لینک‌های محلی گزارش و ساختار جدول‌های Markdown بررسی شدند. `git diff` روی app/bootstrap/config/database/routes/resources/tests و فایل‌های dependency تغییری نشان نداد. آزمون Application/DB اجرا نشده است.
