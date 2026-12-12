# King CMS — گزارش فاز ۵: CTA Blueprint Presentation Extension

## نتیجه

قالب `blueprint` با عنوان «فراخوان با پس‌زمینه شبکه‌ای» به **بلوک موجود `cta`** اضافه شد. حالت روشن/ملایم و تیره، چیدمان مرکزی و متن در کنار دکمه‌ها با همان تنظیمات قبلی قابل انتخاب‌اند. Schema نسخه **۲** باقی ماند و هیچ فیلد محتوایی یا تنظیم جدیدی ایجاد نشد.

این فاز تنها Presentation Extension است. JavaScript، Action Foundation، فرم‌ها، SEO و بلوک‌های فازهای قبل تغییر نکردند. صفحه واقعی خانه LSF ساخته یا منتشر نشده و توسعه بلوک‌ها در پایان این فاز متوقف شده است.

## وضعیت پیشین CTA

- Definition ثبت‌شده: `app/CMS/Blocks/CTA/CTABlock.php`، مبتنی بر `AbstractBlock`.
- Schema نسخه ۲؛ Normalizer موجود داده تخت قدیمی و ساختار canonical را می‌پذیرد.
- قالب‌ها: `classic` و `image`؛ قالب پیش‌فرض `classic`.
- Page Builder از تعریف Registry استفاده می‌کند و Template Editor نیز تعریف CTA را از همان Registry می‌گیرد. محدودیت Target جدیدی اعمال نشده است.
- فیلدهای موجود: ابرتیتر، عنوان، توضیحات، Primary و Secondary Action، تصویر، تگ عنوان، پس‌زمینه، چیدمان، عرض متن تصویر و تنظیمات تصویر دسکتاپ/موبایل.
- تنظیمات `background` شامل `default/muted/dark` و `alignment` شامل `left/center` است.
- Runtime کلاس جداگانه ندارد؛ Blade موجود داده را با `CTADataNormalizer` آماده و با `ActionResolver` و `ActionPresentation` مشترک resolve می‌کند.
- Renderer دکمه‌ها `partials.actions.render` است؛ مقصدهای داخلی و خارجی، فرم Page/Modal، attribution، مقصد نامعتبر و Preview از زیرساخت مشترک می‌آیند.
- قالب Image از تصویر پس‌زمینه و عرض متن موجود استفاده می‌کند. قالب Classic و Image CSS مستقل پیشین خود را دارند.
- تست‌های موجود CTA شامل Normalizer، Legacy Action Adapter، CTA v2، Runtime Action و کاربرد در Template محصول هستند.

نیاز جدید با فیلدهای موجود قابل پیاده‌سازی بود. بنابراین تنها انتخاب قالب به Definition، انتخابگر پنل و whitelist موجود Normalizer افزوده شد؛ ساخت CTA یا Runtime موازی ضرورت نداشت.

## تصمیم معماری و Schema نهایی

```text
block_id: شناسه فعلی بلوک
schema_version: 2                         بدون تغییر
template: classic | image | blueprint    فقط افزودن مقدار blueprint
content:
  eyebrow, title, description
  primary_cta: { label, action }
  secondary_cta: { label, action }
  media: { url }
settings:
  heading_tag: h1 | h2 | h3
  alignment: left | center
  background: default | muted | dark
  content_width
  media: { desktop, mobile }             width/height/unit/fit موجود
```

ساختار Action و نسخه داخلی آن تغییر نکرده‌اند. `CTADataNormalizer` فقط مقدار `blueprint` را علاوه بر دو قالب قبلی معتبر می‌داند. normalization همچنان بدون Query و idempotent است و مقدار پیش‌فرض قالب و قواعد Legacy عوض نشده‌اند.

داده تخت با همان `cta_template`، `button_url`، `background_image` و سایر فیلدهای قدیمی خوانده می‌شود. هیچ مهاجرت خودکار دیتابیس وجود ندارد. باز کردن ویرایشگر داده را فقط در حافظه normalize می‌کند؛ ذخیره canonical در همان مرز ذخیره صریح مدیر انجام می‌شود.

در Blade اصلی فقط یک شاخه برای قالب جدید اضافه شده است. این شاخه متغیرهای محتوا، تنظیمات و Action آماده‌شده موجود را به partial جدید می‌دهد. مسیرهای Classic و Image و شرایط مخصوص Product Standard حفظ شده‌اند.

## قالب و چیدمان

### پس‌زمینه

| مقدار موجود | نتیجه در Blueprint |
| --- | --- |
| `default` | سطح روشن مبتنی بر `theme-background` |
| `muted` | سطح روشن با ترکیب ملایم رنگ اصلی و پس‌زمینه |
| `dark` | سطح تیره مبتنی بر `theme-secondary` و متن روشن |

تنظیم جداگانه روشن/تیره اضافه نشده است. رفتار تاریخی همین مقادیر در Classic و Image تغییر نکرده است؛ از جمله fallback داده Legacy که در صورت نبود مقدار پس‌زمینه، طبق Normalizer قبلی تیره می‌ماند.

### Alignment

| مقدار موجود | نتیجه در Blueprint |
| --- | --- |
| `center` | متن مرکزی و دکمه‌ها در زیر متن |
| `left` | متن در ابتدای منطقی سطر و دکمه‌ها در سمت دیگر؛ در عرض کم زیر متن |

برای Blueprint، گزینه `left` در پنل با برچسب روشن‌تر «متن و دکمه‌ها در کنار هم» نمایش داده می‌شود. کلید ذخیره‌شده همان مقدار موجود است؛ گزینه یا فیلد چیدمان دیگری ایجاد نشده است. برچسب‌های دو قالب قدیمی حفظ شده‌اند.

در عرض ۹۰۰ پیکسل و کمتر، چیدمان کناری به متن و سپس دکمه‌ها تبدیل می‌شود. در عرض ۵۶۰ و کمتر، لینک‌ها و دکمه‌های داخل فرم تمام عرض می‌شوند. جهت از RTL/LTR پیروی می‌کند؛ فاصله‌گذاری از Logical Properties و کانتینر از `theme-container-width` استفاده می‌کند.

نبود ابرتیتر، توضیح یا Secondary Action، عنصر خالی متناظر نمی‌سازد. اگر Action قابل نمایش وجود نداشته باشد، wrapper دکمه‌ها ایجاد نمی‌شود. تصویر ذخیره‌شده در Blueprint مصرف نمی‌شود و به‌تنهایی CTA خالی نمی‌سازد. توضیحات RichEditor خالی مانند `<p>&nbsp;</p>` نیز فضای اضافه ایجاد نمی‌کنند.

## CSS و Design Tokens

تمام قواعد جدید به `block-cta-blueprint` و فرزندان آن محدود شده و به انتهای CSS موجود اضافه شده‌اند. CSS قبلی تماماً حفظ شده است؛ قواعد `block-cta`، Image، FAQ، Feature Grid، Pricing و Content Tabs و استایل‌های عمومی دست‌نخورده‌اند.

شبکه با دو `linear-gradient` و هاله‌ها با دو `radial-gradient` در pseudo-element خالی ساخته شده‌اند. این لایه `pointer-events: none` دارد و با `isolation` و ترتیب لایه‌های محلی، تعامل دکمه‌ها یا CTAهای دیگر را نمی‌پوشاند. تصویری بارگیری نمی‌کند و محتوایی به درخت دسترس‌پذیری اضافه نمی‌کند.

رنگ‌ها از توکن‌های `theme-primary`، `theme-primary-hover`، `theme-secondary`، `theme-background`، `theme-heading` و `theme-text` و ترکیب کنترل‌شده آن‌ها گرفته می‌شوند. Radius و عرض کانتینر نیز از توکن‌های موجود می‌آیند. رنگ برند خانه LSF در بلوک Hardcode نشده است.

عنوان از partial مشترک Heading و مقیاس تایپوگرافی سایت استفاده می‌کند. رنگ ابرتیتر روشن برای حفظ کنتراست با رنگ عنوان ترکیب شده است. متن و دکمه‌ها در دو پالت آزمایشی و روی یک حد محافظه‌کارانه از هم‌پوشانی هاله‌ها و خطوط، با نسبت حداقل ۴٫۵ بررسی شدند. Focus دکمه‌ها و لینک‌های متن، outline سه پیکسلی با فاصله چهار پیکسل دارد. عنوان، متن و دکمه بلند در عرض کم می‌شکنند و اندازه هدف لمسی دکمه‌ها حداقل ۴۴ پیکسل است.

هیچ Canvas، SVG، تصویر خارجی، JavaScript جدید، انیمیشن دائمی، CDN یا وابستگی جدیدی برای Blueprint اضافه نشده است. جلوه تزئینی ثابت است و در حالت reduced motion نیز انیمیشن ندارد. تنظیم اندازه شبکه، رنگ آزاد یا شدت هاله در پنل ایجاد نشده است.

## Action Foundation

هر دو دکمه از همان ActionPicker و Resolver قبلی استفاده می‌کنند:

- Page، Service، Product و Project
- Form با display نوع Page یا Modal
- Anchor و Custom URL
- Email و Phone

قالب جدید Primary و Secondary Action را پشتیبانی می‌کند. مقصد نامعتبر، ناموجود، منتشرنشده یا unavailable طبق همان قرارداد `ActionPresentation` نمایش داده نمی‌شود؛ دکمه معتبر دیگر و متن CTA حفظ می‌شوند.

فرم Modal از اسکریپت عمومی موجود `partials.action-form-modal-script` استفاده می‌کند. بدون JavaScript، همان form سمت سرور و مقصد Page به‌عنوان fallback باقی است. attribution شامل page URL، page ID و block ID از همان renderer مشترک ارسال می‌شود. Action فاقد display، fallback قبلی Page را حفظ می‌کند.

Policy پیشین Preview تغییر نکرده است؛ برای مثال Service می‌تواند در Preview وضعیت unavailable داشته باشد. هیچ Resolver، مقصد، Modal System یا Prefill جدیدی ساخته نشده است.

## حفظ داده و سازگاری قبلی

- Blueprint خودکار روی CTA قدیمی فعال نمی‌شود؛ `classic` همچنان پیش‌فرض است.
- نسخه Schema، `block_id`، متن، تصویر، تنظیمات تصویر و Actionها هنگام تغییر قالب حفظ می‌شوند.
- فیلدهای مخفی CTA و container تنظیمات تصویر اکنون صریحاً `dehydratedWhenHidden` دارند. رفت‌وبرگشت `image → blueprint → classic → image` باعث حذف داده نمی‌شود.
- پس‌زمینه، چیدمان و ابرتیتر در Blueprint و Classic قابل ویرایش‌اند؛ تصویر و تنظیمات اندازه آن تنها در Image دیده می‌شوند.
- Secondary Action در Image و Blueprint در دسترس است و هنگام مخفی شدن در Classic حذف نمی‌شود.
- مقایسه هر دو Renderer قبلی با Blade منجمد پیش از توسعه، برای داده تخت و canonical، ۳ پس‌زمینه و ۲ alignment، انجام شد؛ **۲۴ مقایسه خروجی برابر** پس از یکسان‌سازی فاصله بین تگ‌ها ثبت شد.
- باز کردن ویرایشگر بدون ذخیره، رکورد قدیمی را تغییر نداد. Preview نیز همان مسیر خواندن و رندر مشترک را دارد.

Baseline قبل از توسعه در `storage/framework/testing/cta-blueprint-phase-5-baseline` ذخیره شده است. هش **۱۹۷ فایل** مربوط به بلوک‌های قبلی، Action، MCP، Composer، ویرایشگرها، رسانه و JavaScript بدون تغییر ماند. تست‌های پیشین نیز بازنویسی نشده‌اند. همه تغییرات ثبت‌نشده قبلی مخزن حفظ شده‌اند.

## راهنمای استفاده در پنل

۱. در Page Builder یا Template Editor، بلوک «دعوت به اقدام» موجود را اضافه یا ویرایش کنید.

۲. از انتخابگر قالب، «فراخوان با پس‌زمینه شبکه‌ای» را انتخاب کنید.

۳. ابرتیتر اختیاری، عنوان و توضیح را وارد کنید؛ متن RichEditor و تگ Heading طبق قرارداد قبلی در دسترس‌اند.

۴. از «پس‌زمینه بخش»، پیش‌فرض/ملایم برای حالت روشن یا تیره برای حالت پایانی صفحه انتخاب کنید.

۵. از «چیدمان»، مرکزی یا «متن و دکمه‌ها در کنار هم» را انتخاب کنید. چیدمان کناری در موبایل خودکار عمودی می‌شود.

۶. عنوان و مقصد Primary Action و در صورت نیاز Secondary Action را با ActionPicker موجود تعیین کنید. برای فرم، display Page یا Modal را صریحاً انتخاب کنید.

۷. Preview را بررسی و ذخیره کنید. برای بازگشت به Image یا Classic، فقط قالب را عوض کنید؛ اطلاعات قبلی محفوظ می‌ماند.

## فایل‌های این فاز

ایجادشده:

- `resources/views/partials/blocks/cta/blueprint.blade.php`
- `tests/Unit/CTABlueprintNormalizerTest.php`
- `tests/Feature/CTABlueprintPresentationTest.php`
- `tests/Browser/CTABlueprintBrowserTest.php`
- `tests/Fixtures/cta-blueprint-phase-5-preview.php`
- `tests/Fixtures/cta-v2-before-blueprint.blade.php` — کپی دقیق Blade پیش از این فاز
- `docs/cta-blueprint-phase-5.md`

تغییریافته:

- `app/CMS/Blocks/CTA/CTABlock.php` — قالب، گزینه انتخابگر، نمایش تنظیمات موجود و حفظ داده مخفی
- `app/CMS/Blocks/CTA/CTADataNormalizer.php` — پذیرش نام قالب جدید؛ نسخه و ساختار بدون تغییر
- `resources/views/partials/blocks/cta.blade.php` — یک شاخه رندر جدید
- `resources/css/app.css` — افزودن CSS محدود به Blueprint

هیچ تغییری در Registry/Provider، PageResource، TemplateResource، Action Foundation، Media Foundation، JavaScript، Composer، FAQ یا سایر بلوک‌ها در این فاز لازم نبود.

## نتایج اعتبارسنجی

| بررسی | نتیجه |
| --- | --- |
| تست‌های اختصاصی Blueprint | **۶ تست، ۵۳۳ assertion؛ همگی موفق** |
| مجموعه موجود CTA و Template محصول | **۶۴ تست، ۳۱۶ assertion؛ ۶۲ موفق، دو شکست پیشین تأییدشده با Baseline** |
| رگرسیون چهار فاز قبل و ویرایشگرها | **۸۲ تست، ۲۱۶۷ assertion؛ ۷۸ موفق، همان چهار شکست شناخته‌شده** |
| بازاجرای دو شکست CTA با کد پیش از توسعه | **۲ تست، ۱۶ assertion؛ همان دو شکست تکرار شدند** |
| JavaScript ویدئوی Feature Grid و Product Standard | **۷ تست؛ همگی موفق** |
| Chrome واقعی، شش عرض و دو جهت | موفق؛ هیچ Skip ثبت نشد |
| Pint، syntax check و `git diff --check` | موفق |
| `npm run build` | موفق؛ Vite 5.4.21، تعداد ۲۳ ماژول |

در مجموع سه مجموعه اصلی، **۱۵۲ تست با ۳۰۱۶ assertion** اجرا شد: ۱۴۶ موفق و شش شکست پیشین شرح‌داده‌شده در بخش بعد. بازاجرای Baseline تکرار دو تست است و در این جمع دوباره شمرده نشده است. هیچ Error یا Skip و هیچ شکست جدیدی در مجموعه‌های بررسی‌شده ثبت نشد.

مجموعه قدیمی شامل `CTADataNormalizerTest`، `CTALegacyActionAdapterTest`، `CTAV2Test`، `CTARuntimeActionTest`، `ProductStandardTemplateTest` و `ProductTemplateRuntimeTest` بود. رگرسیون چهار فاز قبل، تست‌های اختصاصی Unit، Feature و Browser آن‌ها به‌همراه تست مرورگر قدیمی Feature Grid، Registry، Hydrator، ذخیره، هویت، Heading، TextImage و ویرایشگرها را در بر داشت.

نام چهار شکست عمومی با `faq-phase-4-regression.xml` مقایسه شد و دقیقاً برابر بود. نام دو شکست اضافی CTA نیز با اجرای Baseline برابر بود. XMLها و خروجی‌های متنی در `storage/framework/testing/cta-blueprint-phase-5-{new,existing,regression,existing-baseline}.xml` و فایل‌های `.txt` مجموعه‌های existing و regression و existing-baseline موجودند.

Build خروجی CSS حدود **۳۱۷٫۴۴ کیلوبایت** و bundle اصلی JavaScript **۷۰٫۸۳ کیلوبایت** تولید کرد. JavaScript محصول با قبل از این فاز برابر ماند. هشدارهای غیرمسدودکننده Browserslist و chunk موجود Hero حدود ۵۰۸ کیلوبایت باقی‌اند.

پوشش اختصاصی شامل normalization قدیمی و جدید، نبود Query و Idempotence، هویت بلوک، ذخیره/Reload هر دو ویرایشگر، حفظ تمام مقادیر تصویر دسکتاپ و موبایل و دو Action در تغییر قالب، انتخاب پس‌زمینه و چیدمان، مقایسه Renderer قبلی، متن اختیاری و خالی، escape عنوان و پاک‌سازی Rich Text، مقصدهای داخلی، Anchor، Custom URL، Email، Phone، فرم Page/Modal، attribution، Preview و Action نامعتبر/منتشرنشده است.

Chrome واقعی HTML Blade و CSS حاصل Build را در عرض‌های **۱۴۴۰، ۱۰۲۴، ۷۶۸، ۵۶۰، ۳۹۰ و ۳۲۰** و دو جهت RTL و LTR اجرا کرد. تست‌ها نسبت به مختصات واقعی عناصر، ترتیب منطقی چیدمان کناری، مرکزچین، چیدمان موبایل، دکمه‌های تمام‌عرض، متن و دکمه بدون فاصله و بسیار بلند، نبود overflow و چند CTA را بررسی کردند.

رندر بدون JavaScript، لینک Anchor با Enter واقعی، ترتیب Tab، Focus، fallback سمت سرور فرم و اسکریپت Modal مشترک با باز/بسته شدن و بازگشت Focus بررسی شدند. در تست آفلاین مرورگر فقط پاسخ شبکه Modal شبیه‌سازی شد؛ درخواست واقعی HTTP و attribution با تست Feature جداگانه تأیید شدند. JavaScript محصول تغییری نکرده است.

## تفکیک شکست‌های پیشین

### چهار شکست شناخته‌شده فازهای قبل

۱. `BlockFoundationTest::test_registry_resolves_the_explicit_hero_definition_and_metadata` — فهرست ثابت قدیمی Registry.

۲. `BlockFoundationTest::test_page_builder_keeps_the_current_hero_block_schema_and_data_shape` — انتظار فیلد تخت قدیمی Hero.

۳. `BlockFoundationTest::test_template_builder_keeps_the_current_hero_block_schema` — انتظار همان Schema قدیمی Hero.

۴. `BlockBuilderEditorTest::test_registered_static_and_dynamic_blocks_render_as_canvas_cards_with_inspectors` — انتظار markup قدیمی `<small>hero</small>`.

### دو شکست اضافه در مجموعه قدیمی CTA، تأییدشده با Baseline

مجموعه قدیمی CTA در این فاز گسترده‌تر اجرا شد و دو شکست دیگر آشکار شدند. **هر دو با کلاس‌های CTABlock و CTADataNormalizer و Blade ذخیره‌شده قبل از Blueprint نیز تکرار شدند**؛ بنابراین حاصل این تغییر نیستند:

- `CTAV2Test::test_image_cta_uses_a_viewport_surface_with_a_bounded_inner_container` در خط ۵۹: regex تست فرض می‌کند `<main>` مستقیماً با `.container` شروع می‌شود، اما layout از قبل شاخه `@hasSection('full_width_content')` دارد. قواعد CSS و markup خود CTA Image در این تست قبل از رسیدن به این assertion موفق‌اند.
- `CTAV2Test::test_modal_form_action_is_lazy_and_fragment_contains_cta_attribution` در خط ۲۲۴: `assertDontSee('name="email"')` کل صفحه را بررسی می‌کند و به فیلد `checkout-register-email` در Modal عمومی ثبت‌نام برخورد می‌کند؛ این فیلد، فرم CTA نیست.

برای اثبات، کلاس‌های CTA پیشین در یک bootstrap آزمایشی preload شدند و ViewFinder به Blade آرشیوشده تقدم داد. هیچ فایل فعال محصول برای اجرای Baseline جابه‌جا یا بازنویسی نشد. نتیجه در `cta-blueprint-phase-5-existing-baseline.xml` و `.txt` ثبت شد. این دو تست و layout/فرم عمومی خارج از محدوده Blueprint تغییر داده نشدند.

## Preview و تصاویر

دو Fixture دقیقاً با متن درخواست‌شده ساخته شدند:

- روشن/ملایم: پیام مدیریت سرمایه، چیدمان کناری، Anchor با نام `engineering-roadmap`.
- تیره: پیام شروع همکاری، چیدمان مرکزی، Action نوع Form با display صریح Modal.

فرم نمونه فقط در SQLite آزمایشی با نام عمومی ساخته شد. متن خانه LSF صرفاً آرایه Fixture برای رندر است و در رکورد واقعی یا Default بلوک قرار ندارد.

خروجی‌های محلی و ignored:

- [Preview روشن و تیره](../storage/framework/testing/cta-blueprint-phase-5-preview.html)
- [روشن — دسکتاپ ۱۴۴۰](../storage/framework/testing/cta-blueprint-light-1440.png)
- [روشن — موبایل ۳۹۰](../storage/framework/testing/cta-blueprint-light-390.png)
- [تیره — دسکتاپ ۱۴۴۰](../storage/framework/testing/cta-blueprint-dark-1440.png)
- [تیره — موبایل ۳۹۰](../storage/framework/testing/cta-blueprint-dark-390.png)

هر چهار تصویر بازبینی شدند. HTML محلی CSS را داخل خود دارد؛ مقصد فرم آن متعلق به Fixture آزمایشی است و به رکورد واقعی سایت متصل نشده است. Anchor در همان سند مقصد آزمایشی دارد.

بازتولید:

```powershell
npm run build
php -d memory_limit=512M vendor/bin/phpunit tests/Unit/CTABlueprintNormalizerTest.php tests/Feature/CTABlueprintPresentationTest.php tests/Browser/CTABlueprintBrowserTest.php
```

Chrome از نصب پیش‌فرض Windows یا متغیر `CHROME_PATH` خوانده می‌شود. تمام تست‌های داده در محیط `testing` و SQLite حافظه‌ای اجرا شدند. هیچ تغییر دیتابیس واقعی، انتشار محتوا، Migration یا نصب وابستگی انجام نشد.

## محدودیت‌های باقی‌مانده

- تنظیمات آزاد شبکه، شدت نور یا رنگ اختصاصی در پنل وجود ندارد؛ این قالب از تنظیمات معنایی موجود استفاده می‌کند.
- رفتار unavailable در Preview از Action Foundation فعلی پیروی می‌کند؛ از جمله Service که ممکن است در Preview نمایش داده نشود.
- مرورگر این اجرا Chrome بود؛ Safari و Firefox اجرا نشدند. آزمون عددی کنتراست روی دو پالت آزمایشی انجام شد.
- هشدار Build مربوط به Browserslist قدیمی و chunk موجود `hero-dotted-surface` بزرگ‌تر از ۵۰۰ کیلوبایت باقی است؛ مانع Build نیستند.
- چهار شکست عمومی شناخته‌شده و دو شکست قدیمی CTA شرح‌داده‌شده، مستقل از Blueprint باقی‌اند.

توسعه در پایان فاز ۵ متوقف شد. صفحه واقعی خانه LSF ایجاد یا منتشر نشده است.
