# King CMS — گزارش فاز ۴: FAQ Presentation Extension

## نتیجه

قالب `split` با عنوان «سوالات متداول دو ستونه» به **همان بلوک `faq`** اضافه شد. قالب `default`، آکاردئون موجود و داده‌های قدیمی حفظ شدند. محتوای خانه LSF و تصویر سازه فقط Fixture بررسی هستند؛ هیچ صفحه واقعی، محتوای پیش‌فرض اختصاصی، Migration یا وابستگی جدیدی ایجاد نشد. توسعه CTA Blueprint آغاز نشده است.

## وضعیت پیشین و تصمیم معماری

FAQ پیش از این فاز Legacy بود:

- تعریف inline مجزا در `PageResource` و `TemplateResource`؛ بدون Block Definition، Normalizer یا Runtime اختصاصی در Registry.
- داده‌های تخت: `eyebrow`، `section_title`، `section_description`، `heading_tag`، `section_background`، `alignment` و `items[].question/answer`.
- پاسخ در Page Builder از RichEditor و در Template Editor از Textarea وارد می‌شد. رندر مشترک `_rich_text` هر دو نوع متن ساده و HTML را پشتیبانی و پاک‌سازی می‌کند.
- Blade مشترک `partials.blocks.faq`، عنوان با `_heading` و HeadingLevel موجود.
- آکاردئون بومی `<details>/<summary>` و کنترل `initFaqAccordions` در `resources/js/app.js`؛ در شروع همه بسته و باز بودن هم‌زمان چند سوال مجاز بود.
- CSS موجود از توکن‌های سایت برای رنگ، حالت فعال، مرز، Radius و Focus استفاده می‌کرد؛ reduced motion از قبل پشتیبانی می‌شد.
- تست مستقل FAQ وجود نداشت؛ تست‌های عمومی Builder و Hydrator تنها بخشی از قرارداد را پوشش می‌دادند.

تصمیم این فاز، ثبت FAQ در Registry و جایگزینی دو Schema تکراری با **یک تعریف مشترک** بود. از `AbstractBlock`، `BlockNormalizer`، `BlockTemplate`، Hydrator/SaveManager، HeadingLevel و Media Foundation موجود استفاده شد. تغییری در Block Foundation، Action Foundation یا سایر بلوک‌ها لازم نبود.

دو قالب به یک Blade و یک Runtime می‌رسند؛ بنابراین Preview و خروجی عمومی مسیر مشترک دارند. Runtime داده canonical را برای همان ساختار نمایشی قدیمی آماده می‌کند و تنها در Split تصویر را resolve می‌کند.

FAQ پیش‌تر محدودیت Target نداشت. همان سیاست در Template Editor حفظ شد، از جمله Templateهای قدیمی؛ بلوک از هیچ Target قبلی حذف نشد. Page Builder نیز از تعریف ثبت‌شده استفاده می‌کند.

## Schema و Version

نسخه canonical برابر **۱** است؛ ساختار قبلی نسخه‌بندی اختصاصی نداشت. افزایش مصنوعی به نسخه ۲ و Migration دیتابیس لازم نبود.

```text
block_id: شناسه فعلی بلوک
schema_version: 1
template: default | split
content:
  eyebrow: string|null
  title: string|null
  description: string|null
  media_id: positive integer|null
  items: [{ question: string|null, answer: string|null }]
settings:
  heading_tag: h1 | h2 | h3                 (h2)
  section_background: default | muted | dark
  alignment: center | left                (center؛ برای ظاهر قبلی)
  intro_position: start | end             (start؛ برای Split)
  first_open: boolean                     (false)
```

Normalizer فاقد Query و idempotent است. کلیدهای قدیمی به ساختار بالا نگاشت می‌شوند؛ مقدار canonical حتی اگر صریحاً `null` باشد بر مقدار تخت باقی‌مانده اولویت دارد. `block_id` معتبر از مسیر مشترک هویت بلوک حفظ می‌شود. آیتم‌های خراب غیرآرایه‌ای کنار گذاشته می‌شوند و سوال خالی از همان متن جایگزین قبلی استفاده می‌کند.

باز کردن ویرایشگر یا Preview تنها داده در حافظه را آماده می‌کند. **تبدیل پایدار به ساختار canonical فقط هنگام ذخیره صریح مدیر اتفاق می‌افتد.** داده اصلی هنگام مشاهده بازنویسی نمی‌شود.

## قالب‌ها و تنظیمات

### `default`

ظاهر، عنوان وسط‌چین، عرض داخلی، آکاردئون، رنگ‌ها و رفتار قبلی حفظ شده‌اند. تصویر معرفی و موقعیت ستون در این قالب اثری ندارند، ولی مقادیر ذخیره‌شده آن‌ها حفظ می‌شوند. مقایسه خروجی با Blade منجمد پیش از توسعه در ۳ پس‌زمینه، ۲ چیدمان و ۳ تعداد سوال، برای داده تخت و canonical انجام شد؛ خروجی پس از یکسان‌سازی فاصله‌های بین تگ‌ها و قبل از `>` برابر بود.

### `split` — سوالات متداول دو ستونه

- بالاتر از ۹۰۰ پیکسل: ستون معرفی و سوال‌ها با نسبت ۵ به ۷ و فاصله واکنش‌گرا.
- `start/end` از جهت معنایی RTL/LTR پیروی می‌کند. ترتیب DOM همیشه معرفی و سپس سوال‌هاست.
- در عرض ۹۰۰ و کمتر: معرفی بالای سوال‌ها؛ موقعیت `end` ترتیب موبایل را عوض نمی‌کند.
- ابرتیتر، عنوان، توضیحات و تصویر همگی اختیاری‌اند. بدون تصویر، جای خالی تصویر ساخته نمی‌شود.
- اگر معرفی خالی باشد، سوال‌ها تمام عرض داخلی را می‌گیرند؛ HTML خالی RichEditor مانند `<p>&nbsp;</p>` نیز معرفی محسوب نمی‌شود.
- تصویر نسبت ۱۶:۱۰، `object-fit: cover`، بارگذاری lazy و Alt کتابخانه دارد.
- رنگ فعال، پس‌زمینه، مرز و Radius از متغیرهای موجود FAQ و توکن‌های King گرفته می‌شوند. رنگ برند اختصاصی در کد بلوک قرار ندارد.
- CSS جدید فقط با کلاس `block-faq-section--split` محدود شده و به انتهای CSS موجود اضافه شده است؛ قواعد پیشین تغییر نکرده‌اند. جهت‌گذاری تاریخی قالب پیش‌فرض نیز دست‌نخورده است.

فیلدهای جدید ضروری: انتخاب قالب، تصویر اختیاری، موقعیت معرفی و باز بودن اولین سوال. ابرتیتر، عنوان، توضیح، Heading، پس‌زمینه و مجموعه پرسش‌ها از قابلیت‌های موجود استفاده می‌کنند. تنظیم جداگانه رنگ، Shadow، Padding یا Border اضافه نشده است.

## Media Foundation

فیلد `content.media_id` از Shared Media Picker شناسه‌ای موجود استفاده می‌کند. URL خارجی فیلد اصلی تصویر نیست. Runtime فقط از `Media::reusableImage`، `getUrl` و `altText` استفاده می‌کند. رسانه ناموجود، فایل حذف‌شده یا رسانه غیرقابل‌استفاده مجدد به جای خالی تصویر یا URL قدیمی تبدیل نمی‌شود؛ تصویر نمایش داده نمی‌شود.

مسیر `faq → content.media_id` در `BlockMediaReferences` ثبت شد؛ ممیزی، تشخیص وابستگی، جایگزینی مدیریت‌شده و حفاظت حذف از همان زیرساخت مشترک استفاده می‌کنند. تست واقعی حذف نشان داد تصویر FAQ حتی وقتی قالب به `default` برگشته و تصویر پنهان است، همچنان محافظت می‌شود.

فیلدهای مخفی با `dehydratedWhenHidden` ذخیره می‌شوند؛ تغییر رفت‌وبرگشتی قالب، تصویر، موقعیت معرفی یا چیدمان قبلی را حذف نمی‌کند.

## رفتار آکاردئون و دسترسی

JavaScript موجود **هیچ تغییری نکرده است**. همان کنترل بومی مرورگر و انیمیشن محدود ۲۰۰ میلی‌ثانیه‌ای استفاده می‌شود:

- کلیک، Enter و Space سوال را باز و بسته می‌کنند؛ Tab بین کنترل‌ها حرکت می‌کند.
- چند سوال می‌توانند هم‌زمان باز بمانند؛ گروه انحصاری یا مدیریت وضعیت سراسری اضافه نشده است.
- حالت اولیه داده قدیمی همه‌بسته است. `first_open=true` تنها انتخاب صریح برای باز کردن اولین سوال است؛ تنظیم مشترک هر دو قالب است.
- وضعیت `aria-expanded` با کنترل موجود هماهنگ می‌شود؛ Focus قابل مشاهده و خروج موقت لینک پاسخ در حال بسته شدن از Tab order با `inert` حفظ شده است.
- در Split، summary و answer شناسه و ارجاع‌های `aria-controls/aria-labelledby` متقابل دارند. namespace جدید در هر رندر ایجاد می‌شود؛ حتی نمایش دو بار یک بلوک ذخیره‌شده تصادم شناسه ندارد. هویت DOM به هویت پایدار دیتابیس وابسته نیست.
- قالب قدیمی همان معنای بومی `<details>/<summary>` را بدون افزودن شناسه‌های غیرضروری حفظ می‌کند.
- همه سوال‌ها و پاسخ‌های پاک‌سازی‌شده در HTML سمت سرور وجود دارند. بدون JavaScript، باز و بسته کردن بومی مرورگر همچنان کار می‌کند.
- reduced motion انیمیشن و transition را متوقف می‌کند. چند FAQ و Content Tabs در همان صفحه مستقل عمل می‌کنند.

## SEO و Structured Data

در بررسی `SeoService`، layout عمومی و Renderer، زیرساخت اختصاصی `FAQPage` یا استخراج `Question/acceptedAnswer` از بلوک وجود نداشت. سایت JSON-LD عمومی صفحه/محتوا را در `layouts.app` از داده SEO مشترک می‌سازد.

همان رفتار حفظ شد؛ هیچ Script ساختاریافته‌ای در FAQ اضافه نشده است. تست تغییر قالب، برابری schema عمومی صفحه را تأیید کرد. فایل‌های SeoService و layout با هش پیش از توسعه نیز برابر ماندند. افزودن FAQ Structured Data خارج از این فاز است.

## راهنمای پنل

۱. در برگه یا Template، بلوک «پرسش‌های متداول» را اضافه یا FAQ قبلی را ویرایش کنید.

۲. در «قالب نمایشی»، «سوالات متداول دو ستونه» را انتخاب کنید.

۳. ابرتیتر، عنوان و توضیح را در صورت نیاز وارد و تصویر اختیاری را از کتابخانه رسانه انتخاب کنید. حذف انتخاب تصویر، خود Asset را حذف نمی‌کند.

۴. «موقعیت ستون معرفی» را ابتدا یا انتهای بخش قرار دهید. در موبایل معرفی همیشه اول است.

۵. پرسش و پاسخ‌ها را اضافه، حذف، تکثیر و مرتب کنید. پاسخ هر دو ویرایشگر از RichEditor مشترک استفاده می‌کند؛ پاسخ‌های متنی Templateهای قدیمی نیز قابل رندر و ویرایش‌اند.

۶. در صورت نیاز «اولین سوال در شروع باز باشد» را روشن کنید؛ پیش‌فرض خاموش است.

۷. Preview را بررسی و سپس ذخیره کنید. رفت‌وبرگشت به قالب پیش‌فرض، مقادیر مخصوص Split را نگه می‌دارد.

## فایل‌های این فاز

ایجادشده:

- `app/CMS/Blocks/Faq/FaqBlock.php`
- `app/CMS/Blocks/Faq/FaqDataNormalizer.php`
- `app/CMS/Blocks/Faq/FaqRuntime.php`
- `tests/Unit/FaqDataNormalizerTest.php`
- `tests/Feature/FaqPresentationTest.php`
- `tests/Browser/FaqPresentationBrowserTest.php`
- `tests/Fixtures/faq-v0-default.blade.php` — کپی دقیق Blade پیش از این فاز
- `tests/Fixtures/faq-phase-4-preview.php` — متن نمونه درخواست‌شده
- `tests/Fixtures/faq-engineering-plan.svg` — تصویر عمومی آزمایشی قاب سازه
- `docs/faq-phase-4.md`

تغییریافته:

- `app/Providers/BlockServiceProvider.php` — ثبت Definition و View Composer
- `app/Filament/Resources/PageResource.php` — اتصال FAQ به تعریف مشترک
- `app/Filament/Resources/TemplateResource.php` — حذف Schema تکراری FAQ و استفاده از Registry
- `app/Media/BlockMediaReferences.php` — قرارداد مرجع تصویر FAQ
- `resources/views/partials/blocks/faq.blade.php` — پشتیبانی از داده آماده‌شده، Split، تصویر و first-open
- `resources/css/app.css` — افزودن قواعد محدود به Split
- `tests/Feature/Mcp/PageBuilderMcpTest.php` — تنها انتظار `faq.legacy` از true به false اصلاح شد، چون FAQ اکنون واقعاً ثبت‌شده است؛ کد MCP تغییری نکرد.

Baseline قبل از توسعه در مسیر ignored `storage/framework/testing/faq-phase-4-baseline` ذخیره شد. هش ۶۹ فایل مربوط به فازهای قبل، MCP، Composer و SEO بدون تغییر ماند؛ `app.js` نیز دقیقاً با Baseline برابر است. CSS قبلی تماماً به‌عنوان پیشوند فایل حفظ شد. تغییرات ثبت‌نشده قبلی مخزن حفظ شدند.

## اعتبارسنجی

| بررسی | نتیجه |
| --- | --- |
| تست‌های اختصاصی FAQ | **۷ تست، ۴۲۲ assertion؛ همگی موفق** |
| رگرسیون بلوک‌ها، ویرایشگرها، رسانه و SEO | **۱۰۳ تست، ۱۹۳۰ assertion؛ ۹۹ موفق و همان چهار شکست قدیمی** |
| قرارداد Catalog پس از ثبت FAQ | **۱ تست، ۱۰ assertion؛ موفق** |
| JavaScript ویدئوی Feature Grid و Product Standard | **۷ تست؛ همگی موفق** |
| Chrome واقعی، شش عرض و دو جهت | موفق؛ هیچ Skip ثبت نشد |
| Pint برای فایل‌های PHP این فاز و syntax check کلاس‌ها | موفق |
| `git diff --check` | موفق |
| `npm run build` | موفق؛ Vite 5.4.21، تعداد ۲۳ ماژول |

مجموعه رگرسیون شامل تست‌های Unit، Feature و Browser فازهای Content Tabs، Pricing Cards و Feature Grid، تست مرورگر قدیمی Feature Grid، TextImage، هویت/ذخیره/هیدراتور ویرایشگرها، Heading، Media Dependency، Shared Media Asset و SEO عمومی بود. هیچ Error یا Skip ثبت نشد. چهار شکست با XML فاز ۳ مقایسه شدند و مجموعه نام‌ها دقیقاً یکسان است:

۱. `BlockFoundationTest::test_registry_resolves_the_explicit_hero_definition_and_metadata` — فهرست ثابت Registry از قبل با بلوک‌های ثبت‌شده همخوانی ندارد.

۲. `BlockFoundationTest::test_page_builder_keeps_the_current_hero_block_schema_and_data_shape` — انتظار فیلد تخت قدیمی Hero.

۳. `BlockFoundationTest::test_template_builder_keeps_the_current_hero_block_schema` — همان انتظار قدیمی Hero در Template Editor.

۴. `BlockBuilderEditorTest::test_registered_static_and_dynamic_blocks_render_as_canvas_cards_with_inspectors` — انتظار markup قدیمی `<small>hero</small>` در Canvas.

این چهار تست در این فاز تغییر نکردند. شکست جدیدی به مجموعه بررسی‌شده اضافه نشده است. خروجی اجراها در `storage/framework/testing/faq-phase-4-new.xml`، `faq-phase-4-regression.xml`، `faq-phase-4-regression.txt` و `faq-phase-4-catalog.xml` ذخیره شده است.

Build خروجی CSS حدود ۳۱۲٫۶۰ کیلوبایت و bundle اصلی JavaScript حدود ۷۰٫۸۳ کیلوبایت تولید کرد؛ هشدارهای غیرمسدودکننده پیشین Browserslist و chunk بزرگ Hero باقی‌اند.

تست اختصاصی شامل تبدیل داده قدیمی، اولویت null canonical، Idempotence و نبود Query، ذخیره/Reload در هر دو ویرایشگر، حفظ شناسه و مقادیر مخفی، add/delete/reorder واقعی، مقایسه Blade قبلی، صفر/یک/چند سوال، SSR، پاک‌سازی پاسخ، escape سوال، ارجاع‌های یکتا، وجود/نبود تصویر، رسانه نامعتبر و فایل حذف‌شده، حفاظت حذف و ثابت بودن SEO است.

Chrome واقعی HTML Blade، CSS حاصل Build و تابع آکاردئون موجود را در عرض‌های **۱۴۴۰، ۱۰۲۴، ۷۶۸، ۵۶۰، ۳۹۰ و ۳۲۰** و دو جهت RTL/LTR بررسی کرد. نسبت ستون‌ها و ترتیب منطقی Split، ترتیب موبایل، عرض کامل بدون معرفی، سوال و پاسخ بسیار طولانی، نبود overflow، رفتار native بدون JS، Enter/Space/Tab واقعی، Focus، انیمیشن و inert، چند سوال باز، استقلال نمونه‌ها و Content Tabs و reduced motion بررسی شدند.

برای کلیدهای native از پیام کامل CDP با virtual key code و character صحیح Enter استفاده شد؛ helper کلید خام کتابخانه این اطلاعات را کامل ارسال نمی‌کند. این اصلاح فقط در ابزار تست است.

تمام داده‌های تست در محیط `testing` با SQLite حافظه‌ای و Storage جعلی ایجاد شدند؛ دیتابیس واقعی تغییری نکرد. تست اختصاصی مرورگر از Chrome نصب‌شده استفاده کرد و Skip نشد.

## Preview

HTML بازتولیدپذیر و مستقل از شبکه، همراه با رسانه کتابخانه‌ای که فقط در سند بررسی به data URI تبدیل شده است:

- [Preview هر دو قالب](../storage/framework/testing/faq-phase-4-preview.html)
- [Split — دسکتاپ ۱۴۴۰](../storage/framework/testing/faq-split-1440.png)
- [Split — موبایل ۳۹۰](../storage/framework/testing/faq-split-390.png)
- [پیش‌فرض — دسکتاپ ۱۴۴۰](../storage/framework/testing/faq-default-1440.png)
- [پیش‌فرض — موبایل ۳۹۰](../storage/framework/testing/faq-default-390.png)

تصاویر هر چهار حالت بازبینی شدند. در نمونه‌ها `first_open=true` صریحاً انتخاب شده تا پاسخ نیز قابل بررسی باشد؛ پیش‌فرض بلوک همچنان false است. متن‌های اختصاصی و رنگ‌های سند بررسی فقط در Fixture هستند.

بازتولید:

```powershell
npm run build
php -d memory_limit=512M vendor/bin/phpunit tests/Unit/FaqDataNormalizerTest.php tests/Feature/FaqPresentationTest.php tests/Browser/FaqPresentationBrowserTest.php
```

مسیر Chrome از نصب پیش‌فرض Windows یا متغیر `CHROME_PATH` خوانده می‌شود. Previewها و XMLهای اجرا در `storage/framework/testing` قرار دارند و وارد خروجی عمومی سایت نشده‌اند.

## محدودیت‌های باقی‌مانده

- FAQ Structured Data اختصاصی وجود ندارد و طبق محدوده درخواست اضافه نشد.
- تست مرورگر این اجرا با Chrome انجام شد؛ Safari و Firefox اجرا نشدند.
- هشدار Build درباره دیتاست قدیمی Browserslist و chunk موجود `hero-dotted-surface` بزرگ‌تر از ۵۰۰ کیلوبایت باقی است؛ Build موفق است.
- چهار شکست عمومی قدیمی در بخش نتایج جدا شده‌اند؛ اصلاح آن‌ها خارج از توسعه FAQ است.

کار در پایان فاز FAQ متوقف شد؛ فاز پنجم و انتشار محتوا انجام نشده‌اند.
