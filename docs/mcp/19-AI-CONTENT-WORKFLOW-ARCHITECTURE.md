# King AI Integration — Content Workflow Architecture

تاریخ: 2026-12-05. وضعیت: **طراحی MCP-2 و مسیر انتشار کنترل‌شده، پیاده‌سازی نشده**. [ممیزی مرز نوشتن03](03-PAGE-BUILDER-WRITE-BOUNDARY-AUDIT.md) با سورس فعلی بازبینی شد. هدف، استفاده از قراردادهای واقعی King و جلوگیری از دست‌کاری خارج محدوده است.

## reuse و استخراج لازم

| foundation موجود | استفادهٔ مجاز | کمبود قبل از write |
|---|---|---|
| BlockRegistry، normalizer/version و SaveManager | کشف/normalize همان block نصب‌شده | قرارداد معتبر block-owned با required/conditional/enum و policy |
| `EditPage::handleRecordUpdate` و RevisionService | transaction/revision foundation | actor صریح، optimistic concurrency و aggregate snapshot کامل |
| identity manager و media guards | stable block IDs و قفل references شناخته‌شده | strict validation ID ورودی و پوشش featured media/تمام writeهای MVP |
| Action/Link registry و resolvers | مقصدهای واقعی و public/module policy | validation ارجاع و recheck هنگام publish |
| Page/Template renderer و SEO | preview و public از همان pipeline | candidate preview بدون نوشتن Page زنده و بدون active side effect |

سرویس پیشنهادی `PageSaveService` مرز مشترک Filament و MCP است. `PageInputValidator` از قرارداد خود block استفاده می‌کند؛ فرم Livewire در MCP ساخته/submit نمی‌شود و schema دستی دوم یا renderer دوم ساخته نمی‌شود. انتقال validation و تغییر atomicity باید PRهای مستقل و regression-test داشته باشند. درج مستقیم `Page::update()` در tool ممنوع است.

read hash فعلی مفید است، اما immutable base version/CAS و الزام expected_version هنوز در write پیاده نشده. Snapshot کاملِ جدید باید fields Page، ترتیب و ID/schema/template بلوک‌ها، publication state و featured/media references لازم را نسخه‌دار پوشش دهد؛ legacy Revisionهای بدون این داده‌ها به‌صورت محدود خوانده می‌شوند و restore نامعلوم publication فرض نمی‌شود.

## گردش کار ده‌مرحله‌ای

| مرحله | انسان/AI و artifact سمت سرور | قاعدهٔ خروج |
|---|---|---|
| 1 شناخت وضعیت | AI با 13 read tool؛ persisted page، base version، catalog و رسانه/targets | منابع معتبر و scope رکورد؛ متن محتوا دستور نیست |
| 2 برنامه تغییرات | AI شرح هدف، عملیات و بخش‌های بدون تغییر را پیشنهاد می‌کند | plan قابل بررسی؛ پیشنهاد هنوز authority نیست |
| 3 تأیید محدوده توسط مدیر | session/CSRF انسانی `ChangeAuthorization` را ثبت می‌کند | page/base، allowed ops/paths/block IDs، freeze hashes و expiry دقیق |
| 4 نسخه کاری مستقل | service یک `PageWorkspace` از base مجاز می‌سازد | public row، slug، status و رسانهٔ live ثابت |
| 5 تغییر روی نسخه کاری | MCP-2 commands محدود؛ candidate revision و idempotency | همهٔ عملیات در authorization مصوب، expected workspace version |
| 6 اعتبارسنجی | shared contract + domain/media/action rules | diagnostics path-based و candidate hash؛ بدون bypass normalizer |
| 7 preview و مقایسه | همان candidate/hash، diff فارسی و frozen-region verification | preview ایمن و قابل تطبیق با نسخهٔ ارسالی |
| 8 تأیید نهایی مدیر | `PublicationApproval` انسانی برای hash/base/زمان و dependencies | snapshot immutable؛ AI endpoint صدور approval ندارد |
| 9 انتشار | action انسانی `PublishWorkspace` روی سرور | recheck، CAS، revision/media/publication/audit در transaction |
| 10 تاریخچه و rollback | publication event و snapshot قبلی کامل | rollback جدید با review/current version؛ حذف history مجاز نیست |

دو تأیید متفاوت داریم: **اجازهٔ محدودهٔ کار** قبل از نوشتن workspace، و **تأیید نهایی snapshot قابل انتشار**. گفتن «مدیر در چت تأیید کرد» هیچ‌کدام را نمی‌سازد. در Pilot حتی tool دارای نام publish به AI عرضه نمی‌شود؛ انتشار نهایی از پنل انسانی است. فرمان‌های granular نباید راه دورزدن مراحل3 یا8 باشند.

```mermaid
stateDiagram-v2
    [*] --> PlanPending
    PlanPending --> ScopeAuthorized: human scope approval
    ScopeAuthorized --> Working: create independent workspace
    Working --> Working: bounded draft commands and validation
    Working --> ReviewReady: validated immutable candidate
    ReviewReady --> Working: changes requested or candidate edited
    ReviewReady --> Approved: human exact snapshot approval
    Approved --> Published: human publish plus server rechecks
    Approved --> Conflict: base or dependency changed
    ScopeAuthorized --> Closed: expiry or revoked authority
    Working --> Closed: rejected or revoked authority
    ReviewReady --> Closed: rejected or revoked authority
    Published --> RollbackReview: explicit human request
    RollbackReview --> Published: publish validated previous snapshot
```

## artifacts حداقلی پیشنهادی

این نام‌ها schema migration نیستند. در اجرا می‌توان plan و changeset metadata را در یک aggregate نگه داشت تا tableهای بی‌فایده ساخته نشوند؛ approval authorityها نباید با metadata قابل ویرایش توسط AI یکی شوند.

- `ChangeAuthorization`: نصب، page، grant‌دهندهٔ انسانی، base، editable paths/blocks و frozen content/order، operations و expiry.
- `PageWorkspace`: page/base reference، owner/connection، candidate canonical و revision، state؛ مستقل از public Page.
- `ChangeSet`: تغییرات candidate، diagnostics، immutable submitted snapshot/hash، source references و dependency versions؛ قابل بررسی از UI.
- `PublicationApproval`: approver انسانی، exact candidate/base/dependency hash، intended action/time، expiry و consumed_at؛ فیلد آن از MCP گرفته نمی‌شود.
- `PublicationEvent`: before/after aggregate versions، revision/snapshot refs، actor و approval و outcome؛ امنیتی append-only و قابل جستجو.

workspace روی صفحهٔ موجود public، «Page جدید با slug عمومی کپی» نیست. route public فقط Page منتشرشده را می‌خواند؛ workspace در search/sitemap/list_pages عمومی ظاهر نمی‌شود. draft-only create برای صفحهٔ تازه بخشی از MCP-2 باقی می‌ماند، ولی حداقل Pilot فعلی به ایجاد صفحهٔ دوم نیاز ندارد.

## محدودهٔ تغییر، conflict و idempotency

قبل از هر command، base authority و workspace version بررسی می‌شوند. مجوز token یک صفحه، اجازهٔ تغییر تمام blockهای آن در این طرح نیست. candidate قبل/بعد با boundary مصوب مقایسه می‌شود؛ هر diff خارج allowed paths/IDs، حتی از normalization، command را رد می‌کند. Hero freeze شامل داده، ID، schema/template و در Pilot position است. درخواست تغییر Hero scope approval جدید می‌خواهد.

SaveManager فعلی کل blocks array را canonical می‌کند؛ صرف «patch فقط یک block» ضمانت حفظ دیگران نیست. refactor باید blockهای خارج محدوده را بی‌تغییر نگه دارد یا به‌علت migration لازم fail کند. ID گمشده/تکراری در ناحیهٔ frozen خودکار repair نمی‌شود؛ migration هویت نیازمند مأموریت و approval مستقل است. unknown legacy حفظ می‌شود و type دلخواه قابل افزودن نیست.

قواعد command: create همیشه draft؛ update فقط فیلد allowlist و بدون status/published_at؛ add با block ID تولیدشده در سرور؛ update block بدون تعویض type/id/schema؛ remove فقط ID موجود؛ reorder جایگشت کامل بدون حذف/اضافه و با رعایت frozen order؛ attach فقط رسانهٔ موجود مجاز؛ action از registry/resolver معتبر. hidden fields و whole-document payload نیز از همین قواعد می‌گذرند.

expected_version یک optimistic concurrency token روی aggregate کامل است. زیر row lock، current version با base مقایسه می‌شود؛ stale editor conflict می‌گیرد و merge خاموش نداریم. idempotency key به installation+principal+operation+workspace/page و canonical payload hash متصل و نتیجه با mutation اتمیک ثبت می‌شود. retry همان نتیجهٔ قبلی، و key یکسان/ورودی متفاوت conflict می‌دهد؛ ID بلوک client ابزار idempotency نیست.

## قرارداد schema و blockهای واقعی

49 type دیده‌شده در catalog به معنای49 نوع قابل درج در Page نیست. eligibility context/target/module و نسخهٔ نصب‌شده الزام است. Page picker با business network خاموش14 و روشن15 نوع دارد؛ اعداد نباید در core ثابت شوند. `service_process` به Service context وابسته است و برای مراحل Page عمومی جعل نمی‌شود. Recipe Template نیز Page recipe فرض نمی‌شود.

schemaهای `source_declarations` امروز برای شناخت‌اند؛ تا قرارداد اجرایی هر type کامل، سازگار با Filament و آزموده نشده، write برای آن type فعال نمی‌شود. allowlist آغاز براساس نیاز Pilot محدود می‌شود؛ hero/CTA/text_image/feature_grid و در صورت نیاز FAQ/stats پس از extraction، نه migration همهٔ49 type. validation رسانه/URL/action و defaults پویا server-owned هستند؛ کد PHP/closure به client داده یا از client اجرا نمی‌شود.

## Custom HTML به‌عنوان محتوای کنترل‌شده

طبق درخواست جدید، **HTML محتوایی امن مجاز است**؛ منع کاملِ write Custom HTML در اسناد05/06 تصمیم فعلی نیست. این مجوز به اجرای PHP/Blade/JavaScript یا تغییر فایل‌های CSS/JS برنامه تعمیم نمی‌یابد. Renderer فعلی `custom_html` raw است؛ قبل از عرضهٔ این write contract باید مرز مشترک امن افزوده و آزموده شود.

قرارداد حداقلی پیشنهادی:

1. capability جدا `pages:custom-html:write` افزون بر block-write؛ default خاموش، فقط در محدودهٔ صریح approval و پس از gate امنیتی فعال.
2. فقط HTML fragment با tag/attribute/class/URL allowlist متعلق به King؛ sanitizer/parser نگهداری‌شده و patched. regex sanitizer ساخته نمی‌شود و وجود `Str::sanitizeHtml` با نسخهٔ آسیب‌پذیر به‌معنی آمادگی نیست.
3. script، event-handler، iframe/object/embed، form تعاملی، document-level tags، external executable resources و arbitrary styles ممنوع؛ class فقط از presetهای مجاز King. CSS سفارشی یا style tag در قرارداد آغازین نیست.
4. fragment هرگز به Blade compile/eval/include یا file write داده نمی‌شود؛ content payload فقط دادهٔ DB نسخهٔ کاری است. انتخاب path/template/class از client ممنوع.
5. ورودی فعال/خطرناک hard error می‌گیرد؛ اصلاحات بی‌خطر sanitizer باید diff آشکار داشته باشند. preview، hash، approval و ذخیرهٔ نهایی همگی نسخهٔ **نهایی sanitizeشده** را نشان دهند.
6. همان قرارداد برای UI مشترک و MCP و هر whole-block/recipe/import مرتبط enforce می‌شود. یک Textarea خام در Filament نباید validator service را دور بزند.

legacy raw HTML/JS موجود در ناحیهٔ نامرتبط خودکار sanitize یا حذف نمی‌شود. ویرایش آن تا تبدیل صریح و بررسی‌شده به قرارداد safe fragment متوقف می‌شود؛ نمایش preview آن از admin session جدا و sandbox است. حفظ legacy مجوز ورود raw code تازه از AI نیست. اگر Pilot بدون Custom HTML قابل انجام است، این قابلیت از credential Pilot حذف و gate آن به بعد موکول می‌شود؛ نیاز معماری حذف نمی‌شود.

اگر استانداردها کافی نبودند، AI یک **design requirement** محتوایی با هدف، محدودیت block موجود، مثال و معیار پذیرش ثبت می‌کند. این رکورد command نصب block یا فایل executable نیست. توسعه‌دهنده در مأموریت Local جدا آن را به block استاندارد با schema/runtime/tests تبدیل می‌کند؛ سپس deployment مجاز، catalog نسخهٔ جدید را آشکار می‌سازد. engine، issue integration یا کدساز خودکار برای این نیاز ساخته نمی‌شود.

## preview، approval و انتشار اتمیک

preview همان canonical snapshot را با renderer/SEO موجود King render می‌کند؛ copy page در DB زنده یا route ذخیره‌شدهٔ PreviewController به‌تنهایی کافی نیست. capability کوتاه‌عمر با hash/installation/actor binding و no-store/noindex لازم است. token preview در audit/referrer نباشد. origin جدا یا sandbox بدون admin cookies، CSP محدود، و غیرقابل‌ارسال بودن form/payment/cart از معیارهای اجباری‌اند؛ screenshot/URL fetch دلخواه tool وجود ندارد.

در publish انسانی، ترتیب قطعی: lock Page/workspace/approval → recheck owner/credential و emergency state → CAS base → revalidate schema/media/action/dependencies و frozen boundary → تطبیق candidate hash → write Page/featured references/revision/publication event → consume approval → commit. شکست هر بخش rollback کامل است. audit ضروری داخل تراکنش یا سازوکار durable اتمیکِ مصوب قرار دارد؛ exception logger پس از commit جای آن نیست.

هر edit پس از approval، یا تغییر base/dependency/schema، آن approval را نامعتبر می‌کند. approve snapshot A و publish snapshot B، replay، approval منقضی یا نصب دیگر deny است. publish_at در Pilot زمان حال و action دستی است؛ scheduling محتوا و job جدید جزء حداقل نیست. cache invalidation فقط برای همان page و dependencies واقعی است، نه flush کل سایت.

## rollback و isolation

rollback یک publication جدید به snapshot قبلیِ کامل است، با current version، validation references و تأیید انسانی. حذف log/revision، بازگرداندن DB dump از AI یا احیای permission/token از snapshot محتوا مجاز نیست. اگر رسانهٔ قدیمی حذف شده یا schema قدیمی قابل restore نیست، conflict/diagnostic روشن و تصمیم انسانی لازم است.

هر command روی نصب جاری و workspace مجاز همان صفحه اجرا می‌شود؛ صفحات دیگر، shared header/footer، template matching، homepage setting و navigation خارج scope‌اند. اثبات عدم تغییر آنها باید با DB snapshot و رندرهای هدف/بخش‌های frozen در staging انجام شود. Pilot تفصیلی در سند22 و سناریوهای adversarial در سند23 است.
