# King AI Integration — Current State Audit

تاریخ گزارش: 2026-12-05، Asia/Tehran. وضعیت: **طرح برای تأیید؛ Production هنوز No-Go**. این مرحله فقط خواندن سورس/مستندات، بررسی منابع رسمی و ممیزی وابستگی‌های lock است. هیچ پیاده‌سازی، بوت برنامه، اتصال دیتابیس، تغییر محتوا، تنظیم Desktop یا Production و ارتقای پکیجی در این مرحله انجام نشد. تغییرات اجراییِ ازقبل‌موجود در working tree مبنا هستند، نه محصول این مأموریت.

## تصمیم مدیریتی

King یک MCP فقط‌خواندنیِ محلیِ آزموده‌شده دارد، نه یک محصول آمادهٔ اتصال آنلاین مشتریان. هویت نصب، credential تصادفی و hash، expiry/revoke، scope و محدودیت رکورد پایهٔ مناسبی‌اند. کمبود اصلی برای خواندن آنلاین: رفع مانع امنیت/پشتیبانی، آماده‌سازی transport راه‌دور و مدیریت اتصال از پنل. کمبود اصلی برای تغییر محتوای آنلاین: قرارداد ذخیره/اعتبارسنجی مشترک، workspace، approval و انتشار/rollback اتمیک.

حداقل خواندن آنلاین با حداقل ویرایش آنلاین متفاوت است؛ جزئیات اولویت و gateها در [21](21-AI-INTEGRATION-IMPLEMENTATION-ROADMAP.md) آمده است. موفقیت محلی هیچ مجوزی برای حذف قفل Production نمی‌دهد.

## راهنمای مجموعهٔ جدید

| سند | خروجی و مرجع تصمیم |
|---|---|
| [14 — Current State Audit](14-AI-INTEGRATION-CURRENT-STATE-AUDIT.md) | وضعیت واقعی، شواهد و تفاوت با گزارش‌های تاریخی |
| [15 — Integration Manager Blueprint](15-AI-INTEGRATION-MANAGER-BLUEPRINT.md) | سرویس‌ها، lifecycle اتصال و مدل دادهٔ حداقلی |
| [16 — Authentication Architecture](16-AI-AUTHENTICATION-ARCHITECTURE.md) | PAT فعلی، OAuth آینده، سازگاری Desktop و isolation |
| [17 — Permission Matrix](17-AI-PERMISSION-MATRIX.md) | مجوز انسان/credential، scope و محدودیت رکورد/بخش |
| [18 — Filament UI Plan](18-AI-INTEGRATION-FILAMENT-UI-PLAN.md) | صفحهٔ «اتصالات هوش مصنوعی»، فرم‌ها و مسیرهای خطا |
| [19 — Content Workflow](19-AI-CONTENT-WORKFLOW-ARCHITECTURE.md) | MCP-2، نسخهٔ کاری، HTML امن، preview/approval/publish/rollback |
| [20 — Production Checklist](20-AI-PRODUCTION-READINESS-CHECKLIST.md) | ممیزی امنیت تازه و شواهد لازم برای بازشدن gate |
| [21 — Implementation Roadmap](21-AI-INTEGRATION-IMPLEMENTATION-ROADMAP.md) | ترتیب توسعه، حداقل Pilot و تصمیم‌های نیازمند تأیید |
| [22 — House LSF Pilot](22-HOUSE-LSF-PILOT-PLAN.md) | تعیین صفحهٔ واقعی، حفظ هیرو و آزمایش انتشار کنترل‌شده |
| [23 — Testing and Acceptance](23-AI-INTEGRATION-TESTING-ACCEPTANCE.md) | سناریوهای پذیرش، عدم افزایش مجوز و عدم تغییر محدودهٔ دیگر |

نام سرویس‌ها، tableهای جدید و scopeهای آینده در این مجموعه **پیشنهادی** هستند؛ وجودشان در این گزارش، پیاده‌سازی را اثبات نمی‌کند. core عمومی است و به نام خانه LSF، شناسهٔ مدیر، شمارهٔ صفحه یا دامنهٔ یک مشتری وابسته نمی‌شود.

## مرور تمام مستندات قبلی و تقدم شواهد

تمام 13 فایل پیشین بازبینی شدند؛ دو JSON بزرگ با parser و پیمایش ساختاری بررسی شدند، نه اجرای declarationها. ساختار Repository و مسیرهای مرتبط با امنیت، فرم‌ها، ذخیره و رندر بررسی شدند؛ این کار ممیزی جامع همهٔ قابلیت‌های CRM/commerce نیست.

| اسناد قبلی | کاربرد فعلی و محدودیت |
|---|---|
| [01](01-MCP-PAGE-BUILDER-SOURCE-AUDIT.md) | خط مبنای قبل از MCP؛ جملهٔ «MCP وجود ندارد» اکنون تاریخی است |
| [02](02-BLOCK-CAPABILITY-CATALOG.json) | snapshot: 33 registered و20 declaration inline با هم‌پوشانی؛ union برابر49، نه53 |
| [03](03-PAGE-BUILDER-WRITE-BOUNDARY-AUDIT.md) | کمبود save boundary، workspace و snapshot کامل همچنان با سورس تأیید می‌شود |
| [04](04-MCP-TOOL-INVENTORY.md) | 13 read tool اکنون پیاده شده‌اند؛ write toolهای پیشنهادی هنوز وجود ندارند |
| [05](05-MCP-SECURITY-ARCHITECTURE.md) | اصول security معتبر؛ «token وجود ندارد» تاریخی؛ منع کامل Custom HTML با سیاست محدود سند19 جایگزین می‌شود |
| [06](06-MCP-IMPLEMENTATION-ROADMAP.md) | نام‌گذاری MCP-2/MCP-3 حفظ می‌شود؛ کار انجام‌شدهٔ MCP-1 دوباره توسعه داده نمی‌شود |
| [07](07-MCP-1-IMPLEMENTATION-REPORT.md) و [10](10-MCP-1-VERIFICATION.md) | پیاده‌سازی و شواهد fixture محلی؛ محدودیت تاریخیِ عدم اتصال واقعی با سند13 به‌روز شده است |
| [08](08-MCP-DEPENDENCY-ADR.md) | انتخاب 0.9.7 فقط برای local/testing؛ مجوز Production نیست |
| [09](09-MCP-CLIENT-CONNECTION-GUIDE.md) | راهنمای توسعه/CLI؛ مسیر self-service مشتری نهایی نیست |
| [11](11-MCP-RUNTIME-TOOL-CATALOG.json) | 13 ابزار و49 block؛ هر49 مورد `source_declarations` هستند و schema قطعی نوشتن نیستند |
| [12](12-MCP-1.1-LOCAL-OPERATIONAL-HANDOFF.md) | شواهد دیتابیس محلی در تاریخ خودش؛ تعدادها/IDs را به Production تعمیم نمی‌دهیم |
| [13](13-DESKTOP-AUTH-STABILIZATION.md) | اتصال مستقیم در نشست واقعی Desktop با تأیید کاربر؛ 13 ابزار و سه call موفق؛ bridge جایگزین فعال نشد |

گزارش‌های01 تا13 بدون بازنویسی حفظ شدند. در تعارض وضعیت جاری، سورس فعلی و شواهد اجرای جدیدتر مقدم‌اند؛ پیشنهاد آینده با وضعیت موجود خلط نمی‌شود.

## موجودی زیرساخت و فاصله تا محصول

| موضوع | وضعیت قابل اثبات | شاهد سورس | توسعهٔ لازم |
|---|---|---|---|
| MCP server | 13 ابزار read-only، Streamable HTTP POST | [Server](../../app/Mcp/Servers/KingPageBuilderServer.php)، [ReadTool](../../app/Mcp/Tools/ReadTool.php) | hardening و نسخهٔ پشتیبانی‌شده برای remote؛ write هنوز ممنوع |
| فعال‌سازی | flag پیش‌فرض false؛ provider فقط local/testing | [Provider](../../app/Providers/KingMcpServiceProvider.php)، [config](../../config/king-mcp.php) | status UI و operational disable زیر deployment gate |
| issuance/revoke | از قبل service مشترک؛ CLI آن را inject می‌کند | [McpTokenService](../../app/Mcp/Security/McpTokenService.php)، [command](../../app/Console/Commands/ManageKingMcpToken.php) | افزودن issuer authority، lifecycle پنلی، rotation و revoke-all؛ بدون Shell |
| token storage | secret تصادفی32بایتی، SHA-256، secret یک‌بار؛ hidden hash | [model](../../app/Models/KingMcpToken.php)، [migration](../../database/migrations/2026_12_02_000001_create_king_mcp_tokens_table.php) | metadata مدیریت و audit؛ secret بازیابی نمی‌شود |
| scopes | 9 scope، tools allowlist در discovery و dispatch | TokenService::SCOPES، ReadTool::allowed | effective permissions مبتنی بر issuer و owner؛ write scopeها آینده‌اند |
| installation | شرط installation ID در lookup/revoke، actor نصب جاری | McpAccess::handle، McpActor | provisioning/clone/restore policy، audience و canonical URL |
| user authorization | مدیر فعال در هر درخواست؛ session پنل جدا | [User](../../app/Models/User.php)، McpAccess | Page/Template/Media policy و delegation؛ کاربر غیرمدیر اکنون پنل ندارد |
| رکوردها | query policy برای list و ID، draft scope مجزا | [McpReadPolicy](../../app/CMS/Application/Queries/McpReadPolicy.php) | scope صفحه و targets هماهنگ در فرم پنل؛ freeze بخش در workflow |
| audit | فایل محلی بدون body/secret؛ خرابی audit موجب503 | McpAccess::handle | ledger امن، last activity، retention، multi-node و audit lifecycle |
| read-only guard | SQL غیرSELECT زیر guard رد می‌شود | [guard](../../app/Mcp/Security/McpReadOnlyGuard.php) | حفظ این ضمانت هنگام افزودن security telemetry و write commandهای محدود |
| Page Builder | Registry، Normalizer، هویت بلوک و renderer واقعی | [Registry](../../app/CMS/Blocks/BlockRegistry.php)، [SaveManager](../../app/CMS/Blocks/BlockEditorSaveManager.php) | قرارداد block-owned مستقل برای write؛ خواندن AST جای validator نیست |
| Settings | table key/value و service، cache درون درخواست | [SettingsService](../../app/Services/SettingsService.php)، [Setting](../../app/Models/Setting.php) | فقط کلیدهای عملیاتی مشخص؛ نه secret و نه عمومی‌کردن settings برای AI |
| Filament | پنل فارسی، resource/page discovery و session/CSRF | [AdminPanelProvider](../../app/Providers/Filament/AdminPanelProvider.php)، [ManageSiteSettings](../../app/Filament/Pages/ManageSiteSettings.php) | بخش مستقل integration با policy در هر action، نه فقط visibility |
| Revision | baseline هنگام اولین update، checksum و restore به فرم | [RevisionService](../../app/Services/Revisions/RevisionService.php)، [Snapshot](../../app/Services/Revisions/PageRevisionSnapshot.php) | create/publication/media snapshot کامل و versioned rollback |
| Draft | `pages.status` همان رکورد؛ status draft نسخهٔ کاری مستقل نیست | [Page](../../app/Models/Page.php)، [EditPage](../../app/Filament/Resources/PageResource/Pages/EditPage.php) | workspace برای Page منتشرشده؛ تا publish public row ثابت |
| Preview | رکورد ذخیره‌شده، auth مدیر و SEO noindex | [PreviewController](../../app/Http/Controllers/Admin/PreviewController.php) | preview همان candidate، sandbox، expiry و active-owner policy |
| Production | route/auth/issuer در چند لایه عمداً مسدودند | Provider، McpAccess، TokenService و command | بازبینی و تأیید جدا؛ صرف HTTPS یا flag کافی نیست |

## جزئیات مهمی که نباید آماده فرض شوند

`McpTokenService::issue()` صاحب credential را می‌گیرد، اما issuer انسانی مستقلی ندارد و نمی‌سنجد صادرکننده مجوز انتخابی را می‌تواند تفویض کند. `revoke(int $id)` نیز API مجاز برای فراخوانی مستقیم از action پنل بدون authorization جدید نیست. service مشترک موجود را تکمیل می‌کنیم؛ نه command را اجرا و نه سیستم PAT دوم نصب می‌کنیم.

`McpActor::recordIds`: grants=null همهٔ رکوردهای مجاز scope؛ object غیرnull نوع غایب را deny می‌کند. کلید `pages` با target kind=`page` یکسان نیست؛ فرم پنل باید mapping صریح و تست‌شده بسازد. `[]` به معنای همه نیست. installation فعلی trusted config است؛ Client نباید نصب/connection DB را انتخاب کند.

`get_page` version hash دارد، اما write با `expected_version` نداریم. lock فعلی `EditPage` stale overwrite را رد نمی‌کند. normalization ممکن است کل سند را canonical کند؛ محدودکردن payload به block هدف، به‌تنهایی مانع تغییر ناخواستهٔ سایر blockها نیست.

`PageRevisionSnapshot::FIELDS` شامل status، published_at، تصویر شاخص و referenceهای کامل رسانه نیست. sync تصویر شاخص بعد از تراکنش اصلی UI است. history موقت user/page/session، backup یا ledger دائمی نیست. Template Recipe draft نیز Template می‌سازد، نه workspace برگه.

Custom HTML فعلی raw HTML/CSS/JS مدیر مورد اعتماد است و با خروجی unescaped رندر می‌شود. این قابلیت را نمی‌توان بدون قرارداد و sanitization به AI تفویض کرد. سیاست محدود جدید در سند19 مشخص شده و هیچ کد یا محتوای legacy در این مرحله تغییر نکرده است.

## امنیت وابستگی و مرز شواهد

ممیزی lock در همین بررسی exit1 داشت: 59 زوج یکتای package/advisoryId روی21 پکیج. این تعداد آسیب‌پذیری مستقل نیست؛ یک GHSA ممکن است در چند package یا شناسهٔ provider گزارش شود. نتیجه و نمونه‌های upstream در [20](20-AI-PRODUCTION-READINESS-CHECKLIST.md) آمده است. رقم تاریخی57 در اسناد قبلی، نتیجهٔ همان اجرای قدیمی است و بازنویسی نشده.

Laravel قفل‌شده11.54.0 است؛ پایان پشتیبانی امنیتی Laravel11 برابر2026-03-12 است و در تاریخ این گزارش گذشته است. این نتیجه از [جدول رسمی پشتیبانی](https://laravel.com/docs/11.x/releases#support-policy) است. هیچ upgrade یا security bypass انجام نشد. runtime وب/Production، نسخهٔ نصب‌شدهٔ واقعی آنلاین، Nginx، backup عملیاتی و endpoint آنلاین در این مرحله بررسی نشده‌اند؛ همه gateهای pending هستند.

## حداقل پیشنهاد برای تأیید

ابتدا برنامهٔ رفع dependency/security در Local و staging تصویب شود؛ سپس PAT Manager و policyها، سپس اتصال آنلاین read-only. برای تغییر صفحهٔ live، MCP-2 و workspace/preview/approval/publication انسانی نیز الزام‌اند. OAuth، موتور مدل، schedule، multi-agent و CMS authoring فراگیر برای این Pilot شرط شروع نیستند؛ هدف نهایی onboarding کاملاً بدون خط فرمان، gate جدا در سند16 دارد.
