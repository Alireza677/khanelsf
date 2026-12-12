# King MCP — Desktop Authentication Stabilization

تاریخ: 2026-12-03، Asia/Tehran. نتیجه: اتصال **مستقیم Streamable HTTP** پس از اصلاح محدود در نشست واقعی Codex Desktop توسط کاربر تأیید شد. Bridge جایگزین نیز آماده و آزموده است، اما فعال نشد؛ معیار شرطیِ جایگزینی اتصال مستقیم دیگر برقرار نیست. هیچ ابزار، Scope یا قابلیت Page Builder اضافه نشده است.

## تشخیص مبتنی بر شواهد

CLI نسخهٔ `0.171.0` و باینری Desktop نسخهٔ `0.171.0-alpha.13.2` از `C:\Users\Marco\.codex\config.toml` استفاده می‌کنند. برای King فایل پروژه یا override اختصاصی در command line پیدا نشد. باینری Desktop نیز با `mcp get king_page_builder --json` تنظیم مؤثر اصلاح‌شده را تأیید کرد؛ این بررسی parsing به‌تنهایی معیار پذیرش نبود.

| وضعیت هنگام تشخیص | محیط CLI/ابزار فعلی | فرایند Desktop |
|---|---|---|
| `KING_MCP_TOKEN` | موجود؛ قالب خام نامعتبر، با trim معتبر | موجود و دارای قالب معتبر |
| `KING_MCP_AUTHORIZATION` | موجود؛ با فاصلهٔ اضافی | غایب |
| config King | `env_http_headers = { Authorization = "KING_MCP_AUTHORIZATION" }` | همان فایل، ولی مقدار environment لازم در فرایند نبود |

فقط وضعیت و اعتبار قالب متغیرهای نام‌برده بررسی شد. مقادیر environment فرایندها، توکن، هدر، dump حافظه و بدنهٔ پاسخ‌های محتوایی ذخیره یا چاپ نشدند.

شواهد درخواست واقعی: خطای Desktop از PID 9140 در لاگ Codex در `2026-12-03 09:24:49 UTC` با audit محلی Laravel در `12:54:49 Asia/Tehran` تطابق داشت. Laravel همان درخواست را با HTTP 401، `authorization_present=false`، `bearer_format_valid=false` و `auth_failure=missing_authorization` ثبت کرد. بنابراین درخواست به Laravel رسیده بود و رد شدن این مورد ناشی از هدر غایب بود؛ Loopback مانع آن نبود. این تشخیص را نمی‌توان بدون شواهد به تمام آزمایش‌های تاریخی با تنظیمات دیگر تعمیم داد.

متغیر User نیز فاصلهٔ اضافی داشت. بازتولید با مقدار خام HTTP 401 و `invalid_bearer` داد؛ همان credential با حذف فاصلهٔ پیرامونی در حافظه initialize معتبر داد. credential جدید صادر نشد و expiry، revoke، installation، actor و مجوزها تغییر نکردند. یک probe کنترل‌شده با credential موجود در environment خود Desktop نیز initialize معتبر داد؛ این probe مستقل به‌عنوان نشست واقعی GUI شمرده نشد.

برای تشخیص امن، audit موجود `McpAccess` با سه طبقه‌بندی بالا توسعه یافت. علت auth صرفاً یکی از missing/invalid/unknown-or-wrong-installation/revoked/expired/actor-ineligible است؛ پاسخ بیرونی همچنان خطای عمومی قبلی را دارد. مقدار یا fingerprint جدیدی از credential ثبت نمی‌شود. آزمون طبقه‌بندی و عدم ثبت secret موفق است.

## اصلاح محدود و پشتیبان

پیش از تغییر فایل، نسخهٔ بایت‌به‌بایت و تأییدشده ایجاد شد:

`C:\Users\Marco\.codex\config.toml.king-auth-20261203T092448Z.bak`

در جدول King فقط منبع credential از `env_http_headers` به متغیری برگشت که فرایند Desktop واقعاً دارد:

```toml
[mcp_servers.king_page_builder]
url = "http://127.0.0.1:8765/mcp/page-builder"
bearer_token_env_var = "KING_MCP_TOKEN"
startup_timeout_sec = 30
tool_timeout_sec = 60
```

مقایسهٔ TOML و مقایسهٔ متنِ خارج از جدول King تأیید کرد سایر تنظیمات، از جمله `wordpress_akhgar` و `node_repl`، تغییر نکرده‌اند. مقدار موجود `KING_MCP_TOKEN` در User فقط از فاصلهٔ پیرامونی پاک شد؛ همان secret در محل ازپیش‌موجود حفظ شد، نه در فایل جدید. متغیر قدیمی `KING_MCP_AUTHORIZATION` دیگر در config King مرجع ندارد و دست‌کاری نشد. فرایندهای ازپیش‌فعال environment خود را نگه می‌دارند؛ Reload اتصال/نشست تازه برای خواندن config لازم بود.

این تنظیم مطابق [مستندات رسمی OpenAI برای MCP](https://learn.chatgpt.com/docs/extend/mcp?surface=cli) است. پس از اصلاح، لاگ خود فرایند Desktop رویداد `Service initialized` برای King Page Builder را نشان داد؛ سپس کاربر اجرای واقعی ابزارها را تأیید کرد.

## اعتبارسنجی PowerShell و سایت محلی

بدنهٔ پاسخ تاریخی PowerShell در اختیار این بررسی نبود؛ به‌جای معتبر فرض کردن HTTP 200، آزمون دوباره با PowerShell اجرا شد. initialize با شناسهٔ 702 و نسخهٔ `2025-11-25` بازگشت:

- HTTP 200 و `jsonrpc="2.0"`؛
- شناسهٔ پاسخ دقیقاً برابر شناسهٔ درخواست؛
- بدون `error` و دارای `result.protocolVersion`، `serverInfo.name="King Page Builder"` و قابلیت tools.

همچنین نسخه‌های `2025-03-26`، `2025-06-18` و `2025-11-25` در probe کنترل‌شده initialize معتبر داشتند. آزمون Bridge صریحاً HTTP 200 همراه JSON-RPC error را موفقیت initialize تلقی نمی‌کند.

MCP Inspector موجود، از ورودی STDIO قبلی و runtime مشترک به endpoint واقعی محلی متصل شد. `verify-mcp-local-bridge.py` دقیقاً 13 ابزار با `readOnlyHint=true` و سه فراخوانی موردنیاز را تأیید کرد. خروجی هر ابزار در حافظه بررسی شد و در گزارش ذخیره نشد. fingerprint شمارش/محتوای جداول CMS در transaction فقط‌خواندنی قبل و بعد برابر بود؛ گزارش بدون credential در `storage/framework/testing/mcp-local-bridge-verification.json` قرار دارد. هیچ fixture، migration، seed، issuer یا عملیات نوشتن سایت برای این آزمون اجرا نشد.

## پذیرش در نشست واقعی Desktop

کاربر پس از Reload/نشست تازه، نتیجهٔ زیر را از **همان نشست Codex Desktop** گزارش و تأیید کرد:

| معیار | نتیجه |
|---|---|
| اتصال مستقیم King | برقرار |
| کشف ابزارها | 13 ابزار؛ تعداد از پاسخ سرور نیز تأیید شد |
| `get_site_context` | موفق؛ خانه LSF، زبان fa، جهت rtl |
| `get_page(page_id=7)` | موفق؛ «راهکارهای اجرایی»، published، 6 بلوک |
| `list_block_types` | موفق؛ 49 نوع بلوک |
| خطا/هشدار | هر سه `isError=false`، بدون خطا و بدون هشدار |
| محتوای سایت | بدون تغییر؛ تأیید کاربر و مقایسهٔ fingerprint مستقل |
| اطلاعات احراز هویت | نمایش داده نشد؛ credential جدید یا فایل secret ساخته نشد |

این تأیید GUI از کاربرِ نشست واقعی است؛ ادعای کنترل خودکار رابط GUI یا اجرای این ابزارها از داخل همین ابزارهای در دسترس عامل مطرح نمی‌شود. پروکسی کنترل app-server در این اجرا قابل اتصال نبود. موفقیت مستقل Inspector از پذیرش Desktop جدا ثبت شده است.

## Bridge جایگزین، بدون پیاده‌سازی تکراری

adapter قبلی `tests/Support/mcp-inspector-http-bridge.mjs` بررسی شد و core آن به runtime مشترک `scripts/mcp/king-http-bridge.mjs` توسعه یافت. فایل Inspector اکنون فقط همان runtime را import می‌کند. وابستگی جدیدی نصب نشده؛ Node موجود دارای fetch داخلی استفاده می‌شود.

- STDIO با JSON-RPC تک‌خطی؛ stdout فقط پیام MCP و stderr فقط خطای ثابت و بدون جزئیات حساس.
- endpoint اجرایی ثابت روی loopback؛ bearer فقط از `KING_MCP_TOKEN`، با trim فاصلهٔ پیرامونی و کنترل قالب.
- هر پیام یک POST؛ initialize، notifications، tools/list و tools/call بدون تغییر به همان middleware امنیتی King می‌رسند.
- پاسخ JSON و SSE با UTF-8، خطوط چندتکه/چندخطی، comment و delimiterهای LF/CRLF/CR پشتیبانی می‌شوند.
- session فقط در حافظه؛ `MCP-Session-Id` و نسخهٔ مذاکره‌شده در پیام‌های بعدی ارسال می‌شوند.
- 202 برای notification پاسخ stdout تولید نمی‌کند. خطاهای HTTP برای request به JSON-RPC با همان id و پیام ثابت تبدیل می‌شوند؛ بدنهٔ خطای HTTP چاپ نمی‌شود.
- expiry session موجب پاک‌شدن metadata و الزام initialize جدید است؛ tools/call خودکار تکرار نمی‌شود.
- timeout و سقف پیام/پاسخ، رد redirect و جلوگیری از انتشار header به مقصد دیگر.
- سرور فعلی POST-only است و GET/DELETE را با 405 رد می‌کند؛ stream پس‌زمینه یا بازیابی SSE با event ID در transport نصب‌شده وجود ندارد. Bridge ادعای چنین قابلیتی ندارد.

رفتار با [مشخصات رسمی transport MCP](https://modelcontextprotocol.io/specification/2025-11-25/basic/transports) و کد transport نصب‌شده Laravel تطبیق داده شد. scope، allowlist، محدودیت draft/record، rate limit، Origin، local-only و read guard همگی در سرور فعلی enforce می‌شوند؛ Bridge مسیر مستقلی برای داده یا DB ندارد.

نمونهٔ قابل‌استفادهٔ STDIO در `scripts/mcp/king-stdio-config.toml` آماده است. چون اتصال مستقیم در Desktop تأیید شد، این نمونه روی config فعال اعمال نشد. اگر بعداً استفاده شد، ابتدا از config جاری backup بگیرید و فقط جدول `mcp_servers.king_page_builder` را جایگزین کنید؛ فایل کامل یا MCPهای دیگر را جایگزین نکنید و token را در TOML قرار ندهید.

## آزمون‌های قابل تکرار

```powershell
node --test tests/Support/king-http-bridge.test.mjs
php vendor/phpunit/phpunit/phpunit --configuration tests/mcp-phpunit.xml
python tests/Support/verify-mcp-local-bridge.py --inspector-cli <existing-inspector-cli/build/index.js>
```

آزمون Node transport شامل 9 سناریو است. مجموعهٔ امنیتی موجود 15 تست با 125 assertion و تست جدید audit به‌تنهایی 1 تست با 12 assertion را گذراند. همهٔ آزمون‌های PHP از SQLite ایزوله استفاده می‌کنند؛ harness محلی فقط خواندنی جداگانه است و نباید با harness seed/fixture قدیمی روی پورت اشغال‌شده اشتباه شود.

توکن همچنان expiry قبلی خود را دارد؛ اصلاح اتصال آن را تمدید نمی‌کند. هیچ deployment یا تغییر امنیت/شبکهٔ Windows انجام نشد.
