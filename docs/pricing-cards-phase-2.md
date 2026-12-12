# گزارش توسعه Pricing Cards فاز ۲

بلوک موجود `pricing_cards` برای معرفی مدل‌های قیمت‌گذاری و روش‌های ارائه خدمات توسعه یافت. قالب `default` حفظ شد و قالب عمومی `pricing_models` با عنوان «مدل‌های قیمت‌گذاری» اضافه شد. Schema بلوک نسخه ۲ است و بدون Migration از داده نسخه ۱ پشتیبانی می‌کند.

## معماری و تصمیم‌ها

- Definition، Normalizer، Runtime، Blade و CSS همان بلوک موجود توسعه یافتند. Registry، Hydrator، Save Manager و Action Foundation تغییر نکردند.
- همان Schema مشترک در Page Builder و Template Editor استفاده می‌شود؛ ثبت بلوک و محدودیت‌های Target قبلی حفظ شده‌اند.
- `price_display_mode` تنها منبع تصمیم نمایش قیمت در داده استاندارد، پنل و Runtime است. `show_price` فقط برای خواندن داده قدیمی استفاده می‌شود و در خروجی استاندارد نسخه ۲ ذخیره نمی‌شود.
- تبدیل قرارداد در حافظه و بدون Query انجام می‌شود. بازکردن و Preview داده قدیمی را در دیتابیس بازنویسی نمی‌کند؛ نسخه ۲ در ذخیره صریح ویرایشگر پایدار می‌شود.
- `block_id` همچنان توسط Foundation فعلی مدیریت می‌شود؛ شناسه و قرارداد Action کارت‌ها تغییر نکرده است.
- `icon` با `UsesIconsaxIconPicker` فعلی انتخاب و با partial مشترک `_icon` رندر می‌شود. سیستم آیکن جدید ایجاد نشده است.
- `subtitle` یک متن عمومی اختیاری است؛ فیلد اختصاصی برای مبنای قیمت‌گذاری اضافه نشده است. `content.eyebrow` با قرارداد محتوای سکشن هماهنگ است.
- فیلدهای مبلغ، ارز، دوره و عنوان دوره در حالت‌های غیرمبلغی مخفی می‌شوند اما با `dehydratedWhenHidden()` حفظ می‌شوند. Normalizer نیز مبلغ را بر اساس حالت نمایش پاک نمی‌کند.
- مبلغ و عنوان دوره سفارشی می‌توانند خالی بمانند تا ذخیره بلوک‌های قدیمی ناقص مسدود نشود؛ قواعد صحت مبلغ واردشده همچنان برقرارند. نبود مبلغ معتبر در حالت `amount` همان fallback قبلی «استعلام قیمت» را دارد.
- `period_label` اکنون حتی در دوره غیرسفارشی حفظ می‌شود؛ فقط هنگام `period=custom` نمایش داده می‌شود. تغییر دوره یا مخفی‌کردن قیمت، متن ذخیره‌شده را پاک نمی‌کند.
- این توسعه فقط Presentation است؛ محاسبه قیمت، Prefill، فروش، Entity جدید، Dependency یا Migration اضافه نشده است.

## رفتار قیمت و سازگاری داده قدیمی

| داده ورودی | حالت استاندارد | خروجی |
| --- | --- | --- |
| حالت جدید معتبر `amount` | `amount` | مبلغ، ارز و دوره؛ در نبود مبلغ معتبر، «استعلام قیمت» |
| حالت جدید معتبر `inquiry` | `inquiry` | «استعلام قیمت»، بدون مبلغ |
| حالت جدید معتبر `hidden` | `hidden` | حذف کامل عنصر ناحیه قیمت و محتوای آن |
| نبود حالت جدید و `show_price=true` | `amount` | رفتار قبلی حفظ می‌شود |
| نبود حالت جدید و `show_price=false` | `inquiry` | رفتار قبلی حفظ می‌شود |
| نبود هر دو فیلد | `amount` | پیش‌فرض قبلی؛ مبلغ معتبر یا fallback استعلام |
| حالت جدید نامعتبر | تطبیق از `show_price` قدیمی | هرگز به‌صورت خودکار `hidden` نمی‌شود |

اگر حالت جدید معتبر و فیلد قدیمی هم‌زمان در ورودی باشند، حالت جدید اولویت دارد. در پنل فقط یک Select نمایش قیمت وجود دارد. تغییر حالت نمایش هیچ مبلغ، ارز یا دوره‌ای را حذف نمی‌کند.

اعداد مطابق Normalizer قبلی استاندارد و با Formatter فعلی نمایش داده می‌شوند؛ صفر مبلغ معتبر است. ارز خالی مطابق رفتار قبلی به «تومان» برمی‌گردد. نبود آیکن، زیرعنوان و ابرتیتر هیچ عنصر اضافه‌ای در خروجی قدیمی ایجاد نمی‌کند.

## Schema نهایی

```json
{
  "block_id": "ULID",
  "schema_version": 2,
  "template": "default",
  "content": {
    "eyebrow": null,
    "title": null,
    "description": null,
    "cards": [
      {
        "title": "عنوان کارت",
        "subtitle": null,
        "icon": null,
        "description": null,
        "amount": "1250000",
        "currency": "تومان",
        "period": "monthly",
        "period_label": null,
        "price_display_mode": "amount",
        "outputs": null,
        "features": [{ "text": "ویژگی" }],
        "badge": null,
        "featured": false,
        "button_label": null,
        "action": null
      }
    ]
  },
  "settings": {
    "heading_tag": "h2"
  }
}
```

مقادیر `template`: `default` و `pricing_models`. مقادیر `price_display_mode`: `amount`، `inquiry` و `hidden`. دوره‌ها مانند قبل `monthly`، `one_time` و `custom` هستند. Action از همان قرارداد Foundation فعلی استفاده می‌کند و Nested Builder اضافه نشده است.

## قالب‌های نمایشی

### Default

چیدمان، Badge، کارت برجسته، نمایش قیمت، Features، Outputs و CTA قبلی حفظ شده‌اند. فیلدهای جدید فقط در صورت داشتن مقدار نمایش داده می‌شوند. رندر داده نسخه ۱ با نسخه ثابت Blade پیشین مقایسه شده و پس از حذف فاصله‌های بین تگ‌ها برابر است؛ تفاوت عمدی تنها حذف `dir="rtl"` ثابت سکشن برای پیروی از جهت صفحه است.

### Pricing Models

Grid واکنش‌گرا با آیکن بالای کارت، Badge اختیاری، عنوان خوانا، زیرعنوان با رنگ اصلی سایت، توضیحات، ناحیه قیمت مطابق حالت انتخاب‌شده و Features و Outputs اختیاری دارد. CTA با چیدمان Flex داخلی به پایین کارت می‌رود و کارت‌های هر ردیف هم‌ارتفاع هستند. تعداد کارت‌ها محدود به سه نیست.

Border کارت برجسته، سایه و Hover محدود و Focus قابل‌مشاهده از Tokenهای موجود استفاده می‌کنند. حرکت تازه‌ای در صفحه لازم نیست و Transition جدید با `prefers-reduced-motion` غیرفعال می‌شود. رنگ برند اختصاصی اضافه نشده است؛ `--theme-primary`، `--theme-text`، `--theme-heading`، `--theme-background`، `--color-surface` و `--theme-button-radius` مبنای طراحی‌اند.

فیلد اختیاری غایب، wrapper یا فضای رزروشده ندارد. عنوان‌ها و CTAهای طولانی wrap می‌شوند و جهت محتوا از RTL/LTR صفحه پیروی می‌کند. JavaScript جدیدی برای این توسعه لازم نیست؛ لینک‌ها و فرم‌ها از ابتدا در HTML سمت سرور حاضرند.

## استفاده در پنل

1. بلوک «کارت‌های قیمت‌گذاری» را در Page Builder یا Template Editor سازگار اضافه یا باز کنید.
2. قالب «پیش‌فرض» یا «مدل‌های قیمت‌گذاری» و در صورت نیاز ابرتیتر سکشن را انتخاب کنید.
3. برای هر کارت، عنوان و در صورت نیاز آیکن، زیرعنوان، توضیحات، Badge و حالت برجسته را تنظیم کنید.
4. از «نمایش قیمت» یکی از «نمایش مبلغ»، «استعلام قیمت» یا «بدون ناحیه قیمت» را انتخاب کنید. فیلدهای مبلغ فقط در حالت اول نمایش داده می‌شوند؛ تغییر حالت اطلاعات را پاک نمی‌کند.
5. Features، Outputs و دکمه موجود را تنظیم کنید. مقصد با همان ActionPicker انتخاب می‌شود؛ برای فرم، حالت Page یا Modal مطابق قرارداد موجود قابل انتخاب است.
6. ذخیره کنید و Preview را بررسی کنید. مقصد نامعتبر یا unavailable فقط دکمه همان کارت را حذف می‌کند.

## فایل‌های تغییریافته در فاز ۲

- `app/CMS/Blocks/Pricing/PricingCardsBlock.php`: انتخاب Template، ابرتیتر، آیکن، زیرعنوان، Select حالت قیمت و حفظ فیلدهای مخفی.
- `app/CMS/Blocks/Pricing/PricingCardsDataNormalizer.php`: Schema نسخه ۲، تطبیق Legacy و نرمال‌سازی فیلدهای جدید.
- `app/CMS/Blocks/Pricing/PricingCardsRuntime.php`: تصمیم فرمت مبلغ بر اساس تنها حالت استاندارد.
- `resources/views/partials/blocks/pricing_cards.blade.php`: نمایش اختیاری فیلدها، حذف کامل ناحیه قیمت در `hidden` و modifier قالب جدید.
- `resources/css/app.css`: استایل‌های محدود به Pricing Cards و قالب جدید؛ CSS بلوک‌های دیگر تغییر نکرده است.

## فایل‌های جدید

- `tests/Unit/PricingCardsDataNormalizerTest.php`
- `tests/Feature/PricingCardsPresentationTest.php`
- `tests/Browser/PricingCardsPresentationBrowserTest.php`
- `tests/Fixtures/pricing-cards-preview.php`: سه کارت دقیق درخواست‌شده، صرفاً برای Preview آزمایشی.
- `tests/Fixtures/pricing-cards-v1-default.blade.php`: رندر ثابت نسخه پیشین برای مقایسه عدم Regression.
- `docs/pricing-cards-phase-2.md`

فایل‌های Content Tabs، Feature Grid، Action Foundation و تغییرات ثبت‌نشده پیشین حفظ شدند. Hash فایل‌های مرتبط با تغییرات قبلی، قبل و بعد از فاز ۲ مقایسه شد. نمونه LSF فقط در Fixture تست قرار دارد و Default بلوک نیست.

## تست‌ها و اعتبارسنجی

| بررسی | نتیجه |
| --- | --- |
| Normalizer | ۳ تست، ۱۴۴ assertion؛ موفق |
| رندر، پنل مدیریت و Action | ۴ تست، ۳۳۹ assertion؛ موفق |
| مرورگر واقعی و Preview | ۱ تست، ۲۱ assertion؛ موفق |
| مجموع تست‌های اختصاصی | **۸ تست، ۵۰۴ assertion؛ همگی موفق** |
| Pint برای کلاس‌ها و تست‌های فاز ۲ | موفق |
| `git diff --check` | موفق |
| Frontend Build | موفق؛ Vite 5.4.21، تعداد ۲۳ ماژول |

مجموعه سازگاری فاز قبل به‌همراه تست‌های Content Tabs دوباره اجرا شد: **۸۵ تست، ۱۳۳۷ assertion؛ ۸۱ تست موفق و همان چهار شکست قدیمی**. هیچ Error یا Skip در این مجموعه وجود نداشت. مجموعه نام تست‌های شکست‌خورده با گزارش فاز ۱ مقایسه شد و دقیقاً یکسان بود:

- `BlockFoundationTest::test_registry_resolves_the_explicit_hero_definition_and_metadata`: فهرست ثابت مورد انتظار Registry با بلوک‌های از قبل موجود فعلی همخوانی ندارد.
- `BlockFoundationTest::test_page_builder_keeps_the_current_hero_block_schema_and_data_shape`: انتظار فیلد تخت قدیمی `title` در Hero.
- `BlockFoundationTest::test_template_builder_keeps_the_current_hero_block_schema`: همان انتظار Hero قدیمی.
- `BlockBuilderEditorTest::test_registered_static_and_dynamic_blocks_render_as_canvas_cards_with_inspectors`: انتظار markup قدیمی `<small>hero</small>`.

این چهار شکست در فاز ۱ با اجرای نسخه پیشین کلاس‌های اتصال بلوک نیز تأیید شده بودند؛ در فاز ۲ تست‌های عمومی یا رفتار مرتبط برای رفع آن‌ها تغییر نکرد. تست‌های Content Tabs، Feature Grid، Text Image، Targetهای Template، Hydration، Identity، Save Manager و Heading در مجموعه بالا موفق‌اند. خروجی اجرا در `storage/framework/testing/pricing-phase-2-regression.xml` و `.txt` ثبت شد.

تست‌ها سازگاری نسخه ۱، انواع مقدار قدیمی `show_price`، حالت جدید نامعتبر و متناقض با مقدار قدیمی، اولویت منبع جدید، Idempotence، داده ناقص، عدد صفر، ارقام فارسی و نبود Query در Normalizer را پوشش دادند.

در هر دو ویرایشگر، بلوک قدیمی باز شد، عدم ذخیره خودکار بررسی شد، ذخیره نسخه ۲ انجام شد و چرخه مخفی‌کردن، استعلام و نمایش مجدد با Reload بین مراحل اجرا شد. مبلغ، ارز، دوره، عنوان دوره، Features، Outputs، Badge، Featured، Action و شناسه بلوک حفظ شدند. بلوک قدیمی با مبلغ یا عنوان دوره سفارشی خالی نیز قابل ذخیره بود.

هر دو قالب برای سه حالت قیمت، فیلدهای اختیاری غایب، کارت برجسته، Action غایب/نامعتبر/unavailable و مقصدهای Page، Service، Product، Anchor، Custom URL و فرم در حالت Page و Modal بررسی شدند. رندر Default با Blade ثابت نسخه قبل مقایسه شد.

تست Chrome واقعی با HTML Blade و CSS حاصل Build در عرض‌های **۱۴۴۰، ۱۰۲۴، ۹۰۰، ۷۶۸، ۶۴۰، ۵۶۰، ۳۹۰ و ۳۲۰ پیکسل** و هر دو جهت RTL و LTR اجرا شد. تعدادهای **۱، ۲، ۳، ۴ و ۷ کارت**، عنوان و Badge و CTA طولانی، نبود overflow، برابری ارتفاع کارت‌های هر ردیف و تراز انتهای دکمه‌ها بررسی شد. کارت حداقلی فضای خالی قیمت یا ویژگی‌ها رزرو نمی‌کند. Focus صفحه‌کلید و reduced motion نیز بررسی شدند.

تمام تست‌های دیتابیس با SQLite موقت `:memory:` اجرا شدند. هیچ نمونه‌ای در دیتابیس واقعی ذخیره نشد.

## Preview دسکتاپ و موبایل

خروجی‌های زیر در مسیر ignored تست تولید و تصاویر هر دو قالب بازبینی شدند:

- `storage/framework/testing/pricing-cards-phase-2-preview.html`: Preview آفلاین هر دو قالب و حالت‌های متنوع؛ شامل فونت آیکن کتابخانه فعلی.
- `storage/framework/testing/pricing-cards-default-1440.png`
- `storage/framework/testing/pricing-cards-default-390.png`
- `storage/framework/testing/pricing-cards-pricing_models-1440.png`
- `storage/framework/testing/pricing-cards-pricing_models-390.png`

لینک‌های نمونه در مسیرهای `/preview/...` صرفاً برای بازبینی ظاهرند و محتوای سایت یا فرم واقعی ایجاد نمی‌کنند.

برای اجرای تست‌های اختصاصی و تولید دوباره Preview:

```powershell
npm run build
php -d memory_limit=512M vendor/bin/phpunit tests/Unit/PricingCardsDataNormalizerTest.php tests/Feature/PricingCardsPresentationTest.php tests/Browser/PricingCardsPresentationBrowserTest.php
```

تست مرورگری از Chrome نصب‌شده در مسیر پیش‌فرض ویندوز یا `CHROME_PATH` استفاده می‌کند. در این اجرا مرورگر موجود بود و تست واقعاً اجرا شد.

## محدودیت‌های باقی‌مانده

- سیاست فعلی Resolverها برای Preview حفظ شده است؛ از جمله Service که می‌تواند در Preview حالت unavailable داشته باشد. هیچ تغییری در Action Foundation داده نشده است.
- هشدار Build مربوط به دیتاست قدیمی Browserslist و chunk موجود `hero-dotted-surface` بزرگ‌تر از ۵۰۰ کیلوبایت باقی است؛ Build موفق است.
- چهار شکست قدیمی عمومی ذکرشده همچنان باقی‌اند؛ تست اختصاصی این توسعه شکست ندارد.
- این فاز هیچ فرمول یا محاسبه قیمت، Prefill، سفارش، فاکتور، تغییر Entity یا انتشار صفحه واقعی ایجاد نکرده است. کار در محدوده Pricing Cards متوقف می‌شود.
