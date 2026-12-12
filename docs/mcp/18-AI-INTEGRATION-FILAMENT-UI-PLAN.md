# King AI Integration — Filament UI Plan

تاریخ: 2026-12-05. وضعیت: **طرح UI، بدون ساخت component یا تغییر پنل**. قرارداد سرویس در [15](15-AI-INTEGRATION-MANAGER-BLUEPRINT.md) و permissionها در [17](17-AI-PERMISSION-MATRIX.md) مرجع‌اند. visual system فعلی Filament، فونت و RTL موجود King حفظ می‌شوند؛ frontend دوم لازم نیست.

## محل و معماری صفحه

عنوان «اتصالات هوش مصنوعی»، در گروه «نگهداری سیستم» پنل موجود. یک صفحهٔ overview و یک Resource محدود برای credentialها کافی است. routeهای زیر پیشنهادی‌اند، نه route ثبت‌شده:

- `/admin/ai-connections`: قابلیت، endpoint، لیست و آخرین فعالیت؛
- create/edit metadata: فقط فیلدهای مجاز و actionهای service؛
- detail: scopeها، رکوردها، expiry، وضعیت و audit؛
- راهنما: اتصال Desktop با محتوای غیرمحرمانه و نسخهٔ client پشتیبانی‌شده.

راهنما و overview نباید health-check سرور/DB/secret را به AI یا کاربر فاقد permission افشا کنند. capability unavailable با state روشن نمایش داده می‌شود؛ نبود navigation، جای authorize route/action را نمی‌گیرد.

```text
اتصالات هوش مصنوعی
  وضعیت قابلیت: آماده / غیرفعال / مسدود توسط استقرار
  دلیل قابل فهم | آخرین بررسی | آدرس استاندارد + کپی آدرس
  [ایجاد اتصال] [راهنمای اتصال]             [قطع همهٔ اتصال‌ها]

  نام | مالک | دسترسی و صفحات | اعتبار | آخرین فعالیت | وضعیت | عملیات
  [فعال/منقضی/لغوشده] [مالک] [نام]                     صفحه‌بندی

  جزئیات اتصال: مجوزها | محدودهٔ رکوردها | فعالیت‌ها
  [لغو] [تمدید و تعویض توکن]
```

حالت‌ها فقط رنگی نیستند؛ متن و icon معنایی دارند. تاریخ expiry با تاریخ مطلق و زمان باقی‌مانده نمایش داده می‌شود. آخرین فعالیت نامعلوم به‌صورت «هنوز فعالیتی ثبت نشده» است؛ enabled بودن را با موفقیت اتصال client یکی نشان نمی‌دهیم.

## فرم ایجاد اتصال

| مرحله | داده و رفتار |
|---|---|
| مشخصات | نام لازم حداکثر100؛ مالک از query مجازِ مدیران فعال؛ default=current human؛ hidden owner نیز در backend بررسی می‌شود |
| مجوزها | preset «فقط خواندن» پیش‌فرض؛ هر مجوز توضیح فارسی و scope فنی در بخش جزئیات اختیاری؛ unavailable writeها انتخاب‌پذیر نیستند |
| محدوده | انتخاب explicit صفحات با عنوان/slug/status؛ صفحات فاقد حق grant حتی در جستجو نمی‌آیند؛ draft scope مجزا |
| مدت اعتبار | مدت در بازهٔ فعلی1دقیقه تا24ساعت با expiry دقیق؛ درخواست بیشتر خطای server-side دارد |
| بازبینی | خلاصهٔ مالک، عملیات، رکوردها و زمان؛ توضیح یک‌باربودن token؛ دکمهٔ «صدور توکن» |
| نتیجه | secret یک‌بار + کپی دستی، metadata اتصال و ادامه به راهنما؛ هیچ secret در success notification نیست |

چک‌باکس‌های انسانی approval/publish در فرم scope AI وجود ندارند. گزینهٔ «همهٔ صفحات» پیش‌فرض نیست و confirmation روشن دارد. `[]` به all تبدیل نمی‌شود. template/media/target انتخاب مستقل و mapping سند17 دارند. فرم باز با تغییر authority/expiryِ actor باید هنگام submit دوباره validate و deny شود.

بسته به readiness، دکمهٔ صدور غیرفعال و علت نمایش داده می‌شود. backend همان شرط را enforce می‌کند. مدیر نمی‌تواند با تیک‌زدن یک checkbox dependency/Production block را رفع کند. عملیات revoke و emergency در صورت خاموشی endpoint همچنان قابل انجام‌اند.

## تحویل یک‌بارهٔ secret در Filament/Livewire

raw token نباید در public property، snapshot قابل hydration، old input، flash، notification، session، analytics یا logger قرار گیرد. طرح اجرایی پیشنهادی: action انسانی با session/CSRF، یک پاسخ ephemeral از endpoint first-party محدود با no-store بگیرد و secret را فقط در حافظهٔ DOM همان dialog نگه دارد. response-cache و request/response capture این endpoint باید خاموش و redaction سراسری آن اثبات شود. Livewire فقط metadata/status غیرمحرمانهٔ اتصال را نگه می‌دارد.

پنهان‌کردن visually همان secret در DOM بعدی «یک‌بار» نیست. dialog پس از بستن، navigation یا timeout کوتاهِ مصوب پاک می‌شود؛ reload فقط metadata را می‌دهد. browser back، bfcache و retry شبکه باید در پذیرش تست شوند. هیچ fetch دوبارهٔ secret وجود ندارد. response از دست رفت: «توکن قابل بازیابی نیست؛ آن را لغو و جایگزین کنید». copy خودکار انجام نمی‌شود؛ کاربر خودش کپی می‌کند.

`TemporaryDebugLogger::logException` اکنون exception message و query exception message را می‌نویسد و `EditPage` bindings را در diagnostics نگه می‌دارد. فرم اتصال به این مسیرهای debug متصل نمی‌شود. کم‌کردن یا redaction logging Production یک gate مستقل است؛ اتکا به نام فیلد `token` یا `#[Locked]` به‌تنهایی ضمانت secret safety نیست.

## لغو، تمدید و قطع اضطراری

لغو یک اتصال dialog با نام/مالک/ID و پیام تأثیر دارد. سرویس idempotent است و وضعیت نهاییِ واقعی از سرور نمایش داده می‌شود. تمدید، dialog «تمدید و تعویض توکن» دارد؛ پس از موفقیت token قبلی نامعتبر و token تازه یک‌بار نمایش داده می‌شود. broaden grant یا تغییر owner، flow صدور با review جدید است.

قطع همهٔ اتصال‌ها action مخرب مستقل با permission خاص، confirmation نام نصب و تعداد اتصال‌هاست؛ در menu ردیف با revoke یک مورد اشتباه نمی‌شود. نتیجه توضیح می‌دهد: درخواست‌های جدید قطع‌اند، mutation پیش از commit دوباره بررسی می‌شود و دادهٔ قبلاً خوانده‌شده قابل بازپس‌گیری نیست. re-enable نیاز به اقدام انسانی دارد و tokenهای revoked را برنمی‌گرداند.

## جزئیات و audit

جدول فعالیت شامل زمان، نوع عملیات، ابزار/صفحهٔ مجاز، outcome و request ID است. header، raw token/hash، SQL، body محتوا و stack نمایش داده نمی‌شوند. pagination/filter روی index و بازهٔ زمان محدود است؛ خواندن نامحدود logfile از داخل Livewire طراحی MVP نیست. export audit عمومی یا bulk dump محتوایی در scope این مرحله نیست.

خطای audit unavailable به‌صورت «فعلاً امکان ثبت امن عملیات نیست؛ دوباره تلاش کنید» و request ID غیرمحرمانه نمایش داده می‌شود. status فعال فقط پس از commit موفق token+security event نشان داده می‌شود. فرم نباید موفقیت حدسی نمایش دهد.

## راهنمای Desktop برای مشتری

راهنما از endpoint نصب جاری و buildهای پشتیبانی‌شده ساخته می‌شود. مسیرهای GUI و credential support براساس [مستندات رسمی OpenAI](https://learn.chatgpt.com/docs/extend/mcp?surface=cli) و تست روی client واقعی نوشته می‌شوند؛ از روی نسخهٔ CLI، رفتار همهٔ Desktopها استنتاج نمی‌شود.

Phase1 توضیح می‌دهد PAT چه مدت و چه صفحاتی را مجاز می‌کند و هنگام expiry چگونه از پنل rotation شود. هیچ درخواست به مشتری برای اجرای SSH، PowerShell یا Artisan از داخل guide محصول وجود ندارد. اگر PAT امن از GUI در build هدف ممکن نباشد، readiness آن مسیر «پشتیبانی‌نشده برای اتصال کاملاً بدون خط فرمان» است؛ راهنمای جعلی با کپی secret در فایل نمی‌سازیم. Phase2 OAuth login/consent این فاصله را پر می‌کند؛ سند16 مرجع است.

دکمهٔ «آزمون اتصال» در پنل صرفاً readiness داخلی را بررسی می‌کند و هرگز برچسب «Codex متصل شد» نمی‌زند. موفقیت واقعی فقط وقتی ثبت می‌شود که client initialize و ابزار مشخص را اجرا کرده و audit آن را نشان دهد؛ راهنمای پذیرش از مشتری فقط وضعیت/خطای غیرحساس می‌خواهد، نه token یا screenshot شامل آن.

## دسترس‌پذیری و حالات خطا

از مؤلفه‌های استاندارد Filament و iconهای موجود استفاده شود. برای URL/scope/token بخش LTR در container فارسی و bidi isolation لازم است؛ label، focus order، کپی و keyboard navigation RTL تست می‌شوند. خلاصهٔ خطا لینک به فیلد نامعتبر دارد و هر field خطای متصل و واضح می‌گیرد؛ اعلام خطا با screen reader انجام می‌شود. focus dialog برمی‌گردد و loading/double-submit وضعیت قابل فهم دارد.

در بررسی UX از راهنمای محلی `ui-ux-pro-max` برای error summary/inline error استفاده شد. نتایج stack آن عمدتاً Laravel13 بودند؛ نمونهٔ command یا API نسخهٔ دیگر روی Laravel11/Filament3 کپی نمی‌شود. در این مرحله mockup اجرایی، design-system جدید، تست مرورگر یا تغییر template انجام نشده است.
