# King CMS — Secure Remote Read-Only MCP، فاز دوم

تاریخ: ۲۰۲۶-۱۲-۱۲، Asia/Tehran.

**وضعیت: پیاده‌سازی و اعتبارسنجی محلی؛ Production همچنان No-Go به علت dependency/security و نبود پذیرش روی سرور واقعی.** هیچ Deploy، فعال‌سازی Remote، تغییر `.env` واقعی، config.toml عملیاتی، داده سایت یا سرور انجام نشد. این سند مجوز اجرای دستورهای استقرار نیست.

## محدوده و تقدم مستندات

تمام فایل‌های مجموعه `docs/mcp` بررسی شدند؛ JSONهای 02 و11 با parser و ساختار داده خوانده شدند. گزارش‌های تاریخی01 تا13 و معماری14 تا23 حفظ شدند. مبنا، سرویس Token، Query Policy، Catalog و ۱۳ ابزار موجود بود؛ معماری احراز هویت موازی، OAuth، پنل، ابزار نوشتن، Service/Form API یا تغییر Page Builder ساخته نشد.

این «فاز دوم دسترسی Remote خواندنی» با MCP-2 نوشتن محتوا در نقشه راه قدیمی متفاوت است. ابزارهای نوشتن آن نقشه راه همچنان پیاده نشده‌اند. سند23 قدیمی `23-AI-INTEGRATION-TESTING-ACCEPTANCE.md` نیز محفوظ است.

## معماری نهایی

```text
Codex / HTTPS client
  -> HTTPS canonical origin of one King installation /mcp/page-builder
  -> explicit local/remote network policy
  -> installation + audience + owner + issuer + expiry/revocation
  -> existing scope/tool/record policy
  -> existing 13 read tools -> domain queries / same installation database
```

Client نه connection دیتابیس، site ID انتخابی، SQL، Shell یا فرمان سرور می‌فرستد و نه Laravel/MySQL محلی لازم دارد. Laravel و دیتابیس روی میزبان سایت هستند. هیچ دامنه یا شناسه خانه LSF در هسته ثابت نشده است. Bridge قدیمی Local حفظ شده و در مسیر Remote استفاده نمی‌شود.

پس از تأیید TLS offload در policy اختصاصی، فقط context همان Request برای URL generation به HTTPS تبدیل و در finally برگردانده می‌شود؛ سیاست trusted proxy سراسری تغییر نمی‌کند. لینک‌های داخلی برگشتی پشت proxy نیز در تست HTTPS بودند.

### تنظیمات و حالت‌ها

| تنظیم | پیش‌فرض | اثر |
|---|---|---|
| `KING_MCP_ENABLED` | false | کل سطح MCP را در middleware مسدود می‌کند |
| `KING_MCP_INSTALLATION_ID` | بدون مقدار | هویت پایدار و مستقل هر نصب؛ طول16 تا100 |
| `KING_MCP_REMOTE_ENABLED` | false | اجازه صریح به مسیر Remote؛ به‌تنهایی کافی نیست |
| `KING_MCP_REMOTE_ORIGIN` | بدون مقدار | HTTPS origin صریح، lowercase، بدون path/query/userinfo؛ باید با APP_URL بدون slash پایانی برابر باشد |
| `KING_MCP_TRUSTED_PROXIES` | خالی | فهرست IP/CIDR جداشده با ویرگول؛ trust-all و CIDR /0 پذیرفته نمی‌شود |
| `KING_MCP_ALLOWED_ORIGINS` | خالی | نبود Origin مجاز؛ Origin مرورگر فقط اگر برابر origin نصب و صریحاً در این فهرست باشد |

در Local/testing، IP و Host حلقه محلی و نبود Forwarded header همچنان لازم‌اند. رفتار قدیمی Local حفظ شده است؛ credential محلی به‌صورت خودکار Remote نمی‌شود.

Route در صورت وجود پکیج MCP در تمام محیط‌ها ثبت می‌شود؛ middleware در هر درخواست flag، هویت، شبکه و credential را دوباره بررسی می‌کند. این روش به cacheشدن Route هنگام build وابسته نیست و Route ثبت‌شده هیچ ابزار عمومی یا بدون احراز ایجاد نمی‌کند. GET و DELETE پس از احراز معتبر 405/Allow: POST دارند؛ background SSE GET یا session persistence جدید ساخته نشده است.

### HTTPS و Trusted Proxy

Policy فقط REMOTE_ADDR و Host خام را مبنا می‌گیرد؛ اعتماد عمومی Laravel به proxyها نمی‌تواند policy اختصاصی MCP را گسترش دهد. برای TLS مستقیم، HTTPS واقعی اعلام‌شده توسط وب‌سرور لازم است. برای offload، peer باید عضو allowlist باشد و آخرین proxy باید این مقادیر را **جایگزین** کند:

- `X-Forwarded-Proto: https`
- یک IP معتبر در `X-Forwarded-For`؛ زنجیره comma-separated رد می‌شود.
- Host خام برابر authority نصب؛ `X-Forwarded-Host` و Port، در صورت حضور، باید برابر همان authority/port باشند.

درخواست Forwarded از peer غیرمجاز، هدر RFC Forwarded، Prefix و هدرهای مبهم رد می‌شود. chainهای چندلایه باید پیش از King در آخرین proxy مصوب به یک هویت معتبر کاهش یابند. `Host`، IP یا header ارسالی Client، انتخاب‌کننده نصب یا DB نیستند.

## تصمیم وابستگی و مانع انتشار

`laravel/mcp` دقیقاً با نسخه قبلی0.9.7 از require-dev به require منتقل شد؛ Composer lock با solver در sandbox جدا بازتولید شد. **نسخه هیچ پکیجی تغییر نکرد.** dependencyهای transitively لازم به runtime منتقل شدند؛ ارتقای گسترده انجام نشد. `nikic/php-parser` از قبل runtime بود.

این جابه‌جایی فقط موجودبودن dependency در نصب `--no-dev` را تأمین می‌کند؛ به معنی رفع امنیت یا تأیید انتشار نیست:

- PHP آزمون8.4.23، Laravel lock برابر11.54.0 و MCP برابر0.9.7 است.
- اطلاعات رسمی Packagist در این بررسی نسخه1.4.0 را نشان داد؛ نیاز Illuminate آن12.41.1 یا13 است و با Laravel11 قفل‌شده قابل جایگزینی مستقیم نیست.
- سیاست upstream MCP اصلاح امنیتی را برای آخرین major اعلام می‌کند؛ شاخه0.x انتخاب پشتیبانی‌شده برای release جدید نیست.
- advisory `GHSA-xm6v-m5jf-fqcc` / `PKSA-dy2g-9q4m-kp74` بازه `<1.2.1` را شامل می‌شود، پس0.9.7 در ممیزی fail می‌شود. advisory درباره Client/outbound redirect است؛ ابزارهای King MCP فقط server خواندنی‌اند و Client outbound ندارند، اما این تفاوت جای رفع/triage رسمی را نمی‌گیرد.
- Laravel11 نیز طبق جدول upstream پایان پشتیبانی امنیتی را گذرانده است.
- نخستین audit از mirror تنظیم‌شده JSON معتبر نداد و fail شد. audit دوباره در COMPOSER_HOME ایزوله و Packagist رسمی، با JSON معتبر، exit1 و **۱۰۰ زوج یکتای package/advisory روی۲۶ پکیج** برگشت؛ abandoned خالی بود. این عدد تعداد آسیب‌پذیری مستقل یا شمار exploit قابل اجرا نیست.

هیچ ignore-advisory، ignore-platform، خاموش‌کردن audit سراسری یا تغییر تنظیمات Composer سراسری انجام نشد. solver جابه‌جایی runtime با `--no-audit` اجرا شد تا عملیات lock از ممیزی جدا باشد؛ ممیزی واقعی مستقل اجرا و شکست آن صریحاً ثبت شد. نتیجه قدیمی۵۹/۲۱ گزارش05دسامبر به‌عنوان نتیجه فعلی استفاده نشد.

بررسی --no-dev در vendor ایزوله انجام شد: پس از timeout دانلود تازه، فایل‌های۱۲۹ پکیج runtime موجود با تطبیق نسخه دقیق lock بازاستفاده شدند. install بدون dev/scripts/plugins با exit0، «Nothing to install, update or remove» و تولید autoload تمام شد؛ optimized classmap فقط در sandbox این بررسی خاموش بود و تنظیم اصلی پروژه تغییر نکرد. کلاس MCP و PhpParser در همین vendor بدون dev بارگذاری شدند؛ PHPUnit وجود نداشت و metadata هر دو MCP و JSON Schema را runtime نشان داد. این شاهد، سازگاری و بارگذاری runtime است؛ دانلود تمیز از صفر و استقرار سرور واقعی ادعا نمی‌شود.

**پیش از هر استقرار:** مجموعه سازگار و پشتیبانی‌شده Laravel/MCP و وابستگی‌های مرتبط باید در تغییر امنیتی جدا رفع و دوباره آزموده شود. این فاز مجوز upgrade گسترده framework یا پذیرش advisoryها به‌جای مدیر امنیت ایجاد نمی‌کند. flagها به‌صورت عملیاتی خاموش مانده‌اند؛ اپراتور نباید نمونه تنظیمات فعال‌سازی زیر را پیش از رفع این gate اجرا کند.

منابع: [MCP metadata](https://repo.packagist.org/p2/laravel/mcp.json)، [advisory رسمی](https://github.com/laravel/mcp/security/advisories/GHSA-xm6v-m5jf-fqcc)، [سیاست امنیتی](https://raw.githubusercontent.com/laravel/mcp/0.x/.github/SECURITY.md)، [Laravel support](https://laravel.com/docs/11.x/releases#support-policy).

## Token، مالک، صادرکننده و جداسازی نصب

همان `McpTokenService` و جدول `king_mcp_tokens` توسعه یافتند. secret همچنان random_bytes(32)، فرمت64 hex و ذخیره SHA-256 است. hash از serialization مخفی است؛ raw secret در DB، audit، tool response یا گزارش نیست.

Migration افزایشی جدید، بدون اجرای آن روی دیتابیس واقعی، این ستون‌ها را اضافه می‌کند:

- `issued_by_user_id`: صادرکننده؛ ارتباط با کاربران همان نصب.
- `audience`: origin نصب برای Remote؛ null برای Local و credentialهای قدیمی.
- `replaced_by_token_id`: پیوند rotation.

اعتبار Remote در هر request نیازمند مدیر فعال بودن **مالک و صادرکننده**، installation و audience صحیح، expiry معتبر و revoke نشدن است. حذف یا غیرفعال‌شدن issuer نیز دسترسی را قطع می‌کند. Token محلی با audience=null، حتی با همان installation، در Remote پذیرفته نمی‌شود. سیاست فعلی فقط مدیران فعال را دارای اختیار تفویض همین read scopeها می‌داند؛ کاربران عمومی یا نقش‌های delegated آینده به این سطح اضافه نشده‌اند.

Scope و Tool باید با یکدیگر و allowlist نصب سازگار باشند؛ scope ناشناخته، ابزار ناشناخته یا ابزار فاقد scope رد می‌شود. محدودیت رکورد قبلی حفظ شده: grants=null یعنی تمام رکوردهای مجاز scope؛ object غیرnull نوع غایب را deny می‌کند و لیست خالی هیچ رکوردی نمی‌دهد. `pages` و مقصد `page` کلیدهای متفاوت‌اند؛ اپراتور باید هر دو را آگاهانه تنظیم کند.

Rotation در transaction و زیر row lock انجام می‌شود؛ Token قبلی لغو، Token جدید با همان scope/tool/grants و audience صادر می‌شود. افزایش دسترسی یا تغییر مالک از این مسیر ممکن نیست. Token لغوشده یا منقضی دوباره فعال نمی‌شود. شکست تحویل فایل در فرمان مدیریتی، transaction صدور/rotation را rollback می‌کند.

عملیات lifecycle با lock فایل ثابت `storage/framework/king-mcp-management.lock` نیز سریالی می‌شوند؛ فرمان تحویل secret این lock را تا پایان transaction بیرونی نگه می‌دارد. disable پیش از انتظار برای lock، marker را می‌نویسد؛ سپس صدورهای درحال‌اتمام نیز پیش از پایان revoke دیده می‌شوند. resume و صدور هم‌زمان اجازه زنده‌شدن credential قدیمی از این مسیر را نمی‌دهند. این ضمانت در چند node نیازمند storage/locking مشترک مصوب است.

## فرمان‌های مدیریتی و تحویل امن secret

این فرمان‌ها فقط برای اپراتور مورد اعتماد سرورند؛ هیچ ابزار MCP برای اجرای آنها وجود ندارد. `--issuer` در Production اجباری و در service دوباره اعتبارسنجی می‌شود. در Local، fallback قبلی issuer=owner برای سازگاری حفظ شده است.

مثال‌های زیر placeholders اجرایی برای آینده‌اند؛ هیچ شناسه یا credential واقعی در آنها نیست. روی Linux، ابتدا پوشه خصوصی خارج Repository/public با مجوز0700 و مالک اپراتور فراهم شود. secret-file باید مسیر مطلق، خارج کل پروژه و فایلی باشد که وجود ندارد. ایجاد فایل exclusive با umask0077 و chmod0600 است؛ overwrite و symlink نهایی پذیرفته نمی‌شوند. در Windows، ACL پوشه خصوصی باید جداگانه کنترل شود؛ chmod جای ACL ویندوز را نمی‌گیرد.

فرمان‌ها با OS identity مصوب برنامه یا ACL مشخص اجرا شوند تا فایل audit، lock و storage بین CLI و PHP-FPM قابل استفاده امن باشند؛ اجرای اتفاقی با root و ساخت فایل غیرقابل‌نوشتن برای runtime، می‌تواند endpoint را fail-closed کند.

```bash
php artisan king:mcp-token issue --mode=remote \
  --user="$OWNER_ID" --issuer="$ISSUER_ID" --name=codex-readonly \
  --scope=site:read --scope=catalog:read --scope=pages:read \
  --scope=templates:read --scope=media:read --scope=actions:read --scope=links:read \
  --minutes=60 --grants-file=/run/king-mcp/grants.json \
  --secret-file=/run/king-mcp/codex.secret

php artisan king:mcp-token rotate --id="$TOKEN_ID" --issuer="$ISSUER_ID" \
  --minutes=60 --secret-file=/run/king-mcp/codex-next.secret

php artisan king:mcp-token revoke --id="$TOKEN_ID" --issuer="$ISSUER_ID"
```

مدت1 تا1440دقیقه است. در Remote چاپ raw secret روی stdout انجام نمی‌شود؛ فقط شناسه Token و نتیجه عمومی چاپ می‌شود. مسیر خطا، متن Exception، SQL binding، مقدار ورودی یا secret را چاپ نمی‌کند. تحویل یک‌باره قدیمی stdout فقط برای Local باقی مانده است؛ Local نیز می‌تواند secret-file داشته باشد.

`grants.json` باید با IDهای همان نصب آماده شود. نمونه **deny-all** برای شروع بررسی، نه دسترسی کاربردی:

```json
{"pages":[],"templates":[],"media":[],"page":[],"project":[],"product":[],"service":[],"form":[]}
```

برای انتخاب رکوردها، مدیر لیست‌ها را با IDهای مجاز همان نصب پر می‌کند. draft scopeها پیش‌فرض دستور پیشنهادی نیستند. بدون grants-file، اختیار تمام رکوردهای مجاز scope داده می‌شود؛ این انتخاب باید صریح و آگاهانه باشد. فایل secret باید با کانال رمزنگاری‌شده/مدیریت secret به اپراتور Client برسد؛ نه ایمیل عادی، متن چت، Git، URL، screenshot یا log. بعد از تحویل و کنترل دسترسی، فایل موقت طبق رویه امنیتی حذف شود.

## قطع اضطراری و بازیابی

```bash
php artisan king:mcp-token disable-remote --issuer="$ISSUER_ID"
# پس از رفع حادثه و مجوز مستقل:
php artisan king:mcp-token resume-remote --issuer="$ISSUER_ID"
```

disable ابتدا فایل ثابت `storage/framework/king-mcp-remote.disabled` را ایجاد می‌کند؛ سپس Tokenهای Remote همان نصب را لغو می‌کند. marker هر درخواست و بدون اتکا به config cache بررسی می‌شود. اگر DB یا audit مرحله بعد شکست بخورد، marker باقی می‌ماند و ترافیک باز نمی‌شود.

resume قبل از برداشتن marker، revoke را دوباره تکمیل می‌کند؛ بنابراین disable نیمه‌تمام هم Token قدیمی را زنده نمی‌کند. هیچ flag پیکربندی را true نمی‌کند و نیازمند تنظیم مصوب Remote است. revoke و disable به فعال‌بودن endpoint وابسته نیستند. Tokenهای Local هنگام disable Remote لغو نمی‌شوند.

در چند node، مسیر marker، rate-limit و audit باید طبق رویه مصوب مشترک و سازگار با locking باشد یا عملیات قطع روی همه nodeها انجام شود؛ پیاده‌سازی فعلی کنترل‌پلین چندگرهی نیست. قطع اضطراری پاسخ read ازپیش‌ارسال‌شده را پس نمی‌گیرد.

## راه‌اندازی آینده King

پس از رفع gate امنیتی، روی Staging همان artifact بدون dev آماده شود. APP_ENV سایت واقعی نباید local شود. نمونه زیر تنظیم مطلوب آینده است و در این مأموریت اعمال نشده:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://site.example
KING_MCP_ENABLED=true
KING_MCP_INSTALLATION_ID=<unique-generated-installation-id>
KING_MCP_REMOTE_ENABLED=true
KING_MCP_REMOTE_ORIGIN=https://site.example
KING_MCP_TRUSTED_PROXIES=
KING_MCP_ALLOWED_ORIGINS=
```

site.example نمونه مستنداتی است؛ مقدار واقعی باید origin معتبر همان نصب باشد. شناسه نصب تازه و مستقل تولید شود؛ مقدار نمونه بین سایت‌ها یا cloneها کپی نشود. دیتابیس/credential/audit هر نصب مستقل‌اند. پس از backup و تأیید deployment، migration جدید فقط روی نصب هدف اجرا شود؛ در این فاز هیچ migration واقعی اجرا نشده است. config cache و workerهای ماندگار پس از تغییر پیکربندی با رویه release به‌روزرسانی شوند.

### Nginx و PHP-FPM

الگوی زیر برای TLS مستقیم در server block موجود است؛ مسیرها و socket نمونه‌اند و باید با سرور واقعی تطبیق داده شوند. این فایل روی سرور نوشته نشده است:

```nginx
location = /mcp/page-builder {
    client_max_body_size 32k;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root/index.php;
    fastcgi_param SCRIPT_NAME /index.php;
    fastcgi_param HTTP_HOST $http_host;
    fastcgi_param HTTP_AUTHORIZATION $http_authorization;
    fastcgi_param HTTPS $https if_not_empty;
    fastcgi_pass unix:/run/php/king-fpm.sock;
    fastcgi_read_timeout 70s;
    fastcgi_buffering off;
    fastcgi_cache off;
    gzip off;
}
```

HTTP/80 نباید درخواست دارای Token را برای استفاده عملی بپذیرد؛ Client باید از ابتدا HTTPS را استفاده کند و redirect را دنبال نکند. در FPM، محدودیت اجرای متناسب مانند request_terminate_timeout=65s و ظرفیت workerها تنظیم و آزموده شود. Timeout Client verifier برابر60s است. Timeout برنامه، proxy و FPM باید با payload واقعی هماهنگ شود؛ این اعداد ظرفیت‌سنجی Production نیستند.

برای reverse proxy جدا، upstream خصوصی و فقط قابل دسترسی از proxy مصوب باشد. Authorization بدون تغییر عبور کند، Host canonical حفظ شود و X-Forwarded-* به‌جای append با مقادیر معتبر proxy overwrite شود. فقط IP/CIDR همان proxy در تنظیم King وارد شود. در چند proxy، اعتبارسنجی chain در لایه مرزی انجام و یک client IP معتبر به King تحویل شود. browser challenge یا redirect به login نباید جلوی endpoint ماشینی قرار گیرد.

هیچ access/error/debug log نباید Authorization، cookie، body یا query محرمانه ذخیره کند. پاسخ JSON/SSE از CDN و proxy cache خارج باشد. audit فعلی فایل دارای locking است؛ پوشه خصوصی، rotation، retention، backup و دسترسی خواندن آن باید عملیاتی تعریف شود. خرابی audit پاسخ503 می‌دهد؛ اطلاعات خطا و credential در پاسخ نیست.

## تنظیم Codex و آزمون Client

تنظیم پیشنهادی زیر فقط پس از آماده‌شدن endpoint و صدور credential معتبر اجرا شود؛ config.toml فعلی در این فاز تغییر نکرد:

```toml
[mcp_servers.king_khanelsf_production]
url = "https://khanelsf.ir/mcp/page-builder"
bearer_token_env_var = "KING_KHANELSF_MCP_TOKEN"
startup_timeout_sec = 30
tool_timeout_sec = 60
```

طبق [مستندات رسمی Codex](https://developers.openai.com/codex/mcp/)، نام متغیر محیطی مشخص می‌شود، نه مقدار Token. secret باید در محیط همان فرایند Codex باشد؛ محیط یک ترمینال دیگر، محیط فرایند Desktop ازقبل‌باز را تغییر نمی‌دهد. پس از دریافت امن secret، نمونه بارگذاری process-scoped بدون چاپ مقدار در PowerShell:

```powershell
$env:KING_KHANELSF_MCP_TOKEN = (Get-Content -LiteralPath $privateSecretFile -Raw).Trim()
```

فرایند Codex از همان محیط معتبر راه‌اندازی شود؛ مسیر اجرایی با نصب واقعی Client تعیین می‌شود. مقدار را در config، آرگومان فرمان، تاریخچه shell یا متن چت ننویسید. روش نگهداری امن credential در GUI باید روی build هدف بررسی شود؛ این فاز پنل یا OAuth نمی‌سازد و وعده onboarding بدون خط فرمان نمی‌دهد. برای Client، اجرای Laravel/MySQL لازم نیست.

Client پذیرش مستقل Python فقط از stdlib استفاده می‌کند و redirect را رد می‌کند؛ TLS verification اجباری است و --ca-file صرفاً برای CA خصوصی معتبر است، نه خاموش‌کردن TLS:

```bash
python scripts/mcp/verify-remote-readonly.py \
  --url https://khanelsf.ir/mcp/page-builder \
  --token-env KING_KHANELSF_MCP_TOKEN \
  --expected-installation "$INSTALLATION_PUBLIC_ID"
```

INSTALLATION_PUBLIC_ID، SHA-256 غیرمحرمانه شناسه نصب است و باید از اپراتور مورد اعتماد دریافت شود؛ صرف تطبیق نام سایت کافی نیست. verifier هیچ محتوای صفحه، Schema کامل، credential یا header را چاپ نمی‌کند؛ فقط خلاصه قبولی و شمارش‌ها را می‌دهد. دامنه برگشتی باید با origin درخواست یکسان باشد. scopeهای لازم برای این verifier، فهرست هفت scope خواندنی دستور صدور بالا هستند.

## امنیت transport و محدودیت‌ها

- همان POST JSON-RPC و SDK موجود حفظ شدند؛ initialize، notification202، tools/list و tools/call آزموده شدند.
- Session header در صورت ارائه با طول و charset محدود عبور می‌کند؛ session جای credential نیست و اعتبار Token هر بار بررسی می‌شود. persistence یا احراز بر مبنای session جدید اضافه نشده است.
- input32KiB، output1MiB، pagination حداکثر50 و عمق JSON32 حفظ شدند. RPC envelope و params نامعتبر رد می‌شوند.
- token60/min و IP180/min نقطه شروع فعلی‌اند؛ rate limiter فایل امنیتی از cache دیتابیسی CMS استفاده نمی‌کند.
- read-only SQL guard حفظ شد؛ هیچ last_used_at یا security update به درخواست خواندنی اضافه نشد. audit و شمارنده‌ها فایل‌اند؛ مدیریت انسانی Token خارج درخواست خواندنی transaction دیتابیسی خودش را دارد.
- No-store/private و nosniff در پاسخ موفق و خطا اعمال می‌شوند. Exception آزاد به Client یا خروجی فرمان منتقل نمی‌شود.
- credential قدیمی Local بعد از migration، Remote نمی‌شود. rollback code/schema نیازمند غیرفعال‌سازی و revoke credentialهای Remote است.
- رویدادهای lifecycle فایل با phase=transaction_attempt ثبت می‌شوند؛ فایل و transaction دیتابیس commit اتمیک مشترک ندارند. در rollback ممکن است رویداد تلاش باقی بماند؛ وضعیت نهایی credential از دیتابیس و نتیجه فرمان تعیین می‌شود. این فایل، ledger تراکنشی آینده نیست.
- ابزارهای جدید Service/Form، خواندن کامل Template و هر ابزار نوشتنی همچنان خارج محدوده‌اند. اتصال Remote پوشش اطلاعاتی ۱۳ ابزار را افزایش نمی‌دهد.

## اعتبارسنجی اجراشده

| بررسی | نتیجه |
|---|---|
| خط مبنای قبل تغییر | ۱۶ تست،۱۳۷ assertion موفق |
| PHPUnit Local و Remote پس از تغییر نهایی | ۳۲ تست،۲۵۵ assertion موفق |
| چرخه واقعی HTTPS با certificate verification | موفق، با proxy و PHP server جدا و fixture ایزوله |
| initialize و notifications/initialized | پاسخ معتبر و202 |
| tools/list | دقیقاً۱۳ ابزار read-only |
| get_site_context | تطبیق canonical origin و installation_public_id |
| list_pages | یک صفحه مصنوعی |
| Block Catalog و get_block_schema |۵۰ نوع در fixture کاتالوگ فعلی؛ Schema از نوع source_declarations |
| اثر خواندن بر داده | snapshot قبل/بعد در هر درخواست برابر |
| حضور secret در audit | مشاهده نشد |
| وابستگی بدون dev | install ایزوله با بازاستفاده فایل‌های lock و exit0؛ بارگذاری MCP/Parser و نبود PHPUnit تأیید شد؛ دانلود تمیز timeout داشت |
| Composer validate | موفق؛ هشدار constraints دقیق ازقبل‌موجود حفظ شد |
| PHP lint / Python syntax / Pint | موفق |
| بررسی diff و credential عملیاتی | خطای whitespace و credential عملیاتی در فایل‌های تغییرکرده مشاهده نشد |
| Composer audit رسمی تازه | fail؛۱۰۰ زوج روی۲۶ پکیج، نه تأیید امنیت |
| استقرار واقعی یا Desktop به Production | انجام نشده |

دستورهای قابل تکرار:

```bash
php vendor/phpunit/phpunit/phpunit -c tests/mcp-phpunit.xml
python tests/Support/verify-mcp-remote.py
```

تست‌های جدید در پوشه موقت مستقل و SQLite حافظه‌ای اجرا می‌شوند. HTTP harness یک certificate موقت، نام مصنوعی remote.king.test، proxy TLS و server جدا دارد؛ requestها در policy با APP_ENV=production پردازش می‌شوند، ولی seed فقط پس از اثبات testing+SQLite حافظه‌ای انجام می‌شود. Client verifier فقط HTTPS دارد. این تست شاهد شبکه دو کامپیوتر یا سرور واقعی خانه LSF نیست.

سناریوهای امنیتی شامل Remote خاموش، Token غایب/نامعتبر/منقضی/لغوشده/نصب یا audience دیگر، مالک و issuer غیرفعال یا غیرمدیر، scope/tool/grants، write attempts، HTTP ناامن، Host/Origin نادرست، جعل Forwarded، proxy معتبر/نامعتبر، trust عمومی Laravel، rate limit، payload/session نامعتبر، rotation/rollback تحویل secret، قطع اضطراری نیمه‌تمام و حفظ Local هستند. migration up/down فقط در دیتابیس موقت آزموده شد.

## فایل‌های تغییرکرده

- `.env.example`، `config/king-mcp.php`: نمونه پیش‌فرض خاموش و policy صریح Remote.
- `composer.json`، `composer.lock`: طبقه‌بندی runtime، بدون تغییر نسخه‌ها.
- `app/Providers/KingMcpServiceProvider.php`: ثبت Route مستقل از محیط و حفظ middleware.
- `app/Mcp/Security/McpAccessPolicy.php`: شبکه، canonical origin، proxy، Local/Remote و marker اضطراری.
- `app/Mcp/Security/McpAccess.php`: اجرای policy، احراز Remote، validation و پاسخ‌های امن.
- `app/Mcp/Security/McpTokenService.php`، `McpSecurityAudit.php`: lifecycle، issuer و audit محدود.
- `app/Models/KingMcpToken.php` و migration `2026_12_12_000001_add_remote_identity_to_king_mcp_tokens.php`: metadata افزایشی.
- `app/Console/Commands/ManageKingMcpToken.php`: فرمان مدیریتی و تحویل فایل خصوصی.
- `scripts/mcp/verify-remote-readonly.py`: Client پذیرش مستقل HTTPS.
- `tests/Feature/Mcp/RemoteMcpTest.php`، fixture/bootstrap/config تست و دو فایل `mcp-phase2-http-router.php` و `verify-mcp-remote.py`: آزمون‌های ایزوله.
- همین سند: گزارش و runbook. بلوک‌ها، محتوا و سورس Page Builder تغییر نکردند.

## چک‌لیست Staging و Production

۱. dependency/security gate را با نسخه پشتیبانی‌شده، audit و regression حل کنید؛ وضعیت فعلی No-Go است.
۲. backup، شناسه نصب جدید Staging و credentialهای مستقل فراهم کنید؛ credentialهای کپی‌شده فعال نباشند.
۳. artifact استاندارد --no-dev، PHP/FPM سازگار با lock، migration افزایشی و دسترسی‌های security storage را بررسی کنید.
۴. TLS، proxy/Host، Authorization، Origin، body/rate/time limits و no-cache را در توپولوژی واقعی تست کنید.
۵. Token محدود، revoke/rotate و disable/resume را تست کنید؛ رازها وارد telemetry نشوند.
۶. verifier مستقل و نشست واقعی Codex Desktop را اجرا کنید؛ install/site identity باید مطابق هدف باشد.
۷. پس از تأیید جداگانه، rollout محدود Production و مانیتور audit بدون body/credential انجام شود. پیش از آن Remote خاموش بماند.

### Rollback

ابتدا disable-remote و revoke را روی تمام nodeهای نصب انجام دهید و marker را حفظ کنید. سپس release قبلی و تنظیمات خاموش را برگردانید؛ لازم نیست فوراً schema افزایشی حذف شود. اگر down لازم است، پس از backup، توقف ترافیک MCP و تأیید سازگاری کد اجرا شود؛ ستون‌ها فقط metadata credential هستند، نه محتوا. config cache/workerها بازبارگذاری شوند و Local در محیط خودش دوباره آزموده شود. restore نباید Tokenهای revoked را زنده کند؛ قبل از بازکردن endpoint، revoke-all و صدور تازه انجام شود.

## پایان محدوده

این تحویل در پیاده‌سازی و اعتبارسنجی محلی متوقف می‌شود. نه ابزارهای King Production فراخوانی شدند، نه endpoint آنلاین تغییر کرد، نه اتصال عملیاتی Codex جابه‌جا شد. رفع مانع وابستگی، پذیرش Staging/سرور واقعی و مجوز استقرار مستقل هنوز لازم‌اند.
