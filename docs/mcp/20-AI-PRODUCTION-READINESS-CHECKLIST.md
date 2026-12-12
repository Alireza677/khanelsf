# King AI Integration — Production Readiness Checklist

تاریخ گزارش: 2026-12-05. تصمیم فعلی: **No-Go برای فعال‌سازی MCP روی Production**. این سند مجوز تغییر environment gate، استقرار، ارتقا، migration یا آزمون نفوذ روی khanelsf.ir نیست. آزمون‌های محلی قبلی در سند13 جایگزین gateهای زیر نمی‌شوند.

## بازسنجی dependency و Framework

در این بررسی Composer2.8.8 و PHP CLI8.4.23، ممیزی زیر را بدون scripts/plugins و بدون تغییر lock اجرا کردند:

```powershell
composer --no-plugins --no-scripts --no-cache audit --locked --format=json --no-interaction
```

خروجی JSON معتبر و exit1: **59 زوج یکتای package/advisoryId روی21 پکیج**؛ abandoned خالی. ردیف تکراری با همان شناسهٔ PKSA در یک package حذف شد. برخی providerها برای یک GHSA چند شناسه و برخی advisoryها برای چند component ردیف دارند؛ این عدد «59 آسیب‌پذیری مستقل» نیست. به‌جای قیاس خام با عدد تاریخی57 در سند08، وضعیت fail و جزئیات هر advisory مبنای triage است. JSON خالی/parse ناموفق به‌عنوان audit صفر یا pass پذیرفته نشد.

| package در lock | نسخه | تعداد زوج‌های advisory یکتا | نوع dependency |
|---|---|---:|---|
| dompdf/dompdf | 3.1.5 | 6 | runtime |
| filament/actions | 3.3.52 | 3 | runtime |
| filament/filament | 3.3.52 | 3 | runtime |
| filament/forms | 3.3.52 | 5 | runtime |
| filament/infolists | 3.3.52 | 1 | runtime |
| filament/notifications | 3.3.52 | 1 | runtime |
| filament/tables | 3.3.52 | 2 | runtime |
| laravel/framework | 11.54.0 | 8 | runtime |
| league/commonmark | 2.10.0 | 2 | runtime |
| league/csv | 9.28.0 | 1 | runtime |
| league/flysystem | 3.35.2 | 1 | runtime |
| livewire/livewire | 3.8.0 | 1 | runtime |
| phpoffice/phpspreadsheet | 3.10.7 | 4 | runtime |
| symfony/filesystem | 7.4.18 | 1 | runtime |
| symfony/html-sanitizer | 7.4.14 | 4 | runtime |
| symfony/http-foundation | 7.4.16 | 6 | runtime |
| symfony/http-kernel | 7.4.16 | 2 | runtime |
| symfony/mailer | 7.4.15 | 2 | runtime |
| symfony/mime | 7.4.16 | 1 | runtime |
| symfony/routing | 7.4.15 | 3 | runtime |
| symfony/yaml | 7.4.13 | 2 | dev |

وجود یک critical در دادهٔ provider نیازمند triage است، اما به‌معنای exploit اثبات‌شدهٔ King نیست. مثال: [advisory رسمی Laravel TokenGuard](https://github.com/laravel/framework/security/advisories/GHSA-f9x3-7vq9-cph6) به token API guard مربوط است؛ `config/auth.php` فعلی فقط guardهای session web/client دارد و MCP verifier اختصاصی خودش را دارد. این مشاهده claim آسیب‌ناپذیری کل framework نیست و advisory را از audit حذف نمی‌کنیم.

[advisory رسمی Filament mounted action](https://github.com/filamentphp/filament/security/advisories/GHSA-qvqf-qc49-v7f8) شامل شاخهٔ3 قبل از3.3.59 است؛ lock3.3.52 در دامنهٔ اعلام‌شده قرار می‌گیرد. بنابراین hidden/disabled action در پنل token manager مرز امنیتی کافی نیست؛ authorization باید هنگام اجرا در service تکرار شود و patch مرتبط در برنامهٔ ارتقای مجاز لحاظ شود. این حد patched، به‌تنهایی نسخهٔ نهایی پیشنهادی یا رفع سایر advisoryها نیست.

طبق [جدول رسمی Laravel](https://laravel.com/docs/11.x/releases#support-policy)، پشتیبانی امنیتی11 در2026-03-12 پایان یافته است. پکیج MCP0.9.7 نیز در `require-dev` است و نصب معمول `--no-dev` آن را فراهم نمی‌کند. نیاز root=`PHP ^8.2` تضمین نصب lock روی8.2 نیست؛ بخشی از lock به8.4.1 یا بالاتر نیاز دارد. نسخهٔ PHP/FPM، extensions و lock واقعی آنلاین هنوز بررسی نشده‌اند.

طرح رفع: PR/ADR جدا در Local برای انتخاب مجموعهٔ پشتیبانی‌شدهٔ Laravel/Filament/Livewire/MCP/PHP و dependencies مرتبط، solver ایزوله، triage تمام advisoryها، regression و سپس staging. در این مرحله هیچ update/install/ignore-platform، `-W`، advisory ignore یا انتقال dependency به runtime انجام نمی‌شود. صفر advisory شناخته‌شده برای خود laravel/mcp در این پاسخ به‌معنی آماده‌بودن Production نیست.

## gateهای الزامی برای read-only آنلاین

همهٔ سطرها تا ثبت شاهد واقعی **pending/blocked** هستند؛ «قابل طراحی» معادل «قبول» نیست.

| Gate | معیار عبور و شاهد لازم | وضعیت فعلی |
|---|---|---|
| P01 — پشتیبانی و security | نسخهٔ maintained، lock تأییدشده، audit معتبر pass یا triage رسمی با تصمیم امنیتی؛ critical/high بی‌راهکار مانع Pilot | blocked؛ audit fail و Laravel EOL |
| P02 — dependency runtime | MCP و schema reader لازم در release بدون dev به‌صورت مصوب موجود؛ عدم اتکا به vendor کامپیوتر توسعه | blocked؛ MCP در require-dev |
| P03 — مجوز بازکردن remote | review Provider/McpAccess/TokenService/command و تأیید جایگزینی قفل local با remote boundary | انجام نشده؛ قفل فعلی حفظ می‌شود |
| P04 — HTTPS و canonical host | certificate معتبر، origin/URL نصب از config مورد اعتماد، HTTP token transport ممنوع | آنلاین بررسی نشده |
| P05 — proxy و auth header | Authorization تا PHP-FPM سالم و بدون log؛ spoofed forwarded host/IP deny؛ trusted proxies مشخص | Nginx/FPM واقعی بررسی نشده |
| P06 — transport | initialize با JSON-RPC معتبر، notification202، tools/list و سه call در Desktop واقعی؛ JSON/SSE و timeout سازگار | فقط local تأیید شده |
| P07 — PAT Manager | issue/revoke/rotate از پنل بدون Shell، owner/delegation subset و secret one-time | هنوز ساخته نشده |
| P08 — record privacy | list و ID policy برابر؛ draft/private/targets و cross-installation negative tests | پایهٔ local موجود؛ remote و granular owner pending |
| P09 — emergency lifecycle | disable/revoke-all روی همهٔ workerها مؤثر؛ re-enable توکن قبلی را زنده نکند | قابلیت پنلی/چندگرهی موجود نیست |
| P10 — audit | sink durable، دسترسی محدود، redaction، failure behavior، retention/rotation و last activity | فایل local کافی نیست |
| P11 — budgets | app/proxy limits برای body، output، rate/concurrency/time؛ آزمون فشار محدود در staging | فقط اعداد local؛ benchmark online ندارد |
| P12 — isolation | identity مستقل نصب و clone/restore، DB resolver غیرقابل انتخاب، audience/host صحیح | foundation موجود؛ عملیات Production اثبات نشده |
| P13 — backup/restore | backup DB/media/config امن، restore drill در محیط جدا و جلوگیری از احیای credentialهای revoked | هیچ drill در این مرحله اجرا نشده |
| P14 — rollout/rollback | feature default-off، staging همان artifact، برنامهٔ rollback release و auth emergency از پنل | pending |
| P15 — پذیرش client | build پشتیبانی‌شده Desktop، اتصال واقعی remote و مسیر onboarding صادقانهٔ GUI/PAT یا OAuth | local Desktop موفق؛ remote/self-service pending |

## HTTPS، Nginx و Streamable HTTP

Nginx و reverse proxy باید header احراز را بدون تغییر به upstream/FastCGI برسانند؛ credential در access/error/debug log، URL یا cache key نیاید. allowlist host و trusted proxy chain از تنظیمات استقرار تعریف شود؛ `X-Forwarded-For` یا `Host` ارسالی client هویت نصب یا مجوز remote ایجاد نمی‌کند. auth endpoint پشت browser challenge یا redirect تعاملی ناسازگار با MCP قرار نگیرد. TLS termination و ارتباط داخلی با مدل threat نصب بررسی شوند.

برای پاسخ SSE در صورت استفاده، buffering/cache/compression latency و read timeout آزموده شوند؛ پاسخ JSON نباید در cache عمومی/CDN ذخیره شود. در remote MVP همان POST ساده می‌تواند کافی باشد؛ optional background GET، resumability و stateful session بدون نیاز واقعی اضافه نمی‌شوند. رفتار405 برای قابلیت‌های اختیاری با client هدف آزموده می‌شود. [مشخصات رسمی transport](https://modelcontextprotocol.io/specification/2025-11-25/basic/transports) مرجع session/header/protocol و negotiation است.

اعداد local اکنون input32KiB، output1MiB، pagination50، depth32، token60/min وIP180/min هستند. اینها نقطهٔ شروع آزمون‌اند، نه ظرفیت مصوب Production. payload صفحات واقعی و پیش‌نمایش ممکن است از32KiB بزرگ‌تر باشند؛ سقف با benchmark و PR مشخص تغییر می‌کند، نه حذف limit. limit proxy باید با app سازگار باشد و413/429/timeout، credential و partial content افشا نکند. IP مشترک پشت proxy نباید همهٔ مشتریان را یک bucket کند؛ token/owner/tool نیز budget دارند.

MCP bearer endpoint از session admin جدا می‌ماند و CORS عمومیِ credentialed یا Origin دلخواه نمی‌گیرد. UI پنل/consent/approval session+CSRF معتبر دارند؛ originهای موردنیاز هر مسیر جدا بررسی شوند. session ID مجوز نیست، lookup/permission در هر request و پیش از mutation برقرار است؛ token revoked در session قدیمی نیز deny می‌شود.

## gateهای افزوده برای ویرایش و انتشار

| Gate | شرط لازم |
|---|---|
| W01 | PageSaveService مشترک با parity Filament/MCP و actor صریح |
| W02 | block-owned write contracts کامل برای allowlist کوچک Pilot؛ AST metadata کافی نیست |
| W03 | workspace مستقل، public page ثابت، scope authorization انسانی و frozen Hero |
| W04 | optimistic concurrency، idempotency و strict field/block operation allowlist |
| W05 | preview همان candidate، sandbox/CSP، نبود cookie مدیر و form/payment side effect |
| W06 | approval نهایی انسانیِ hash/base/dependencies، expiry و atomic consume |
| W07 | publication/revision/featured media/audit اتمیک، publish فقط انسانی در Pilot |
| W08 | rollback نسخهٔ کامل به‌صورت publication جدید و restore drill محتوایی |
| W09 | proof عدم تغییر دیگر pageها، Hero، global template/navigation و legacy unknown |
| W10 | در صورت استفاده از Custom HTML، safe-fragment contract و sanitizer patched و آزمون bypass همهٔ entry pointها |

بدون W01 تاW09، «مدیریت محتوای آنلاین» مجاز نیست؛ صرف سبزشدن read-only کافی نیست. W10 فقط اگر HTML سفارشی در محدودهٔ Pilot انتخاب شود شرط انتشار همان محتواست؛ غیرفعال‌بودن آن، استفاده از blockهای استاندارد را متوقف نمی‌کند.

## شواهد release و عملیات حادثه

برای هر gate: owner مسئول، تاریخ، commit/artifact، نسخهٔ dependency/runtime، تست/نتیجه و تصمیم reviewer ثبت شود. مدیر محصول جای security reviewer، و مدل AI جای هر دو تصمیم نمی‌گیرد. وضعیت live از سند یا checkbox دستی جعل نمی‌شود. هیچ penetration test یا فراخوانی endpoint Production در این بررسی انجام نشده است.

در حادثه: مدیر از پنل disable/revoke-all می‌کند، security events و request IDs حفظ می‌شوند، release در فرایند عملیاتی مجاز rollback می‌شود و auth مجدداً provision می‌شود. دستور Shell ابزار AI Content Designer نیست؛ عملیات زیرساخت مسئولیت اپراتور توسعه/استقرار است. restore دیتابیسِ قدیمی بدون invalidate کردن credentialها می‌تواند token لغوشده را احیا کند و باید در runbook ممنوع شود.
