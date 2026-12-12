# King AI Integration — Permission Matrix

تاریخ: 2026-12-05. وضعیت: **قرارداد پیشنهادی برای تأیید**. وضعیت‌های «موجود» و «آینده» در جدول‌ها مستقل‌اند؛ هیچ scope یا policy جدیدی در این مرحله ثبت نمی‌شود.

## قاعدهٔ واحد مجوز

```text
effective access = permitted deployment and enabled installation
                 ∩ valid credential and active owner
                 ∩ current owner content permissions
                 ∩ delegated credential scopes and tool allowlist
                 ∩ installation tool allowlist and module eligibility
                 ∩ record grants and operation-specific policy
                 ∩ approved change boundary, when writing
```

در صدور، requested grant باید زیرمجموعهٔ اختیار **تفویض issuer** و اختیار owner باشد. در اجرا، تغییر اختیار owner دسترسی را کاهش می‌دهد. داشتن `is_admin`، دانستن ID، `readOnlyHint`، نام tool یا تأیید در متن چت هیچ‌یک جای این کنترل‌ها نیست. server-side deny در discovery و dispatch هر دو الزامی است.

## اشخاص و authority

اینها نقش‌های مفهومی‌اند؛ پیشنهاد نصب RBAC package یا ساخت جدول role جدید برای MVP نیستند. امروز User فقط مدیر/غیرمدیر و active/inactive را دارد؛ capability mapping نخست به مدیر فعال محدود می‌شود. تفویض editor غیرمدیر قبل از policy و مسیر panel مناسب فعال نمی‌شود.

| عملیات | مدیر دارای capability مدیریت اتصال | owner انسانی بدون مدیریت سراسری، آینده | AI connection |
|---|---|---|---|
| دیدن وضعیت قابلیت و URL عمومی | بله | مطابق دسترسی پنل | فقط context عمومی مجاز، نه diagnostics سرور |
| ایجاد credential | با `ai.connections.manage` و subset rule | فقط پس از طراحی self-service policy؛ اکنون خیر | هرگز |
| تعیین owner دیگر | فقط owner واجد شرایط و قابل مدیریت | خیر | هرگز |
| دیدن token پس از issue | یک‌بار به issuer مجاز | secret قبلی بازیابی نمی‌شود | فقط credential نزد client، بدون tool برای دریافت |
| revoke/rotate | فقط connectionهای قابل مدیریت | own revoke در فاز پشتیبانی‌شده | هرگز از content tools |
| disable/revoke-all | `ai.connections.disable` با تأیید اقدام | خیر | هرگز |
| مشاهده audit | `ai.audit.view`، scope نصب و record privacy | فعالیت own طبق policy آینده | audit عمومی ندارد |
| تأیید محدودهٔ تغییر | `content.changes.authorize` روی همان صفحه | در صورت policy صریح | هرگز |
| تأیید نهایی/انتشار | `content.publish` و session انسانی | در صورت policy صریح | در Pilot هرگز |
| rollback | `content.rollback` با review و current version | در صورت policy صریح | در Pilot هرگز |

`ai.connections.manage` مجوز افزایش content authority نیست. اتصال‌های هم‌نام از روی ID/نصب تفکیک می‌شوند. تغییر hidden field، Livewire action مستقیم و URL resource باید همان service policy را بگذرانند.

## Scopeهای موجود و 13 ابزار فقط‌خواندنی

| Scope موجود | ابزارها | شرط افزوده |
|---|---|---|
| `site:read` | `get_site_context` | فقط settingهای عمومی allowlist؛ homepage ID تابع page policy |
| `catalog:read` | `list_block_types`, `get_block_schema`, `get_block_capabilities`, `list_block_templates`, `list_recipes` | context/target/module، schema completeness؛ recipe اجرا نمی‌شود |
| `pages:read` | `list_pages`, `get_page` | فقط رکوردهای مجاز؛ پیش‌فرض published و زمان انتشار رسیده |
| `pages:drafts:read` | گسترش همان page tools | افزون بر `pages:read`؛ draft/scheduled/archived مجوز جدا دارند |
| `templates:read` | `list_templates` | Template رکورد با Page.template/BlockTemplate اشتباه نشود |
| `templates:drafts:read` | گسترش همان template tool | افزون بر `templates:read`؛ مستقل از draft صفحه |
| `media:read` | `search_media`, `get_media` | public reusable collection، file موجود و همان policy روی ID مستقیم |
| `actions:read` | `list_action_targets` | فقط مقصد مجاز و module فعال؛ submissions/CRM ممنوع |
| `links:read` | `list_internal_link_targets` | policy مقصد و publication؛ scope به‌تنهایی همهٔ صفحات را باز نمی‌کند |

در source فعلی `McpReadPolicy` و grants شرط visibility هستند؛ granular صلاحیت owner/issuer و `PagePolicy` مستقل هنوز missing است. این جدول هدف را با خواندن وضعیت فعلی یکسان فرض نمی‌کند.

## Scopeهای آیندهٔ MCP-2 و مرز Pilot

| scope پیشنهادی | کار مجاز پس از gate | محدودیت |
|---|---|---|
| `pages:create` | ایجاد Page واقعاً draft | published/status/time از input عمومی پذیرفته نمی‌شود؛ خارج حداقل Pilot تک‌صفحه |
| `pages:write` | فیلدهای allowlisted در workspace یا draft مجاز | slug/SEO/featured media خارج محدودهٔ مصوب تغییر نمی‌کنند |
| `pages:blocks:write` | add/update/remove/reorder در blockهای مشخص | type/schema معتبر، stable ID، full permutation برای reorder |
| `pages:validate` | محاسبهٔ diagnostics/canonical diff | هیچ persistence محتوا؛ invalid candidate authority ایجاد نمی‌کند |
| `pages:preview` | preview snapshot مجاز | capability کوتاه‌عمر، no-store/noindex و sandbox |
| `pages:propose` | ساخت/ارسال ChangeSet برای review | scope authorization انسانی را صادر نمی‌کند |
| `pages:apply` | اعمال محدود به workspace با authorization معتبر | public row تغییر نمی‌کند؛ در MVP می‌تواند فقط عملیات داخلی UI باشد |
| `pages:custom-html:write` | HTML امن طبق سند19، همراه block-write | raw JS/PHP/Blade/CSS برنامه مجاز نمی‌شود؛ پیش‌فرض خاموش |
| `pages:publish` | فقط رزرو نام برای بازبینی آینده | **برای credentialهای Pilot صادر نمی‌شود و tool انتشار به AI عرضه نمی‌شود** |

حداقل write credential Pilot: readهای لازم + `pages:write`/`pages:blocks:write`/validate/preview/propose روی یک workspace. نیازی به scope همهٔ recordها، template write، upload/delete رسانه، تغییر navigation یا user administration ندارد. UI هر scope readiness‌نداشته را با دلیل unavailable نشان می‌دهد؛ service درخواست آن را نیز deny می‌کند.

## رکورد، مقصد و محدودهٔ بخش

`record_grants=null` در پیاده‌سازی امروز یعنی همهٔ رکوردهای درون scope؛ این گزینه انتخاب پیش‌فرض پنل نیست. انتخاب صریح یک/چند صفحه برای Pilot به object grant تبدیل می‌شود؛ هیچ انتخابی یعنی deny. نوع غایب در object deny است. دکمهٔ «همهٔ صفحات» یک grant وسیع و نیازمند اختیار و تأیید روشن است، نه fallback فرم خالی.

کلیدهای موجود `pages` و target kind=`page` جدا هستند. mapper پنل برای صفحهٔ انتخابی، دسترسی مستقیم و browse مقصد را سازگار می‌سازد و سایر target kindها را صریحاً محدود می‌کند. رکوردهای media/template باید جدا انتخاب یا با predicate مجاز قرارداد شوند؛ دسترسی صفحه، مجوز فایل خصوصیِ ارجاع‌شده در آن نیست.

approval محدودهٔ تغییر یک لایهٔ مستقل روی token است: installation، page ID، base version، allowed operationها، editable field paths، block IDs، ترتیب مجاز، frozen block hashes و expiry. Hero تأییدشده می‌تواند هم داده و هم position ثابت داشته باشد. AI حق تغییر خود این boundary را ندارد. block جدید ID server-side می‌گیرد؛ ID قدیمی یا key داخلی Builder مجوز ایجاد نمی‌کند.

## سطوح همواره ممنوع برای AI Content Designer

هیچ scope، consent، `custom_html` یا tool پارامتر عمومی برای این موارد وجود ندارد: source و فایل‌های برنامه PHP/Blade/JS/CSS، SSH/FTP/Shell، Artisan/Tinker، SQL مستقیم، migrations، package install/update، server configuration، مدیریت کاربران/نقش‌ها، token management و emergency re-enable. code داخل محتوای صفحه در سرور evaluate نمی‌شود؛ content tool نمی‌تواند class/view/template path یا file destination انتخاب کند.

این ممنوعیت باید با allowlist ابزار و Application service enforce شود؛ config یا prompt صرفاً توضیح تکمیلی است. ابزار خام publish/CRUD که این مرزها را دور بزند، هم‌زمان با workflow کنترل‌شده ارائه نمی‌شود. سناریوهای منفی در [23](23-AI-INTEGRATION-TESTING-ACCEPTANCE.md) الزامی‌اند.
