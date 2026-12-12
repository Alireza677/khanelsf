# King AI Integration — AI Integration Manager Blueprint

تاریخ: 2026-12-05. وضعیت: **پیشنهاد برای تأیید؛ پیاده‌سازی نشده**. مبنا: [ممیزی14](14-AI-INTEGRATION-CURRENT-STATE-AUDIT.md). عنوان عمومی پنل «اتصالات هوش مصنوعی» است و نام مشتری یا محصول AI در هسته ثابت نمی‌شود.

## مسئولیت و مرز

Manager مدیریت دسترسی به King است: نمایش readiness، ایجاد credential محدود، لغو/تعویض، محدودهٔ صفحات، راهنمای client و تاریخچه. این بخش agent، مدل، تولیدکنندهٔ محتوا یا manager سرور نیست. هیچ action آن `Process`، Shell، SSH، FTP، `Artisan::call`، subprocess یا نوشتن `.env`/config PHP را فراخوانی نمی‌کند. CLI و Filament مستقیماً service مشترک را مصرف می‌کنند.

```mermaid
flowchart TD
    UI[Filament: human session and CSRF] --> P[Connection management policy]
    CLI[Trusted operator CLI] --> P
    P --> S[Existing McpTokenService extended]
    S --> T[Existing king_mcp_tokens]
    S --> A[Security audit ledger]
    MCP[MCP client: PAT or future OAuth] --> Auth[Credential validation]
    Auth --> E[Effective content permissions]
    E --> Q[Existing content queries or approved commands]
    Q --> A
```

## سرویس‌های پیشنهادی و reuse

| مسئولیت | تصمیم |
|---|---|
| صدور/لغو/rotation | توسعهٔ `App\Mcp\Security\McpTokenService` موجود؛ سیستم موازی Sanctum/PAT جدید ساخته نشود |
| مدیریت انسانی | `AiConnectionPolicy` و `AiConnectionManager` باریک؛ validation/authorization قابل استفاده از هر entry point |
| وضعیت قابلیت | `AiIntegrationReadiness` فقط facts را جمع می‌کند: package، deployment capability، operational flag، URL مورد اعتماد و دسترس‌پذیری security storage |
| مجوز قابل تفویض | `ContentAccessPolicy` با actor صریح، intersect صلاحیت issuer و owner و grant نصب؛ فیلدهای فرم مرجع امنیت نیستند |
| تنظیم عملیاتی | `AiIntegrationSettings` با کلیدهای محدود و SettingsService؛ هرگز generic settings update از MCP |
| تاریخچه/فعالیت | `AiSecurityAudit` روی sink امن و indexشده؛ فهرست پنل از projection بدون secret |

نام‌های جدید پیشنهاد مسئولیت‌اند؛ الزام به ساخت یک class برای هر سطر وجود ندارد. issuance/revoke فعلی از قبل در service هستند؛ کار، تکمیل contract آنهاست، نه استخراج دوبارهٔ command به service.

## قرارداد service مدیریت

ورودی‌ها DTOهای بسته‌اند؛ command name، SQL، model class، file path، renderer و arbitrary callback ورودی نمی‌شوند. actor از session معتبر پنل یا context داخلی اپراتور می‌آید؛ `issued_by`/installation/authority از browser پذیرفته نمی‌شوند.

| عملیات منطقی | ورودی مجاز | ضمانت |
|---|---|---|
| list/status | pagination/filter محدود | فقط metadata مجاز همان نصب؛ secret/hash نمایش داده نمی‌شود |
| issue | نام، owner واجد شرایط، requested scopes/tools، record set و expiry | server-side intersection؛ explicit grants؛ خروجی secret فقط یک بار |
| revoke | شناسهٔ credential در نصب | policy دوباره در service؛ idempotent و دارای audit |
| rotate/renew | credential قبلی و expiry مجاز جدید | credential تازه؛ مجوزها حداکثر قبلی∩صلاحیت فعلی؛ لغو قبلی اتمیک |
| disable | وضعیت عملیاتی false | deny درخواست بعدی؛ مستقل از token scope و همیشه انسانی |
| emergencyDisconnectAll | تأیید انسانیِ اقدام و reason محدود | disable + revoke همهٔ tokenهای نصب؛ re-enable قدیمی‌ها را زنده نمی‌کند |

«تمدید» در UI به‌صورت «تمدید و تعویض توکن» توضیح داده می‌شود. token منقضی یا revoked دوباره فعال نمی‌شود؛ raw token گذشته قابل بازیابی نیست. در MVP rotation پنجرهٔ هم‌پوشانی ندارد. اگر پاسخ صدور گم شد، فقط تعویض دوباره ممکن است؛ تکرار POST نباید raw secret را از storage بازگرداند. کنترل دوبارکلیک و issuance intent یک‌بارمصرف باید جلوی ایجاد credential ناخواسته را بگیرد.

انتخاب مالک در MVP به کاربران مدیر فعال و قابل مدیریت توسط issuer محدود است. صاحب اتصال یک User واقعی King است، نه حساب سیستمی دوم. واگذاری به مالک دیگر صرفاً انتخاب یک `user_id` نیست: دسترسی قابل‌تفویض issuer و اختیارات owner هر دو بررسی می‌شوند. تا سیاست delegated editor ساخته نشده، مشتری غیرمدیر به‌صورت مصنوعی وارد پنل نمی‌شود.

## مدل دادهٔ حداقلی پیشنهادی

`king_mcp_tokens` منبع اعتبار PAT باقی می‌ماند؛ در MVP جدول دوم حاوی secret یا authenticator جدید ساخته نمی‌شود. هر ردیف یک credential و نمایش مدیریتی یک اتصال است؛ تاریخچهٔ rotation با relation ردیف‌های قدیم/جدید کافی است، نه یک سامانهٔ پیچیدهٔ connection aggregation.

| داده | موجود | تغییر پیشنهادی پس از تأیید schema |
|---|---|---|
| id/name/user_id/installation_id | بله | حفظ؛ owner assignment از service |
| token_hash/scopes/allowed_tools/record_grants | بله | حفظ encoding و معنای null/deny؛ عدم ذخیرهٔ raw |
| expires_at/revoked_at/timestamps | بله | حفظ؛ indexهای موجود بررسی شوند |
| issued_by_user_id | خیر | actor صادرکننده؛ از context، نه form |
| replaced_by_token_id | خیر | optional self-reference برای rotation و نمایش lineage |
| reason/revoker | خیر | در audit event؛ لازم نیست secret table با همهٔ رویدادها پر شود |
| last activity | خیر | projection آخرین **درخواست authenticated** از security events؛ نه زمان آخرین تغییر token |
| سیاست فعال/غیرفعال | فقط flag محیط | operational setting محدود با مقدار پیش‌فرض خاموش |
| audit events | فقط فایل محلی | security ledger append-only با index نصب/token/زمان و retention مصوب |

read event با auth failure نباید last activity موفق را جلو ببرد. زمان‌ها UTC ذخیره و در پنل با timezone نصب نمایش داده شوند. raw content، header، token/hash، cookie، query binding و exception آزاد در ledger نباشد. snapshot محتوا در storage نسخهٔ کاری با policy محتواست، نه در log عمومی.

## هماهنگی read-only و security storage

guard فعلی در درخواست MCP تمام SQL غیرSELECT را رد می‌کند. اضافه‌کردن مستقیم `last_used_at->save()` به مسیر read، این ضمانت را می‌شکند یا خطا می‌دهد. طرح Production: security events از یک security-store با connection ثابت و غیرقابل انتخاب توسط Client نوشته شوند؛ surface آن فقط عملیات ازپیش‌تعریف‌شدهٔ auth/audit است. همان query guard برای connectionهای محتوایی read باقی می‌ماند. جداسازی connection/مجوزهای DB و ثبت guard فعلی در listener باید در PR امنیتی مشخص و تست شود؛ خاموش‌کردن سراسری guard پذیرفته نیست.

برای mutationهای آینده، publication/revision و رویداد durable مربوط در همان transaction محتوایی ذخیره می‌شوند. نوشتن logfile بعد از commit، تضمین audit publication نیست. این طرح نیازمند migration/تنظیم آینده است و در این مأموریت اجرا نمی‌شود. هیچ زیرساخت queue، event bus یا scheduler جدید برای این MVP الزام نمی‌شود.

## Gate فعال‌سازی و قطع اضطراری

وضعیت مؤثر = قابلیت استقرار تأییدشده ∧ operational enabled ∧ نصب معتبر ∧ readiness امنیتی. UI فقط می‌تواند operational enabled را محدود کند. hard gate محیط/dependency در deployment و middleware با checkbox پنل دور زده نمی‌شود. قفل فعلی local/testing تا عبور از checklist20 و مجوز جدا عیناً برقرار است.

قابلیت در Production نامجاز نمایش داده می‌شود: «در این نصب آمادهٔ فعال‌سازی نیست» با دلیل غیرحساس. دکمهٔ فعال‌کردن غیرفعال است؛ action backend نیز deny می‌کند. revoke و emergency disable نباید به فعال‌بودن endpoint وابسته باشند؛ command محلی کنونی این شرط را دارد و service پنلی باید قرارداد امن مستقل مدیریت داشته باشد.

قطع فوری یعنی رد requestهای جدید و recheck پیش از commit هر mutation. پاسخ read ازپیش‌درحال‌ارسال را نمی‌توان پس گرفت؛ UI این مرز را صریح توضیح می‌دهد. multi-node نباید permission یا kill switch را در cache طولانی نگه دارد. re-enable، revoked credentials را احیا نمی‌کند. وضعیت emergency و revoke در ledger مستقل از مدل AI ثبت می‌شوند.

## URL و چند نصب

URL استاندارد از canonical origin نصبِ تأییدشدهٔ استقرار + `/mcp/page-builder` ساخته می‌شود، نه از `Host`/forwarded header بدون اعتماد. در Pilot نمونه `https://khanelsf.ir/mcp/page-builder` است؛ این نشانی در این مرحله فعال یا آزموده نشده. کلاینت parameter برای site/database resolver ندارد. clone/restore باید identity و tokenهای کپی‌شده را با فرایند مصوب isolate کند؛ نمونه‌های local hardcoded در launcher آزمایشی، foundation محصول مشتری نیستند.

## دامنهٔ MVP و توسعهٔ بعدی

MVP پنل: readiness، URL، اتصال PAT نام‌دار، owner مجاز، scopes و صفحات صریح، expiry، secret یک‌بار، revoke/rotation، آخرین فعالیت، audit و emergency stop. engine هوش مصنوعی، اعتبار مصرفی مدل، model selection، automation schedule، multi-agent، marketplace یا مدیریت چند سایت از یک control plane ساخته نمی‌شود. OAuth آینده فقط credential جدیدی را به همان effective policy وصل می‌کند؛ permission engine دوم نمی‌سازد.
