# Interactive Steps V1

بلوک عمومی `interactive_steps` با یک طرح Split Steps و Schema نسخه ۱ به King CMS اضافه شد. بلوک در Page Builder و Template Editor در دسترس است و به مدل ساختمان، LSF، محصول یا خدمت وابسته نیست. نمونه LSF فقط در Fixtureها و پیش‌نمایش آزمایشی قرار دارد؛ صفحه عملیاتی یا رکورد رسانه Production ساخته یا تغییر داده نشد.

## معماری و قرارداد

- Definition از `AbstractBlock` و Registry موجود استفاده می‌کند. Template Editor بلوک را از Registry دریافت می‌کند؛ Page Builder یک ارجاع به Definition اضافه دارد. هدر و فوتر سراسری مقصد این بلوک نیستند.
- Normalizer، قرارداد ULID آیتم‌ها، ترتیب، media ID و Action را از `ContentTabsDataNormalizer` می‌گیرد و فقط فیلدهای قرارداد جدید را نگه می‌دارد. Runtime نیز resolve رسانه، alt و Action را به `ContentTabsRuntime` واگذار می‌کند. شناسه DOM در هر رندر مستقل است؛ تکرار همان بلوک ذخیره‌شده موجب تداخل ARIA نمی‌شود.
- یک Blade مشترک از `partials/page-blocks` برای Preview و Production استفاده می‌شود. قواعد موجود انتشار/دسترسی Action و رسانه تغییر نکرده‌اند.
- بخش مشترک Section Layout، بدون Wrapper یا Pattern موازی، روی بلوک فعال شد. رنگ، فونت، عرض، فاصله و Blueprint/Fading Blueprint از زیرساخت سراسری و Section Layout می‌آیند.
- خواننده Schema به‌جای فرم خام Definition، فرم نهایی `filamentBlock()` را می‌خواند تا کنترل‌های مشترک Inspector نیز در Schema دیده شوند. فایل Section Layout به وابستگی‌های hash کاتالوگ اضافه شد.

ساختار محتوای ذخیره‌شده:

```json
{
  "type": "interactive_steps",
  "data": {
    "schema_version": 1,
    "template": "default",
    "content": {
      "eyebrow": "فرایند کار",
      "title": "از ایده تا اجرا",
      "description": "توضیح سکشن",
      "items": [
        {
          "id": "01ARZ3NDEKTSV4RRFFQ69G5FAV",
          "title": "شناخت نیاز",
          "description": "توضیح مرحله",
          "icon": "icon-map",
          "media_id": null,
          "panel_title": null,
          "panel_description": null,
          "button": {"label": null, "action": null}
        }
      ]
    },
    "settings": {
      "heading_tag": "h2",
      "section_layout": {"spacing": "standard", "surface": "dark", "pattern": "fading_blueprint", "width": "standard"}
    }
  }
}
```

شماره‌ها بر اساس ترتیب جاری تولید می‌شوند و ذخیره نمی‌شوند. Repeater امکان افزودن، حذف و مرتب‌سازی دارد؛ تعداد مراحل ثابت نیست. `panel_title` و `panel_description` اطلاعات تکمیلی اختیاری‌اند. بدون عنوان تکمیلی، عنوان مرحله نمایش داده می‌شود. بدون رسانه، آیکن یا شماره همان مرحله در قاب هم‌اندازه قرار می‌گیرد. اطلاعات سکشن و مرحله با فرم‌های موجود و متن غنی پاک‌سازی‌شده نمایش داده می‌شوند.

## تعامل و نمایش

طراحی دسکتاپ دو ستون ۷/۵ دارد: فهرست متصل مراحل در ابتدای جهت متن و پنل رسانه در سمت مقابل. آیکن، شماره، زمینه فعال و نشانگر کوچک، وضعیت انتخاب را مشخص می‌کنند. قاب رسانه نسبت ۴:۳ دارد و تصویر با `object-fit:contain` نمایش داده می‌شود؛ طول زیاد متن می‌تواند ارتفاع کل پنل را افزایش دهد.

زیر ۱۰۲۴ پیکسل، فهرست به ردیف انتخاب افقی بالای رسانه تبدیل می‌شود. توضیح مرحله کنار جزئیات فعال نمایش داده می‌شود و رسانه با فاصله ۱۶ پیکسل بعد از کنترل‌ها قرار دارد. فهرست طولانی داخل همان ردیف اسکرول می‌شود؛ انتخاب مرحله، سند را به محل دیگری نمی‌پراند.

کنترلر JavaScript جدیدی ساخته نشد؛ `content-tabs.js` موجود حالت جهت واکنش‌گرا دریافت کرد. موارد زیر بررسی شده‌اند:

- مرحله اول به‌صورت پیش‌فرض، انتخاب بدون reload و استقلال چند نمونه حتی با داده یکسان.
- `tablist/tab/tabpanel`، `aria-selected`، ارتباط دوطرفه ARIA، یک کنترل در ترتیب Tab و Focus قابل مشاهده.
- Up/Down در فهرست عمودی، Left/Right با رعایت RTL/LTR، Home/End و Enter/Space؛ چرخش در مرزها.
- انتقال opacity کوتاه ۱۶۰ms و حذف انتقال در `prefers-reduced-motion`.
- بدون JavaScript، همه پنل‌ها و Actionها در HTML قابل استفاده‌اند و کنترل‌ها لینک داخلی معمولی هستند.

رسانه فقط با `media_id` از کتابخانه موجود انتخاب می‌شود. SVG مانند تصویر در `<img>` قرار می‌گیرد؛ SVG خام، URL رسانه دلخواه، iframe یا اسکریپت وارد قرارداد نشده است. نقشه ساختمانی در Renderer وجود ندارد. Auto Play، ویدئو و Variant اضافی اضافه نشده‌اند.

## فایل‌های این مرحله

ایجادشده:

- `app/CMS/Blocks/InteractiveSteps/InteractiveStepsBlock.php`
- `app/CMS/Blocks/InteractiveSteps/InteractiveStepsDataNormalizer.php`
- `app/CMS/Blocks/InteractiveSteps/InteractiveStepsRuntime.php`
- `resources/views/partials/blocks/interactive_steps.blade.php`
- `resources/css/components/interactive-steps.css`
- `resources/views/filament/forms/components/interactive-steps-preview.blade.php`
- `public/assets/blocks/interactive-steps/preview.png`؛ تصویر واقعی Renderer.
- `tests/Feature/InteractiveStepsTest.php` و `tests/Browser/InteractiveStepsBrowserTest.php`
- `tests/Fixtures/InteractiveStepsExample.php` و چهار SVG ثابت در `tests/Fixtures/interactive-steps/`، برگرفته از هندسه بخش Engineering Workflow مرجع ارائه‌شده.
- همین گزارش.

اصلاح‌شده:

- `BlockServiceProvider.php` و `PageResource.php`: ثبت و دسترسی ویرایشگرها و اتصال Runtime به Blade.
- `SectionLayout.php` و `section-layout.css`: افزودن بلوک و کانتینر داخلی به همان مسیر مشترک.
- `content-tabs.js`: جهت واکنش‌گرا، Up/Down و نمایان‌ماندن کنترل انتخاب‌شده در موبایل؛ رفتار قبلی Content Tabs حفظ شد.
- `BlockMediaReferences.php`: شناسایی ارجاع رسانه مراحل در مدیریت وابستگی‌ها.
- `BlockDesignMetadata.php`، `EditorBlockSchemaReader.php` و `BlockCapabilityCatalog.php`: معرفی و Schema مشترک.
- `resources/css/app.css`، CSS/JS کامپایل‌شده و `public/build/manifest.json`.

تغییرات مرحله قبلی Section Layout در workspace حفظ شده‌اند. Migration، وابستگی جدید و تغییر اجباری داده قدیمی وجود ندارد.

## بررسی هدفمند

- ۴ تست Feature جدید و ۹ تست سازگاری Content Tabs / Section Layout موفق بودند؛ مجموعاً ۱۳ تست و ۶۹۲ assertion. افزودن، ذخیره، بازخوانی، reorder، حذف، ثبات شناسه، پالایش ورودی، Action، ارجاع رسانه، Schema و حفظ چیدمان در هر دو ویرایشگر بررسی شدند.
- ۲ تست مرورگر جدید و ۱ تست رگرسیون Content Tabs موفق؛ مجموعاً ۳ تست و ۷۴۳ assertion. عرض‌های ۱۴۴۰، ۱۰۲۴، ۱۰۲۳، ۷۶۸، ۳۹۰ و ۳۲۰ در RTL/LTR، حالت بدون JS، چند نمونه، حالت خالی/تک‌مرحله‌ای/۱۰مرحله‌ای، نبود سرریز و پایداری قاب رسانه بررسی شدند.
- درخت دسترس‌پذیری Chrome، پنل‌های پنهان، وضعیت selected، Focus و کاهش حرکت بررسی شدند. کمترین کنتراست متن در رنگ‌های محاسبه‌شده نمونه‌ها ۴٫۹۴ بود. آزمون دستی با Screen Reader انجام نشده است.
- یک تست قدیمی MCP در setup با خطای `An active installation administrator is required` متوقف شد؛ Schema بلوک جدید با Catalog مستقیم در تست جدید موفق است. این خطا جزو تست‌های موفق شمرده نشده است.
- Build و قالب‌بندی PHP فایل‌های جدید و `git diff --check` موفق. هشدارهای قبلی Browserslist و حجم chunk مربوط به `hero-dotted-surface` باقی‌اند.
- داده آزمون SQLite حافظه‌ای و رسانه‌ها روی Storage آزمایشی بودند. فقط Chrome محلی بررسی شد؛ استقرار Production انجام نشد.

```powershell
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/InteractiveStepsTest.php tests/Feature/ContentTabsBlockTest.php tests/Feature/SectionLayoutTest.php
php -d memory_limit=512M vendor/bin/phpunit tests/Browser/InteractiveStepsBrowserTest.php tests/Browser/ContentTabsBrowserTest.php
npm run build
```

## نمونه و تصاویر واقعی

- [نمونه HTML مستقل فرایند مهندسی](../storage/framework/testing/interactive-steps-v1/engineering-workflow.html)؛ شامل نمونه چهارمرحله‌ای و حالت‌های آزمون است، مقصد Actionها آزمایشی است.
- [Page Builder — محتوا](../storage/framework/testing/interactive-steps-v1/page-builder-content.png)
- [Page Builder — چیدمان](../storage/framework/testing/interactive-steps-v1/page-builder-design.png)
- [Template Editor — محتوا](../storage/framework/testing/interactive-steps-v1/template-editor-content.png)
- [Template Editor — چیدمان](../storage/framework/testing/interactive-steps-v1/template-editor-design.png)
- [رندر دسکتاپ](../storage/framework/testing/interactive-steps-v1/workflow-1440.png) و [مرحله سوم](../storage/framework/testing/interactive-steps-v1/workflow-active-3-1440.png)
- [رندر موبایل](../storage/framework/testing/interactive-steps-v1/workflow-390.png) و [مرحله سوم](../storage/framework/testing/interactive-steps-v1/workflow-active-3-390.png)
- [زمینه روشن، بدون تصویر و اطلاعات تکمیلی](../storage/framework/testing/interactive-steps-v1/light-no-media-1440.png)
- [اندازه‌گیری ۷۲ وضعیت رندر](../storage/framework/testing/interactive-steps-v1/renderer-evidence.json)

رندرها از Blade و CSS کامپایل‌شده واقعی و کنترلر Production گرفته شده‌اند. تصاویر پنل، snapshot آفلاین HTML واقعی Inspector پس از ذخیره و بازخوانی Livewire هستند؛ تب مربوط نمایش داده شده و مقدار input/select از state ذخیره‌شده منعکس شده است. RichEditor و MediaPicker جاوااسکریپتی در این snapshot آفلاین راه‌اندازی نشده‌اند؛ تصاویر پنل، آزمون شبکه‌ای کامل مرورگر نیستند. ذخیره، بازخوانی و عملیات Repeater جداگانه با Livewire آزموده شده‌اند. هیچ وابستگی Runtime به Fixture یا فایل‌های شواهد وجود ندارد.
