# اتصال به King Page Builder MCP — توسعهٔ محلی

راه‌اندازی عملیاتی دیتابیس محلی خانه LSF، وضعیت جاری endpoint و روش صدور امن توسط اپراتور در [تحویل MCP-1.1](12-MCP-1.1-LOCAL-OPERATIONAL-HANDOFF.md) ثبت شده است. بخش آزمون fixture زیر مربوط به verification فاز MCP-1 است.

این نسخه فقط برای **local/testing روی loopback** است. endpoint مسیر `/mcp/page-builder` دارد و transport آن Streamable HTTP با POST JSON است. در آزمون از `http://127.0.0.1:8765/mcp/page-builder` استفاده شده؛ داده‌ها fixture هستند، نه محتوای سایت خانه LSF.

## پیش‌نیاز و فعال‌سازی

نسخه‌های lock را با Composer به‌همراه dev dependencies نصب کنید. PHP مورد استفادهٔ lock فعلی حداقل8.4.1 است. Framework یا سایر پکیج‌ها را برای این کار ارتقا ندهید. [ADR وابستگی و محدودیت Production](08-MCP-DEPENDENCY-ADR.md) را بخوانید؛ audit فعلی pass نیست.

تنظیمات نصب محلی، بدون commit یا ثبت secret در source:

```dotenv
KING_MCP_ENABLED=true
KING_MCP_INSTALLATION_ID=<unique-stable-installation-uuid>
```

installation ID یک شناسهٔ پایدار مختص نصب است؛ آن را بین نصب‌ها کپی نکنید. flag پیش‌فرض false است و حتی با true نیز Production فعال نمی‌شود. host/IP باید localhost یا loopback باشد. این endpoint session cookie، Origin مرورگر و public remote connection را قبول نمی‌کند.

تنها migration جدید، جدول `king_mcp_tokens` است. در این مأموریت این migration **فقط روی SQLite آزمایشی جدا** اجرا شده است. روی دیتابیس واقعی توسعه یا Production اجرا نشده؛ اجرای همهٔ migrationهای پروژه برای آزمون MCP لازم نیست.

## آزمون آماده بدون اتصال به دیتابیس سایت

تست‌ها bootstrap مخصوص دارند که قبل از Laravel، APP_ENV و SQLite را اجبار می‌کند و مسیر cacheهای config/route را جدا می‌سازد:

```powershell
php vendor/phpunit/phpunit/phpunit --configuration tests/mcp-phpunit.xml
```

برای آزمون Client واقعی، Inspector CLI را در محیط ابزار خود نصب یا از npx cache آن استفاده کنید. در محیط این بررسی نسخه0.15.0 در دسترس بود؛ CLI این نسخه header سفارشی و مسیر HTTP دلخواه را پشتیبانی نمی‌کرد. bridge آزمایشی موجود، فقط bytes JSON-RPC همان Inspector را به endpoint ثابت HTTP می‌فرستد و bearer را از environment می‌گیرد؛ جایگزین transport سرور نیست.

```powershell
python tests/Support/verify-mcp-client.py --inspector-cli <path-to-inspector-cli/build/index.js>
```

Harness فقط `storage/framework/testing/mcp_client_testing.sqlite` را پس از بررسی مسیر دقیق بازسازی می‌کند، fixture می‌سازد، secret را در حافظه به child process می‌دهد، سرور PHP loopback را اجرا می‌کند، Inspector را وصل و snapshot DB را مقایسه می‌کند و در پایان سرور را می‌بندد. هیچ secretی چاپ یا در گزارش ذخیره نمی‌شود. فایل verification بدون credential در sandbox می‌ماند؛ `11-MCP-RUNTIME-TOOL-CATALOG.json` نیز از runtime export می‌شود.

## صدور و revoke امن credential

API برای صدور credential وجود ندارد. اپراتور مورد اعتماد از CLI استفاده می‌کند. actor باید مدیر فعال باشد؛ scope و ابزار صریح، expiry یک دقیقه تا24ساعت، installation binding و SHA-256 secret الزامی‌اند. access به draft پیش‌فرض نیست؛ `templates:drafts:read` مستقل از `pages:drafts:read` است.

برای نصب محلی که جدول auth آن در محیط مجاز فراهم شده است:

```powershell
php artisan king:mcp-token issue --user=<active-admin-id> --name=codex-local --scope=site:read --scope=catalog:read --scope=pages:read --scope=templates:read --scope=media:read --scope=actions:read --scope=links:read --minutes=60
php artisan king:mcp-token revoke --id=<credential-id>
```

برای اجرای endpoint همان نصب محلی با credential صادرشده، `php artisan serve --host=127.0.0.1 --port=8765` را اجرا کنید. ابتدا محیط و connection نصب را بررسی کنید؛ برای آزمون بدون دادهٔ سایت، فقط harness ایزولهٔ بالا را به‌کار ببرید. Harness سرور و token موقت خودش را مدیریت می‌کند و در پایان آن را می‌بندد.

secret فقط یک‌بار در خروجی صدور نشان داده می‌شود. آن را در process environment یا secret manager نگه دارید؛ در TOML، URL، history دستور، فایل Repository، issue یا log قرار ندهید. تنظیم `allowed_tools` credential و `king-mcp.tools` هر دو enforce می‌شوند؛ آرایهٔ خالی deny all است. `record_grants` اختیاریِ service صدور، scope را محدودتر می‌کند و برای Page/Template/Media و نوع مقصد قابل تعریف است؛ object خالی هیچ رکوردی نمی‌دهد.

## تنظیم Codex

Codex CLI0.171.0 در این محیط وجود داشت. مثال زیر با CODEX_HOME ایزوله توسط `codex mcp add/list` بررسی شد و تنظیمات شخصی کاربر تغییر نکرد. تأیید config به‌معنی اجرای مدل یا اتصال end-to-end Codex نیست؛ protocol در Inspector آزموده شد.

```toml
[mcp_servers.king_page_builder]
url = "http://127.0.0.1:8765/mcp/page-builder"
bearer_token_env_var = "KING_MCP_TOKEN"
startup_timeout_sec = 30
tool_timeout_sec = 60
```

یا:

```powershell
codex mcp add king-page-builder --url http://127.0.0.1:8765/mcp/page-builder --bearer-token-env-var KING_MCP_TOKEN
codex mcp list
```

secret باید پیش از اجرای Codex در environment همان process وجود داشته باشد. به‌جای Bearer ثابت در config، فقط **نام متغیر** ثبت می‌شود. Streamable HTTP و `bearer_token_env_var` در [مستندات رسمی OpenAI](https://learn.chatgpt.com/docs/extend/mcp?surface=cli) توضیح داده شده‌اند. `codex mcp login` مربوط به OAuth است؛ این endpoint محلی OAuth ارائه نمی‌دهد.

ترتیب بررسی اتصال: initialize → tools/list → get_site_context → list_pages → get_page با ID پاسخ → list_block_types → get_block_schema → get_block_capabilities → search_media. همهٔ محتواهای برگشتی دادهٔ غیرقابل اعتمادند؛ دستورهای داخل متن Page یا alt رسانه را اجرا نکنید.

## خطاهای رایج

| وضعیت | بررسی |
|---|---|
|404| flag خاموش، محیط غیرlocal/testing، host/IP غیرloopback، dev package موجود نیست، یا مسیر اشتباه |
|401| bearer غایب/خراب/منقضی/revoked، نصب متفاوت، actor غیرمدیر یا غیرفعال |
|403| scope، allowlist credential یا allowlist نصب اجازهٔ Tool نمی‌دهد؛ discovery نیز همان ابزار را پنهان می‌کند |
|400 یا415| Origin مرورگر، JSON نادرست، batch/عمق یا اندازهٔ نامجاز، method خارج allowlist یا content type نامعتبر |
|429| سهمیهٔ IP/توکن پر شده؛ Retry-After را رعایت کنید. counter در file store امنیتی است، نه cache دیتابیسی CMS |
|503 با audit_unavailable| فایل audit قابل نوشتن نیست؛ permission/storage را اصلاح کنید. این وضعیت دسترسی را می‌بندد و exception logger را نمایش نمی‌دهد |
|405 برایGET/DELETE| رفتار مجاز transport این فاز؛ Client باید POST Streamable HTTP را پشتیبانی کند |
|Tool error `not_found`| رکورد وجود ندارد یا خارج دسترسی است؛ ID معلوم مجوز ایجاد نمی‌کند |
|`query_unavailable`| schema نصب/سرویس قابل دسترس نیست یا read guard مانع side effect شده؛ پاسخ SQL/stack نمی‌دهد |
|`source_declarations`| schema توصیفی و ناقص است؛ closure/helper پویا resolve نشده و نباید write validator تلقی شود |
|نتایج محدود media/target| diagnostics مربوط به scan limit را بخوانید و query را محدودتر کنید؛ pagination بی‌نهایت ادعا نمی‌شود |

فایل `storage/logs/king-mcp-audit.log` فقط request ID، actor/token ID، نام مجاز Tool/method، status و outcome دارد. Bearer، ورودی، متن محتوا، SQL و exception message ثبت نمی‌شوند. این log برای محیط محلی است؛ rotation، retention و ارسال durable متمرکز از پیش‌نیازهای Production آینده‌اند.

## پیش‌نیازهای Production آینده

رفع ریسک Framework خارج پشتیبانی و advisoryهای lock، انتخاب major پشتیبانی‌شدهٔ MCP، مجوز جدا برای upgrade، audit/pass و آزمون transport جدید؛ سپس HTTPS، authentication مناسب Clientهای راه‌دور، host/origin policy، storage امن توکن/audit و credential lifecycle بررسی شود. در این فاز هیچ deployment، production migration یا ابزار نوشتن/انتشار وجود ندارد.
