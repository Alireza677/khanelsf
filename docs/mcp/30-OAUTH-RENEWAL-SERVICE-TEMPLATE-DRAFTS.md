# اتصال پایدار و Draft آرشیو خدمات

## نتیجه Local و علت قطع اتصال

دو مشکل تأیید شد:

- ابزارهای نشست از `king_khanelsf` با `bearer_token_env_var` استفاده می‌کردند، ولی Login روی `king_khanelsf_oauth` انجام شده بود. Bearer بر OAuth اولویت دارد. در تنظیمات شخصی Codex، اتصال Bearer قدیمی با بکاپ غیرفعال شد؛ نام و تنظیمات اتصال OAuth حفظ شدند تا کلید credential تغییر نکند. هیچ Bearer روی سرور revoke نشد و متغیر محیطی آن حذف نشد.
- پاسخ واقعی و بدون credential سرور به POST `/mcp/page-builder` برابر 401 با `Bearer realm="mcp", error="invalid_token"` بود؛ `resource_metadata` حذف شده بود. Middleware پکیج Laravel MCP در dependency tree C2 این بازنویسی را انجام می‌دهد. مسیر کینگ اکنون همان Middleware را exclude می‌کند؛ بررسی global پکیج هم exclusion مسیر را رعایت می‌کند. کنترل امنیتی `McpAccess` و Middlewareهای دیگر حفظ شده‌اند. challenge صحیح کینگ شامل discovery و برای credential نامعتبر شامل `invalid_token` است.

ذخیره رمز‌شده MCP در پروفایل Codex وجود دارد. کلاینت تازه در تشخیص اولیه `MCP startup failed: Token expired` گزارش کرد. مقدار Access/Refresh یا محتوای credential store در خروجی خوانده یا منتشر نشد. وجود فایل رمز‌شده، اثبات اعتبار Refresh یا موفقیت اتصال نیست. رفع کامل روی Production و حفظ اتصال میان دو نشست واقعی هنوز نیازمند استقرار و پذیرش است؛ تأیید مرورگر به‌تنهایی این پذیرش نیست.

برای سازگاری Refresh، نبود `resource` فقط در grant تازه‌سازی از binding همان artifact خوانده می‌شود؛ resource صریح نامعتبر، client دیگر، Installation دیگر و replay همچنان رد می‌شوند. در تبادل Code، resource الزامی باقی است. این یک اصلاح سازگاری است؛ بدنه واقعی درخواست Refresh کلاینت Production برای اثبات علت دقیق شکست آن در دسترس نبود.

Migration جدید `2026_12_15_000001_allow_persistent_king_oauth_connections.php` فقط expiry خانواده OAuth و artifact را nullable می‌کند؛ expiry قبلی را تغییر نمی‌دهد. اتصال‌های جدید در صورت نبود `KING_MCP_OAUTH_CONNECTION_DAYS` تا لغو دسترسی/تغییر سیاست معتبرند؛ Access همچنان ۱۵ دقیقه و Refresh یک‌بارمصرف و چرخشی است. عدد ۱ تا ۹۰، مهلت مطلق اختیاری استقرار را حفظ می‌کند. تغییر مجوز، replay، مدیر غیرفعال، Emergency Disable و سایر کنترل‌های موجود برقرارند. secrets سمت King فقط hash هستند. اتصال قبلی خودکار دائمی نمی‌شود.

## حداقل قابلیت Template

چهار ابزار به همان `PageTool` و موجودی مجوز مشترک اضافه شدند:

| ابزار | Scope | کاربرد |
| --- | --- | --- |
| `get_template` | `templates:read` | بدون ID، Template فعال `service_index` را با همان `TemplateService` سایت پیدا می‌کند؛ با ID، سند مجاز و fingerprint را می‌خواند |
| `update_template` | `templates:write` | همان عملیات add/update/remove/reorder/assign_block_ids؛ fingerprint، idempotency، dry run و restore revision |
| `validate_template` | `templates:validate` | اعتبارسنجی context و فرم واقعی Template، بدون ذخیره |
| `preview_template` | `templates:preview` | لینک Preview واقعی مدیریت با session مدیر، private/no-store و noindex |

این مرحله فقط `service_index` را پشتیبانی می‌کند. تغییر قالب منتشرشده، Draft مستقل با slug تازه، `is_default=false` و priority صفر می‌سازد. status، انتخاب قالب فعال، conditions و رابطه دامنه از ورودی Agent قابل تغییر نیستند. Header/Footer، انتشار و فعال‌سازی ابزار ندارند.

منطق عملیات بلوک از Page Writing به `BlockMutationService` مشترک منتقل شد؛ Page همچنان همان مسیر را استفاده می‌کند. Template از `PageInputValidator` با context/target واقعی، Save Manager، مرجع‌های Media/Action، همان transaction/receipt و مرز `PagePersistence` استفاده می‌کند. Revision موجود polymorphic برای Template نیز به کار می‌رود؛ جدول ownership یا receipt موازی ساخته نشده است. مالکیت خانواده، Installation، مدیر و صفحه مبنا در metadata سروری baseline Revision غیرقابل‌ویرایش نگهداری می‌شود. EditTemplate نیز از مرز تراکنشی مشترک استفاده می‌کند.

برای grant محدود، `templates` مجوز خواندن و `template_writes` مجوز تغییر ID قالب مبناست. Draft حاصل به همان خانواده متصل می‌ماند و در هر درخواست مجوز قالب مبنا مجدداً بررسی می‌شود؛ حذف مبنا یا مجوز آن دسترسی را می‌بندد. `templates:drafts:read` برای خواندن و ادامه ویرایش Draft لازم است. null همچنان قرارداد قبلی دسترسی به تمام رکوردهای مجاز scope است؛ کلید غایب در grant محدود مجوز نمی‌دهد.

## فعال‌سازی پس از استقرار کنترل‌شده

بسته candidate گزارش ۲۹ شامل این اصلاحات نیست؛ آن را برای انتشار این مرحله استفاده نکنید. استقرار به سورس مرحله ۲۷/۲۸ و این مرحله، Migration Revision موجود، Migration Page Writing شماره `000002` برای receipt مشترک و Migration جدید expiry نیاز دارد. Migration یا تنظیمات Production در این مرحله اعمال نشده‌اند.

پس از Migration و بررسی سلامت، مسئول استقرار می‌تواند این سقف را اضافه کند؛ سیاست‌های خواندنی، env واقعی، Installation و Bearerها باید حفظ شوند:

```dotenv
KING_MCP_TEMPLATE_WRITING_ENABLED=true
KING_MCP_TEMPLATE_WRITING_SCOPES=templates:drafts:read,templates:write,templates:validate,templates:preview
```

تا پایان سلامت استقرار flag بالا false می‌ماند. فعال‌کردن Page Writing برای این چهار ابزار لازم نیست، ولی جدول operation receipt همان مرحله لازم است. در صورت محدودبودن `king-mcp.tools`، همین چهار نام نیز باید صریحاً مجاز شوند. برای استفاده از مرجع‌های تخصصی و `list_page_references`، opt-in موجود Page Tools و scope آن جداگانه لازم است.

در پنل کینگ مجوزهای تازه و چهار ابزار را صریحاً انتخاب کنید. رضایت مجدد برای تغییر مجوز لازم است، نه برای هر نشست. پس از آماده‌سازی دعوت، یک بار `codex mcp login king_khanelsf_oauth` را اجرا و موفقیت خود کلاینت را بررسی کنید؛ سپس اتصال MCP را reload/کلاینت را restart کنید. همان نام سرور و URL canonical را نگه دارید و Bearer به اتصال OAuth اضافه نکنید. credential store شخصی وارد Git نمی‌شود. راهنمای رسمی: [MCP در Codex](https://learn.chatgpt.com/docs/extend/mcp?surface=cli)، [تنظیم credential store](https://learn.chatgpt.com/docs/config-file/config-reference).

پذیرش نهایی: `get_template` بدون ID، خواندن schema در context=`template` و target=`service_index`، dry run تغییر یک بلوک، ذخیره Draft فقط با دستور مالک، Preview مدیر و تکرار اتصال از یک نشست تازه پس از انقضای Access. در این مرحله محتوای Production تغییر نکرده و شناسه قالب فعال Production هنوز از MCP خوانده نشده است.

برای بازگشت سورس قدیمی OAuth، در maintenance ابتدا down همین Migration جدید اجرا شود؛ این کار فقط خانواده‌های دائمی را منقضی/باطل می‌کند و deadline خانواده‌های محدود قبلی را حفظ می‌کند. سپس سورس قدیمی برگردد. جدول‌ها و رسیدهای Page Writing و Revision را برای rollback سورس پاک نکنید. تنظیمات یا سرویس مشترک CRM نباید تغییر کند.

## بررسی محدود

۱۴ تست هدفمند و ۱۷۲ assertion موفق: Refresh دائمی/محدود، omission/mismatch Resource و client، replay/ابطال، challenge واقعی با Middleware C2، پیدا کردن قالب فعال، fork، حفظ قالب عمومی، عملیات بلوک Template، validation، fingerprint، idempotency، ownership/grants، rollback اتمیک، restore Revision و Preview Blade واقعی. سه مسیر Page Writing به‌همراه گردش OAuth آن نیز برای مصرف‌کننده قبلی همین منطق مشترک اجرا شدند. SQLite موقت و PHP 8.4.23/Laravel 13.46.0 از dependency tree C2 استفاده شد؛ دیتابیس اصلی تغییر نکرد.

JUnit در مسیر ignored `storage/framework/testing/template-writing-oauth.xml` است. Pint محدود و syntax فایل‌های تغییرکرده بررسی شدند. Build، نصب/به‌روزرسانی dependency، تست مرورگر، تست کل پروژه، Push و Deploy انجام نشدند.
