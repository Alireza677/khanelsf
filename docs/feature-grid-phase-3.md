# گزارش Feature Grid فاز ۳

## تنظیمات اختیاری تراز و آیکن‌ها

تنظیمات زیر در فرم مشترک Page Builder و Template Editor و در `get_block_schema` برای هر دو Context در دسترس‌اند:

| مسیر | رفتار |
| --- | --- |
| `settings.heading_alignment` | `right`، `center` یا `left`؛ خالی یعنی نمایش فعلی وسط‌چین. تراز عنوان و توضیحات سکشن را با هم تنظیم می‌کند. |
| `settings.icon_number_layout` | پیش‌فرض `stacked` همان نمایش قبلی؛ `row` در `horizontal_cards` با `show_numbers=true`، آیکن و شماره را بالای محتوای کارت در یک ردیف قرار می‌دهد. در RTL آیکن راست و شماره چپ است؛ در LTR قرینه می‌شود. کارت‌های تصویر و ویدئو نمایش قبلی را حفظ می‌کنند. |
| `settings.icon_size` | عدد صحیح اختیاری ۱ تا ۲۴۰ پیکسل؛ اندازه مشترک آیکن‌های Iconsax و Heroicon در تمام Variantها. مقدار خالی اندازه هر آیتم را حفظ می‌کند و اندازه‌های ذخیره‌شده آیتم‌ها بازنویسی نمی‌شوند. |

فیلد قدیمی `settings.alignment` برای حفظ داده نگه داشته شده است؛ فعال‌کردن آن در Renderer می‌توانست ظاهر بلوک‌های قدیمی را تغییر دهد، بنابراین تنظیم جدید عنوان مستقل و اختیاری است. نسخه Schema همچنان ۱ است و Migration لازم ندارد. تغییرات نمایشی فقط با انتخاب تنظیمات جدید فعال می‌شوند.

دو قالب عمومی «کارت‌های افقی» (`horizontal_cards`) و «شبکه کارت‌های نامتقارن» (`bento_grid`) به بلوک موجود `feature_grid` اضافه شدند. قالب‌ها در Page Builder و Template Editor از همان فرم مشترک موجود قابل انتخاب‌اند و از آیتم‌های Static و منابع Dynamic فعلی پشتیبانی می‌کنند.

## وضعیت پیشین و تصمیم معماری

Feature Grid پیش از این دارای `default` و `icon_list`، محتوای سکشن، آیتم‌های دستی، منابع نوشته/پروژه/ویدئو، Icon Picker، انتخاب تصویر کتابخانه، ActionPicker و تنظیمات ستون، فاصله و ارتفاع بود. انتخاب نمایش از قبل در `settings.variant` قرار داشت؛ ریشه `template` برابر `default` و Renderer مشترک بود.

فیلدهای محتوایی موجود برای هر دو قالب کافی بودند. بنابراین محتوای تکراری، بلوک Bento مستقل، Grid Builder، مختصات دستی، تنظیم رنگ آزاد یا فیلد اندازه کارت ایجاد نشد. همان `settings.variant` چهار گزینه دارد:

- `default`: پیش‌فرض قبلی.
- `icon_list`: لیست آیکن قبلی.
- `horizontal_cards`: کارت‌های افقی.
- `bento_grid`: شبکه کارت‌های نامتقارن.

تعریف `BlockTemplate` ریشه و مسیر View قبلی حفظ شده‌اند؛ گزینه‌های بالا Variant نمایشی همان قرارداد موجودند، نه یک Selector دوم و متناقض در ریشه داده.

`BlockRegistry`، Hydrator، Save Manager، Action Foundation، Collection Adapterها و Runtime ویدئو تغییر نکردند. Runtime خصوصی Feature Grid فقط تفسیر ستون‌های قالب‌های جدید و Resolve مرجع اختیاری تصویر را اضافه می‌کند. مسیر Query و تعداد رکوردهای Dynamic همان قبلی است.

## Schema و Version نهایی

`schema_version` همچنان **۱** است. تغییرات افزایشی و اختیاری‌اند و مطابق سابقه تنظیمات Responsive همین بلوک، قرارداد محتوایی جایگزین یا تبدیل مخرب ایجاد نمی‌کنند. Migration لازم نیست.

| مسیر | مقادیر و رفتار |
| --- | --- |
| `settings.variant` | دو مقدار قدیمی به‌علاوه `horizontal_cards` و `bento_grid`؛ مقدار ناشناخته به `default` برمی‌گردد |
| `settings.show_numbers` | Boolean، پیش‌فرض `false`؛ تنها در قالب افقی نمایش داده می‌شود |
| `content.items[].card_background` | `default`، `muted`، `dark`؛ پیش‌فرض `default`؛ تنها Bento آن را اعمال می‌کند |
| `content.items[].media_id` | شناسه مثبت اختیاری تصویر کتابخانه؛ مقدار خالی/نامعتبر در داده استاندارد حذف می‌شود تا شکل Legacy بی‌دلیل تغییر نکند |

ساختار محتوایی قبلی شامل `section_title`، `section_description`، `items_mode`، تنظیمات منابع داینامیک و `items` حفظ شده است. هر آیتم همچنان همان عنوان، توضیحات، آیکن، `icon_size`، `image`، تنظیمات اندازه تصویر دسکتاپ/موبایل، رسانه ویدئو، `button_label` و `action` را دارد.

نمونه افزونه قرارداد:

```json
{
  "block_id": "ULID",
  "schema_version": 1,
  "template": "default",
  "content": {
    "section_title": "عنوان بخش",
    "section_description": null,
    "items_mode": "static",
    "items": [
      {
        "title": "عنوان کارت",
        "description": "توضیحات کارت",
        "icon": null,
        "media_id": 42,
        "image": "/storage/42/guide.png",
        "card_background": "dark",
        "button_label": "مشاهده جزئیات",
        "action": {
          "schema_version": 1,
          "type": "custom_url",
          "value": "/details",
          "open_in_new_tab": false
        }
      }
    ]
  },
  "settings": {
    "variant": "bento_grid",
    "show_numbers": false,
    "heading_tag": "h2",
    "columns_desktop": 2,
    "columns_tablet": 2,
    "columns_mobile": 1
  }
}
```

این نمونه بخش‌های مرتبط را نشان می‌دهد؛ Normalizer سایر فیلدهای قبلی و مقادیر پیش‌فرض آن‌ها را نیز مانند قبل تولید می‌کند. Normalizer بدون Query و Idempotent باقی مانده است. `block_id` و Actionها از قراردادهای قبلی پیروی می‌کنند.

## Horizontal Cards

آیکن، تصویر یا ویدئو در کنار محتوا قرار می‌گیرد؛ عنوان، توضیح Rich Text و Action اختیاری در ستون محتوایی هستند. در نبود رسانه و شماره، wrapper رسانه تولید نمی‌شود و محتوا عرض طبیعی کارت را می‌گیرد.

شماره‌ها از ترتیب آیتم‌های خروجی تولید می‌شوند و فیلد محتوایی مستقلی ندارند. شماره‌گذاری تنها در صورت `show_numbers=true` و انتخاب قالب افقی فعال است. این انتخاب هنگام مخفی‌شدن کنترل حفظ می‌شود، اما در قالب‌های دیگر شماره‌ای رندر نمی‌شود.

ستون‌ها، فاصله، Padding و ارتفاع از تنظیمات Responsive فعلی استفاده می‌کنند. پیش‌فرض قالب جدید ۲/۲/۱ است. موبایل تا ۵۶۰ پیکسل همیشه تک‌ستونی است؛ مقدار ذخیره‌شده `columns_mobile` برای بازگشت به قالب دیگر پاک نمی‌شود. `equal_height` و حالت پیش‌فرض، ارتفاع کارت‌های هر ردیف را هماهنگ می‌کنند؛ انتخاب صریح `auto` همچنان قابل استفاده است.

## Bento Grid

الگوی خودکار و تکرارشونده در دسکتاپ:

```text
ردیف اول:  آیتم ۱ عریض | آیتم ۲ معمولی
ردیف دوم:  آیتم ۳ معمولی | آیتم ۴ عریض
سپس همین الگو برای آیتم‌های بعدی تکرار می‌شود.
```

نسبت فضای Trackها ۷ به ۵ است. جهت ردیف از RTL/LTR پیروی می‌کند. CSS Grid از همان تعداد ستون مؤثر موجود استفاده می‌کند و آن را به Trackهای داخلی تقسیم می‌کند؛ `grid-auto-flow: row` بدون Dense یا جابه‌جایی دستی، ترتیب DOM و پیمایش صفحه‌کلید را حفظ می‌کند.

در Bento حداکثر دو کارت در هر ردیف وجود دارد. انتخاب یک ستون به ردیف‌های تمام‌عرض تبدیل می‌شود؛ انتخاب‌های بیشتر در داده حفظ اما در این قالب به دو محدود می‌شوند. توضیح این رفتار در پنل نمایش داده می‌شود. در تبلت تا ۹۰۰ پیکسل، دو کارت هم‌اندازه‌اند؛ در موبایل تا ۵۶۰ پیکسل یک ستون است. کانتینر باریک نیز از محاسبه موجود ستون مؤثر استفاده می‌کند.

برای تعداد فرد، آخرین آیتم اندازه طبیعی جایگاه خود را حفظ می‌کند و به‌صورت خودکار تمام‌عرض نمی‌شود. هیچ سقفی برای تعداد کارت یا وابستگی به دقیقاً چهار کارت وجود ندارد. انتخاب اندازه دستی لازم نشد.

پس‌زمینه هر کارت سه حالت معنایی دارد. `muted` از رنگ اصلی سایت مشتق می‌شود؛ `dark` از Token ثانویه و متن، آیکن و دکمه روشن استفاده می‌کند. حالت تیره، عنوان‌ها، Rich Text و CTA را خوانا نگه می‌دارد. برای آیکن‌ها نیز پس‌زمینه از Token مشتق شده و رنگ ثابت آبی Legacy در قالب‌های جدید اعمال نمی‌شود.

## Media و Action

Picker موجود کتابخانه رسانه برای تصویر همچنان استفاده می‌شود و اکنون علاوه بر URL قبلی، شناسه استاندارد `media_id` را در فیلد همراه ذخیره می‌کند. از همان قابلیت `sourceIdField` موجود Picker استفاده شده است.

در Runtime، اگر شناسه موجود باشد مرجع کتابخانه منبع معتبر URL و Alt است؛ در صورت حذف یا نامعتبرشدن رسانه، URL کش‌شده به‌عنوان fallback نمایش داده نمی‌شود. URL قدیمی فاقد شناسه همچنان بدون Query تبدیل‌کننده قابل نمایش است. Alt تصویر مرجع‌دار هنگام تغییر بین تمام قالب‌ها از Foundation دریافت می‌شود.

مرجع Feature Grid به `BlockMediaReferences` فعلی متصل شد؛ در صورت وجود URL همراه، همان مسیر زوج‌شده برای ممیزی و جایگزینی رسانه استفاده می‌شود. رفتار مرجع Content Tabs حفظ شده است. تصاویر از محتوای Entityها یا ویدئو، همچنان از Resolverهای قبلی می‌آیند.

هر کارت همان یک Action موجود را دارد. Page، Service، Product، Project، Form، Custom URL و سایر مقصدهای فعلی بدون Target جدید پشتیبانی می‌شوند. Form Page/Modal و پخش ویدئو از سیستم‌های موجود استفاده می‌کنند؛ JavaScript یا Modal مستقلی اضافه نشده است. مقصد نامعتبر یا unavailable فقط دکمه را حذف می‌کند.

## Static و Dynamic

هر سه منبع `posts`، `projects` و `videos` قرارداد عنوان، توضیح، رسانه و Action مورد نیاز را دارند؛ بنابراین هر دو قالب برای تمام منابع فعال‌اند. Queryها، فیلتر انتشار، تعداد دریافت، ترتیب، دسته‌بندی ویدئو و Overrideهای فعلی تغییر نکرده‌اند.

در منابع داینامیک، الگوی Bento و شماره‌گذاری از ترتیب خروجی اعمال می‌شوند؛ پس‌زمینه هر آیتم به‌صورت پیش‌فرض است و کنترل پس‌زمینه اختصاصی فقط برای آیتم‌های Static وجود دارد. توسعه Override جدید برای رکوردهای داینامیک به این فاز اضافه نشده است.

Static/Dynamic، تصویر، متن سفارشی ویدئو و سیاست Preview از همان Runtime مشترک عبور می‌کنند. داده‌های ویدئو مانند قبل Reference هستند؛ Snapshot یا Embed واردشده در JSON پذیرفته نمی‌شود. در Production، ویدئوی غیرقابل‌نمایش مانند قبل حذف و در Preview طبق قرارداد قبلی اعلام می‌شود.

## حفظ داده و رفتار قبلی

- هیچ قالب جدیدی برای داده قدیمی به‌صورت خودکار انتخاب نمی‌شود.
- نبود شماره‌گذاری، آن را فعال نمی‌کند؛ پس‌زمینه جدید نیز `default` است.
- داده‌های رندر قدیمی `default` و `icon_list` با نسخه ثابت Blade پیشین مقایسه شده‌اند.
- CSS قبلی خارج از بلوک افزوده‌شده، بدون تغییر حفظ شده است.
- تغییر Variant، ترتیب، Action، مرجع تصویر یا تنظیمات دریافت Dynamic را پاک نمی‌کند.
- فیلدهای Static و Dynamic مخفی در ذخیره نگه داشته می‌شوند؛ سوییچ به Dynamic نیز آیتم‌های دستی را به‌صورت پنهان حفظ می‌کند.
- بازکردن ویرایشگر یا Preview داده را در دیتابیس بازنویسی نمی‌کند.
- Content Tabs، Pricing Cards و تغییرات ثبت‌نشده قبلی با مقایسه Hash کنترل شدند و تغییر نکردند.

## راهنمای پنل

1. بلوک «شبکه ویژگی‌ها» را در Page Builder یا Template Editor سازگار باز کنید.
2. در انتخاب قالب، «کارت‌های افقی» یا «شبکه کارت‌های نامتقارن» را انتخاب کنید.
3. محتوای سکشن و آیتم‌ها را مثل قبل وارد کنید. برای قالب افقی، در صورت نیاز «شماره‌گذاری کارت‌ها» را فعال کنید.
4. در Bento ایستا، پس‌زمینه هر کارت را روی پیش‌فرض، ملایم یا تیره قرار دهید. اندازه‌ها به‌صورت خودکار از ترتیب تولید می‌شوند.
5. آیکن، رسانه کتابخانه و مقصد دکمه را با Pickerهای فعلی انتخاب کنید.
6. ستون‌ها و سایر تنظیمات Responsive را از همان بخش موجود تنظیم کنید. محدودیت دو کارت Bento و تک‌ستونی موبایل در پنل توضیح داده شده است.
7. ذخیره و Preview را بررسی کنید. تغییر قالب، تنظیمات مخصوص قالب دیگر را حذف نمی‌کند.

## فایل‌های تغییرکرده

- `app/CMS/Blocks/FeatureGrid/FeatureGridBlock.php`: گزینه‌های نمایش، شماره‌گذاری، پس‌زمینه، اتصال شناسه تصویر و حفظ فیلدهای مخفی.
- `app/CMS/Blocks/FeatureGrid/FeatureGridDataNormalizer.php`: Allowlist قالب‌ها و فیلدهای اختیاری جدید.
- `app/CMS/Blocks/FeatureGrid/FeatureGridRuntime.php`: Resolve رسانه و تفسیر ستون‌های قالب‌های جدید.
- `app/Media/BlockMediaReferences.php`: ثبت مرجع رسانه Feature Grid در مسیر ممیزی موجود.
- `resources/views/partials/blocks/feature_grid.blade.php`: Scope دو قالب جدید.
- `resources/views/partials/blocks/feature-grid/cards.blade.php`: انتخاب Renderer جدید با حفظ شاخه قدیمی و Alt رسانه مرجع‌دار.
- `resources/css/app.css`: CSS محدود به کارت‌های قالب‌های جدید.
- `tests/Feature/FeatureGridActionMigrationTest.php`: انتظار Selector از دو به چهار Variant به‌روزرسانی شد؛ هیچ شکست قدیمی مخفی نشد.

## فایل‌های ایجادشده

- `resources/views/partials/blocks/feature-grid/presentation-cards.blade.php`
- `tests/Unit/FeatureGridPresentationNormalizerTest.php`
- `tests/Feature/FeatureGridPresentationTest.php`
- `tests/Browser/FeatureGridPresentationBrowserTest.php`
- `tests/Fixtures/feature-grid-phase-3-preview.php`
- `tests/Fixtures/feature-grid-v1-cards.blade.php`
- `docs/feature-grid-phase-3.md`

## نتایج اعتبارسنجی

| بررسی | نتیجه |
| --- | --- |
| تست‌های اختصاصی فاز ۳ | **۶ تست، ۳۰۹ assertion؛ همگی موفق** |
| تست‌های موجود Feature Grid و Media Picker | **۳۵ تست، ۴۶۴ assertion؛ همگی موفق** |
| رگرسیون بلوک‌ها و ویرایشگرها | **۶۹ تست، ۱۴۳۶ assertion؛ ۶۵ موفق و همان چهار شکست قدیمی** |
| تست‌های JavaScript ویدئو و Product Standard | **۷ تست؛ همگی موفق** |
| Pint برای کلاس‌ها و تست‌های فاز ۳ | موفق |
| `git diff --check` | موفق |
| `npm run build` | موفق؛ Vite 5.4.21، تعداد ۲۳ ماژول |

مجموعه رگرسیون شامل تست‌های Content Tabs، Pricing Cards و تست مرورگر قدیمی Feature Grid نیز بود؛ همه آن‌ها موفق بودند. تست مرورگر قدیمی ۱۴۳ Fixture را در هشت عرض و دو جهت بررسی می‌کند. چهار شکست زیر با مجموعه شکست‌های گزارش فاز ۲ مقایسه شدند و دقیقاً یکسان‌اند:

- `BlockFoundationTest::test_registry_resolves_the_explicit_hero_definition_and_metadata`: فهرست ثابت مورد انتظار Registry با بلوک‌های از قبل موجود همخوانی ندارد.
- `BlockFoundationTest::test_page_builder_keeps_the_current_hero_block_schema_and_data_shape`: انتظار فیلد تخت قدیمی `title` در Hero.
- `BlockFoundationTest::test_template_builder_keeps_the_current_hero_block_schema`: همان انتظار Hero قدیمی.
- `BlockBuilderEditorTest::test_registered_static_and_dynamic_blocks_render_as_canvas_cards_with_inspectors`: انتظار markup قدیمی `<small>hero</small>` در Canvas.

این چهار مورد در این فاز تغییر نکردند. گزارش‌های اجرا در `storage/framework/testing/feature-grid-phase-3-new.xml`، `feature-grid-phase-3-existing.xml` و `feature-grid-phase-3-regression.xml` ذخیره شده‌اند. هیچ Error یا Skip در این مجموعه‌ها ثبت نشد.

تست‌ها شامل نرمال‌سازی Legacy و جدید بدون Query، Idempotence، شناسه و Action، تمام Variantها، حفظ تنظیمات مخفی، ذخیره/Reload در هر دو ویرایشگر، مرتب‌سازی واقعی Repeater، مرجع تصویر و Alt، شماره‌گذاری روشن/خاموش، نبود رسانه یا Action، Action نامعتبر/unavailable و فرم Modal هستند.

منابع واقعی نوشته، پروژه و ویدئو در SQLite آزمایشی ساخته شدند؛ خروجی هر دو قالب از نظر آیتم‌ها و تعداد رکورد با Variant قبلی برابر بود. ویدئوی Static با متن سفارشی و ویدئوی Dynamic نیز با همان کنترل پخش و بدون iframe اولیه رندر شدند.

مرورگر Chrome واقعی، HTML Blade و CSS حاصل Build را در عرض‌های **۱۴۴۰، ۱۰۲۴، ۹۰۰، ۷۶۸، ۵۶۰، ۳۹۰ و ۳۲۰ پیکسل** و هر دو جهت RTL و LTR اجرا کرد. تعدادهای **۱، ۲، ۳، ۴، ۵ و ۷**، کانتینر باریک، عناوین و CTAهای طولانی، نسبت Bento، ترتیب ردیف‌ها و DOM، ارتفاع هماهنگ، نبود overflow و تک‌ستونی موبایل بررسی شدند. دسترسی لینک‌ها بدون JavaScript، Focus صفحه‌کلید و reduced motion نیز بررسی شد. اندازه‌گیری ستون‌ها از ResizeObserver خصوصی موجود استفاده می‌کند؛ JavaScript جدیدی اضافه نشد.

## Preview و تصاویر

سهولت بازتولید Preview از طریق Fixture و تست مرورگر فراهم است. داده‌های نمونه درخواست‌شده فقط در Fixture قرار دارند و هیچ محتوای پیش‌فرض یا رکورد واقعی سایت ایجاد نشده است. تصویر کتابچه نیز یک تصویر آزمایشی کتابخانه رسانه است.

خروجی‌های محلی و ignored:

- `storage/framework/testing/feature-grid-phase-3-preview.html`
- `storage/framework/testing/feature-grid-horizontal_cards-1440.png`
- `storage/framework/testing/feature-grid-horizontal_cards-390.png`
- `storage/framework/testing/feature-grid-bento_grid-1440.png`
- `storage/framework/testing/feature-grid-bento_grid-390.png`

لینک‌های `/preview/...` مقصدهای نمایشی نمونه‌اند؛ ماشین‌حساب، مقایسه‌گر، فایل دانلودی یا فرم جدیدی ایجاد نشده است. تصاویر هر دو قالب بازبینی شدند.

```powershell
npm run build
php -d memory_limit=512M vendor/bin/phpunit tests/Unit/FeatureGridPresentationNormalizerTest.php tests/Feature/FeatureGridPresentationTest.php tests/Browser/FeatureGridPresentationBrowserTest.php
```

Chrome از مسیر پیش‌فرض ویندوز یا `CHROME_PATH` خوانده می‌شود. در این اجرا مرورگر موجود بود و تست واقعاً اجرا شد. دیتابیس تست `sqlite :memory:` بود؛ Migration یا نوشتنی روی دیتابیس واقعی انجام نشد.

## محدودیت‌های باقی‌مانده

- Bento الگوی خودکار و حداکثر دو کارت در هر ردیف دارد؛ انتخاب اندازه یا مختصات دستی عمداً اضافه نشده است.
- رنگ اختصاصی هر رکورد داینامیک و ابزارهای مقصد Preview در محدوده این فاز نیستند.
- سیاست unavailable در Preview از Action Foundation فعلی پیروی می‌کند؛ از جمله Service که می‌تواند دکمه قابل‌نمایش در Preview نداشته باشد.
- هشدار Build مربوط به دیتاست قدیمی Browserslist و chunk موجود `hero-dotted-surface` بزرگ‌تر از ۵۰۰ کیلوبایت باقی است.
- تست‌های مرورگری این اجرا با Chrome انجام شدند؛ Safari و Firefox اجرا نشدند.
- همان چهار شکست عمومی قدیمی بالا باقی‌اند؛ این فاز شکست جدیدی به مجموعه بررسی‌شده اضافه نکرد.

توسعه در همین دو قالب Feature Grid متوقف شده و فاز FAQ آغاز نشده است.
