# Editorial Split Hero V1

طرح عمومی `editorial_split_hero` به انتخابگر تصویری Hero در Page Builder و Template Editor اضافه شد. محتوا و تصویر نمونه از Hero مرجع Concept 02 تهیه شده‌اند و فقط در Fixture و خروجی آزمون قرار دارند. صفحه عملیاتی، داده Production و استقرار تغییر نکردند.

## تصمیم معماری

Hero از قبل قرارداد نسخه ۲، چهار Template، Media Picker، Action Presenter و Presentation مشترک داشت. Template پیش‌فرض نیز تصویر مستقل و دو Action را پشتیبانی می‌کرد؛ بنابراین همان نگاشت پیش‌فرض و `partials/presentations/hero.blade.php` توسعه یافتند. بلوک، Template، Registry، Runtime، کنترلر JavaScript، جدول، Migration یا وابستگی جدیدی ساخته نشد.

انتخاب Preset فقط مسیر نمایش را به Presentation موجود هدایت می‌کند؛ مقدار `template` ذخیره‌شده بازنویسی نمی‌شود. با حذف Preset، همان Template و تنظیمات دستی پیشین دوباره اثر می‌کنند. Schema همچنان نسخه ۲ است:

```json
{
  "type": "hero",
  "data": {
    "schema_version": 2,
    "template": "default",
    "content": {},
    "settings": {
      "design_preset": "editorial_split_hero",
      "section_layout": {
        "spacing": "spacious",
        "surface": "white",
        "pattern": "fading_blueprint",
        "width": "standard"
      }
    }
  }
}
```

نمونه بالا محل تنظیمات را نشان می‌دهد؛ محتوای لازم همچنان از فرم و Normalizer موجود می‌آید. Preset و کلیدهای Section Layout اختیاری‌اند؛ مقدار خالی/نامعتبر وارد JSON نمی‌شود. فرم شناسه نامعتبر Preset را رد می‌کند.

## نمایش و سازگاری

- نسبت متن/رسانه در عرض ۱۰۲۴ پیکسل و بالاتر ۷/۵ است. متن در ابتدای جهت نوشتار قرار می‌گیرد؛ زیر این عرض، ابتدا متن و CTAها و سپس تصویر نمایش داده می‌شوند. RTL و LTR از جهت سند پیروی می‌کنند.
- تصویر داخل قاب مستقل با `object-fit:contain`، ارتفاع طبیعی و سقف ۳۶rem نمایش داده می‌شود. PNG شفاف، شفاف می‌ماند. نبود تصویر، ستون متن را تمام‌عرض می‌کند. اندازه و fit دستی قبلی در داده حفظ می‌شوند؛ این Preset نمایش contain یکسان دارد.
- رسانه در این طرح از `content.media.source_id` کتابخانه موجود خوانده می‌شود؛ URL قدیمیِ منطبق با رسانه کتابخانه نیز با Resolver موجود پیدا می‌شود. alt صریح محتوا، سپس alt کتابخانه استفاده می‌شود. رسانه نامعتبر نمایش داده نمی‌شود. رفتار URL در Heroهای قدیمی تغییر نکرده است.
- Eyebrow، عنوان، توضیحات پاک‌سازی‌شده و دو CTA از قرارداد موجود استفاده می‌کنند. در حالت انتخاب Preset روی Hero 2، CTA اول یک Action معمولی است؛ خارج از Preset، رفتار قبلی انتخابگر Hero 2 حفظ شده است. اطلاعات اختصاصی قالب‌های دیگر، مانند آمار، ویدئو و خط دوم عنوان، ذخیره می‌مانند.
- Section Layout فقط هنگام انتخاب این Preset در Inspector دیده و در رندر اعمال می‌شود. همان فرم، attributeها، Patternها و محاسبات هندسه مشترک استفاده شده‌اند. Hero به فهرست پشتیبانی عمومی Section Layout اضافه نشده؛ چهار Template قدیمی همچنان پس‌زمینه و Full Bleed خود را دارند.
- انتخاب Preset بدون انتخاب Section Layout هم کار می‌کند. فاصله پیش‌فرض بالا/پایین ۸۰/۴۸ پیکسل است؛ انتخاب Spacing مشترک آن را جایگزین می‌کند. رنگ، فونت، زمینه، عنوان و عرض از متغیرهای سراسری می‌آیند؛ Blueprint، Fading Blueprint و Dot Grid مستقل از محتوای Hero انتخاب می‌شوند.
- کنترل‌های اختصاصی ناسازگار در حالت جدید مخفی و هنگام ذخیره حفظ می‌شوند. محتوا، رسانه، Action، شناسه بلوک و Template با انتخاب و حذف Preset تغییر نمی‌کنند. Preview و Production همان Registry، Normalizer، Action Presenter و Blade را دارند. Schema Catalog و MCP نیز انتخابگر و چهار تنظیم سکشن را در هر دو ویرایشگر ارائه می‌کنند.
- CSS به `data-design-preset="editorial_split_hero"` محدود است. خروجی معنایی هفت Variant قبلی Presentation مشترک با نسخه ثابت پیش از تغییر مقایسه شد. رفتار سایر بلوک‌ها تغییر نکرد.

## فایل‌های این مرحله

- `app/CMS/Blocks/Hero/HeroBlock.php`: معرفی کاتالوگ تک‌گزینه‌ای و تصویر واقعی طرح.
- `HeroV2EditorSchema.php`: انتخابگر مشترک، Section Layout مشروط و حفظ کنترل‌های قبلی.
- `HeroDataNormalizer.php`: پالایش کلیدهای اختیاری؛ `HeroActionPresenter.php`: دو Action مستقل در طرح جدید.
- `resources/views/partials/blocks/hero.blade.php` و `hero/default.blade.php`: انتخاب مسیر موجود و نگاشت رسانه کتابخانه.
- `resources/views/partials/presentations/hero.blade.php`: scope و کانتینر داخلی مشروط روی همان Renderer.
- `resources/css/components/hero-editorial-preset.css` جدید؛ import در `app.css` و افزودن کانتینر Hero به قواعد موجود `section-layout.css`.
- `public/assets/design-presets/hero/editorial_split_hero.png`: رندر واقعی دسکتاپ؛ CSS کامپایل‌شده و `public/build/manifest.json` نیز به‌روز شدند. JavaScript این مرحله تغییر نکرد.
- `tests/Feature/EditorialHeroTest.php` و `tests/Browser/EditorialHeroBrowserTest.php` جدید؛ گسترش محدود `tests/Feature/Mcp/BlockSchemaCompletionTest.php` و اصلاح بررسی بخش مخفی در `tests/Feature/SectionLayoutTest.php`.
- `tests/Fixtures/EditorialHeroExample.php`، `editorial-hero/` و `shared-hero-before-editorial.blade.php`: نمونه آزمایشی، تصویر شفاف و نسخه ثابت Presentation قبلی. SVG مرجع فقط Fixture است؛ Renderer عمومی متن یا هندسه LSF ندارد. `render-fixture.php` بازتولید PNG با Chrome محلی را انجام می‌دهد.
- همین گزارش. تغییرات مراحل قبلی workspace حفظ شده‌اند.

## نتیجه بررسی هدفمند

- ۶۰ تست موفق Feature/Unit/MCP، مجموعاً ۵۴۸ assertion در آخرین اجرای مجموعه‌های موفق: قرارداد اختیاری، چهار Template، حفظ محتوا/رسانه/Action/شناسه و بازگشت دقیق تنظیمات در هر دو ویرایشگر، Action فرم، مسیر Preview/Production، خروجی قبلی Presentation مشترک و کشف Schema از مسیر MCP.
- ۲ تست مرورگر موفق، ۲۸۱۸ assertion: ۲۲۸ وضعیت رندر در عرض‌های ۱۴۴۰، ۱۰۲۴، ۱۰۲۳، ۷۶۸، ۳۹۰ و ۳۲۰ و دو جهت؛ چهار زمینه و الگو، سه فاصله و عرض، نبود رسانه/Action، شفافیت واقعی PNG، Focus قابل مشاهده و Full Bleed قبلی Hero 3. سرریز مشاهده نشد؛ کمترین کنتراست متن نمونه‌ها ۴٫۹۴ بود.
- انتخاب Preset بدون تنظیم سکشن نیز در دسکتاپ و موبایل بررسی شد. تغییر آزمایشی توکن‌ها، عرض Standard به ۹۸۰، رنگ عنوان به `#234567`، رنگ اصلی به `#064e3b` و زمینه تیره به `#10283f` را در خروجی واقعی اعمال کرد.
- Build، قالب‌بندی PHP و `git diff --check` موفق‌اند. هشدارهای قبلی Browserslist و حجم chunk مربوط به `hero-dotted-surface` باقی‌اند.
- تست‌های داده با SQLite حافظه‌ای و Storage آزمایشی اجرا شدند. بررسی مرورگر محدود به Chrome محلی است؛ آزمون دستی Screen Reader انجام نشد. داده عملیاتی و Production تغییر نکردند.

### پنج شکست قدیمی، مستقل از این تغییر

اجرای اولیه سازگاری پنج شکست داشت: چهار مورد در `HeroViewLoadingTest` هنوز state تخت `hero_1_theme` و binding قدیمی را انتظار دارند، درحالی‌که فرم موجود از `settings.background_treatment` استفاده می‌کند. یک مورد در `HeroNormalizedRenderingTest` کلاس `hero-template-3--left` را انتظار دارد، ولی Renderer موجود Hero 3 جهت ثابت راست را تولید می‌کند.

همان پنج مورد با بارگذاری کلاس‌های Hero از نسخه پایه Git، پیش از این تغییر، بازتولید شدند: سه error و دو failure یکسان. فایل‌های workspace برای این بازتولید جایگزین نشدند. این پنج مورد جزو آمار موفق بالا نیستند؛ تست‌های قدیمی برای سبزشدن گزارش تغییر نکردند. [شاهد اجرای نسخه پایه](../storage/framework/testing/hero-editorial-v1/baseline/result.txt) محلی است و به Runtime وابستگی ندارد.

دستورهای بازتولید مجموعه‌های موفق؛ فیلتر اول فقط همان انتظار قدیمی Hero 3 را کنار می‌گذارد و مجموعه ناسازگار `HeroViewLoadingTest` در آن نیست:

```powershell
php -d memory_limit=512M vendor/bin/phpunit tests/Unit/HeroDataNormalizerTest.php tests/Feature/HeroNormalizedRenderingTest.php tests/Feature/HeroV2EditorTest.php tests/Feature/SharedHeroPresentationTest.php tests/Feature/EditorialHeroTest.php --filter '/^(?!.*test_hero_three_legacy_and_v2_render_with_stats_icon_and_media_parity)/'
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/Mcp/BlockSchemaCompletionTest.php --filter 'test_editorial_hero|test_nested_helpers_variants_conditions'
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/SectionLayoutTest.php --filter test_legacy_and_excluded_blocks_do_not_opt_in
php -d memory_limit=512M vendor/bin/phpunit tests/Browser/EditorialHeroBrowserTest.php
npm run build
```

## تصاویر و نمونه واقعی

- [رندر دسکتاپ](../storage/framework/testing/hero-editorial-v1/hero-1440.png) و [موبایل](../storage/framework/testing/hero-editorial-v1/hero-390.png).
- [زمینه تیره — دسکتاپ](../storage/framework/testing/hero-editorial-v1/hero-dark-1440.png) و [موبایل](../storage/framework/testing/hero-editorial-v1/hero-dark-390.png)؛ این نمونه‌ها عرض Narrow دارند.
- Inspector: [Page Builder — طراحی](../storage/framework/testing/hero-editorial-v1/page-builder-hero-design.png)، [محتوا](../storage/framework/testing/hero-editorial-v1/page-builder-hero-content.png)، [Template Editor — طراحی](../storage/framework/testing/hero-editorial-v1/template-editor-hero-design.png)، [محتوا](../storage/framework/testing/hero-editorial-v1/template-editor-hero-content.png).
- [نمونه HTML مستقل](../storage/framework/testing/hero-editorial-v1/examples.html)، [اندازه‌گیری رندر](../storage/framework/testing/hero-editorial-v1/renderer-evidence.json) و [PNG انتخابگر](../public/assets/design-presets/hero/editorial_split_hero.png).

رندرها از Blade و CSS کامپایل‌شده واقعی تهیه شده‌اند؛ PNG انتخابگر عین تصویر دسکتاپ است. متن نمونه از Hero مرجع و PNG شفاف از نمودار SVG همان فایل تهیه شد؛ مقصد CTAها آزمایشی است. هیچ وابستگی Runtime به Fixture یا فایل مرجع وجود ندارد.

تصاویر Inspector، snapshot آفلاین HTML واقعی پس از ذخیره و بازخوانی Livewire هستند؛ تب مربوط نمایش داده شده، منوها و نشانگرهای بارگذاری پنهان و مقدار ورودی‌های بومی از state ذخیره‌شده منعکس شده است. RichEditor و Media Picker جاوااسکریپتی در snapshot راه‌اندازی نشده‌اند؛ تصاویر پنل ادعای آزمون شبکه‌ای کامل ندارند. ذخیره، بازخوانی و اعتبارسنجی جداگانه با Livewire آزموده شدند. استقرار Production انجام نشد.
