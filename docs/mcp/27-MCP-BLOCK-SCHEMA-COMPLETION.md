# تکمیل قرارداد بلوک‌ها برای MCP

## نتیجه Local

کاتالوگ فعلی **۵۰ نوع یکتا** دارد: **۳۵ تعریف Registry و ۱۵ تعریف inline**. هر ۵۰ نوع اکنون قرارداد کامل فیلدهای قابل تنظیم ویرایشگر دارند. عدد ۱۶ inline در گزارش تاریخی MCP-1 مربوط به سورس آن زمان است؛ برای تطبیق با آن عدد، بلوک مصنوعی یا نوع تکراری اضافه نشده است. شمارش و پوشش تست از Registry و factoryهای واقعی فعلی استخراج می‌شوند.

`complete` در این مرحله یعنی پوشش تعریف ورودی ویرایشگر، helperها، nestedها و شاخه‌های ساختاری قابل ویرایش. این عبارت به معنی آماده‌بودن یک Write Validator، دسترسی به رکوردهای هر نصب یا مجوز ذخیره و انتشار نیست. هیچ ابزار Write اضافه نشده است.

## منبع قرارداد و معماری

- `BlockRegistry` همچنان مرجع type، version، template، capabilities و target است.
- `EditorBlockSchemaReader` مؤلفه‌های **واقعی** `filamentSchema(context)` را می‌خواند. برای inlineها، همان فرم `PageResource` و factory موجود `TemplateResource::blockDefinitions` استفاده می‌شوند. فرم mount/fill/save نمی‌شود؛ viewData، جستجوی گزینه‌های دیتابیسی، hydration، action و dehydration callbackها اجرا نمی‌شوند.
- مسیرهای واقعی helperها، حلقه‌های تولید فیلد، statePath گروه‌ها و repeaterها از مؤلفه ساخته‌شده گرفته می‌شوند. `*` در مسیر، یک عضو repeater است. Schema فنی دستی جداگانه‌ای برای هر بلوک ساخته نشده است.
- شرط‌ها، default factoryها، گزینه‌های پویا و قواعد callback با `SchemaExpressionReader` به درخت **داده** تبدیل می‌شوند؛ PHP خام یا executor به کلاینت داده نمی‌شود. ساختار از PHP-Parser موجود استفاده می‌کند؛ dependency جدیدی نصب نشده است.
- درخت شرط، captures واقعی از جمله context، helper محض `appearance` هیرو و constantها را دارد. `conditions[].scope` مبنای Get نسبی را مشخص می‌کند. مسیرهای `../` با همان معنای Get در Filament باقی می‌مانند. این درخت‌ها برای توضیح قراردادند و نباید اجرا شوند.
- استثنای محدود فوتر، factoryهای ساختاری همان `SiteFooterCompositionEditor` است: Legacy/Composition و نوع‌های قابل افزودن هر ناحیه enumerate می‌شوند. فقط سازنده فیلد خوانده می‌شود؛ تبدیل فوتر، افزودن/حذف/انتقال عنصر یا Action اجرایی فراخوانی نمی‌شود. نوع `form` که فقط قابل حفظ است، به‌عنوان قابلیت قابل افزودن معرفی نمی‌شود.
- Action و فیلدهای nested آن از همان `ActionPicker::pickerSchema` و allowed typeهای واقعی ساخته می‌شوند. قواعد مشترک از `ActionDestinationValidator` و enumهای موجود استخراج می‌شوند. قواعد تجمیعی فوتر، شامل IDها، کلیدهای مجاز و سقف کل عناصر، از خود `SiteFooterCompositionNormalizer` به‌صورت داده قابل خواندن ارائه می‌شوند.
- Normalizer موجود فقط در حافظه برای default و نمونه استفاده می‌شود. هیچ تغییر در Renderer، Runtime، Normalizerها، JSON صفحات، Page Builder یا Template Editor ایجاد نشده است.

Reflection محدود برای خواندن propertyهای تعریف‌شده Filament و factoryهای خصوصی موجود استفاده شده است. این یک Adapter وابسته به نسخه فعلی Filament است؛ تست‌های مقایسه با فرم واقعی باید هنگام ارتقای Filament حفظ شوند. closure ساختاری جدید یا callback مبهم به‌جای ادعای پوشش کامل، `partial` و diagnostic می‌گیرد.

## قرارداد خروجی

`get_block_schema` برای همان یک type درخواستی، اطلاعات قبلی eligibility، module، target و template را حفظ و این اطلاعات را اضافه می‌کند:

| بخش | کاربرد |
| --- | --- |
| `fields` | تمام فیلدهای ورودی ویرایشگر با مسیر کامل، نوع، format، required، nullable، default، گزینه‌ها، limits و rules |
| `conditions`, `required_when` | نمایش و الزام شرطی با scope و ارجاع به expression مشترک |
| `hidden`, `persisted`, `dehydrated_when_hidden` | تمایز داده داخلی، داده ذخیره‌شونده و حفظ مقدار فیلد مخفی |
| `children` برای ActionPicker | قرارداد واقعی nested شامل type، reference_id، value، display و گزینه تب جدید |
| `content_fields`, `settings_fields` | فیلترهای سازگار با خروجی قبلی؛ داده inline همچنان flat باقی می‌ماند |
| `templates`, `default_template`, `variants` | قالب‌های Registry و Select واقعی Variant، با گزینه و default نصب‌شده |
| `normalization_defaults` | نتیجه Normalizer برای ورودی خالی؛ جدا از default پنل |
| `normalizer_default_available` | تمایز default قابل مشاهده از مقدار نامعلوم؛ wildcard روی collection خالی default عضو تلقی نمی‌شود |
| `example.editor_input` | نمونه ورودی قابل اعتبارسنجی با فرم فعلی |
| `example.payload` | همان نمونه پس از Normalizer موجود، در envelope واقعی `{type,data}` |
| `example.bindings` | ارجاع‌هایی که باید با رکورد مجاز همان نصب جایگزین شوند |
| `reference_contracts` | راهنمای Media و Action، نوع referenceها، ابزار کشف و قواعد مشترک |
| `media_binding` | مسیر دقیق URL و ID همراه، استخراج‌شده از تنظیم `sourceIdField` همان picker، بدون اجرای Query |
| `aggregate_validation`, `preserve_only` | قواعد سخت‌گیرانه فوتر و نوع‌هایی که صرفاً حفظ می‌شوند |
| `completeness`, `diagnostics` | پوشش واقعی قرارداد و مانع احتمالی، بدون معرفی حالت حل‌نشده به‌عنوان کامل |

`field_type` نوع **ورودی ویرایشگر** است. Normalizer می‌تواند مقدار استاندارد ذخیره‌سازی متفاوتی تولید کند؛ مثلاً مبلغ ورودی numeric در Pricing به رشته عددی استاندارد تبدیل می‌شود. `example.payload` خروجی استاندارد را نشان می‌دهد. `required`/`required_when` الزام فرم را بیان می‌کنند؛ قواعد تجمیعی و Foundation شناسه نیز باید رعایت شوند.

نام DCR، credential و اطلاعات OAuth وارد این خروجی نمی‌شوند. تمام درخواست‌ها همان سیاست‌های read-only، scope، record grants و سقف پاسخ قبلی را دارند.

## مسیر استفاده از MCP

۱. `list_block_types` با context مناسب و در Template همراه target فراخوانی شود. پاسخ فقط summary است و Schema تمام بلوک‌ها را حمل نمی‌کند.

۲. برای type لازم، `get_block_schema` فراخوانی شود؛ `eligible`، moduleها، `schema_context`، version و completeness بررسی شوند. اگر context درخواستی پشتیبانی نشود، قرارداد context واقعی همراه `eligible=false` قابل مشاهده است؛ این وضعیت اجازه افزودن بلوک نیست.

۳. Media با `search_media`/`get_media` و مقصد با `list_action_targets` یا `list_internal_link_targets` از رکوردهای مجاز همان نصب انتخاب شود. ID نمونه اثبات وجود رکورد نیست. URL pickerهای قدیمی که URL مستقیم می‌پذیرند، به‌اجبار به قرارداد جدید ID تبدیل نشده‌اند؛ فیلدهای source_id یا media_id فقط در مسیرهایی که واقعاً تعریف شده‌اند استفاده شوند.

۴. از `example.editor_input` و فیلدها برای تهیه ورودی استفاده شود؛ payload نهایی باید مطابق Normalizer، قرارداد reference و Foundation شناسه همان بلوک آماده شود. هیچ ابزار ذخیره یا انتشار در این مرحله وجود ندارد.

`get_block_capabilities` نیز از همین projection استفاده می‌کند. `list_block_templates` از metadata Registry می‌خواند و برای فهرست قالب‌ها فرم کامل را expand نمی‌کند. تعداد ابزارها همچنان ۱۳ است.

## جدول پوشش فعلی

تمام ردیف‌های زیر **کامل در محدوده قرارداد ویرایشگر** هستند. بلوک بدون فیلد دستی نیز با فهرست خالی صحیح گزارش می‌شود؛ داده آن از context می‌آید.

| نوع | منبع | وضعیت |
| --- | --- | --- |
| `hero` | Registry | کامل؛ فرم فعال V2، ۴ قالب |
| `cta` | Registry | کامل؛ الزام عنوان وابسته به context |
| `text_image` | Registry | کامل |
| `content_tabs` | Registry | کامل؛ nested ID، دکمه‌ها و steps |
| `form` | Registry | کامل؛ binding فرم منتشرشده لازم |
| `feature_grid` | Registry | کامل؛ ۴ Variant و static/dynamic |
| `pricing_cards` | Registry | کامل؛ ۲ قالب و ۳ حالت قیمت |
| `faq` | Registry | کامل |
| `business_network_map` | Registry | کامل؛ محدود به ماژول فعال |
| `site_header` | Registry | کامل؛ Template هدف خود |
| `site_footer` | Registry | کامل؛ Legacy و Composition قابل ویرایش |
| `project_header` | Registry | کامل |
| `project_overview` | Registry | کامل |
| `project_metrics` | Registry | کامل |
| `project_services` | Registry | کامل |
| `project_gallery` | Registry | کامل |
| `project_story` | Registry | کامل |
| `related_projects` | Registry | کامل |
| `project_discovery_grid` | Registry | کامل؛ caveat ورودی خالی Normalizer |
| `product_header` | Registry | کامل؛ تفاوت default پنل/Normalizer صریح |
| `product_overview` | Registry | کامل |
| `product_specifications` | Registry | کامل |
| `product_gallery` | Registry | کامل |
| `product_documents` | Registry | کامل |
| `product_related` | Registry | کامل؛ default در ذخیره می‌تواند implicit باشد |
| `product_summary` | Registry | کامل |
| `product_details` | Registry | کامل |
| `service_header` | Registry | کامل |
| `service_overview` | Registry | کامل |
| `service_benefits` | Registry | کامل |
| `service_process` | Registry | کامل؛ داده مراحل از Service context |
| `service_deliverables` | Registry | کامل |
| `service_projects` | Registry | کامل |
| `service_gallery` | Registry | کامل |
| `related_services` | Registry | کامل |
| `stats_section` | inline | کامل؛ JSON تخت |
| `gallery` | inline | کامل؛ تفاوت واقعی فرم Page/Template حفظ شده |
| `testimonials` | inline | کامل؛ تفاوت واقعی فرم Page/Template حفظ شده |
| `featured_projects` | inline | کامل؛ منبع دامنه پروژه |
| `featured_products` | inline | کامل؛ منبع دامنه فروشگاه |
| `featured_galleries` | inline | کامل؛ منبع و فیلتر موجود |
| `custom_html` | inline | کامل؛ HTML محتوای غیرقابل اعتماد است |
| `template_archive_header` | inline | کامل؛ default/modern و target آرشیو |
| `template_shop_complete` | inline | کامل؛ targetهای واقعی فروشگاه |
| `template_content_grid` | inline | کامل؛ collection از context |
| `template_single_header` | inline | کامل |
| `template_single_content` | inline | کامل؛ بدون فیلد دستی |
| `template_single_meta` | inline | کامل؛ بدون فیلد دستی |
| `template_single_gallery` | inline | کامل |
| `template_add_to_cart` | inline | کامل؛ فقط تنظیمات موجود |

## فایل‌ها

جدید:

- `app/CMS/Capabilities/EditorBlockSchemaReader.php`
- `app/CMS/Capabilities/SchemaExpressionReader.php`
- `app/CMS/Capabilities/EditorSchemaHost.php`
- `tests/Feature/Mcp/BlockSchemaCompletionTest.php`
- همین گزارش

اصلاح‌شده:

- `app/CMS/Capabilities/BlockCapabilityCatalog.php`: projection تک‌بلوک و fingerprint وابستگی‌های Schema.
- `app/CMS/Application/Queries/PageBuilderDiscovery.php`: اتصال schema/capabilities به projection و حفظ فهرست سبک قالب‌ها.
- `app/Mcp/Tools/ReadTool.php`: توضیح قرارداد ابزار موجود، بدون افزودن ابزار.
- `tests/Feature/Mcp/PageBuilderMcpTest.php`: انتظار completeness جدید.
- `tests/mcp-bootstrap.php`: امکان انتخاب autoload وابستگی‌های C2 برای تست ایزوله، همراه mapping سورس همین workspace.

## اعتبارسنجی هدفمند

تست‌ها با **PHP 8.4.23 و Laravel 13.46.0** از dependency tree موجود C2، سورس همین workspace، SQLite `:memory:` و storage موقت اجرا شدند. vendor قدیمی Local جایگزین نشد و هیچ Composer install/update انجام نشد. برای تکرار روی نصب دارای vendor هماهنگ با Lock، متغیر autoload اضافه لازم نیست؛ در این محیط مسیر autoload موجود C2 در `KING_MCP_TEST_AUTOLOAD` قرار گرفت.

```powershell
php -d memory_limit=512M vendor/bin/phpunit -c tests/mcp-phpunit.xml tests/Feature/Mcp/BlockSchemaCompletionTest.php tests/Feature/Mcp/PageBuilderMcpTest.php --filter 'BlockSchemaCompletionTest|handshake_discovery_and_every_read_tool|normalized_projection_preserves|catalog_tracks_registry|runtime_catalog_matches_actual_filament' --no-progress --log-junit storage/framework/testing/block-schema-completion.xml
```

نتیجه نهایی: **۱۰ تست، ۳۸۷۳ assertion؛ همگی موفق، بدون Error، Failure یا Skip**. شش تست جدید ۳۸۰۵ assertion و چهار تست منتخب قبلی ۶۸ assertion دارند. JUnit در `storage/framework/testing/block-schema-completion.xml` ثبت شده است. پوشش شامل همه typeهای فعلی، مسیرهای nested و helperها، نمونه‌های هر دو context، اعتبارسنجی با فرم واقعی، idempotence نمونه در Normalizer، همه قالب‌های Registry و Variantهای ارائه‌شده، تفاوت defaultها، فوتر، Media/Action و مسیر جفت URL/ID، سقف اندازه پاسخ، version mismatch، eligibility، فهرست خلاصه، handshake و هر ۱۳ ابزار خواندنی است. Snapshot داده‌های CMS قبل و بعد برابر است.

Pint محدود به Adapterها، مسیرهای اصلاح‌شده کشف و تست جدید و `git diff --check` موفق بودند. قالب‌بندی پیشین تست قدیمی برای حفظ diff محدود نگه داشته شد. تست مرورگر، تست کامل پروژه، Build، Migration، اتصال به Production، Push، Deploy و بازنویسی تاریخچه در این مرحله انجام نشده‌اند.

## محدودیت‌ها و آمادگی Page Writing

- نمونه `form` به یک فرم موجود و مجاز نیاز دارد. ID نمونه صرفاً binding است؛ بدون جایگزینی از ابزار کشف، نمونه قابل استفاده مستقیم روی هر نصب نیست. همین اصل برای افزودن رسانه و referenceهای دامنه برقرار است.
- گزینه‌های رکوردی، enum ثابت جهانی نیستند. callbackهای Query گزینه‌ها اجرا نمی‌شوند. ابزار مستقل کشف منو، دسته ویدئو یا تمام referenceهای تخصصی در این فاز اضافه نشده است؛ بعضی انتخاب‌های تخصصی به داده خوانده‌شده صفحه موجود یا توسعه محدود discovery در مرحله بعد نیاز دارند.
- `project_discovery_grid::normalize([])` در سورس قبلی به کلید غایب دسترسی دارد. بدون تغییر آن، default خالی با diagnostic گزارش می‌شود؛ نمونه دارای defaultهای واقعی فرم، معتبر و idempotent است. اصلاح رفتار Normalizer وارد این مرحله نشده است.
- بعضی defaultهای قبلی یکسان نیستند، مانند `product_header.settings.show_cta`: پنل `true` و Normalizer ورودی خالی `false`. هر دو مقدار گزارش می‌شوند. Variant پیش‌فرض بعضی بلوک‌ها در ذخیره implicit می‌ماند؛ این قرارداد تغییر نکرده است.
- inlineها version مستقل ندارند؛ مقدار `null` حفظ می‌شود. بلوک‌های contextمحور، بلوک عمومی Page معرفی نمی‌شوند. شرط نمایش مجوز دسترسی نیست.
- تعریف فیلدها و نمونه‌های معتبر برای طراحی Page Writing فراهم شده‌اند. مرحله Write هنوز به validator اجرایی مشترک، بررسی مرجع و target، هویت پایدار، کنترل نسخه/تعارض، مرز ذخیره و تأیید انسانی نیاز دارد؛ completeness Schema جای این کنترل‌ها را نمی‌گیرد.

زیرساخت OAuth، Remote MCP، اتصال Bearer، ویزارد اتصال و محتوای Production در این تغییر باز نشده‌اند.
