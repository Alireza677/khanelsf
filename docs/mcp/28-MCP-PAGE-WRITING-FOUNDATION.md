# زیرساخت نوشتن Page از MCP — نتیجه Local

هشت ابزار درخواستی ساخت، ویرایش، اعتبارسنجی و Preview پیاده‌سازی شدند؛ `list_page_references` نیز برای انتخاب مرجع‌های تخصصی اضافه شد. ۱۳ ابزار خواندنی قبلی حفظ شدند. دسترسی به هر ابزار همچنان به feature flag، scope، allowed_tools، Installation، مدیر فعال، محدودیت رکورد و سیاست Remote/OAuth موجود وابسته است. هیچ ابزار انتشار وجود ندارد.

این مرحله روی سورس شاخه `upgrade/laravel13-c2` و در Local انجام شد. فایل env واقعی، دیتابیس اصلی Local و Production تغییر نکردند. Migration فقط در SQLite آزمایشی اجرا شد؛ Build، تست مرورگر، نصب وابستگی، Push، Deploy، Force Push و تغییر تاریخچه انجام نشدند.

## مرز ذخیره و اعتبارسنجی

`PagePersistence` از مسیر واقعی ذخیره EditPage استخراج شد و اکنون CreatePage، EditPage و MCP همگی از همین مرز تراکنشی و `RevisionService` موجود استفاده می‌کنند. UI همچنان آماده‌سازی فعلی `BlockEditorSaveManager` را دارد. MCP فقط بلوک‌های جدید یا ویرایش‌شده را با همان Save Manager و Normalizer آماده می‌کند؛ کل سند Legacy به‌دلیل ویرایش محدود hydrate/normalize نمی‌شود.

`PageInputValidator` type، eligibility در Page، ماژول Renderer، version صحیح، templateهای واقعی Registry، شکل و مسیر فیلدهای ورودی، نوع، enum، nested و repeater را از Catalog/SchemaReader موجود می‌گیرد. required، شرط‌ها و قواعد واقعی با مؤلفه‌های خود Filament و `getState()` اعتبارسنجی می‌شوند. گزینه‌های Select، از جمله callbackهای وابسته به Get، از مؤلفه واقعی در وضعیت همان فرم خوانده و بررسی می‌شوند؛ صرف قواعد عمومی Select کافی نبود. ASTهای گزارش ۲۷ اجرا نمی‌شوند و evaluator عمومی ساخته نشده است.

در این مسیر validation، callbackهای مورداعتماد فرم و option providerهای موجود می‌توانند Query خواندنی اجرا کنند. این رفتار با discovery متفاوت است؛ discovery همچنان callbackهای گزینه‌های دیتابیس را اجرا نمی‌کند. ورودی Agent هیچ PHP، کلاس مدل، Query یا callback قابل اجرا تعیین نمی‌کند.

unknown path، template/variant نامعتبر، version نادرست، مرجع نامجاز، HTML فعال و مقدار غیرقابل ذخیره به خطای `validation_failed` با `fields[].path/message` منجر می‌شود. پاسخ موفق، before/after، diff و تبدیل‌های patch را دارد؛ عدد استانداردشده یا default پنهان نمی‌ماند. نامک، یکتایی آن، مسیر رزروشده و metadata با قواعد فعلی PageResource بررسی می‌شوند. schema_version برای inlineها ساخته نمی‌شود.

`custom_html` قابل افزودن یا ویرایش نیست. HTML قابل تنظیم باید بدون تغییر از sanitizer فعلی King عبور کند؛ تصویر داخل HTML هم باید رسانه موجود، عمومی و مجاز باشد. رنگ ورودی MCP به Hex معتبر محدود است. رسانه دلخواه خارجی پذیرفته نیست. این محدودیت‌ها برای ورودی جدیدند؛ محتوای خارج از patch به‌صورت خودکار پاک‌سازی یا بازنویسی نمی‌شود.

کاتالوگ همچنان ۵۰ نوع دارد؛ ابزارهای Page Writing تنها بلوک‌های `eligible=true` در context Page با ماژول‌های لازم را می‌پذیرند. بلوک‌های Template، Header/Footer و زمینه‌های Product/Service/Project به Page عمومی تبدیل نشده‌اند. در fixture با Business Network خاموش، ۱۵ نوع Page eligible هستند که با حذف `custom_html`، ۱۴ نوع قابل درخواست نوشتن‌اند. فعال‌بودن یک ماژول یا وجود reference، شرط مستقل باقی می‌ماند؛ این عدد ادعای اجرای تمام ترکیب‌های ممکن در Renderer نیست.

## قرارداد ابزارها

همه پاسخ‌ها همان envelope فعلی MCP (`schema_version`, `request_id`, `data`, `warnings`) را دارند. inputSchema هر ابزار از `tools/list` قابل خواندن است. فیلد ناشناخته در ورودی ابزار رد می‌شود.

| ابزار | Scope | ورودی اصلی |
| --- | --- | --- |
| `create_page` | `pages:create` | `fields` و `blocks` اختیاری؛ `idempotency_key` برای ذخیره؛ `dry_run` اختیاری |
| `update_page` | `pages:write` | `page_id`, `expected_fingerprint`، patch در `fields` و/یا `operations`؛ یا `restore_revision_id` مستقل؛ `idempotency_key` |
| `add_block` | `pages:write` | شناسه و fingerprint صفحه، `block:{type,data}`، `after_block_id` اختیاری، کلید یکتا |
| `update_block` | `pages:write` | شناسه و fingerprint صفحه، `block_id`, patch در `data`، `upgrade_legacy` اختیاری، کلید یکتا |
| `remove_block` | `pages:write` | شناسه و fingerprint صفحه، `block_id`، کلید یکتا |
| `reorder_blocks` | `pages:write` | شناسه و fingerprint صفحه، permutation کامل و یکتای `block_ids`، کلید یکتا |
| `validate_page` | `pages:validate` | `page_id` موجود یا candidate با `fields/blocks/operations`؛ fingerprint اختیاری؛ همیشه بدون ذخیره |
| `preview_page` | `pages:preview` | `page_id`؛ خروجی URL مسیر واقعی Preview مدیر و fingerprint |
| `list_page_references` | `references:read` | `kind`، `query` اختیاری، `page` و `per_page`؛ خروجی انتخاب‌های عمومی و مجاز |

`fields` فقط شامل `title`, `slug`, `content`, `template`, `seo_title`, `seo_description`, `seo_image`, `seo_keywords`, `robots_index`, `robots_follow` است. `status`، `published_at`، شناسه یا رابطه دلخواه پذیرفته نیست. عنوان و نامک در ایجاد الزامی‌اند. الگوی کلید یکتا `[A-Za-z0-9._:-]{8,128}` است. سقف فعلی ۱۰۰ بلوک در سند، ۵۰ operation در درخواست و همان body حداکثر ۳۲KiB است؛ سقف پاسخ قبلی ۱MiB نیز حفظ شده است.

عملیات batch در `update_page.operations`:

```json
[
  {"op":"add","block":{"type":"hero","data":{"schema_version":2,"template":"default","content":{"title":"مقدمه"}}}},
  {"op":"update","block_id":"ULID_FROM_RESPONSE","data":{"content":{"title":"عنوان اصلاح‌شده"}}},
  {"op":"remove","block_id":"ULID_FROM_RESPONSE"},
  {"op":"reorder","block_ids":["EVERY_REMAINING_BLOCK_ULID"]}
]
```

این مثال ساختار عملیات را نشان می‌دهد؛ ULIDها باید از پاسخ واقعی انتخاب شوند. `after_block_id` غایب یعنی انتها و null یعنی ابتدا. patch شیء به‌صورت recursive ادغام می‌شود؛ آرایه repeater، collection همان مسیر را کامل جایگزین می‌کند. type و root block_id بلوک موجود قابل تغییر نیستند. شناسه جدید را Foundation سرور می‌سازد. برای داده قدیمی فاقد شناسه، operation صریح `{"op":"assign_block_ids"}` در همان batch موجود است؛ محتوای بلوک را normalize نمی‌کند. تبدیل نسخه همان بلوک Legacy نیازمند `upgrade_legacy=true` است و dry run آن قابل بررسی است. بلوک ناشناخته همسایه حفظ می‌شود؛ ویرایش آن مجاز نیست.

## Scope و record grant

تنظیم `KING_MCP_PAGE_WRITING_ENABLED` پیش‌فرض false دارد. موجودی scopeهای قابل صدور توسعه یافته، اما OAuth فقط scopeهایی را عرضه می‌کند که مسئول استقرار صریحاً در سقف `KING_MCP_PAGE_WRITING_SCOPES` مجاز کرده است. برای کار روی Draft موجود، `pages:drafts:read` هم باید صریحاً در سقف و انتخاب اتصال باشد. scopeهای خواندنی موجود همچنان لازم‌اند: catalog برای Schema، media برای رسانه، actions برای CTA و pages برای صفحه موجود. اتصال جدید در Wizard scopeهای تازه این مرحله را پیش‌انتخاب نمی‌کند؛ اتصال قبلی نیز خودکار ارتقا نمی‌یابد. برای مجوز جدید، انتخاب و رضایت مجدد موجود لازم است. پروتکل OAuth، PKCE، endpointها و lifecycle اتصال بازطراحی نشده‌اند.

برای رکورد موجود، `pages` محدوده خواندن و `page_writes` محدوده تغییر است. grant کلی null مطابق قرارداد قبلی یعنی تمام رکوردها؛ در grant محدود، کلید غایب یا آرایه خالی مجوز آن نوع نیست. ابزار و scope نوشتن جای grant رکورد را نمی‌گیرد. خواندن و نوشتن مستقل‌اند.

ساخت صفحه برای یک ID از پیش نامعلوم، capability محدود ایجاد می‌کند: فقط Draft تازه همان مدیر، Installation و خانواده OAuth/توکن با scope `pages:create` در Page Tools قابل دسترسی است. scope خود ابزار (مانند `pages:write` یا `pages:preview`) همچنان لازم است. خانواده دیگر آن را تصاحب نمی‌کند؛ Refresh همان خانواده OAuth این مالکیت را حفظ می‌کند. ابزارهای خواندنی قبلی grant خود را حفظ می‌کنند، بنابراین `get_page` برای ID تازه در یک allowlist محدود ممکن است نیازمند grant تازه باشد؛ پاسخ Create/Update و Page Tools برای همان Draft مستقل قابل استفاده‌اند.

کپی پیش‌نویس یک صفحه عمومی به grant همان صفحه مبنا متصل می‌ماند و در هر درخواست مجدداً بررسی می‌شود. لغو توکن/اتصال، غیرفعال‌شدن مدیر، Installation، Emergency Disable، سقف ابزار و scope قبل از اجرا و دوباره قبل از ذخیره اعمال می‌شوند. قفل مدیریت فعلی credential برای سریال‌کردن با revoke/refresh استفاده می‌شود. guard SQL خواندنی فقط داخل محدوده مشخص و مجاز PageWritingService برای تراکنش ذخیره باز می‌شود؛ read adapters همچنان نمی‌توانند SQL نوشتنی اجرا کنند.

## رسانه و مقصد

`search_media/get_media` همان انتخاب رسانه عمومی موجود و مجاز هستند. ID مثبت، مجموعه media_library، disk عمومی مجاز، وجود فایل، نوع MIME و grant بررسی می‌شوند. URL pickerهای قدیمی هم تنها URL دقیق همان رسانه مجاز را قبول می‌کنند. جفت URL/source_id باید به یک فایل اشاره کند. upload یا تولید تصویر اضافه نشده است.

Action از ActionPicker و Validator/Resolver فعلی استفاده می‌کند؛ destination باید موجود، عمومی، در ماژول فعال و داخل grant همان نوع باشد. برای Page علاوه بر grant `page`، grant `pages` نیز بررسی می‌شود. نوع، version، reference/value، display فرم و امکان تب جدید سازگار با قرارداد موجود لازم‌اند. انتقال ID دلخواه از ابزار خواندنی، دسترسی نوشتن ایجاد نمی‌کند.

Discovery تکمیلی فقط پنج kind ثابت `video`, `video_category`, `post`, `project_category`, `product_category` دارد؛ pagination تا ۵۰ رکورد و جستجوی literal اعمال می‌شود. فیلترها از سرویس‌ها و queryهای عمومی موجود می‌آیند و grant مستقل همان kind را دارند. مقصد Project از discovery فعلی Action قابل انتخاب است. مدل یا SQL دلخواه پذیرفته نیست.

## Draft، تعارض، اتمیک‌بودن و بازگشت

ایجاد فقط status=draft و published_at=null است. تغییر صفحه‌ای با status غیرDraft یک Page پیش‌نویس مستقل با نامک تازه می‌سازد؛ صفحه اصلی دقیقاً حفظ می‌شود. پاسخ `forked`, `source_page_id`, `page_id` دارد؛ ادامه ویرایش باید با ID و fingerprint برگشتی باشد. این کپی، سیستم merge یا انتشار صفحه اصلی نیست؛ بررسی و تصمیم نهایی در اختیار مدیر است.

`get_page.page.fingerprint` و پاسخ Page Tools از یک تابع مشترک شامل ID، فیلدهای ذخیره‌شده و updated_at می‌آیند. `version` قبلی Read Tool حفظ شده و جای fingerprint نوشتن نیست. mutation رکورد را lock و fingerprint را مقایسه می‌کند؛ mismatch برابر `conflict` و بدون overwrite است. کپی، عملیات batch، Revision، metadata مالکیت Draft و رسید idempotency در یک transaction هستند.

رسید با hash کلید، Installation و خانواده credential نگهداری می‌شود. تکرار همان درخواست همان نتیجه را با `replayed=true` می‌دهد؛ همان کلید با payload متفاوت `idempotency_conflict` است. مجوز در replay هم دوباره بررسی می‌شود. خطای پس از ذخیره Page و Revision نیز همه رکوردهای تراکنش را برمی‌گرداند. audit فقط شناسه‌ها و رویداد تلاش ذخیره را دارد؛ محتوا یا credential وارد audit نمی‌شود. اگر پاسخ پس از commit در شبکه گم شود، همان کلید باید تکرار شود.

`dry_run=true` روی mutation و `validate_page` سند، Revision، Draft link یا رسید ذخیره نمی‌کنند. dry run ایجاد ممکن است شناسه موقتی متفاوت از ذخیره نهایی تولید کند. diff شامل مسیر و مقدار قبل/بعد است. برای بازگشت Draft، `update_page` با `restore_revision_id` همان صفحه، fingerprint جاری و کلید تازه استفاده می‌شود؛ Revision قبلی تغییر نمی‌کند و رویداد restore جدید ثبت می‌شود. reference و بلوک‌های عوض‌شده در restore هم اعتبارسنجی می‌شوند؛ بازگردانی Legacy ناسازگار یا custom_html اضافه‌شده را باید مدیر در مسیر موجود UI بررسی کند. دیتابیس یا محتوای عمومی restore کلی نمی‌شود.

Preview همان `admin/preview/pages/{page}` با view واقعی `page`، partialهای بلوک و Runtime فعلی است. URL bearer یا لینک عمومی امضاشده صادر نمی‌شود؛ session مرورگر مدیر فعال لازم است. پاسخ private/no-store، noindex/nofollow و no-referrer دارد. صفحه Draft از URL عمومی قابل دریافت نیست. مدیر واردشده برای دیدن Preview از اختیارات پنل خودش استفاده می‌کند؛ توکن MCP به مرورگر منتقل نمی‌شود.

## اثبات جریان کامل

تست acceptance در SQLite ایزوله `:memory:` از HTTP JSON-RPC واقعی، به‌ترتیب list_block_types، چهار get_block_schema، search_media/get_media، list_action_targets، create_page با Hero/TextImage/CTA، add_block برای FAQ، update_block روی محتوا و تنظیمات، validate_page و preview_page را اجرا می‌کند. سپس URL Preview با session مدیر از Blade/Runtime واقعی رندر می‌شود. چهار سکشن و Draft بودن بررسی می‌شوند. هیچ رکوردی در دیتابیس اصلی سایت ایجاد نمی‌شود؛ دیتابیس موقت با پایان تست از بین می‌رود.

خروجی واقعی بدون credential در مسیر ignored:

- `storage/framework/testing/page-writing-demo.json`: درخواست‌ها و پاسخ‌های واقعی، شامل payloadهای کامل و binding رسانه/CTA همان fixture.
- `storage/framework/testing/page-writing-demo.html`: HTML واقعی Preview چهار سکشن؛ فایل‌ها و URLهای رسانه fixture پس از teardown باقی نمی‌مانند. این فایل جای لینک زنده پنل یا آزمون مرورگر نیست.

نمونه شروع جریان MCP:

```json
{"name":"create_page","arguments":{"fields":{"title":"پیش‌نویس معرفی خدمات","slug":"ai-services-draft"},"blocks":[{"type":"hero","data":{"schema_version":2,"template":"default","content":{"title":"معرفی خدمات"}}},{"type":"pricing_cards","data":{"schema_version":2,"template":"pricing_models","content":{"cards":[{"title":"مشاوره","price_display_mode":"inquiry"}]}}}],"idempotency_key":"services-draft-create-001"}}
```

پس از انتخاب media و CTA از discovery همان نصب، `add_block` یا batch با `page_id/expected_fingerprint` پاسخ و یک کلید تازه اجرا می‌شود. نمونه کامل و اجراشده، نه IDهای حدسی این راهنما، در demo.json است. سپس validate_page و preview_page با ID برگشتی فراخوانی می‌شوند.

## فایل‌ها

جدید در این مرحله:

- `app/CMS/Application/Pages/PagePersistence.php`
- `app/CMS/Application/Pages/PageWritingService.php`
- `app/CMS/Application/Pages/PageInputValidator.php`
- `app/CMS/Application/Pages/PageReferenceValidator.php`
- `app/CMS/Application/Pages/PageSpecialReferences.php`
- `app/CMS/Application/Pages/PageWritePolicy.php`
- `app/CMS/Application/Pages/PageMutationException.php`
- `app/Mcp/Tools/PageTool.php`, `app/Mcp/Tools/ToolCatalog.php`
- `database/migrations/2026_12_14_000002_create_king_mcp_page_writing_tables.php`
- `tests/Feature/Mcp/PageWritingTest.php` و همین گزارش

اصلاح‌شده در این مرحله:

- `app/Filament/Resources/PageResource/Pages/CreatePage.php`, `EditPage.php`: مرز مشترک ذخیره و Revision.
- `app/Http/Controllers/Admin/PreviewController.php`: پاسخ خصوصی و مدیر فعال.
- `app/CMS/Application/Queries/PageBuilderDiscovery.php`: fingerprint نوشتن، کنار version موجود.
- `app/Mcp/Servers/KingPageBuilderServer.php`, `app/Mcp/Security/McpAccess.php`, `McpReadOnlyGuard.php`, `McpTokenService.php`: موجودی ابزار/مجوز و محدوده تراکنش.
- `app/AI/OAuth/OAuthPolicy.php`, `app/Filament/Pages/AiIntegrations.php`, دو view اتصال/رضایت: عرضه scopeهای صریح و متن درست مجوز؛ بدون تغییر پروتکل احراز هویت.
- `app/Console/Commands/ManageKingMcpToken.php`: inventory مشترک ابزار و صدور فقط با scope صریح.
- `app/Providers/KingMcpServiceProvider.php`: cache محدود به request برای Adapter موجود.
- `config/king-mcp.php`, `.env.example`: opt-in خاموش پیش‌فرض.
- `tests/Support/McpFixture.php`: پاک‌سازی cache ستون‌های Eloquent میان Schemaهای متفاوت تست؛ `tests/Feature/Mcp/AiOAuthTest.php`: assertion مستقیم سقف ابزار و eligibility.

فایل‌های SchemaReader/Catalog و گزارش ۲۷ که از مرحله پیشین ثبت‌نشده‌اند، حفظ شدند. Runtime، Renderer، Normalizer، Schema صفحات و Template Editor تغییر نکردند. Migration جدید فقط دو جدول کمکی Draft ownership و operation receipt می‌سازد و به جدول pages ستون اضافه نمی‌کند؛ پیش‌نیاز آن جداول Page، User، MCP و Revision موجود است.

## اعتبارسنجی هدفمند

نتیجه نهایی: **۲۹ تست، ۴۰۸۴ assertion؛ همگی موفق، بدون Error، Failure یا Skip**.

| مجموعه منتخب | تست | assertion |
| --- | --- | --- |
| Page Writing جدید | ۱۵ | ۱۶۴ |
| Schema Completion | ۶ | ۳۸۰۵ |
| Read MCP و guard SQL | ۶ | ۷۸ |
| سقف مجوز و Wizard موجود OAuth | ۲ | ۳۷ |

JUnit نهایی در `storage/framework/testing/page-writing-foundation.xml` است. Pint محدود به کلاس‌های جدید و فایل‌های کوچک تغییرکرده و `git diff --check` موفق بودند؛ قالب‌بندی سراسری کلاس‌های بزرگ و تست‌های قبلی انجام نشد.

اجرا با PHP 8.4.23 و dependency tree موجود C2 شامل Laravel 13.46.0، سورس همین workspace، SQLite `:memory:` و storage موقت است. vendor قدیمی Local جایگزین نشده و Composer install/update لازم نشد. مانند مرحله ۲۷، `KING_MCP_TEST_AUTOLOAD` به autoload موجود C2 اشاره می‌کند. روی نصب با vendor منطبق Lock به این override نیازی نیست.

```powershell
php -d memory_limit=512M vendor/bin/phpunit -c tests/mcp-phpunit.xml tests/Feature/Mcp/PageWritingTest.php tests/Feature/Mcp/BlockSchemaCompletionTest.php tests/Feature/Mcp/PageBuilderMcpTest.php tests/Feature/Mcp/AiOAuthTest.php --filter 'PageWritingTest|BlockSchemaCompletionTest|handshake_discovery_and_every_read_tool|normalized_projection_preserves|catalog_tracks_registry|runtime_catalog_matches_actual_filament|sql_mutations_are_blocked|scopes_and_allowlists_apply|selected_scopes_tools_and_record_ceiling|filament_page_wizard_and_credential_ownership' --no-progress --log-junit storage/framework/testing/page-writing-foundation.xml
```

پوشش شامل Draft چندسکشنی، batch، افزودن/ویرایش/حذف/ترتیب، شناسه پایدار و حروف کوچک Legacy، تبدیل صریح Legacy، حفظ همسایه ناشناخته، reference خصوصی/غیرمجاز، الزامات و enumهای ثابت/پویا، HTML فعال، read/write مستقل، scope/grant خانواده دیگر، حذف مجوز صفحه مبنا و حذف خود مبنا، fingerprint stale، idempotency، dry run، rollback پس از persistence، Revision restore، مرز مشترک واقعی EditPage، OAuth exchange و Refresh با اتصال صریح Access Token به خانواده و ابطال Access قبلی، Preview واقعی و بسته‌بودن URL عمومی است. شش تست Schema همه ۵۰ نوع و شش تست Read شامل هر ۱۳ ابزار و guard SQL نیز انتخاب شده‌اند. دو تست قبلی OAuth فقط سقف مجوز و Wizard را بررسی می‌کنند؛ تست مرورگر انتخاب نشده است.

cache ستون‌های Eloquent در fixtureهایی با جدول MCP قبل/بعد Migration OAuth باید میان appهای تست پاک شود. تست اکنون OAuth Migration را قبل از صدور credential می‌سازد و خود oauth_connection_id و revoked_at را assert می‌کند؛ صرف پاسخ موفق MCP اثبات OAuth فرض نشده است. این اصلاح مربوط به ایزوله‌سازی تست است و رفتار احراز هویت Production را عوض نمی‌کند.

## محدودیت و آمادگی استفاده

- این پیاده‌سازی برای Page Draft است؛ Template Writing، publication، merge Draft به صفحه مبنا، upload، تولید رسانه، تغییر رابطه featured image و مدیریت کامل محتوای دامنه اضافه نشده‌اند.
- اعتبارسنجی به مؤلفه‌های واقعی Filament وابسته است؛ محدودیت Adapter Reflection و تفاوت default پنل/Normalizer گزارش ۲۷ باقی است. Normalize خالی project_discovery_grid مانع این فاز نیست، چون آن بلوک Page عمومی نیست.
- تمام Schemaهای ۵۰ نوع در تست کشف پوشش دارند؛ جریان نوشتن واقعی روی بلوک‌های منتخب و حالت‌های نامعتبر هدفمند اجرا شده، نه تمام ترکیب‌های ممکن هر بلوک و ماژول.
- fingerprint و lock و rollback روی SQLite ایزوله بررسی شده‌اند؛ اجرای موازی روی MySQL چندپردازه/چندگرهی و پذیرش انسانی روی سایت واقعی در این مرحله اجرا نشده‌اند. مدل قفل فایل فعلی استقرار حفظ شده است.
- رسید idempotency و Revision حاوی snapshot مجاز سندند؛ سیاست پاک‌سازی/نگهداری سازمانی جدیدی اضافه نشده است.
- برای استفاده واقعی خانه LSF، انتقال کنترل‌شده سورس به‌همراه مرحله ۲۷، Migration جدید، opt-in استقرار، سقف scope/grant مناسب و رضایت مجدد لازم است. قابلیت Local عملیاتی است؛ ادعای استقرار یا پذیرش نوشتن در Production وجود ندارد.
