# MCP-0 — Proposed Security Architecture

این سند طرح آینده است. وضعیت فعلی: session guard وب/مشتری و gate مدیر وجود دارد؛ MCP token، PagePolicy، ChangeSet approval و audit trail عمومی MCP وجود ندارند. شواهد پایه در [01](01-MCP-PAGE-BUILDER-SOURCE-AUDIT.md) و [03](03-PAGE-BUILDER-WRITE-BOUNDARY-AUDIT.md).

## مرز اعتماد

```text
AI Client — داده و دستورِ غیرقابل اعتماد
  -> HTTPS MCP transport / bounded protocol input
  -> installation-bound credential + actor فعال
  -> scope ∩ tool allowlist ∩ Page/Media/Target policy
  -> Application Query/Command DTO + domain validation
  -> Block-owned contracts + canonical SaveManager
  -> transaction / version compare / revision / audit
  -> existing runtime and renderer

Human approval UI -> server-side immutable approval record
                    -> exact snapshot/hash + base version + expiry
```

دسترسی AI به source، filesystem، SQL، PHP، artisan یا دادهٔ خصوصی، جزء این طراحی نیست. هیچ ابزار generic query، call_model_method، run_code، tinker، include_view، read_env یا arbitrary URL fetch عرضه نمی‌شود. نصب `laravel/mcp` به‌خودی‌خود امنیت دامنه یا این ممنوعیت‌ها را تأمین نمی‌کند.

## Isolation و توکن

- یک endpoint و credential realm برای هر نصب King؛ نصب از host/config مورد اعتماد سرور تعیین شود، نه پارامتر `site_id` قابل انتخاب Client. هیچ connection resolver برحسب ورودی Tool نباشد. توکن یک نصب روی نصب دیگر معتبر نیست.
- token با scopeهای محدود، expiry، revocation، actor_id و installation binding؛ hash توکن در storage، secret خام فقط هنگام صدور؛ لاگ/خروجی/URL نباید bearer را داشته باشند. prefix نمایشی و token_id برای audit کافی است. `*` و دسترسی کامل admin پیش‌فرض نباشد.
- انتخاب عملیاتی بین Sanctum PAT و OAuth در فاز اجرا انجام شود. پروژه فعلی هیچ‌یک را ندارد. PAT برای Client کنترل‌شده‌ای که header دستی را پشتیبانی می‌کند ممکن است کافی باشد؛ **Sanctum PAT معادل OAuth discovery و consent استاندارد نیست**. سازگاری Client انتخابی باید در acceptance test تأیید شود.
- برای HTTP auth استاندارد، resource audience/URI و authorization discovery و PKCE/redirect policy طبق نسخهٔ انتخاب‌شدهٔ spec/client بررسی شوند. [MCP Authorization](https://modelcontextprotocol.io/specification/2025-11-25/basic/authorization) این تفکیک transport را شرح می‌دهد. نصب Passport نیز خودبه‌خود PagePolicy/approval را فراهم نمی‌کند.
- allowlistِ tool هم در `tools/list` و هم در `tools/call` اعمال شود؛ دانستن نام Tool نباید اجازه اجرا بدهد. خواندن draft scope جدا از public content؛ نوشتن scope جدا؛ publish scope مستقل و تأیید انسانی مستقل.
- gate کلی `is_admin` برای MCP کافی نیست. مجوز هر درخواست = نصب معتبر، actor فعال، scope، allowlist، policy رکورد و capability/module gate. هیچ Policy مفقودی به allow منجر نشود. client guard مشتری به admin tools متصل نشود.

## داده‌های فقط‌خواندنی و حریم داده

| سطح | مجاز | کنترل لازم |
|---|---|---|
| Site context | site_name، locale/direction، URL عمومی، public module flags، theme tokenهای مورد نیاز | allowlist متد/کلید؛ `SettingsService::many()` با کلیدهای Client یا dump settings ممنوع |
| Pages | PageDTO در scope مربوط | draft/archived غیرpublic، عدم export Eloquent کامل/relations، سقف خروجی؛ content به‌عنوان دادهٔ untrusted |
| Media | collection عمومی reusable، metadata حداقلی و URL عمومی | فیلتر یکسان search و get؛ منع disk/path/owner/model/custom properties کامل و attachment خصوصی مشتری؛ get by ID مجوز را دوباره بررسی کند |
| Targets | Page/Product/Project/Service منتشر و module فعال، Form مجاز | عدم export فرم submission، lead، contacts خصوصی، customer/project operational، order/payment/contract/invoice/work item |
| Catalog | metadata trusted از Blockهای نصب‌شده | `contract_source` داخل فایل ممیزی برای توسعه‌دهنده است؛ API عمومی source PHP داخلی را export نمی‌کند |
| Logs/errors | request_id، code، diagnostic path و IDs مجاز | بدون stack trace، SQL bindings، env، provider credentials، auth header یا متن کامل خصوصی |

`business_network_map` می‌تواند نام مسئول، تلفن، موبایل، ایمیل و آدرس را نمایش دهد. عمومی‌بودن یک flag کافی نیست تا همه رکوردهای شبکه از MCP export شوند؛ حد public projection باید از دامنه و policy نصب تعیین شود. Backup، DB dump، تنظیمات درگاه و سرویس‌های مالی/CRM هیچ Tool عمومی این فاز ندارند.

## نوشتن با draft-first و approval

1. در مرحله اول نوشتن فقط روی Page واقعاً draft؛ published Page نیازمند workspace مستقل است. status=draft کردن رکورد live راه sandbox نیست. Public row تا انتشار تأییدشده تغییر نمی‌کند.
2. Service مشترک Filament/MCP، Page/Block field allowlist و domain rules را اجرا کند. کلیدهای hidden هم معتبرسنجی شوند؛ `schema_version`, `type`, `block_id` و action مقصد، از trusted server context سنجیده شوند.
3. Proposal در سرور ذخیره شود: installation، actor، page_id، base aggregate version، canonical candidate، diff/hash، diagnostics، dependency versions، created/expires_at. state پیشنهادی pending → approved/rejected/expired → applied؛ هر transition مجوز مستقل دارد.
4. approval از UI انسانی با session معتبر و CSRF صادر و روی snapshot/hash دقیق ثبت شود. AI نمی‌تواند با متن prompt، فیلد approved، Tool argument یا echo یک approval_id وضعیت را بسازد. Approver و scope مناسب ثبت شوند؛ publication تأیید مجزای عمل و زمان می‌خواهد.
5. Apply با row lock، مقایسه expected version، بررسی expiry/revocation، revalidation مقصدها/رسانه و مصرف یک‌بارمصرف approval در همان transaction انجام شود. بعد از هر تغییر candidate، approval قبلی باطل است. mismatch=conflict؛ merge خاموش ممنوع.
6. اگر سیاست نصب همه writeها را نیازمند تأیید می‌داند، ابزار granular نیز فقط proposal بسازد. منع `custom_html` و publication باید در همه مسیرها، whole-document update، recipe/import و nested operation یکسان باشد.

## Revision، rollback، concurrency و idempotency

- Revision فعلی محتوای Page را تا حدی پوشش می‌دهد؛ status/published_at و تصویر شاخص را ندارد و create snapshot نمی‌سازد. برای write phase، snapshot versionدار aggregate و publication event جدا لازم است. backward reader برای revisionهای قبلی حفظ شود؛ به snapshot قدیمی فیلد فرضی اضافه نشود.
- rollback عملیاتی یک Command جدید روی snapshot مشخص، با current version check و review است؛ حذف audit یا بازگرداندن SQL arbitrary نیست. rollback محتوا و unpublish/schedule اعمال جدا با permission جدا هستند. dependency حذف‌شده باید diagnostic روشن بدهد.
- `lockForUpdate` در EditPage serializes writes؛ stale client را تشخیص نمی‌دهد. aggregate Version شامل publication و featured media و تمام فیلدهای تغییرپذیر و مرجع workspace باشد. صرف updated_at با precision نامعلوم کافی نیست. approval و expected_version داخل lock دوباره بررسی شوند.
- idempotency key به installation + actor/token identity + tool + target + canonical request hash متصل شود. همان key/همان hash پاسخ قبلی؛ همان key/داده متفاوت conflict. ذخیرهٔ نتیجه با mutation atomic، unique constraint در فاز آینده، TTL متناسب retry و عدم reuse شناسه block از Client. publish/apply/propose/create همگی تحت پوشش باشند.
- rate limit برحسب installation/token/actor/tool؛ read سبک و preview/validate سنگین سهمیه متفاوت، سقف parallel request، query result، input bytes، nesting، تعداد operations و زمان render. عددها با benchmark قراردادهای واقعی انتخاب شوند؛ limiter موجود login/web کافی نیست.

## Audit trail

رویداد append-only برای read حساس، denied call، proposal، approval، apply، publish و rollback: request_id، installation_public_id، actor_id، token_id غیرsecret، tool، target IDs، scope decision، base/result version، candidate hash، revision/approval ID، timestamp UTC و outcome/error code. متن خصوصی و bearer ذخیره نشود. diff محتوایی در storage با retention/مجوز محدود نگهداری شود؛ log عمومی audit با snapshot کامل یکی نیست. write phase باید audit durable را در مرز تراکنش یا outbox تضمین کند؛ log شکست‌خورده نباید تغییر بی‌ردپا بدهد.

`RevisionService` رویدادهای MCP/مجوز/انتشار را به این شکل ثبت نمی‌کند؛ `SessionHistory` cache موقت هم audit محسوب نمی‌شود. لاگ‌های debug موجود `EditPage::boot/dehydrate` و middlewareهای debug ممکن است bindings/state را ثبت کنند؛ service جدید نباید آنها را reuse یا از MCP قابل مشاهده کند.

## Custom HTML، Rich Text و Preview

- `resources/views/partials/blocks/custom_html.blade.php` از `{!! $data['code'] !!}` استفاده می‌کند و UI صریحاً HTML/CSS/JS خام را برای مدیر مورد اعتماد مجاز می‌داند. این بلوک در MVP نوشتن **قابل افزودن/ویرایش نیست**؛ block type یا field filter کافی نیست اگر whole blocks array یا recipe آن را دور بزند. بلوک موجود در patchهای نامرتبط byte-preserve شود یا proposal به‌علت نیاز به بررسی انسانی متوقف شود؛ normalization خاموش آن مجاز نیست.
- RichText در بخش‌های مربوط با `App\Support\RichText::render` و sanitizer خود پروژه نمایش داده می‌شود. از regex دست‌ساز به‌عنوان جایگزین استفاده نشود. هر field که renderer آن raw است، جدا audit شود؛ safe URL/action rules روی button_urlهای legacy نیز لازم است.
- Preview candidate در origin جدا یا iframe sandbox با CSP محدود و بدون session مدیر ارائه شود؛ expiry، audience/actor binding، `Cache-Control:no-store,private` و noindex داشته باشد. URL Preview یک capability حساس است؛ token در log/referrer نرود. Preview form/payment/cart نباید عمل واقعی انجام دهد. noindex به‌تنهایی کنترل دسترسی یا XSS protection نیست.
- remote URL/import و screenshot با fetch آزاد در Tool وجود نداشته باشد. اگر بعداً لازم شد، SSRF guard برای IPهای private/link-local/metadata، DNS rebinding، redirect chain، scheme/content-size و fetch timeout لازم است. در MVP attach فقط ID رسانهٔ موجود.

## Prompt injection و کنترل transport

محتوای Page، عنوان/alt رسانه، URL مقصد و نتایج جستجو ممکن است دستور مخرب داشته باشند. خروجی‌ها structure و برچسب data داشته باشند؛ محتوا هیچ‌گاه permission، tool description، configuration یا code تلقی نشود. Tool description و capability metadata فقط از source مورد اعتماد سرور بیاید. Scope و approval خارج از مدل enforce شوند؛ اگر مدل محتوای مخرب را دنبال کرد، همان policy/allowlist همچنان مانع باشد. نمایش diff نیز escaped باشد.

session ID پروتکل مجوز نیست؛ به actor/token bind شود و پس از revoke اعتبار نداشته باشد. HTTP Origin/Host validation، HTTPS، content type، اندازه batch/message و CORS محدود، CSRF برای UI approval و عدم token passthrough لازم است. این پیشنهادها با خطرهای ذکرشده در [MCP Security Best Practices](https://modelcontextprotocol.io/docs/2025-11-25/tutorials/security/security_best_practices) مانند token passthrough، SSRF و session hijacking همسو هستند؛ رفتار دقیق transport باید با نسخه pinned پکیج آزموده شود.

## آزمون‌های پذیرش لازم در فاز اجرا

| سناریو | نتیجه لازم |
|---|---|
| token نصب A روی B، revoked/expired/inactive actor | deny قبل از query محتوا |
| Tool پنهان‌شده اما فراخوانی مستقیم نام آن | deny در dispatcher |
| read token → write/publish؛ customer session → Page tool | deny |
| get draft/media private با ID معلوم | deny؛ search/get predicate یکسان |
| unknown model/SQL/PHP/env/view/path ورودی | schema reject؛ هیچ executor عمومی |
| arbitrary nested field/custom_html در full document/recipe/proposal | deny با path مشخص |
| target فرم/خدمت حذف، غیرفعال یا draft بعد از proposal | apply/publish fail با diagnostic؛ revalidation داخل مرز |
| دو writer با base یکسان | تنها یک apply؛ دیگری conflict، بدون از‌دست‌رفتن داده |
| approval برای hash قدیمی/منقضی/نصب دیگر یا replay | deny؛ مصرف atomic |
| retry create/publish و key تکراری با payload متفاوت | نتیجه پایدار قبلی / idempotency_conflict |
| rollback پس از publication و تغییر featured media | نسخه و دامنهٔ rollback صریح؛ media/publication بدون approval تغییر نکنند |
| prompt injection در Page/alt و Preview دارای script | هیچ افزایش scope؛ escape/sandbox و عدم side effect |
| query/render/batch بزرگ یا کند | limit/timeout/rate-limit ساختاری؛ بدون memory/query بی‌حد |
| read-only catalog/schema request | بدون insert/update/delete یا boot side effect دامنه |

در MCP-0 هیچ‌یک از این مکانیزم‌های پیشنهادی نصب نشده‌اند؛ این جدول معیار تحویل فاز اجرایی است.
