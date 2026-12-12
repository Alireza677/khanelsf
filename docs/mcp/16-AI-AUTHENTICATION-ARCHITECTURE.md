# King AI Integration — Authentication Architecture

تاریخ: 2026-12-05. وضعیت: **معماری پیشنهادی؛ Phase1 بر foundation موجود، Phase2 فقط طراحی**. مراجع داخلی: [14](14-AI-INTEGRATION-CURRENT-STATE-AUDIT.md)، [15](15-AI-INTEGRATION-MANAGER-BLUEPRINT.md)، [17](17-AI-PERMISSION-MATRIX.md).

## تصمیم معماری

یک هویت نصب، یک User directory و یک effective content policy خواهیم داشت. Phase1 از `McpTokenService` و `king_mcp_tokens` موجود استفاده می‌کند؛ Sanctum/Passport صرفاً برای تولید PAT دیگری نصب نمی‌شوند. Phase2 در آینده OAuth را به همان principal و permission decision متصل می‌کند. token verifierهای دو روش credential را می‌سنجند، اما مجوز دامنه را به‌صورت جداگانه تعریف نمی‌کنند.

```mermaid
flowchart LR
    P[PAT verifier: current token store] --> A[Authenticated principal]
    O[Future OAuth resource verifier] --> A
    A --> I[Installation and active owner]
    I --> E[Effective permissions and record policy]
    E --> T[Tool dispatcher and domain services]
```

## Phase1 — PAT

credential فعلی 256بیت تصادفی با `random_bytes(32)` است؛ فرمت wire برابر64 hex lowercase و storage برابر SHA-256 است. این credential رمز عبور قابل حدس نیست؛ hash فعلی حفظ می‌شود. raw secret فقط هنگام صدور در حافظه تحویل می‌شود و نه رمزنگاریِ قابل‌بازیابی و نه copy دیگری از آن در DB ساخته می‌شود. token ID برای نمایش و audit کافی است؛ hash هم در API مدیریتی serialize نمی‌شود.

metadata الزام‌آور: owner، issuer معتبر، installation binding، expiry، scopes، tools allowlist و record grants. عمر فعلی1 تا1440دقیقه است؛ MVP همین سقف24ساعت را حفظ می‌کند و Pilot مقدار کوتاهِ انتخاب‌شده توسط مدیر دارد. افزایش این سقف تصمیم محصول/امنیت جداست، نه workaround برای تمدید.

در issue و rotate، service مجوزهای درخواستی را با صلاحیت تفویض issuer، صلاحیت owner، محدودیت نصب و toolهای واقعاً آماده intersect می‌کند. دادهٔ ناقص/افزایشی بهتر است با خطای روشن رد شود تا کاربر برداشت اشتباه از grant داشته باشد. در هر request مجوز فعلی owner نیز دوباره اعمال می‌شود؛ grant قدیمی حق دائمی نیست. `McpAccess` امروز active/admin، expiry، revoke و نصب را دوباره می‌سنجد؛ granular content policy هنوز باید افزوده شود.

secret فقط با پاسخ HTTPS دارای `Cache-Control: no-store, private` از action انسانی به UI one-time می‌رسد. redirect به URL دارای token، flash/session خام، hidden field، Livewire public state، localStorage، analytics، log و backup config محل انتقال آن نیستند. برنامهٔ دقیق تحویل ephemeral در [18](18-AI-INTEGRATION-FILAMENT-UI-PLAN.md) آمده است. refresh یا برگشت مرورگر آن را بازیابی نمی‌کند؛ پاسخ گم‌شده فقط با rotation جایگزین می‌شود.

### لغو، تغییر مالک و تمدید

- revoke روی نصب جاری و توسط actor مجاز انجام می‌شود؛ نام یا ID معلوم، authority نیست.
- مالک غیرفعال یا فاقد مجوز: درخواست بعدی deny؛ session MCP استثنا ندارد. mutation پیش از commit دوباره owner/credential را کنترل می‌کند.
- تغییر owner یا افزایش scopes روی token زنده انجام نمی‌شود؛ credential تازه و review تازه لازم است.
- renewal برابر rotation است: token جدید، grant حداکثر قبلی∩اختیارات فعلی، expiry تازه و revoke قبلی در transaction مدیریتی.
- emergency disable + revoke-all؛ credentialهای قدیمی پس از enable دوباره معتبر نمی‌شوند.

اصل «فوری» در مرز درخواست/commit است؛ rollback packet یا افشای ازپیش‌انجام‌شده ممکن نیست. برای requestهای طولانی، cancellation و recheck مطابق نسخهٔ transport انتخابی در تست بررسی می‌شوند.

## سازگاری Codex Desktop و هدف بدون خط فرمان

[مستندات رسمی OpenAI](https://learn.chatgpt.com/docs/extend/mcp?surface=cli) Streamable HTTP با bearer و OAuth و تنظیم مشترک clientهای محلی را توضیح می‌دهد. راهنمای GUI مسیر Settings → MCP servers → Add server، انتخاب transport/URL و Save/Restart را دارد. این مستندات، وجود فیلد امنِ ورود PAT در تمام buildهای Desktop را ثابت نمی‌کند.

| مسیر | شواهد و تصمیم |
|---|---|
| PAT مستقیم فعلی | در سند13 روی Desktop واقعی محلی تأیید شده؛ `bearer_token_env_var="KING_MCP_TOKEN"` به environment همان process متکی است |
| نبود Shell در King | Phase1 پنل آن را تأمین می‌کند: issue/revoke/renew بدون Artisan یا subprocess |
| نبود PowerShell برای مشتری در Desktop | gate جدا: ورود/نگهداری امن PAT از GUI روی نسخهٔ هدف باید واقعاً آزموده شود؛ صرف ساخت token در King کافی نیست |
| نبود مسیر GUI امن PAT | آن build برای self-service کامل PAT پذیرفته نمی‌شود؛ مشتری به Shell یا secret ثابت در TOML هدایت نمی‌شود. تکمیل مسیر استاندارد OAuth برای آن cohort لازم است |
| STDIO bridge | fallback محلی آزموده‌شده؛ نیازمند runtime محلی است و راهکار نهایی مشتریان remote یا جایگزین OAuth نیست |

برای Pilot کنترل‌شده، PAT با client سازگار و استقرار ازقبل‌آماده ممکن است کافی باشد. برای وعدهٔ عمومی «همهٔ مشتریان بدون توسعه‌دهنده و خط فرمان»، یکی از دو شرط لازم است: مسیر PAT کاملاً GUI و امن روی build پشتیبانی‌شده اثبات شود، یا Phase2 OAuth تکمیل شود. readiness UI باید این تفاوت را اعلام کند. در این مرحله نصب کلاینت، config.toml یا environment دوباره تغییر نمی‌کند.

راهنمای پنل URL و metadata غیرمحرمانه را قابل کپی می‌کند. secret هرگز به export config، deep link، clipboard خودکار یا درخواست support اضافه نمی‌شود. copy دستی secret فقط در صفحهٔ one-time با اقدام کاربر ممکن است؛ اتصال به AI به معنای انتقال token به متن چت نیست.

## Phase2 — OAuth 2.1، آینده

طرح آینده بر [MCP Authorization 2025-11-25](https://modelcontextprotocol.io/specification/2025-11-25/basic/authorization) تکیه دارد: resource metadata و discovery، Authorization Code با PKCE/S256، audience/resource نصب، redirect معتبر و refresh rotation. اینها الزامات بررسی نسخهٔ انتخابی‌اند؛ OAuth در این مرحله پیاده نمی‌شود.

در ADR اجرای Phase2، authorization server پشتیبانی‌شده انتخاب می‌شود؛ نوشتن OAuth اختصاصی یا نصب عجولانهٔ Passport تصمیم این سند نیست. User/session موجود King هویت انسان است؛ consent grant فقط سطح اتصال را تعیین می‌کند. tableهای استاندارد OAuth در صورت نیاز credential مخصوص همان پروتکل‌اند، نه directory کاربران یا permission system موازی.

جریان پیشنهادی:

1. Desktop با URL همان نصب شروع می‌کند و metadata عمومی، authorization server مورد اعتماد و capabilities را کشف می‌کند.
2. کاربر روی King وارد می‌شود؛ صفحهٔ consent نام client، نصب، owner، مدت و **مجوز مؤثر/صفحات مجاز** را نمایش می‌دهد. درخواست client authority ایجاد نمی‌کند.
3. کاربر اجازه می‌دهد یا رد می‌کند؛ PKCE، redirect exact-match، state و issuer verification از اختلاط client/issuer جلوگیری می‌کنند.
4. access token برای audience همان MCP endpoint صادر می‌شود؛ token نصب/مخاطب دیگر و token سرویس بالادستی پذیرفته نمی‌شود.
5. resource server principal را به همان effective content policy می‌دهد. consent به‌تنهایی مجوز publish/approval نیست.
6. revoke اتصال، غیرفعال‌شدن owner یا emergency epoch در درخواست‌ها اعمال می‌شود؛ refresh token با reuse detection و rotation چرخهٔ مستقل دارد.

برای لغو فوری، JWT صرفاً با signature/exp و بدون وضعیت server-side کافی نیست. طرح پیشنهادی بررسی active grant/revocation epoch در هر درخواست و پیش از commit است؛ token format و introspection در ADR server انتخابی نهایی می‌شوند. client secret در Desktop عمومی تعبیه نمی‌شود. secret بالادستی نیز به‌صورت token passthrough از King عبور نمی‌کند.

CIMD، DCR و preregistration برای سازگاری build هدف بررسی می‌شوند؛ [راهنمای OpenAI](https://learn.chatgpt.com/docs/extend/mcp?surface=cli) پشتیبانی این روش‌ها را شرح می‌دهد، اما تست King لازم است. metadata fetch باید HTTPS، host/redirect و SSRF controls داشته باشد؛ URL دلخواهِ اعلان‌شده مجوز network access عمومی نیست.

## Installation isolation و restore

installation identity از config/provisioning مورد اعتماد می‌آید، نه payload مدل، header سفارشی client یا site picker. هر نصب credential/user/audit مستقل دارد؛ این پروژه control plane چندمشتری یا cross-site token نمی‌سازد. canonical public origin از تنظیم deployment معتبر استخراج می‌شود و changes آن مسیر reauthorization دارد.

کلون برای staging/local باید identity جدید و invalidate کردن credential/consentهای کپی‌شده داشته باشد. restore فاجعهٔ همان نصب باید مراقب زنده‌شدن tokenهای قبلاً revoked باشد: پیش از بازکردن ترافیک، emergency disable و revoke همهٔ credentialهای restoreشده، سپس صدور مجدد و ثبت رویداد. backup توکن خام ندارد، اما token_hash و grantها همچنان دادهٔ امنیتی محافظت‌شده‌اند.

## چیزهایی که این معماری مجاز نمی‌کند

PAT/OAuth هیچ‌کدام Shell، SSH، Artisan، SQL، source access، package management، تنظیمات سرور یا user administration را به AI نمی‌دهند. approval انسانی مسیر session/CSRF با permission جداست؛ token حتی با consent انسان نمی‌تواند approval خود را بسازد. جزئیات ماتریس در سند17 و معیارهای اثبات در سند23 است.
