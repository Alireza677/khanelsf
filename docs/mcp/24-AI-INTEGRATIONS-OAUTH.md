# اتصال به هوش مصنوعی در هسته King

> به‌روزرسانی انتقال: سورس این قابلیت به شاخه `upgrade/laravel13-c2` منتقل شد. جزئیات بسته اختلافی نسبت به Production و دستورهای اجرایی در [گزارش استقرار شماره ۲۵](25-AI-OAUTH-PRODUCTION-UPDATE.md) است. نتایج تست این سند شواهد مرحله Local قبلی‌اند؛ هنگام انتقال به Laravel 13/C2 به درخواست مالک هیچ تست، مرورگر، ممیزی یا Build دوباره اجرا نشد.

> پذیرش عملیاتی ۱۴ دسامبر ۲۰۲۶: مالک موفقیت OAuth واقعی Production، اجرای `get_site_context` از اتصال OAuth و نمایش Connected در پنل کینگ را گزارش کرد. سه اصلاح استقرار در سورس Local ثبت شدند؛ [گزارش پذیرش و اصلاحات شماره ۲۶](26-AI-OAUTH-PRODUCTION-ACCEPTANCE.md) مرجع وضعیت فعلی است. در نسخه دسکتاپ استفاده‌شده، Authenticate نمایش داده نشد و اتصال با `codex mcp login` موفق شد.

## نتیجه و وضعیت Local

صفحه `admin/ai-integrations` با عنوان «اتصال به هوش مصنوعی» در گروه «تنظیمات» Filament اضافه شد. کارت فعلی OpenAI Codex است. رجیستری `AiProviderRegistry` و قرارداد `AiProvider` امکان افزودن ارائه‌دهنده بعدی را بدون تغییر سیاست مشترک OAuth فراهم می‌کنند. آیکن از Heroicons موجود پنل است و لوگوی غیررسمی OpenAI ایجاد نشده است.

در مرحله اولیه این سند، پیاده‌سازی و تست‌ها محلی بودند. MySQL تنظیم‌شده در محیط Local هنگام بررسی در `127.0.0.1:3306` پاسخ نداد؛ دستور خواندنی `migrate:status` با Connection Refused خاتمه یافت و Migration روی دیتابیس اصلی Local اجرا نشد. OAuth در تنظیمات نمونه همچنان پیش‌فرض خاموش است. پس از استقرار توسط مالک، اتصال واقعی Production با سه اصلاح ثبت‌شده در گزارش شماره ۲۶ موفق اعلام شد؛ این نتیجه گزارش دستی مالک است و در این نوبت بازآزمایی نشده است.

## مسیر مدیر وب‌سایت

پس از آماده‌سازی یک‌باره زیرساخت توسط مسئول استقرار:

1. در تنظیمات کینگ، «اتصال به هوش مصنوعی» را باز کنید و «اتصال» را بزنید.
2. در Modal چهارمرحله‌ای، معرفی را بخوانید و داده‌ها و ابزارهای خواندنی مجاز را انتخاب کنید. این مرحله یک دعوت ۲۰دقیقه‌ای می‌سازد؛ تغییر مجوزها اعتبارنامه‌های قبلی همین اتصال را باطل می‌کند.
3. در تنظیمات MCP نسخه دسکتاپ Codex یا افزونه IDE، Add server را انتخاب کنید، نوع Streamable HTTP و URL نمایش‌داده‌شده در کینگ را وارد کنید. Bearer Token لازم نیست. ذخیره و Restart را انتخاب کنید. اگر Authenticate موجود است آن را بزنید؛ اگر نمایش داده نمی‌شود، `codex mcp login SERVER_NAME` را با نام همان سرور ثبت‌شده اجرا کنید.
4. در مرورگر، با حساب مدیر کینگ وارد شوید و مجوزها و مقصد بازگشت را تأیید کنید. فقط اشتراک مجوزهای درخواستی کلاینت و انتخاب مدیر صادر می‌شود.
5. در Codex فهرست ابزارها را باز کنید یا یک درخواست خواندنی بفرستید. در مرحله چهارم کینگ، وضعیت دریافت ارتباط موفق را بررسی و پایان را انتخاب کنید.

مسیر دارای Authenticate به فرمان ترمینال نیاز ندارد؛ در نسخه دسکتاپ گزارش‌شده توسط مالک، این گزینه نمایش داده نشد و شروع احراز هویت با `codex mcp login` انجام شد. بنابراین مسیر کاملاً گرافیکی برای آن نسخه تأیید نشده است. در هیچ‌یک از این دو روش، User ID، ویرایش env توسط مدیر یا کپی توکن لازم نیست. راهنمای رابط اولیه از [مستندات اتصال MCP](https://learn.chatgpt.com/docs/extend/mcp) گرفته شده بود؛ وضعیت نسخه استفاده‌شده در گزارش پذیرش دستی ثبت شده است. پنل کینگ تنظیمات کلاینت Codex را از راه دور تغییر نمی‌دهد.

«مدیریت دسترسی» مجوزهای قبلی را باطل و اتصال مجدد را لازم می‌کند. «قطع اتصال» کدهای صادرشده و امکان استفاده از Access/Refresh Tokenهای آن خانواده را از کار می‌اندازد. اعتبارنامه‌های فعال حساب، نوع، انقضا و دکمه ابطال دارند. وضعیت اعتبارنامه تازه‌سازی نیز بدون نمایش مقدار آن روی کارت دیده می‌شود. حساب و داده‌های مدیر دیگر در این صفحه قابل مدیریت نیستند.

حساب نمایش‌داده‌شده، **حساب مدیر کینگ** است. نام DCR را کلاینت اعلام می‌کند؛ این نام یا تکمیل OAuth گواه هویت حساب OpenAI نیست. صفحه رضایت این موضوع را صریح توضیح می‌دهد.

## قرارداد پروتکل

King هم Resource Server و هم Authorization Server است؛ Codex OAuth Client است. مسیر انتخاب‌شده، کلاینت عمومی با Dynamic Client Registration و `token_endpoint_auth_method=none` است. CIMD، OIDC، اتصال API Key به OpenAI، Client Credentials و Implicit Flow در این مرحله پیاده‌سازی یا تبلیغ نشده‌اند. DCR و PKCE از مسیرهای پشتیبانی‌شده در [مستندات رسمی احراز هویت OpenAI](https://developers.openai.com/plugins/build/auth) هستند.

| مسیر | کاربرد |
| --- | --- |
| `GET /.well-known/oauth-protected-resource` | کشف Resource و Authorization Server |
| `GET /.well-known/oauth-protected-resource/mcp/page-builder` | کشف برای مسیر MCP؛ همین URL در چالش 401 است |
| `GET /.well-known/oauth-authorization-server` | کشف endpointها، Scopeها و S256 |
| `POST /oauth/king/register` | ثبت کلاینت عمومی و redirectهای مجاز |
| `GET /oauth/king/authorize` | اعتبارسنجی درخواست، ورود مدیر و نمایش رضایت |
| `POST /oauth/king/consent` | رضایت یا رد با session، CSRF و ticket یک‌بارمصرف |
| `POST /oauth/king/token` | تبادل کد یا تازه‌سازی از بدنه form-urlencoded |
| `POST /oauth/king/revoke` | ابطال خانواده اعتبارنامه مطابق قرارداد revocation |
| `/mcp/page-builder` | همان endpoint و همان ۱۳ ابزار خواندنی قبلی |

Resource برابر URL کامل و canonical سرور MCP است؛ issuer برابر origin پیکربندی‌شده برنامه است. Resource در authorize و token باید دقیقاً یکسان باشد. در اعتبارنامه opaque، audience قبلی origin حفظ و binding دقیق Resource در `oauth_resource` و Connection نگهداری و در هر درخواست دوباره بررسی می‌شود. نبود JWT به‌معنی حذف کنترل audience نیست. پاسخ‌های موفق و رد رضایت، `iss` را مطابق metadata بازمی‌گردانند. URI نامعتبر هرگز مقصد redirect خطا نمی‌شود.

انتخاب‌ها با [قرارداد Authorization در MCP](https://modelcontextprotocol.io/specification/2025-11-25/basic/authorization) و [OAuth Security BCP، RFC 9700](https://www.rfc-editor.org/rfc/rfc9700.html) تطبیق داده شده‌اند. ادعای گواهی انطباق مستقل وجود ندارد.

## کنترل‌های امنیتی و عمر اعتبارنامه

- Authorization Code فقط با PKCE `S256` و verifier استاندارد پذیرفته می‌شود. کد به client، redirect، Resource، حساب و انتخاب مجوز مشخص متصل و پس از مصرف غیرقابل استفاده است. اعتبار کد ۳ دقیقه است.
- redirect ثبت‌شده دقیقاً تطبیق داده می‌شود. برای Codex بومی، HTTP فقط روی loopback با پورت صریح مجاز است. redirectهای HTTPS کلاینت‌های hosted فقط از allowlist مسئول استقرار پذیرفته می‌شوند. سرور برای ثبت کلاینت، URL دلخواهی را fetch نمی‌کند.
- ticket رضایت ۵ دقیقه اعتبار دارد، در session مدیر نگهداری می‌شود و به همان دعوت متصل است. ticket قدیمی نمی‌تواند دعوت جایگزین را تأیید کند. ورود با cookie به‌تنهایی دسترسی MCP نمی‌دهد.
- Access Token به‌صورت پیش‌فرض ۱۵ دقیقه و خانواده اتصال ۳۰ روز اعتبار دارد. عمر قابل پیکربندی Access بین ۱ تا ۶۰ دقیقه و خانواده بین ۱ تا ۹۰ روز محدود است. Refresh، تاریخ انقضای مطلق خانواده را تمدید نمی‌کند.
- Refresh Token در هر مصرف تعویض می‌شود. توکن قبلی به‌صورت هش و با زمان مصرف حفظ می‌شود تا بازپخش تشخیص داده شود. بازپخش، کل خانواده و Access Tokenهای آن را باطل می‌کند؛ ابطال قبل از ارسال خطا commit می‌شود.
- Secretهای Access، Refresh و Code با تصادفی‌سازی ۲۵۶بیتی تولید می‌شوند و فقط SHA-256 آن‌ها در دیتابیس است. مقدار خام فقط هنگام تحویل در حافظه و پاسخ پروتکل قرار می‌گیرد. پنل مقدار خام را دریافت یا نمایش نمی‌دهد. Access/Refresh در URL صادر یا پذیرفته نمی‌شوند؛ code کوتاه‌عمر در callback query بخشی از Authorization Code Flow استاندارد است.
- Token و revoke فقط POST form-urlencoded بدون query می‌پذیرند. مدیریت خطای کنترلر پیش از گزارش‌دادن Routing Pipeline انجام می‌شود تا exception، binding و آرگومان‌های درخواست حاوی credential در log/debug renderer ظاهر نشوند. پاسخ‌ها no-store، nosniff و ضد iframe هستند. Referrer-Policy فقط برای GET مسیر `oauth/king/authorize` برابر `strict-origin` است تا Origin فرم رضایت حفظ شود و query منتقل نشود؛ تمام مسیرها و روش‌های دیگر همچنان `no-referrer` دارند. CSP صفحه رضایت فقط origin مقصد callback اعتبارسنجی‌شده را برای redirect پس از فرم مجاز می‌کند.
- audit فقط شناسه‌های داخلی و رویدادها را ثبت می‌کند. موفقیت audit شرط تأیید فعالیت است. لاگ reverse proxy مسئولیت استقرار است؛ Authorization، بدنه token endpoint و queryهای OAuth نباید در access/debug log ثبت شوند.
- صدور و rotation از `McpTokenService` موجود و همان قفل مدیریت و transaction استفاده می‌کنند. عملیات token و refresh و disconnect و تغییر مجوزها سریال می‌شوند. مدل قفل فایل همان پیش‌فرض فعلی است؛ این تغییر معماری استقرار چندگرهی جدید معرفی نمی‌کند.
- مدیر مالک و صادرکننده باید در هر درخواست فعال و ادمین بماند. Installation ID، audience، Resource، سقف Scope و Tool نصب، record grants، rate limit و محافظ SQL خواندنی حفظ شده‌اند. تغییر سقف استقرار، اتصال ناسازگار را غیرقابل استفاده می‌کند.
- OAuth بودجه IP مشترک MCP و سقف مخصوص خودش دارد. Emergency Disable درخواست‌ها را می‌بندد؛ عملیات disable/resume موجود، Connectionهای Remote OAuth را هم باطل می‌کنند تا Refresh قدیمی پس از resume قابل استفاده نباشد. rotate مسیر Bearer اجازه تبدیل OAuth Token به Bearer مستقل را نمی‌دهد.
- فعالیت فقط بعد از پاسخ موفق `initialize`، `tools/list` یا `tools/call` با Access Token معتبر OAuth و موفقیت audit ثبت می‌شود. هیچ وضعیت مرورگر یا فیلد Livewire نمی‌تواند Connected را ثبت کند. پس از انقضای Access، تا تازه‌سازی وضعیت نیازمند تازه‌سازی نمایش داده می‌شود.

تغییرات ذخیره‌شده فقط متادیتای امنیتی اتصال و اعتبارنامه‌اند. Handlerهای ابزارها همچنان با `McpReadOnlyGuard` اجرا می‌شوند. Action Foundation، Schema بلوک‌ها، نوشتن و انتشار محتوا تغییری ندارند. Bearerهای قدیمی قبل از اجرای Migration جدید هم قرارداد قبلی خود را دارند.

## آماده‌سازی زیرساخت توسط مسئول استقرار

Migration افزایشی `2026_12_14_000001_create_king_ai_oauth_tables.php` سه جدول `king_oauth_clients`، `king_ai_connections` و `king_oauth_artifacts` و دو ستون nullable به `king_mcp_tokens` اضافه می‌کند. پیش‌نیاز آن Migrationهای قبلی MCP، از جمله Remote Identity است. داده‌های قبلی به OAuth تبدیل نمی‌شوند. Migration شامل down برای بازگرداندن ساختار است.

مسئول استقرار باید دیتابیس Local را در دسترس کند، Migration را اجرا و `KING_MCP_OAUTH_ENABLED` را فعال کند. برای Local فقط `APP_ENV=local` با `APP_URL` روی HTTP loopback و پورت واقعی پشتیبانی می‌شود. این استثنا Remote را فعال نمی‌کند. استقرار Remote همچنان به تنظیمات موجود HTTPS، canonical APP_URL، Installation ID، proxyهای مورداعتماد و opt-in صریح نیاز دارد.

`KING_MCP_OAUTH_REDIRECT_URIS` فقط برای callbackهای دقیق HTTPS کلاینت‌های hosted است؛ Codex بومی با callback loopback نیازی به ورود دستی callback در پنل ندارد. سقف Scope، ابزار، رکورد و TTL در `config/king-mcp.php` تحت کنترل استقرار است. پنل هیچ فایل env یا گزینه Emergency Disable را بازنویسی یا رفع نمی‌کند.

اسکریپت استقرار اصلاح‌شده هنگام فعال‌سازی، canonical origin همان نصب را از APP_URL معتبر و منطبق با Remote Origin به `KING_MCP_ALLOWED_ORIGINS` اضافه می‌کند و دیگر originهای مجاز را حفظ می‌کند. دامنه‌ای در هسته ثابت نشده و policy همچنان allowlist صریح دارد. پوشه‌های تازه سورس با `0755` و مالک app user و فایل‌های جدید با `0644` ایجاد می‌شوند؛ مجوز پوشه‌های خصوصی بکاپ و استخراج بسته تغییری نمی‌کند.

## اعتبارسنجی انجام‌شده

اجرای نهایی محدود به تست‌های همین قابلیت و Remote MCP قبلی بود:

```powershell
php -d memory_limit=512M vendor/bin/phpunit -c tests/mcp-phpunit.xml tests/Feature/Mcp/AiOAuthTest.php tests/Feature/Mcp/RemoteMcpTest.php --no-progress --log-junit storage/framework/testing/ai-integrations.xml
```

نتیجه: **۳۴ تست، ۳۹۶ assertion؛ همگی موفق**. شامل ۱۸ تست AI/OAuth با ۲۷۸ assertion و ۱۶ تست Remote قبلی با ۱۱۸ assertion است. تمام تست‌های دیتابیس روی SQLite `:memory:` و storage موقت اجرا شدند. Pint برای فایل‌های PHP این قابلیت و `git diff --check` نیز اجرا شدند. پکیج، JavaScript یا build frontend جدید لازم نشد.

پوشش: discovery و challenge، PKCE و کد یک‌بارمصرف، client/redirect/Resource mismatch، عمر Code/Access/Refresh، چرخش و replay، انتخاب و کاهش مجوزها، record grants، ابزارهای غیرمجاز و تلاش انتشار، مدیر غیرفعال، Installation دیگر، Emergency Disable/Resume، ابطال، CSRF واقعی، ticket قدیمی، Rate Limit، جلوگیری از درج secrets در دیتابیس و log و مدیریت خطای عمدی با debug فعال.

صفحه واقعی Filament و lifecycle ویزارد با Livewire تست شدند. بررسی Chrome روی DOM حاصل Blade با CSS واقعی Filament در عرض‌های ۳۹۰ و ۱۴۴۰ و حالت روشن/تاریک، صفحه و چهار مرحله Modal را از نظر عرض و حدود کارت‌ها بررسی کرد. برای این بررسی ظاهری، وضعیت نمایش مراحل در snapshot تنظیم می‌شود؛ این آزمون، تعامل زنده Codex یا مرورگر با دیتابیس اصلی Local نیست. تصاویر زیر در مسیر ignored تولید و بازبینی شدند:

- `storage/framework/testing/ai-integrations-page-1440.png`
- `storage/framework/testing/ai-integrations-page-390.png`
- `storage/framework/testing/ai-integrations-permissions-1440.png`
- `storage/framework/testing/ai-integrations-permissions-390.png`

گزارش JUnit مرحله قبلی در `storage/framework/testing/ai-integrations.xml` قرار دارد. در آن مرحله عامل هیچ تست کامل پروژه، Push، استقرار یا تغییر Production انجام نداد. پس از آن، مالک موفقیت اتصال واقعی OAuth، اجرای `get_site_context` و نمایش Connected را در Production گزارش کرد. مسیر شروع login در نسخه دسکتاپ او CLI بود. نتیجه جدید، پذیرش دستی ثبت‌شده در گزارش شماره ۲۶ است؛ نتایج تست قبلی به‌عنوان بازآزمایی اصلاحات Production معرفی نمی‌شوند.
