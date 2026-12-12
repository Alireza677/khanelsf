# ADR MCP-1 — transport نسخه‌دار و توسعهٔ فقط محلی

تاریخ تصمیم: 2026-12-02، Asia/Tehran. وضعیت: **پذیرفته برای local/testing؛ ممنوع برای Production**.

## زمینه و شواهد

شروع کار روی branch `main`، commit `680a0f764ced59f4ceb6ffe79e1a1a3b9d506880` بود. تنها تغییر موجود، شش گزارش ثبت‌نشدهٔ `docs/mcp/` از MCP-0 بود؛ آن فایل‌ها حفظ شدند. Laravel در lock برابر 11.54.0، Filament برابر3.3.52 و PHP CLI برابر8.4.23 است. چند dependency موجود حداقل PHP8.4.1 می‌خواهند؛ root constraint به‌تنهایی نمایندهٔ حداقل عملی lock نیست.

طبق [سیاست رسمی Laravel11](https://laravel.com/docs/11.x/releases#support-policy)، پایان اصلاحات امنیتی این نسخه 2026-03-12 بوده است. [سیاست امنیتی MCP](https://raw.githubusercontent.com/laravel/mcp/0.x/.github/SECURITY.md) اصلاحات امنیتی را به آخرین major محدود می‌کند. بنابراین حل‌شدن Composer معادل مناسب‌بودن برای استقرار نیست.

بررسی انتشارها در 2026-12-02: آخرین نسخهٔ منتشرشده `laravel/mcp v1.3.0` با تاریخ انتشار2026-11-23 است؛ نیاز Illuminate آن12.41.1 یا13 است. [metadata انتشار](https://packagist.org/packages/laravel/mcp)، [composer.json رسمی نسخه1.3.0](https://raw.githubusercontent.com/laravel/mcp/v1.3.0/composer.json).

شاخهٔ سازگار به0.5.0 محدود نیست: نسخه‌های0.5.9،0.6.7،0.7.2،0.8.2 و0.9.7 نیز در composer.json رسمی Laravel11.45.3 را قبول می‌کنند. نسخهٔ نهایی بررسی‌شدهٔ0.x یعنی **0.9.7** در2026-10-21 منتشر شده و PHP `^8.2`، Illuminate `^11.45.3|^12.41.1|^13.0` و `symfony/process ^7.4.5|^8.0.5` می‌خواهد. [قرارداد رسمی0.9.7](https://raw.githubusercontent.com/laravel/mcp/v0.9.7/composer.json).

## Compatibility gate اجراشده

در `storage/framework/testing/mcp-dependency-gate/` کپی composer.json/lock، بدون env برنامه، scripts یا autoload پروژه ساخته شد. دستورات زیر اجرا شدند:

```powershell
composer update laravel/mcp --dry-run --no-scripts --no-plugins --no-interaction --working-dir=storage/framework/testing/mcp-dependency-gate
composer update laravel/mcp --no-install --no-scripts --no-plugins --no-interaction --working-dir=storage/framework/testing/mcp-dependency-gate
composer audit --locked --format=json --working-dir=storage/framework/testing/mcp-dependency-gate
```

نتیجهٔ solver برای0.9.7: دو نصب جدید، **صفر تغییر نسخه در dependencyهای موجود**. `illuminate/json-schema v12.72.0` و `laravel/mcp v0.9.7` اضافه شدند. dry-run جدا برای1.3.0 در `mcp-latest-gate` با exit2 شکست خورد: Illuminate container12/13 با Laravel11 قفل‌شده سازگار نیست. از `-W`، ignore-platform، حذف advisory یا غیرفعال‌سازی security check استفاده نشد.

Composer audit روی lock نهایی نیز اجرا شد: exit1، **۵۷ advisory یکتا روی۲۱ پکیج**؛ پاسخ provider شامل114 ردیف تکرارشونده بود. advisory شناخته‌شده برای laravel/mcp در این پاسخ صفر بود. صفر advisory شناخته‌شده، تضمین نبود آسیب‌پذیری نیست. هشدارهای dependencyهای موجود، از جمله framework/Filament/Livewire/Symfony، حل نشده‌اند؛ ارتقای آنها خارج مجوز این فاز است. audit شکست‌خورده، gate Production را بسته نگه می‌دارد؛ نتیجه به‌عنوان pass گزارش نشده است.

## تصمیم

- `laravel/mcp` دقیقاً **0.9.7** به `require-dev` اضافه شد. نسخهٔ قدیمی صرفاً به‌خاطر سازگاری انتخاب نشد؛ جدیدترین0.x سازگار بررسی شد و ریسک نگهداری به محدودیت اجرایی تبدیل شد.
- `nikic/php-parser 5.8.0` که از قبل در lock موجود بود، به‌عنوان dependency مستقیم Reader سورس اعلام شد؛ نسخه‌اش عوض نشد.
- مقایسهٔ lock نهایی با commit آغاز، **هیچ تغییر نسخه‌ای برای پکیج‌های قبلی** نشان نمی‌دهد. Laravel/Filament/PHP ارتقا نیافتند. تنها دو پکیج بالا به lock اضافه شدند.
- `KingMcpServiceProvider` و middleware تنها `local/testing` را می‌پذیرند. flag به‌تنهایی نمی‌تواند Production را فعال کند. درخواست باید loopback IP و host معتبر داشته باشد و Origin مرورگر پذیرفته نمی‌شود.
- flag پیش‌فرض خاموش است؛ installation ID صریح، actor فعال، bearer محدود و policy نیز ضروری‌اند. در این فاز OAuth، Passport یا Sanctum نصب نشد؛ secret تصادفی256بیتی، SHA-256 در DB و مجوز محدود در سرور استفاده می‌شود.

## Protocol و authentication

سورس نصب‌شده0.9.7 در `Enums/ProtocolVersion.php` نسخه‌های2025-11-25،2025-06-18،2025-03-26 و2024-11-05 را پشتیبانی می‌کند. `Registrar::web` و `HttpTransport`، POST JSON/Streamable HTTP را اجرا می‌کنند؛ GET stream و DELETE اختیاری را405 می‌دهند. ابزارهای این سرور streaming ندارند. session ID مجوز دسترسی نیست؛ هر POST دوباره bearer را بررسی می‌کند.

خود پکیج middleware و integrationهای auth دارد، اما به‌تنهایی policy دامنه را فراهم نمی‌کند. این پیاده‌سازی از credential اختصاصی King، expiry/revoke، tool allowlist و query policy استفاده می‌کند و session پنل/مشتری را قبول نمی‌کند.

Codex از Streamable HTTP و bearer محیطی پشتیبانی می‌کند؛ نمونهٔ config با CLI0.171.0 در CODEX_HOME ایزوله parse شد. [مستندات رسمی OpenAI](https://learn.chatgpt.com/docs/extend/mcp?surface=cli). آزمون واقعی protocol با MCP Inspector از مسیر bridge آزمایشی به HTTP انجام شده است؛ config parsing با اجرای end-to-end مدل Codex یکسان نیست.

## گزینه‌های رد یا موکول‌شده

| گزینه | تصمیم |
|---|---|
| نصب بی‌قید آخرین MCP | ناسازگار؛ بدون upgrade مجاز نیست |
| نصب0.5.0 فقط براساس گزارش قبلی | نسخه‌های سازگار جدیدتر وجود دارند؛ انتخاب نشد |
| ارتقای Laravel/Filament | نیازمند مجوز جدا و regression/security work مستقل |
| نوشتن transport اختصاصی | هزینه و خطر نگهداری protocol موازی؛ انجام نشد |
| فعال‌سازی روی Production با پذیرش هشدار | ممنوع؛ کد نیز مانع آن است |
| OAuth عمومی/remote installation | فاز بعد از رفع ریسک dependency و انتخاب transport پشتیبانی‌شده |

معیار بازنگری: Framework و پکیج‌های دارای advisory به نسخهٔ مورد تأیید ارتقا یابند، MCP پشتیبانی‌شده انتخاب شود، audit امنیتی پاس شود، سپس HTTPS/origin/host/auth و آزمون‌های شبکهٔ Production مستقلاً بررسی شوند. حذف قفل local/testing در همین فاز مجاز نیست.
