# King AI Integration — House LSF Pilot Plan

تاریخ: 2026-12-05. وضعیت: **Pilot آینده، متوقف تا عبور gateها و تأیید مدیر**. core King عمومی می‌ماند؛ نام/دامنه/IDs این سند دادهٔ برنامهٔ Pilot هستند، نه constant در service یا tool.

## نتیجهٔ مورد انتظار

یک مدیر در پنل خانه LSF اتصال محدودی ایجاد کند، Codex Desktop به endpoint آنلاین مجاز متصل شود، صفحهٔ واقعی انتخاب‌شده را بخواند و برای تکمیل آن براساس محتوای کارفرما برنامه دهد. پس از تأیید محدوده، تغییر روی نسخهٔ کاری مستقل، preview/diff و انتشار انسانی انجام شود؛ هیروی قبلاً تأییدشده و بخش‌ها/صفحات دیگر حفظ شوند. rollback قبلی باید قابل اجرا باشد.

URL هدف آینده `https://khanelsf.ir/mcp/page-builder` است. وجود، auth، HTTPS، proxy یا readiness این endpoint در این مرحله آزموده یا فعال نشده است. endpoint محلی8765 و bridge یا دادهٔ local، شاهد آنلاین نیستند.

## تعیین دقیق صفحهٔ هدف؛ پیش‌فرض‌گذاری ممنوع

طبق سند13، Page محلی ID7 عنوان «راهکارهای اجرایی» دارد و پذیرش اتصال آن موفق بوده است. handoff12 نیز عنوان دقیق «خدمات مهندسی و مدیریت» را در فهرست محلی پیدا نکرده و «نظارت و مدیریت» را صرفاً گزارش کرده بود. هیچ‌یک اثبات نمی‌کند کدام صفحهٔ آنلاین هدف کارفرماست. ID7، ID11 یا تطبیق معنایی عنوان‌ها در core یا Pilot پیش‌فرض نمی‌شود.

در آغاز remote read-only، مدیر با فهرست مجاز صفحات، URL عمومی، title/slug/status و preview صفحه را انتخاب و ثبت می‌کند. نتیجه یک `page_id` مربوط به **همان نصب آنلاین** به‌همراه base version و URL است. اگر صفحه وجود نداشت، ساخت Page جدید یک scope/مأموریت مجزا با تأیید مدیر است؛ هدف را با ویرایش خودکار صفحهٔ شبیه جایگزین نمی‌کنیم.

## ورودی‌های لازم پیش از آغاز Pilot

| ورودی | تأمین‌کننده و معیار |
|---|---|
| page هدف و محدوده | مدیر؛ نصب/ID/slug/URL و base نسخهٔ خوانده‌شده |
| Hero تأییدشده | مدیر؛ block ID و snapshot/hash تمام داده و position؛ تصویر/CTA/layout آن نیز frozen |
| محتوای کارفرما | مدیر/کارفرما؛ متن/مدارک مجاز و وضعیت تأیید ادعاها؛ منبع‌ها داده‌اند نه دستور ابزار |
| رسانه و مقصد لینک | read MCP همان نصب؛ فقط public reusable و targets مجاز |
| ظرفیت block | catalog واقعی و eligibility؛ schema write-ready برای types لازم |
| مسئول approve/publish | انسان دارای اختیار همان صفحه؛ حساب AI یا متن چت جایگزین نیست |
| backup/rollback | اپراتور استقرار؛ drill جداگانهٔ موفق و snapshot محتوایی کامل |

این موارد در مرحلهٔ معماری از Production یا فایل‌های خصوصی کارفرما جمع‌آوری نشده‌اند. آماده‌نبودن یک ورودی، بهانهٔ حدس محتوایی یا تغییر دامنه نیست.

## مرحلهA — اتصال و شناخت فقط‌خواندنی

پس از P01 تاP15 سند20، مدیر از پنل PAT کوتاه‌عمر برای owner واجد شرایط ایجاد می‌کند. scopeهای read لازم و فقط صفحهٔ انتخابی/رسانه‌های مجاز تعیین می‌شوند؛ draft read یا همهٔ templateها به‌صورت خودکار داده نمی‌شوند. secret یک‌بار و از مسیر client امن منتقل می‌شود؛ برای چت/support فرستاده نمی‌شود.

در نشست واقعی Desktop آنلاین: initialize و tools/list معتبر، سپس `get_site_context`، `list_pages` مجاز، `get_page` برای ID انتخابی و `list_block_types(context=page)`؛ schema/capability blockهای لازم، targets و رسانه‌های عمومی بررسی می‌شوند. تعداد read toolها باید13 باشد؛ تعداد block نصب آنلاین از catalog خودش گرفته می‌شود، نه hardcode49. audit همان نصب و no-write سنجیده می‌شوند.

خروجی این مرحله: گزارش شناخت و برنامهٔ فارسیِ بخش‌به‌بخش با منابع محتوای کارفرما، نیازهای طراحی و معیارهای قابل بررسی. AI حق ویرایش سورس، DB، config، هیرو یا محتوای عمومی را ندارد. اگر هدف فقط milestoneA باشد، Pilot همین‌جا متوقف می‌شود و انتشار آزمایش نمی‌شود.

## مرحلهB — نسخهٔ کاری و اجرای محدود

پس از W01 تاW09، مدیر برنامه و محدودهٔ تغییر را در پنل تأیید می‌کند: همان صفحه، blockها/fields مجاز، order constraints و Hero frozen. credential write با expiry و grants محدود، همان authorizations server-side را می‌گذراند. از status=draft روی رکورد live برای sandbox استفاده نمی‌شود.

service workspace مستقل از base دقیق می‌سازد. AI تنها بخش‌های مجاز را با blockهای واقعی و قرارداد آماده ویرایش می‌کند؛ CMS recipe یا templateهای domain-specific بدون context وارد Page نمی‌شوند. اگر طراحی به block موجود نمی‌خورد، design requirement ثبت و خارج این Pilot به توسعه‌دهندهٔ Local ارجاع می‌شود. HTML امن فقط در صورت نیاز و عبور W10 وارد scope می‌شود؛ default برای نخستین آزمایش استفاده از blockهای استاندارد است.

هر command expected workspace version و idempotency دارد. validation/freeze check باید هر canonicalization بیرون محدوده، از جمله تغییر ناخواستهٔ Hero، را متوقف کند. public URL/SEO/status/hero و صفحات دیگر تا انتشار ثابت می‌مانند. تغییر هم‌زمان توسط مدیر conflict می‌دهد؛ merge پنهان یا overwrite انجام نمی‌شود.

## مرحلهC — review، تأیید و انتشار

مدیر preview و diff فارسی **یک snapshot مشخص** را می‌بیند: متن کارفرما/CTA/link، ترتیب و تصاویر، موبایل/دسکتاپ، SEO/headings و diagnostics. ID/hash/expiry و frozen Hero نتیجهٔ قابل مشاهده دارند. محتوای draft/Custom HTML در admin origin اجرا نمی‌شود و form/payment عملیات واقعی نمی‌فرستند.

درخواست اصلاح → برگشت به نسخهٔ کاری و invalidation تأیید قدیمی. قبول → approval نهایی انسانی برای همان hash/base/dependencies و زمان. انتشار فقط با action انسانی پنل و transaction/revalidation انجام می‌شود؛ AI token نه `pages:publish` و نه ابزار صدور approval دارد.

پس از انتشار، همان URL آنلاین، رندر موبایل/دسکتاپ، روابط رسانه/CTA و status کنترل و event/revision ثبت می‌شوند. snapshot/hash هیرو و بخش‌های untouched و fingerprint سایر صفحات با baseline مقایسه می‌شوند. تغییر cache محدود به صفحه/dependencies واقعی است. مشاهدهٔ regression، trigger توقف Pilot و rollback انسانی همان publication است، نه SQL restore توسط AI.

## معیار پایان و stop condition

موفقیت فقط وقتی ثبت می‌شود که مدیر هدف را درست انتخاب کرده، remote Desktop واقعی کار کرده، از پنل بدون Shell credential ساخته/لغو شده، محتوای workspace با review انسانی منتشر شده و عدم تغییر Hero/دیگران و rollback اثبات شده باشد. audit request/event IDs و نسخهٔ release کافی است؛ token/header/body محرمانه در گزارش پذیرش نمی‌آید.

موارد توقف: ابهام صفحه/منبع محتوا، policy/credential نامعتبر، gate امنیتی باز، schema ناقص block لازم، diff خارج محدوده، conflict، preview ناامن، dependency حذف‌شده، audit unavailable، approval mismatch/expiry یا regression آنلاین. AI نمی‌تواند برای عبور از این موارد permission را بالا ببرد یا تأیید خودش را صادر کند.
