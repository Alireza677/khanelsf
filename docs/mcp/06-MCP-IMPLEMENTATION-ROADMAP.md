# MCP-0 — Implementation Roadmap و گزارش مدیریتی

تاریخ: 2026-12-02. این فایل طرح اجرایی است؛ هیچ فاز پیاده‌سازی در این مأموریت اجرا نشده است. شواهد معماری در [01](01-MCP-PAGE-BUILDER-SOURCE-AUDIT.md)، موجودی بلوک‌ها در [02](02-BLOCK-CAPABILITY-CATALOG.json)، مرز نوشتن در [03](03-PAGE-BUILDER-WRITE-BOUNDARY-AUDIT.md)، قرارداد ابزارها در [04](04-MCP-TOOL-INVENTORY.md) و امنیت در [05](05-MCP-SECURITY-ARCHITECTURE.md) آمده است.

## گزارش فارسی مدیریتی

### ۱. اکنون چه امکاناتی داریم؟

Page Builder واقعی با Page/Template editor، نمایش عمومی و Preview ذخیره‌شده، هویت پایدار بلوک، schema version و Normalizerهای مشترک وجود دارد. ۳۳ تعریف در Registry و ۱۶ type اضافی inline داریم؛ مجموع ۴۹ type متمایز، اما picker برگه حداکثر ۱۵ type دارد و یکی از آنها مشروط به ماژول است. Hero چندطرحی، متن و تصویر، کارت‌های دستی/داینامیک، FAQ، آمار، گالری، نظرات، قیمت نمایشی و CTA فراهم است. بلوک‌های تخصصی محصول/پروژه/خدمت در Template و context خودشان کار می‌کنند. Template matching، چهار Template Recipe، Media Library مشترک، Action و Internal Link Registry، SEO، Revision محتوایی و undo/redo موقت هم موجودند.

### ۲. چه امکاناتی کم داریم؟

MCP server، توکن scopeدار، Policy مستقل Page/Template/رسانهٔ MCP، کاتالوگ runtime قابل مصرف ماشین و Application Action یکپارچهٔ Page نداریم. اعتبارسنجی بخشی در Filament است. برای ویرایش Page منتشرشده، draft workspace مستقل، proposal/approval، version conflict، idempotency و audit durable نداریم. Revision فعلی publication و تصویر شاخص را پوشش نمی‌دهد. Process block عمومی برای Page و فهرست خدمات عمومی مستقل هم در picker نیست؛ `service_process` به Service context نیاز دارد.

### ۳. چه قسمت‌هایی بدون تغییر قابل استفاده هستند؟

Registry metadata/templates/capabilities، Normalizerها، IdentityManager، SaveManager، TemplateService و RecipeRegistry، قرارداد Action و resolverها، InternalLink Sources، public media foundation، SeoService و renderer/contextهای موجود قابل reuse هستند. برای read-only نیازی به بازنویسی Page Builder نیست. «بدون تغییر» یعنی core رفتارشان حفظ می‌شود؛ Adapter جدید، policy و DTO همچنان لازم است.

### ۴. چه قسمت‌هایی Refactor محدود می‌خواهند؟

transaction و Revision از `EditPage::handleRecordUpdate`، media-sync از hookهای Create/Edit و trait UI، و قواعد Page/Block از Filament باید به سرویس/contract مشترک استخراج شوند. inline blockها نیازمند معرفی مشترک schema هستند؛ لازم نیست همه یک‌جا مهاجرت شوند. ابتدا فقط بلوک‌های allowlisted MVP وارد write contract شوند. هیچ normalizer دوم، renderer دوم یا schema دستی موازی ساخته نشود.

### ۵. برای اتصال فقط‌خواندنی MCP دقیقاً چه باید کرد؟

نسخهٔ سازگار transport انتخاب و در branch آزمایشی pin/حل وابستگی شود؛ endpoint هر نصب با credential محدود و policy امن ایجاد شود؛ DTOهای Page/Site/Media/Targets و Reader metadata شامل inlineها ساخته شود؛ ۱۳ ابزار read-only [04](04-MCP-TOOL-INVENTORY.md) با pagination و allowlist ارائه شوند؛ سپس no-write، عدم نشت draft/private/secret، module gate و سازگاری Client آزموده شوند. read-only نباید `createDraft()`، save، repair persisted IDs یا seed محتوا را فراخوانی کند. پکیج رسمی v1.3.0 با Laravel 11 فعلی ناسازگار است؛ v0.5.0 در سطح constraints مسیر سازگار دارد، مشروط به انتخاب آگاهانه و تأیید کامل در فاز اجرا.

### ۶. برای ساخت واقعی صفحات توسط AI چه زیرساختی لازم است؟

Canonical Page save service مشترک Filament/MCP، validator مشترک block-owned، commandهای محدود ویرایش بلوک، media/action validation، version check و idempotency لازم است. برای published Page باید workspace جدا، Preview همان snapshot، diff قابل بررسی و approval server-side ساخته شود. publication و rollback باید action مجزا با ثبت revision/audit و تأیید صریح باشند. generic CRUD روی JSON بلوک‌ها این نیازها را تأمین نمی‌کند.

### ۷. اولین فاز اجرایی پیشنهادی چیست؟

**MCP-1: Secure Read-only Discovery**؛ خروجی قابل پذیرش آن اتصال AI Client به یک نصب King و شناخت صحیح Page/Block/Template/Recipe/Media/Action است، بدون تغییر داده. پس از آن **MCP-2: shared write boundary + draft-only commands** و سپس **MCP-3: proposal/approval/preview و انتشار کنترل‌شده**. تکمیل برگهٔ «خدمات مهندسی و مدیریت» اولین آزمون واقعی فاز نوشتن خواهد بود؛ در MCP-0 محتوا و رکورد آن بررسی یا تغییر نکرده است.

## اصول اجرای عمومی در King

- هیچ نام، ID، slug، متن، رنگ یا media ID خانه LSF در core MCP hardcode نشود؛ installation context از همان King جاری خوانده شود.
- جداسازی لایه‌ها: `MCP Tool -> Application Query/Command -> CMS domain services -> persistence/runtime`. Tool فقط adapter ورودی/خروجی و مجوز transport است.
- BlockRegistry، block-owned schema/Normalizer/version، stable block_id، SaveManager، Template Runtime، Recipe و Action/Media foundations حفظ شوند. source contract به کاتالوگ ترجمه شود، نه برعکس.
- Renderer جدید query نداشته باشد؛ data acquisition در runtime/context بماند. legacy queryهای View شناسایی‌شده را در همین پروژهٔ MCP بی‌دلیل بازنویسی نکنید.
- عدم دسترسی Client به سورس/DB با مجازبودن استفادهٔ server-side سرویس‌های خود CMS سازگار است؛ هیچ executable capability عمومی لازم نیست.
- سند جامع AI Assistance & Agent Foundation در checkout نبود و کاربر ادامه بدون آن را خواست. اگر بعداً در دسترس شد، ADRهای فاز اجرا با آن تطبیق داده شوند؛ این موضوع کار انجام‌شدهٔ MCP-0 را متوقف نمی‌کند.

## MCP-1 — Secure Read-only Discovery

### بستهٔ کار ۱: تصمیم نسخه و transport

در ADR کوتاه، Laravel11 + نسخه pinned سازگار MCP در برابر upgrade جداگانهٔ framework ارزیابی شود. **v1.3.0 نیاز به Illuminate12/13 دارد**؛ v0.5.0 با 11.54 در constraints بررسی‌شده سازگار است. منابع pinned در گزارش01 هستند. Composer resolution، license/support/security review، route boot/cache و API نسخهٔ منتخب در محیط ایزوله انجام شود؛ به command/API مستندات نسخهٔ دیگر تکیه نشود. بررسی header-token دستی یا OAuth برای AI Client منتخب و HTTPS/endpoint per-installation هم در همین ADR باشد. هیچ تصمیمی نیازمند اتصال مستقیم AI به دیتابیس نیست.

### بستهٔ کار ۲: Auth، Policy و read DTO

توکن محدود و قابل revoke با actor فعال و installation binding؛ policyهای صریح برای Page/Template و projection رسانه/target. ابتدا scopes `site:read`, `catalog:read`, `pages:read`, `templates:read`, `media:read`, `actions:read`, `links:read`؛ دسترسی draft جدا و پیش‌فرض بسته. Queryهای bounded و sort قطعی، version token و serializer allowlist. کاتالوگ و سایت context نباید settings/env یا سورس PHP export کنند. limiter، input/output سقف، error DTO و read-sensitive audit نیز اینجا تعریف شوند.

### بستهٔ کار ۳: Reader کاتالوگ

Registry منبع key/label/version/template/capability/targets باشد. Page picker و inlineهای Page/Template از منطق مشترک خوانده شوند تا فهرست واقعاً ۳۳ type Registry را با «همهٔ امکانات Page» اشتباه نگیرد. read metadata به module gating احترام بگذارد. برای helper/closureها completeness/source_hash گزارش شود؛ schema ناقص روی write فعال نشود. metadata طراحی افزایشی فقط توضیح کاربرد/شرط/محدودیت/مثال باشد.

فایل `02-BLOCK-CAPABILITY-CATALOG.json` این فاز snapshot audit است؛ نباید به‌عنوان config دستی runtime کپی و maintenance شود. در فاز اجرا generator/read adapter تست‌شده باید خروجی را از source installed بسازد. قرارداد فنی در Block بماند.

### بستهٔ کار ۴: ارائهٔ ۱۳ ابزار

`get_site_context`, `list_pages`, `get_page`, `list_block_types`, `get_block_schema`, `get_block_capabilities`, `list_block_templates`, `list_templates`, `list_recipes`, `search_media`, `get_media`, `list_action_targets`, `list_internal_link_targets` طبق04. پیاده‌سازی می‌تواند در چند PR منسجم باشد؛ خروجی MCP-1 همهٔ ابزارهای قابل اتکا و درجهٔ completeness مشخص دارد. media non-image فقط با public reusable predicate تعریف‌شده عرضه شود؛ رسید/attachment خصوصی به بهانهٔ document search وارد نشود.

### معیار پذیرش

| آزمون | نتیجه |
|---|---|
| bootstrap/discovery با Client منتخب | ابزارهای مجاز با schema قابل فهم دیده شوند؛ ابزار write قابل call نباشد |
| Compare catalog با picker/Registry | ۳۳ Registry type، inlineها و contextهای متفاوت درست دیده شوند؛ module خاموش پنهان/غیرمجاز باشد |
| read persisted و normalized | persisted بی‌تغییر و projection برچسب‌دار؛ هیچ save/ID write رخ ندهد |
| دسترسی‌ها | read token نمی‌تواند draft بدون scope، private media، CRM یا Tool غیرمجاز بخواند |
| no-write واقعی | در دیتابیس تست ایزوله query listener/guard، نبود mutation دامنه را اثبات کند؛ audit فقط در storage امنیتی مجاز |
| schema fidelity | field default/enum/required شرطی و legacy completeness با callerهای Filament تطبیق داشته باشد؛ mismatch تست fail بدهد |
| pagination/errors | bounds، order، unknown key، version mismatch، unavailable module و forbidden خروجی ساختاری بدهند |
| secrets/transport | revoke/expiry/installation mismatch و secret redaction آزموده شوند |

در این مرحله migration/token storage یا نصب package فقط در مأموریت اجرایی بعدی و در دامنهٔ مجاز آن انجام خواهد شد؛ مجوز این Source Audit شامل اجرای آن نیست.

## MCP-2 — Shared Write Boundary و Draft-only

ترتیب: استخراج `PageSaveService` و actor صریح از EditPage؛ contract validation مشترک؛ media hook service؛ baseline/Revision کامل و versioning؛ commandهای Create/Update/Add/UpdateBlock/Remove/Reorder/SelectTemplate/AttachMedia/ConfigureCTA و idempotency. Filament و MCP هر دو همان Service را مصرف کنند. نقل‌مکان کد، اصلاح atomicity تصویر شاخص و کامل‌سازی Revision در PRهای قابل بررسی از هم متمایز باشند؛ رفتار جدید صریح و تست‌شده باشد.

حداقل allowlist پیشنهادی آغاز: hero/cta/text_image/feature_grid/pricing_cards و form ارجاعی پس از تکمیل contract؛ FAQ/stats/gallery/testimonials inline پس از استخراج قواعد مشترک. نوعی صرفاً به‌خاطر داشتن renderer وارد write allowlist نشود. Unknown/legacy blockهای موجود حفظ شوند؛ patch روی unsupported type رد شود. business_network_map و template/domain-only writes به بعد منتقل شوند. Custom HTML از MCP write پیش‌فرض حذف بماند.

معیار پذیرش: یک ورودی یکسان از UI و MCP همان canonical payload، ID، media/action، revision و HTML بدهد؛ دو writer stale overwrite نکنند؛ retry duplicate نسازد؛ Page published به‌طور مستقیم قابل تغییر نباشد؛ status/published_at از generic update قابل نوشتن نباشند. آزمون‌های موجود lifecycle/identity/normalizer/action/recipe با integration testهای جدید در DB **کاملاً ایزوله** اجرا شوند. تست DB این ممیزی اجرا نشده است.

## MCP-3 — Workspace، Proposal، Preview و Publication

زیرساخت جدید durable برای draft workspace روی published Page، ChangeSet/diff، immutable snapshot hash، approval UI انسانی، expiry/revoke/consume، Preview از همان snapshot و audit trail. schema/migrationهای این بخش به فاز اجرا تعلق دارند و در MCP-0 ایجاد نشده‌اند. `apply_approved_changes` فقط candidate تأییدشده را به draft/workspace اعمال کند؛ `publish_page` authority جدا با approval دقیق دارد.

معیار پذیرش: public row تا approval/انتشار تغییر نکند؛ preview/diff/hash یک snapshot را نشان دهند؛ approval قدیمی/منقضی/replay و dependency حذف‌شده fail شوند؛ publication/schedule/rollback هم version و رسانهٔ aggregate را ثبت کنند؛ Preview script/form/payment side effect نداشته باشد.

## MCP-4 — توسعهٔ Domain و Template

Template/Recipe authoring، shared header/footer composition، navigation modification، Service hierarchy editing، upload/replace media و migration inline blockها فقط با contract/domain permission مستقل. فرم‌سازی، calculator و commerce/CRM عملیات Page Builder عمومی محسوب نشوند. Shared Hero/Collection presentation مصرف شود و منبع داده/Action/Media حفظ گردد. Preview templateهای دامنه نیازمند context معتبر همان مدل است.

## Use Case خانه LSF پس از تکمیل زیرساخت

1. read-only: نصب و page هدف با title/slug و مجوز خوانده شود؛ ID از سورس حدس زده نشود. رسانه‌ها و مقصدهای عمومی موجود کشف شوند.
2. برحسب نیاز طراحی، Hero، text_image، feature_grid، pricing_cards، FAQ و CTA از capability catalog واقعی انتخاب شوند. برای مراحل عمومی از `service_process` بدون Service context استفاده نشود؛ اگر نمایش عمومی مراحل لازم است، توسعهٔ Block مستقل مأموریت جدا و ثبت‌شده است.
3. candidate در draft/workspace ساخته و validate شود؛ SEO و heading و رسانه‌ها explicit باشند. اگر ویرایش target منتشرشده است، public content تا انتشار دست‌نخورده بماند.
4. Preview و diff فارسی برای مدیر آماده شود؛ پس از approval معتبر، همان snapshot اعمال و منتشر شود؛ Revision/audit و مسیر rollback ثبت شود.

کد core هیچ وابستگی به این page/title/site ندارد؛ این سناریو فقط acceptance fixture در نصب واقعیِ مجاز خواهد بود.

## تحویل و راستی‌آزمایی MCP-0

شش فایل درخواست‌شده ایجاد شدند. کاتالوگ از metadata reflection، AST فیلدهای PHP و normalizerهای مستقل ساخته شد؛ helperهای شرطی/پویا و حدود استخراج در خود JSON مشخص‌اند. پوشش کلیدها با Source Registry و declarationهای Page/Template، مسیر شواهد و rendererها، JSON syntax و fingerprint سورس بررسی شد. هیچ application source، composer، migration یا config تغییر نکرد. ابزارها/تست‌های وابسته به DB و deploy اجرا نشدند. اسکریپت‌های موقت استخراج در تحویل نهایی نگهداری نشده‌اند؛ فقط گزارش‌ها باقی می‌مانند.
