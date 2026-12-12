# King AI Integration — Testing and Acceptance Criteria

تاریخ: 2026-12-05. وضعیت: **برنامهٔ آزمون آینده؛ این مرحله تست اجرایی یا دیتابیسی تازه اجرا نکرد**. فقط صحت اسناد/لینک‌ها و عدم تغییر سورس بررسی می‌شود. وجود یک تست در Repository به‌معنای اجرای آن روی نسخهٔ آینده یا Production نیست.

## خط مبنای اثبات‌شده و آزمون‌های قابل reuse

| شاهد موجود | پوشش و محدودیت |
|---|---|
| [PageBuilderMcpTest](../../tests/Feature/Mcp/PageBuilderMcpTest.php) | اکنون16 سناریوی feature/security در فایل: handshake/read، expiry/revoke/actor/installation، scopes/records/drafts، privacy، limits، catalog parity، guard، audit و redaction؛ اجرای جدید در این مرحله انجام نشد |
| [bridge tests](../../tests/Support/king-http-bridge.test.mjs) | 9 سناریوی transport مستقل: JSON/SSE/session/error/redirect/secret behavior؛ bridge منطق permission جدیدی نمی‌سازد |
| [PageRevisionHistoryTest](../../tests/Feature/PageRevisionHistoryTest.php) | behavior موجود revision/restore؛ snapshot publication/featured کامل را اثبات نمی‌کند |
| [13 — Desktop stabilization](13-DESKTOP-AUTH-STABILIZATION.md) | نشست واقعی Desktop محلی با تأیید کاربر:13 ابزار، site context، Page7 و49 block؛ نه remote Production |
| [local bridge harness](../../tests/Support/verify-mcp-local-bridge.py) | Inspector واقعی و fingerprint local؛ با fixture seed harness قدیمی اشتباه نشود |

قراردادهای UI lifecycle/normalizer/identity/media/action موجود بعد از refactor باید regression اجرا شوند. تست‌های جدید نباید implementation را فقط mirror کنند؛ هدف اثبات authorization، atomicity، isolation، compatibility و حفظ محتوای خارج محدوده است.

## محیط و دادهٔ آزمون

واحد/feature روی DB کاملاً ایزوله با اثبات connection پیش از schema/seed؛ هیچ migrate:fresh/seed روی توسعهٔ واقعی یا Production. staging کپی مجاز و privacy-filtered با installation identity جدید، integrations خارجی و credentialهای کپی‌شده غیرفعال، TLS/proxy همان release. runbook قبلی که پورت8765 را برای fixture می‌گیرد نباید روی listener موجود یا DB واقعی اجرا شود.

fixtureها حداقل دو نصب A/B، دو owner با اختیارات متفاوت، inactive owner، Page منتشرشده با Hero frozen، draft/archived/scheduled، صفحهٔ خارج grant، legacy unknown/raw HTML، media خصوصی و عمومی، reference حذف‌شده و دو writer هم‌زمان دارند. IDهای fixture، مجوز Production یا متن/ID ثابت محصول نیستند.

شواهد آزمون شامل commit، lock/runtime/client version، زمان UTC، شناسهٔ request/event/approval و نتیجه است؛ header/token/cookie/raw body خصوصی و SQL binding ذخیره نمی‌شوند. برای fixture می‌توان snapshot محتوایی در sandbox داشت؛ گزارش پذیرش آنلاین فقط hash/count مجاز و diagnostics غیرحساس دارد.

## IAM و lifecycle credential

| ID | سناریو | پذیرش لازم |
|---|---|---|
| IAM01 | مدیر فعال از پنل issue می‌کند؛ Shell/Process/Artisan runner طوری mock شده که هر call را fail کند | issuance موفق و بدون هیچ subprocess؛ همان TokenService مشترک CLI/UI |
| IAM02 | issuer مجوز A، owner مجوز B، grant درخواستی بزرگ‌تر از A∩B | deny روشن؛ credential گسترده ساخته نشود |
| IAM03 | owner جعلی، غیرقابل مدیریت، غیرمدیر/غیرفعال یا نصب دیگر | deny در service، حتی با Livewire action/route مستقیم |
| IAM04 | scope/tool/field ناشناخته یا write capability هنوز آماده نیست | deny در issue و dispatch؛ checkbox hidden مرز نیست |
| IAM05 | token issue response، refresh/back/bfcache/retry و DB/session/log inspection در sandbox | فقط یک تحویل؛ raw/hash در serialization/flash/snapshot/log/config نیست؛ پاسخ lost قابل بازیابی نیست |
| IAM06 | double-click یا request retry صدور | credential ناخواستهٔ تکراری ساخته نشود؛ intent مصرف‌شده secret ذخیره‌شده برنگرداند |
| IAM07 | revoke/expiry در session MCP باز | درخواست بعدی و mutation پیش از commit deny؛ session authority نیست |
| IAM08 | owner غیرفعال یا permissions کم می‌شود | اثر در request بعدی؛ cache stale grant را حفظ نکند |
| IAM09 | rotate/renew و race دو rotation | تنها credential نهایی مجاز؛ قبلی revoked، subset محفوظ، expiry policy و one-time response |
| IAM10 | emergency disable/revoke-all در چند worker و سپس enable | همهٔ credentialهای قدیمی deny؛ enable آنها را احیا نکند؛ عملیات مدیریت همچنان قابل دسترس |
| IAM11 | token A روی نصب B، host/installation/header جعل‌شده | deny قبل از محتوای B؛ Client هیچ DB/site resolver ندارد |
| IAM12 | clone/restore دارای tokenهای قدیمی | پیش از بازشدن ترافیک identity/credential policy اجرا؛ revoked token restoreشده زنده نشود |
| IAM13 | last activity و audit failure | فقط authenticated activity شمارش شود؛ failure ثبت امنیتی طبق قرارداد fail-closed؛ content read به write دامنه تبدیل نشود |
| IAM14 | manager با permission محدود، revoke ID دیگر و مشاهده audit خارج grant | deny؛ data enumeration و hash/secret leak رخ ندهد |

## transport، proxy و read-only آنلاین

| ID | سناریو | پذیرش لازم |
|---|---|---|
| NET01 | initialize با token معتبر از HTTPS پشت proxy | JSON-RPC2.0، id متناظر، result.serverInfo/protocol/capabilities معتبر؛ HTTP200 تنها کافی نیست |
| NET02 | notification initialized و subsequent request | notification response مناسب بدون پیام ساختگی؛ session/protocol headers در صورت نیاز درست |
| NET03 | هدر غایب، Bearer خراب، token منقضی/لغوشده | status/auth error درست؛ audit فقط classification و شناسه، بدون value |
| NET04 | spoofed X-Forwarded-For/Host، Origin غیرمجاز، http/plaintext | bypass host/install/rate/auth رخ ندهد؛ trusted proxies صریح |
| NET05 | JSON/SSE، chunks UTF-8، timeout/disconnect/redirect | client پایدار؛ credential به مقصد redirect منتقل نشود؛ non-idempotent tool خودکار replay نشود |
| NET06 | body/depth/output/concurrency/rate بیش از حد | limit ساختاری با413/429/timeout مناسب؛ stack/body حساس افشا نشود |
| NET07 | list و direct-ID روی draft/private/media/target خارج grant | policy یکسان و deny؛ IDOR و لینک‌دادن به صفحهٔ خارج grant رخ ندهد |
| NET08 | هر13 read tool روی DB ایزوله و سپس staging | هیچ insert/update/delete محتوایی؛ فقط security telemetry مجاز؛ fingerprint ثابت |
| NET09 | اتصال Desktop remote واقعی | کشف13 ابزار فقط‌خواندنی و سه call موردنیاز؛ result بدون isError؛ context صحیح همان نصب |
| NET10 | تست GUI onboarding مشتری | بدون SSH/PowerShell/Artisan/secret در فایل؛ اگر PAT GUI امن موجود نیست، این معیار تا OAuth pending باقی بماند |

read-only release در صورت داشتن toolهای write آزمایشی باید discovery و invocation آنها را هر دو deny کند. `enabled_tools` سمت client کنترل امنیتی King نیست. GET/DELETE یا optional resources غیرپشتیبانی‌شده نباید باعث ادعای ابزار محتوایی جدید شوند؛ رفتار استاندارد نسخهٔ transport و client ثبت شود.

## MCP-2 و حفظ محدودهٔ تغییر

| ID | سناریو | پذیرش لازم |
|---|---|---|
| CNT01 | ورودی یکسان از UI و MCP shared service | canonical data، IDs، validation، media/action و revision برابر؛ بدون pipeline دوم |
| CNT02 | contract ناقص/نسخهٔ ناشناخته، context اشتباه یا template-only block در Page | write رد؛ read metadata صادقانه حفظ شود |
| CNT03 | بدون تأیید scope، token معتبر draft command می‌فرستد | deny؛ متن «مدیر تأیید کرد» authority ایجاد نکند |
| CNT04 | scope یک block ولی payload/normalization Hero یا block دیگری را تغییر می‌دهد | rollback کامل و boundary violation؛ freeze hash/order ثابت |
| CNT05 | Page منتشرشده با تغییر محدود | فقط workspace مستقل تغییر کند؛ public Page/status/slug و محتوای زنده ثابت |
| CNT06 | invalid/duplicate ID، reorder ناقص یا extra ID، تغییر type/schema در patch | deny؛ repair پنهان یا حذف تصادفی نباشد |
| CNT07 | دو writer با base/workspace version یکسان | یکی commit؛ دیگری conflict؛ داده از دست نرود |
| CNT08 | retry create/add/update با همان key/hash و key یکسان با hash دیگر | نتیجهٔ قبلی بدون تکرار mutation؛ mismatch برابر idempotency conflict |
| CNT09 | media/action ناموجود، خصوصی، غیرمجاز یا module خاموش | همان domain predicate در validate و publish؛ partial write رخ ندهد |
| CNT10 | آخرین block حذف یا اولین block اضافه می‌شود | تغییر شاخهٔ legacy renderer در diff/approval روشن؛ بخش خارج scope عوض نشود |
| CNT11 | payload دارای SQL/class/view/path/command یا nested unknown fields | قبل از service mutation deny؛ no source/filesystem/network execution |
| CNT12 | known+unknown legacy در صفحه و خطای normalizer | unknown/فروزن دست‌نخورده یا عملیات متوقف؛ schema جعلی ساخته نشود |

## Custom HTML و preview

| ID | سناریو | پذیرش لازم |
|---|---|---|
| HTML01 | safe fragment با capability و scope معتبر | به‌عنوان دادهٔ workspace پذیرفته و sanitizer final diff/hash آشکار باشد |
| HTML02 | script/handler/iframe/object/form/style injection، URL مخرب و encoding variant | رد طبق allowlist؛ نه strip خاموشِ محتوای تأییدشده و نه اجرای کد |
| HTML03 | همان payload از whole-document، nested action، recipe/import یا Filament | هیچ entry pointِ دورزنندهٔ shared validator وجود نداشته باشد |
| HTML04 | raw legacy block خارج scope | hash آن ثابت؛ auto-sanitize/migrate نکنیم؛ preview با isolation |
| PRE01 | preview candidate ذخیره‌نشده | دقیقاً همان immutable hash/diff و renderer؛ Page public در DB تغییر نکند |
| PRE02 | preview capability منقضی/نصب یا actor دیگر و token در referrer/log | deny، no-store/noindex و عدم secret leak |
| PRE03 | content مخرب و form/payment/cart/embedded resource در preview | admin cookie در دسترس نباشد، CSP/sandbox و نبود side effect واقعی اثبات شود |

HTML01 فقط پس از patched sanitizer و W10 اجراپذیر است؛ وجود renderer فعلی raw نتیجهٔ آن را اثبات نمی‌کند. آزمون HTML fragment باید موفقیت حالت مجاز و رد حالت مخرب را هر دو پوشش دهد؛ ممنوع‌کردن همهٔ HTML، پذیرش نیاز محصول نیست.

## تأیید، انتشار و rollback

| ID | سناریو | پذیرش لازم |
|---|---|---|
| PUB01 | AI با owner انسانی یکسان، PAT یا payload approved=true approval می‌خواهد | deny؛ principal انسانی از session/CSRF و action مجاز مشتق شود، نه فقط User ID |
| PUB02 | تأیید snapshot A و ویرایش/انتشار snapshot B | approval invalid؛ هیچ public mutation |
| PUB03 | expiry/replay/نصب دیگر/approver فاقد مجوز | deny؛ consume اتمیک و یک‌بارمصرف |
| PUB04 | base/dependency/schema/media بعد از review عوض شده | conflict/revalidation و review تازه؛ stale approved publish نشود |
| PUB05 | revoke/emergency هم‌زمان با publish | در مرز commit دوباره authority کنترل؛ نوشتن غیرمجاز پس از revoke commit مجاز نباشد |
| PUB06 | شکست featured sync/revision/audit یا process crash در transaction | Page/media/revision/approval یا همگی commit یا هیچ‌کدام؛ تغییر بی‌ردپا نباشد |
| PUB07 | publish موفق از UI انسان | فقط snapshot تأییدشده؛ یک publication event؛ AI token tool/scope انتشار ندارد |
| PUB08 | rollback به نسخهٔ قبل با وضعیت/رسانه | publication جدید با version/review؛ نسخهٔ قبلی و audit حذف نشود |
| PUB09 | rollback snapshot قدیمی ناقص یا رسانهٔ حذف‌شده | diagnostic/conflict روشن؛ publication یا media فرضی ساخته نشود |
| PUB10 | مقایسهٔ چند صفحه و بخش‌های frozen پیش/پس | Hero، سایر صفحات، templateها/navigation/settings خارج scope ثابت باشند |

مرز هم‌زمانی revoke/publish باید در integration test با interleaving واقعی و storage انتخابی اثبات شود؛ یک mock با true/false کافی نیست. permission lookup در security connection و تراکنش محتوا باید قرارداد هم‌زمانی صریح داشته باشند.

## OAuth آینده و automation boundary

قبل از عرضهٔ Phase2: discovery درست و issuer/redirect/state، PKCE/S256، audience/resource mismatch، cross-installation، refresh rotation/reuse، consent کاهش‌یافته، revoke grant/owner و emergency در session باز آزموده شوند. client عمومی نباید به secret تعبیه‌شده متکی باشد و هیچ token passthrough رخ ندهد. PAT و OAuth باید روی یک fixture permission decision یکسان بدهند؛ تفاوت verifier، مجوز domain تازه ایجاد نکند.

برای Agentهای آینده فقط credential/task scope و attribution طراحی می‌شود: یک task credential نمی‌تواند token دیگر، schedule، approve، publish، users یا infrastructure را مدیریت کند. در این مرحله engine یا scheduler برای اجرای این تست‌ها ساخته نمی‌شود.

## بستهٔ پذیرش و sign-off

هر milestone به موارد gate20 trace می‌شود. milestoneA نیازمند IAM وNET مرتبط و read privacy است؛ milestoneB علاوه بر آن CNT/PRE/PUB و در صورت استفاده HTML را دارد. نتیجهٔ CI/Inspector/HTTP با نشست واقعی Desktop برابر نیست و هر دو شواهد جدا می‌خواهند.

گزارش نهایی Pilot: نصب و canonical URL غیرمحرمانه، page هدف تأییدشده، release/runtime/client versions، operator/approver مجاز، tool count و call outcomes، hashes قبل/بعد بخش‌های مجاز/frozen، approval/publication/revision IDs، rollback drill و هر محدودیت. manager readiness، security reviewer و مدیر انتشار sign-off جدا دارند. هیچ gate pending به‌خاطر موفقیت یک screenshot یا HTTP200 «قبول» نمی‌شود.

## بررسی همین تحویل مستندات

برای این مرحله فقط وجود ده سند14 تا23، شماره‌گذاری، لینک‌های محلی، ساختار جدول/code fence، پوشش خروجی‌های درخواست‌شده و مقایسهٔ fingerprint سورس/manifestها بررسی می‌شود. اسناد قدیمی01 تا13 حفظ می‌شوند. نمونهٔ token واقعی، credential یا config محرمانه در گزارش‌ها قرار نمی‌گیرد. معیارهای اجرایی این سند برنامهٔ کار بعد از تأیید هستند، نه نتیجهٔ اجرای این مأموریت.

نتیجهٔ کنترل همین تحویل: هر10 سند موجود است؛ 61 لینک محلی، 24 جدول و بسته‌بودن code fenceها بدون خطا بررسی شدند. hash تک‌تک13 سند تاریخی با خط مبنای خواندن برابر است. fingerprint محتوایی1405 فایل کد/پیکربندی/تست/اسکریپت و manifest/lockهای پروژه پیش و پس از نوشتن گزارش‌ها برابر ماند. هیچ آزمون Application/DB، migration، seed، source edit، نصب/ارتقا، تغییر config Desktop یا عملیات آنلاین در این مرحله انجام نشد. ممیزی Composer فقط lock را خواند و fail آن صریحاً در سند20 ثبت شده است.
