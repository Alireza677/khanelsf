# گزارش پیاده‌سازی Content Tabs فاز ۱

بلوک عمومی `content_tabs` با عنوان «محتوای تب‌بندی‌شده»، قرارداد نسخه ۱ و دو قالب `default` و `steps` پیاده‌سازی شد. این بلوک در Page Builder و Template Editor برای تمام Targetهای محتوایی موجود قابل انتخاب است؛ `site_header` و `site_footer` مطابق الگوی بلوک عمومی Text Image مستثنا هستند.

## معماری و تصمیم‌ها

- `ContentTabsBlock` از `AbstractBlock` و قرارداد `BlockNormalizer` موجود استفاده می‌کند و در `BlockRegistry` ثبت شده است.
- Hydration و ذخیره از `BlockEditorHydrator`، `BlockEditorSaveManager` و `BlockIdentityManager` فعلی عبور می‌کنند. این کلاس‌ها تغییر نکردند.
- `ContentTabsDataNormalizer` بدون Query، داده ناقص را به قرارداد استاندارد تبدیل می‌کند. خروجی در نرمال‌سازی مجدد ثابت می‌ماند: `N(N(data)) = N(data)`.
- `block_id` مطابق Foundation فعلی مدیریت می‌شود. آیتم‌ها فیلد `id` با الگوی ULID موجود دارند؛ شناسه نامعتبر، مفقود یا تکراری تعمیر می‌شود. شناسه معتبر هنگام ویرایش یا مرتب‌سازی حفظ می‌شود.
- انتخاب پیش‌فرض با `settings.default_item_id` انجام می‌شود، بنابراین جابه‌جایی آیتم‌ها انتخاب را عوض نمی‌کند. پس از حذف انتخاب، اولین آیتم جایگزین می‌شود؛ برای فهرست خالی مقدار `null` است.
- هر رندر علاوه بر شناسه ذخیره‌شده، یک namespace محلی برای DOM می‌سازد. حتی نمایش دوباره همان بلوک ذخیره‌شده در یک صفحه، شناسه ARIA تکراری تولید نمی‌کند. این namespace در داده ذخیره نمی‌شود.
- `ContentTabsRuntime` و View Composer در Production و Preview مشترک‌اند؛ تفاوت مجاز Actionها توسط `ResolutionMode` فعلی تعیین می‌شود.
- تصاویر با `media_id`، `Media::reusableImage()` و `altText()` فعلی بازیابی می‌شوند. URL تصویر در قرارداد ذخیره نمی‌شود. مرجع رسانه هر آیتم به قرارداد ممیزی و حفاظت رسانه موجود متصل شد.
- هر تب دو دکمه مستقل با ساختار `label` و `action` دارد. انتخاب، نرمال‌سازی، Resolve و ارائه Action از Foundation فعلی استفاده می‌کنند.
- هیچ منطق اختصاصی LSF، دریافت محتوای داینامیک از Entity، Workflow، Nested Builder، Migration یا وابستگی جدید اضافه نشده است.

## Schema نهایی

ساختار زیر قرارداد داده است؛ مقادیر `null` برای فیلدهای خالی مجازند. شناسه‌ها در افزودن یا Hydration ایجاد و در ذخیره پایدار می‌شوند.

```json
{
  "block_id": "ULID",
  "schema_version": 1,
  "template": "default",
  "content": {
    "eyebrow": null,
    "title": "عنوان بخش",
    "description": null,
    "items": [
      {
        "id": "ULID",
        "title": "عنوان تب",
        "badge": null,
        "icon": null,
        "panel_title": null,
        "description": null,
        "highlight": null,
        "media_id": null,
        "button": {
          "label": null,
          "action": null
        },
        "secondary_button": {
          "label": null,
          "action": null
        }
      }
    ]
  },
  "settings": {
    "heading_tag": "h2",
    "default_item_id": "ULID",
    "image_position": "end",
    "section_background": "default"
  }
}
```

مقدار Action نمونه برای اتصال به خدمت:

```json
{
  "schema_version": 1,
  "type": "service",
  "reference_id": 123,
  "open_in_new_tab": false
}
```

نام و فیلدهای مقصدهای دیگر تابع قرارداد Action Foundation است. سقف تعداد تب تعریف نشده؛ تنها دو جایگاه Action برای هر آیتم وجود دارد.

## فیلدهای قابل تنظیم

| سطح | فیلدها و مقادیر |
| --- | --- |
| سکشن | ابرتیتر، عنوان، توضیحات Rich Text |
| تب | عنوان، برچسب، آیکن از Picker فعلی، عنوان پنل، توضیحات Rich Text، متن برجسته، تصویر از کتابخانه رسانه، دکمه اصلی و ثانویه |
| قالب | `default` یا `steps` |
| Heading | `h1`، `h2`، `h3` مطابق `HeadingLevel` فعلی؛ پیش‌فرض `h2` |
| تب پیش‌فرض | انتخاب آیتم با شناسه پایدار؛ fallback به اولین آیتم |
| موقعیت تصویر | `start` یا `end` نسبت به جهت متن؛ پیش‌فرض `end` |
| پس‌زمینه سکشن | `default`، `muted` یا `dark` مطابق الگوی موجود |

عنوان سکشن و عنوان تب در پنل لازم‌اند. اگر Action انتخاب شود، عنوان همان دکمه نیز لازم می‌شود. Runtime داده‌های ناقص را تحمل می‌کند؛ عنوان پنل می‌تواند از عنوان تب و سپس برچسب شماره‌دار جایگزین شود.

## قالب‌ها و Frontend

`default` ردیف انتخاب تب‌ها و پنل مشترک زیر آن‌ها را نمایش می‌دهد. تصویر در ستون دوم یا ابتدای محتوا قرار می‌گیرد. در نبود تصویر، محتوا یک ستون تمام‌عرض دارد.

`steps` شماره مراحل را از ترتیب آیتم‌ها تولید می‌کند؛ خط مسیر، میزان پیشروی بر اساس مرحله انتخاب‌شده، شمارنده و دکمه قبل/بعد دارد. در دو انتهای مسیر، دکمه مربوط غیرفعال است؛ برای تنها یک آیتم هر دو غیرفعال‌اند. هیچ پیشرفتی ثبت یا ذخیره نمی‌شود.

رنگ فعال، متن، پس‌زمینه و شعاع از Tokenهای فعلی مانند `--theme-primary`، `--theme-text`، `--theme-heading`، `--theme-secondary`، `--color-surface` و `--theme-button-radius` می‌آیند. رنگ برند اختصاصی در بلوک وجود ندارد.

تمام متن‌ها، تصاویر و Actionهای قابل‌نمایش در HTML اولیه سمت سرور حاضرند. بدون JavaScript، همه پنل‌ها باز و لینک‌های ناوبری به پنل مربوط متصل‌اند. پس از فعال‌شدن کنترلر، `tablist`، `tab`، `tabpanel`، `aria-controls`، `aria-labelledby` و `aria-selected` همراه با roving tabindex اعمال می‌شوند؛ تنها پنل فعال نمایش داده می‌شود.

کلیدهای چپ/راست با جهت RTL یا LTR، Home، End، Enter و Space پشتیبانی می‌شوند. گردش صفحه‌کلید در دو انتهای تب‌ها انجام می‌شود؛ دکمه‌های قبل/بعد مراحل در انتها متوقف می‌شوند. Focus قابل‌مشاهده و `prefers-reduced-motion` رعایت شده‌اند. تب‌ها در موبایل شکسته و عنوان‌های بلند wrap می‌شوند. کنترلر فقط روی DOM همان نمونه کار می‌کند و مقداردهی مجدد listener تکراری نمی‌سازد.

## استفاده در پنل مدیریت

1. در ویرایش Page یا Template سازگار، «افزودن بلوک» و سپس «محتوای تب‌بندی‌شده» را انتخاب کنید.
2. عنوان و توضیحات سکشن را وارد و قالب «پیش‌فرض» یا «مراحل» را انتخاب کنید.
3. تب‌ها را با Repeater اضافه کنید؛ عنوان تب و محتوای پنل، آیکن و تصویر کتابخانه را تنظیم کنید. آیتم‌ها قابل حذف و مرتب‌سازی‌اند.
4. برای هر دکمه، عنوان و مقصد را با ActionPicker انتخاب کنید؛ برای اتصال به خدمت، نوع Service را برگزینید.
5. تب فعال پیش‌فرض، Heading، موقعیت تصویر و پس‌زمینه را تنظیم کنید.
6. ذخیره کنید و از Preview موجود ویرایشگر استفاده کنید. رفتار unavailable مقصدها همان رفتار Foundation فعلی است.

## فایل‌های ایجادشده

- `app/CMS/Blocks/ContentTabs/ContentTabsBlock.php`
- `app/CMS/Blocks/ContentTabs/ContentTabsDataNormalizer.php`
- `app/CMS/Blocks/ContentTabs/ContentTabsRuntime.php`
- `resources/views/partials/blocks/content_tabs.blade.php`
- `resources/js/components/content-tabs.js`
- `resources/css/components/content-tabs.css`
- `tests/Unit/ContentTabsDataNormalizerTest.php`
- `tests/Feature/ContentTabsBlockTest.php`
- `tests/Browser/ContentTabsBrowserTest.php`
- `docs/content-tabs-phase-1.md`

## فایل‌های تغییریافته

- `app/Providers/BlockServiceProvider.php`: ثبت Definition و View Composer مشترک.
- `app/Filament/Resources/PageResource.php`: افزودن بلوک به Picker صفحه؛ Template Editor آن را از Registry موجود می‌گیرد.
- `app/Media/BlockMediaReferences.php`: گسترش مرجع‌های Repeater این بلوک به مسیرهای صریح موجود برای ممیزی، تشخیص وابستگی و حفاظت رسانه.
- `resources/js/app.js`: import و فراخوانی initializer محلی.
- `resources/css/app.css`: import استایل بلوک.
- `resources/lang/fa.json`: ترجمه برچسب‌های عمومی تب و دکمه مراحل.

تغییرات ثبت‌نشده پیشین مربوط به MCP، Composer، Providerها و سایر فایل‌ها حفظ شدند. فایل‌های Feature Grid تغییر نکردند.

## نتایج اعتبارسنجی

| بررسی | نتیجه |
| --- | --- |
| تست‌های اختصاصی Content Tabs | **۸ تست، ۳۳۸ assertion؛ همگی موفق** |
| تست‌های سازگاری موجود انتخاب‌شده | **۷۷ تست، ۹۹۹ assertion؛ ۷۳ موفق و ۴ شکست از قبل موجود** |
| تست‌های Feature Grid در مجموعه بالا | ۳۳ تست PHP، شامل Normalization، Action، Layout و Video؛ همگی موفق |
| تست JavaScript ویدئوی Feature Grid | ۲ تست؛ موفق |
| Pint برای کلاس‌ها و تست‌های جدید | موفق |
| `git diff --check` | موفق |
| `npm run build` | موفق با Vite 5.4.21؛ ۲۳ ماژول |

تست‌های جدید ثبت Registry، Targetها، افزودن واقعی Repeater، ذخیره و بازکردن مجدد هر دو ویرایشگر، مرتب‌سازی و حذف تب پیش‌فرض، شناسه بلوک و آیتم‌ها، نرمال‌سازی بدون Query و Idempotent، داده ناقص، تصویر و Action غایب یا نامعتبر، صفر/یک/چند تب، رندر هر دو قالب و Rich Text امن را پوشش می‌دهند. مقصدهای Page، Service، Product، Project، Form، Custom URL، Anchor، Email و Phone و context فرم بررسی شدند.

مرورگر Chrome واقعی، HTML تولیدشده Blade، CSS حاصل Build و کنترلر Production را در عرض‌های **۱۴۴۰، ۱۰۲۴، ۷۶۸، ۵۶۰، ۳۹۰ و ۳۲۰ پیکسل** و هر دو جهت RTL/LTR اجرا کرد. تست شامل نبود overflow افقی، لینک‌های اولیه بدون JavaScript، چند نمونه و تکرار همان داده بلوک، یکتایی ARIA IDها، صفحه‌کلید، مرزهای قبل/بعد، خط پیشرفت، مقداردهی دوباره و reduced motion بود. تصاویر دسکتاپ و موبایل نیز بازبینی شدند.

تست‌ها با SQLite موقت `:memory:` و Storage آزمایشی اجرا شدند. هیچ داده نمونه‌ای در دیتابیس واقعی ذخیره نشد و Migration روی دیتابیس سایت اجرا نشد.

### شکست‌های از قبل موجود

چهار تست زیر با bootstrap جداگانه و نسخه `HEAD` سه کلاس PHP تغییریافته (`BlockServiceProvider`، `PageResource` و `BlockMediaReferences`) دوباره اجرا شدند؛ بدون اتصال Content Tabs نیز همان چهار شکست تکرار شد:

- `BlockFoundationTest::test_registry_resolves_the_explicit_hero_definition_and_metadata`: فهرست مورد انتظار Registry با بلوک‌های از قبل موجود فعلی همخوانی ندارد.
- `BlockFoundationTest::test_page_builder_keeps_the_current_hero_block_schema_and_data_shape`: انتظار فیلد تخت `title` در Hero قدیمی.
- `BlockFoundationTest::test_template_builder_keeps_the_current_hero_block_schema`: همان انتظار Hero قدیمی.
- `BlockBuilderEditorTest::test_registered_static_and_dynamic_blocks_render_as_canvas_cards_with_inspectors`: انتظار markup قدیمی `<small>hero</small>` در Canvas.

این تست‌ها و رفتار بلوک‌های مرتبط در این فاز بازنویسی نشدند. اجرای گسترده ابتدا با سقف پیش‌فرض ۱۲۸ مگابایت PHP به محدودیت حافظه برخورد کرد؛ نتیجه نهایی بالا از اجرای کامل با `memory_limit=512M` است.

## Preview و بازتولید

خروجی‌های محلی زیر در مسیر ignored تست ایجاد شده‌اند و بخشی از محتوای سایت نیستند:

- `storage/framework/testing/content-tabs-preview.html`: Preview مستقل و آفلاین هر دو قالب؛ لینک‌های Action، مقصدهای نمونه‌اند.
- `storage/framework/testing/content-tabs-1440.png`: نمای دسکتاپ.
- `storage/framework/testing/content-tabs-390.png`: نمای موبایل.
- `storage/framework/testing/content-tabs-tests.xml`: گزارش تست‌های اختصاصی.
- `storage/framework/testing/content-tabs-regression.xml`: گزارش مجموعه سازگاری.
- `storage/framework/testing/content-tabs-baseline.xml`: تأیید چهار شکست قبلی بدون اتصال بلوک جدید.

برای تولید دوباره Preview و تصاویر:

```powershell
npm run build
php -d memory_limit=512M vendor/bin/phpunit tests/Browser/ContentTabsBrowserTest.php
```

برای اجرای تست‌های اختصاصی:

```powershell
php -d memory_limit=512M vendor/bin/phpunit tests/Unit/ContentTabsDataNormalizerTest.php tests/Feature/ContentTabsBlockTest.php tests/Browser/ContentTabsBrowserTest.php
```

مسیر Chrome پیش‌فرض ویندوز استفاده می‌شود؛ در محیط دیگر `CHROME_PATH` را تنظیم کنید. در نبود مرورگر، تست مرورگری Skip می‌شود؛ در این اجرا واقعاً اجرا و موفق شد.

## محدودیت‌های باقی‌مانده

- Resolver فعلی Service در Preview حالت `PreviewUnavailable` برمی‌گرداند؛ بنابراین دکمه Service در Preview پنهان و در Production برای مقصد معتبر و منتشرشده نمایش داده می‌شود. این رفتار Foundation موجود حفظ و تست شده است.
- هشدار Build درباره دیتاست قدیمی Browserslist و chunk موجود `hero-dotted-surface` بزرگ‌تر از ۵۰۰ کیلوبایت باقی است؛ Build موفق بود.
- چهار شکست قدیمی ذکرشده همچنان در تست‌های عمومی مخزن وجود دارند.
- محتوای تب‌ها در این فاز دستی است. ایجاد صفحه واقعی LSF، انتشار محتوا و توسعه Pricing Cards یا دیگر بلوک‌ها انجام نشده است.
