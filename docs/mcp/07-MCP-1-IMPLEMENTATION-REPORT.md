# King CMS — گزارش اجرای MCP-1

تاریخ: 2026-12-02. وضعیت: **Implemented / Tested / Verified برای توسعهٔ محلی با fixture ایزوله**. Production و اتصال end-to-end مدل Codex در این وضعیت تأیید نشده‌اند.

## مبنا و محدوده

کار روی `main` در commit `680a0f764ced59f4ceb6ffe79e1a1a3b9d506880` آغاز شد. تغییر موجود کاربر، شش گزارش MCP-0 در `docs/mcp/` بود؛ گزارش‌های01 تا06 حفظ شدند. هر شش گزارش مطالعه و با سورس فعلی تطبیق داده شدند. سند مستقل معماری King در دسترس نبود؛ مطابق پاسخ کاربر، کار بدون آن ادامه یافت. سورس نصب فعلی مبنای قرارداد است.

این فاز source مربوط به MCP، application query، catalog، auth migration و تست را اضافه می‌کند. هیچ deployment یا migration روی Production/دیتابیس واقعی توسعه انجام نشد. محتوای سایت، Blockها، rendererها، normalizerهای موجود و پنل ویرایش نشدند. هیچ ابزار ایجاد، ویرایش، انتشار یا حذف ارائه نشده است.

## Implemented

مسیر `/mcp/page-builder` با `KingPageBuilderServer` روی transport رسمی Streamable HTTP پکیج `laravel/mcp 0.9.7` ثبت شد. این نسخه در require-dev است؛ محیط باید local/testing، flag روشن و درخواست از host و IP loopback باشد. Production حتی با روشن‌کردن flag رد می‌شود. علت انتخاب نسخه و advisoryهای باقی‌مانده در [ADR](08-MCP-DEPENDENCY-ADR.md) آمده است.

مسیر درخواست:

```text
HTTP / JSON-RPC → McpAccess → actor / scope / allowlist
→ ReadTool → PageBuilderDiscovery / McpReadPolicy
→ existing services / registries → allowlisted DTO → structured MCP response
```

`app/Mcp/` transport adapter و security boundary است. `app/CMS/Application/` query و actor/policy را نگه می‌دارد. `app/CMS/Capabilities/` reader سورس و metadata طراحی را فراهم می‌کند. تغییر فایل‌های موجود به ثبت provider و dependency manifest/lock محدود است.

| ابزار | scope پایه | نتیجه |
|---|---|---|
|get_site_context|site:read|تنظیمات عمومی مجاز، ماژول‌ها، theme، ابزارهای در دسترس|
|list_pages|pages:read|فهرست مجاز با pagination و version|
|get_page|pages:read|هویت، انتشار، SEO، media، blocks، order، template، content/settings، projection و version|
|list_block_types|catalog:read|انواع نصب‌شده و eligibility واقعی context/target|
|get_block_schema|catalog:read|اعلان‌های field، default، required، options، شرط و diagnostics|
|get_block_capabilities|catalog:read|هدف طراحی، layout/media/action و محدودیت‌ها|
|list_block_templates|catalog:read|templateهای renderer و انتخاب پیش‌فرض|
|list_templates|templates:read|metadata قالب‌های مجاز و conditions محدود|
|list_recipes|catalog:read|metadata و سازگاری recipe بدون instantiate|
|search_media|media:read|جست‌وجوی shared media عمومی و reusable|
|get_media|media:read|دریافت مستقیم با همان policy رسانهٔ عمومی|
|list_action_targets|actions:read|نوع action و مقصد عمومی از registry/resolver|
|list_internal_link_targets|links:read|مقصد عمومی از InternalLinkSearchRegistry|

هر Tool نام/ورودی/validation مستقل دارد؛ dispatch فقط match صریح این13 نام است. discovery و invocation هر دو scope و دو allowlist نصب و credential را enforce می‌کنند. JSON schema ورودی additionalProperties را رد می‌کند؛ integer واقعی، enum، طول و بازه کنترل می‌شوند. خروجی envelope نسخه1 با `data`، `warnings`، request ID و در خطا `error` دارد؛ `data` توصیف دامنه‌ای است و outputSchema یک write validator کامل نیست. context پیش‌فرض page است؛ context=template نیاز به target صریح دارد.

## امنیت و حریم خصوصی

توکن256بیتی تصادفی با SHA-256 ذخیره می‌شود؛ secret تنها هنگام صدور CLI تحویل می‌شود. جدول جدید `king_mcp_tokens` شامل installation، actor، scopes، tool allowlist، record grants، expiry و revocation است. actor باید مدیر فعال باشد. اعتبار هر درخواست دوباره بررسی می‌شود؛ session ID مجوز نیست. expiry حداکثر24ساعت است. scopeهای draft صفحه و قالب (`pages:drafts:read` و `templates:drafts:read`) مستقل و پیش‌فرض غیرفعال‌اند. صفحهٔ زمان‌بندی‌شدهٔ آینده نیز برای credential عادی پنهان است.

مجوز رکورد در فهرست و lookup مستقیم اعمال می‌شود. grants=null یعنی همهٔ رکوردهای درون scope؛ grants object فقط شناسه‌های همان نوع را مجاز می‌کند و نوع غایب deny است. URL یا ID معلوم مجوز ایجاد نمی‌کند. استقرار تک‌نصبی به دیتابیس همان نصب متصل است؛ این فاز سیستم multi-tenant جدیدی نمی‌سازد.

رسانه فقط از collection مشترک `media_library` روی disk عمومی allowlist‌شده، با وجود فایل و URL مجاز برمی‌گردد. DTO شامل عنوان، alt، dimensions، MIME، size، ID و URL است؛ مسیر filesystem، owner و custom properties خام برنمی‌گردد. attachmentهای CRM و private collections از search و direct ID حذف می‌شوند. targets از sourceهای موجود با publication/module/record policy خوانده می‌شوند.

Origin مرورگر، درخواست remote، JSON-RPC batch، method ناشناخته و ورودی بزرگ رد می‌شوند. حد پیش‌فرض ورودی32KiB، خروجی1MiB و pagination حداکثر50 است. rate limit توکن60/min و IP180/min با file store مستقل اجرا می‌شود؛ cache دیتابیسی CMS برای آن استفاده نمی‌شود. رسانه و هر source مقصد حداکثر1000 رکورد scan می‌شوند؛ محدودیت در diagnostics اعلام می‌شود.

audit محلی شامل شناسه‌ها و method/tool مجاز، status و outcome است؛ secret، body، content، SQL، bindings و exception message ثبت نمی‌شوند. خرابی audit با پاسخ امن503 دسترسی را می‌بندد. errorهای query پیام/stack اصلی را افشا نمی‌کنند. flag پیش‌فرض خاموش است و allowlist خالی deny all است.

## Runtime catalog و Page projection

کاتالوگ از `BlockRegistry`، اعلان‌های inline در Resourceهای فعلی و AST فایل‌های schema استخراج می‌شود؛ snapshot گزارش02 خوانده نمی‌شود. source hash و metadata نصب در catalog version اثر دارند. `BlockDesignMetadata` فقط توضیح طراحی تکمیلی است؛ قرارداد فنی fieldها از سورس می‌آید.

خروجی fixture فعلی **49 نوع:33 registry و16 inline** دارد. با business network خاموش14 نوع در Page picker مجاز است؛ با روشن‌شدن آن15 نوع می‌شود. این اعداد در پیاده‌سازی hardcode نشده‌اند و تست با Form واقعی Filament در هر دو وضعیت مقایسه شده است.34 نوع template-only است؛ origin، legacy، context، target و module شرطی جدا گزارش می‌شوند. نیاز ماژولی renderer با eligibility انتخاب در picker یکی فرض نشده است.

Reader هیچ closure یا عبارت PHP دلخواهی اجرا و هیچ کد PHP برنمی‌گرداند. literalهای قابل حل، helper declarations و داده‌های registry خوانده می‌شوند؛ path/default/options پویا ممکن است unresolved بمانند. completeness عمداً `source_declarations` است، همراه limitation و diagnostics. schema کامل executable یا قرارداد قطعی نوشتن ادعا نشده است.

`get_page` persisted و normalized را صریح جدا می‌کند. نسخهٔ normalized از normalizer موجود به‌صورت درون حافظه استفاده می‌کند؛ مسیر hydrate/repair/identity/save فراخوانی نمی‌شود. block ناشناخته حفظ می‌شود، ID گمشده/تکراری diagnostic می‌گیرد و ID جدید تولید یا ذخیره نمی‌شود. aggregate hash از دادهٔ ذخیره‌شده و referenceهای مرتب رسانه می‌آید و به projection وابسته نیست.

## Tested و Verified

تست‌ها با bootstrap مستقل قبل از Laravel، config/route cache جدا و SQLite آزمایشی اجرا شدند. پیش از هر schema/seed اثبات محیط و connection انجام می‌شود. مجموعهٔ HTTP/Feature امنیت، projection و catalog را پوشش می‌دهد؛ تعداد نهایی و شواهد در [گزارش verification](10-MCP-1-VERIFICATION.md) است.

کلاینت واقعی MCP Inspector0.15.0 با bridge صرفاً آزمایشی bearer به HTTP متصل شد؛ initialize، tools/list، schema discovery و هر13 ابزار موفق بودند. get_media هم با تصویر عمومی موجود و هم با ID ناموجود بررسی شد. snapshot جدول‌های fixture پیش و پس از تمام readها یکسان بود. این آزمون اتصال به fixture است؛ صفحهٔ واقعی «خدمات مهندسی و مدیریت» خانه LSF خوانده نشده است.

راهنمای راه‌اندازی، صدور/revoke و Codex config در [راهنمای اتصال](09-MCP-CLIENT-CONNECTION-GUIDE.md) و export runtime بدون credential/محتوای سایت در [گزارش11](11-MCP-RUNTIME-TOOL-CATALOG.json) قرار دارد. Codex CLI config در CODEX_HOME جدا parse شد؛ اجرای end-to-end مدل Codex انجام نشده است.

## Pending

Production بسته است: Laravel11 خارج پشتیبانی امنیتی، MCP0.x خارج سیاست اصلاح آخرین major و Composer audit شامل57 advisory یکتا روی21 پکیج موجود است. رفع آنها نیاز به upgrade و مجوز جدا دارد. remote auth/OAuth، HTTPS و host/origin policy راه‌دور، audit durable/retention و ارزیابی مجدد transport نیز برای Production لازم‌اند.

تکمیل schemaهای پویا و helperهای unresolved، اتصال مدل Codex با credential اپراتور و بررسی read-only دادهٔ واقعی توسعه، کارهای جداگانهٔ آینده‌اند. هیچ‌یک به‌عنوان انجام‌شده گزارش نمی‌شوند. ابزار نوشتن و deployment در محدودهٔ این فاز نیستند.
