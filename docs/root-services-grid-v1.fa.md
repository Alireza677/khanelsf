# Root Services Grid — Template Content Grid

حالت اختیاری «شبکه خدمات اصلی / Root Services Grid» به همان بلوک `template_content_grid` اضافه شد. بلوک، Design Preset، منبع Feature Grid، Migration، وابستگی یا Renderer تازه‌ای ساخته نشد. Production و قالب ۱۳ تغییر نکردند و استقرار انجام نشد.

## معماری و سازگاری

- کلید اختیاری `data.service_layout` دو مقدار `grouped` و `root_grid` دارد. خالی‌بودن کلید و داده قدیمی همان Grouped است؛ ورودی نامعتبر در فرم رد و در Renderer به رفتار قبلی برمی‌گردد.
- `ServiceArchiveContextBuilder` یک `rootCollection` به خروجی موجود اضافه می‌کند: `ServiceCollectionAdapter::adapt()` مستقیماً همان paginator خدمات اصلی را دریافت می‌کند. گروه‌ها با یکدیگر ادغام نمی‌شوند؛ بنابراین وجود زیرخدمت باعث جایگزین‌شدن والد با فرزند در شبکه جدید نمی‌شود.
- Query اصلی بدون تغییر است: `parent_id IS NULL`، شرایط عمومی انتشار موجود، ترتیب `sort_order/name/id` و صفحه‌بندی ریشه‌ها حفظ شده‌اند. «تمام خدمات اصلی» یعنی تمام والدهای صفحه جاری paginator؛ محدودیت دریافت و صفحه‌بندی حذف نشده است. URLها و تصاویر با همان Adapter و Resolver مدل ساخته می‌شوند.
- Grouped، fallback آرشیو قبلی و نمایش زیرخدمات در صفحه والد تغییر نکردند. گزینه جدید فقط در Template Editor مربوط به `service_index` ارائه می‌شود؛ سایر آرشیوها این فیلد و تنظیمات سکشن را دریافت نمی‌کنند.
- Blade موجود در حالت جدید، Collection ریشه‌ها را به همان شاخه Shared Collection، grid، card، empty و pagination می‌دهد. هدر و توضیح هر گروه در این حالت نمایش داده نمی‌شوند. عنوان اختیاری خود بلوک قابل استفاده است.
- Section Layout از فرم، attributeها، هندسه و CSS مشترک دریافت می‌شود و فقط در حالت جدید اعمال می‌شود. تعویض به Grouped، مقادیر مخفی چیدمان را در ذخیره نگه می‌دارد. مسیر Preview و عمومی از همین Context Builder و Blade استفاده می‌کنند.
- Schema Catalog تنظیمات را از فرم نهایی می‌خواند؛ آزمون محلی `get_block_schema` در MCP، مقادیر مجاز و شروط نمایش Section Layout را تأیید کرد. سیاست یا مجوز MCP تغییر نکرد.

## نمایش

با تنظیمات نمونه، شبکه دو ستون تمام‌عرض در دسکتاپ و تبلت و یک ستون زیر ۷۶۸ پیکسل دارد. سقف قدیمی ۲۳٫۵rem فقط در scope جدیدِ شبکه دو ستونه حذف شده است. تصویر ۱۶:۹، سطح سفید از توکن موجود، حاشیه ظریف، گردی ۶ پیکسل و بدون سایه استفاده می‌شود. ارتفاع کارت‌ها در هر ردیف هماهنگ است؛ ردیف‌ها به ارتفاع ردیف بلندتر قفل نمی‌شوند. حداقل ارتفاع‌های قدیمی عنوان/خلاصه حذف شده و Action با همان لینک واقعی پایین کارت قرار می‌گیرد.

در نبود تصویر، آیکن معتبر خدمت نمایش داده می‌شود؛ نبود آیکن هم قاب تزئینی fallback موجود را نگه می‌دارد. افزودن این fallback به کارت مشترک، با پارامتر اختیاری فقط در حالت جدید فعال است. RTL/LTR، فونت، رنگ و فاصله‌ها از زیرساخت موجود می‌آیند؛ CSS به حالت جدید محدود است.

## نمونه محلی و تصاویر واقعی

یک کپی جداگانه از قالب محلی ۱۱ با سرویس تکثیر و ذخیره‌سازی استاندارد ساخته شد: **Template محلی ۱۲، Draft و غیرپیش‌فرض**. فقط تنظیمات بلوک انتهایی این کپی برای نمونه تغییر کرده است. قالب ۱۱ و قالب فعال محلی بدون تغییر باقی ماندند.

- [پیش‌نمایش محلی قالب ۱۲](http://localhost:8000/admin/preview/templates/12)
- [ویرایش نمونه محلی](http://localhost:8000/admin/templates/12/edit)
- [دسکتاپ ۱۴۴۰، پیش‌نمایش واقعی محلی](../output/root-services-grid-v1/local-preview-1440.png)
- [موبایل ۳۹۰، پیش‌نمایش واقعی محلی](../output/root-services-grid-v1/local-preview-390.png)
- [Inspector واقعی Template Editor](../output/root-services-grid-v1/template-editor-inspector.png)
- [رسید نمونه محلی](../output/root-services-grid-v1/local-draft-receipt.json) و [شواهد مرورگر شبکه‌ای](../output/root-services-grid-v1/live-browser-evidence.json)

این سه تصویر از درخواست واقعی و احرازهویت‌شده به سرور توسعه گرفته شدند؛ snapshot آفلاین Inspector نیستند. انتخاب بلوک انتهایی از رابط واقعی انجام و `root_grid` ذخیره‌شده مشاهده شد. برای ثبت کامل Inspector، viewport بلند استفاده شد. داده نمونه حین تصویربرداری تغییر نکرد.

بانک محلی فعلاً دو خدمت اصلی «خدمات طراحی» و «مدیریت پروژه» دارد و برای این دو رکورد تصویر اختصاصی تعیین نشده است؛ تصاویر پیش‌نمایش محلی عمداً fallback واقعی را نشان می‌دهند. رسانه یا خدمت تازه‌ای در بانک محلی عملیاتی ساخته نشد. برای بررسی یک تا چهار کارت، نمونه‌های جداگانه SQLite با دو تصویر از فایل موجود کتابخانه محلی، یک fallback بدون آیکن و یک آیکن معتبر ساخته شدند؛ این داده‌ها به Runtime یا Production متصل نیستند:

| تعداد خدمت | دسکتاپ | موبایل |
| --- | --- | --- |
| ۱ | [۱۴۴۰](../storage/framework/testing/root-services-grid-v1/roots-1-1440.png) | [۳۹۰](../storage/framework/testing/root-services-grid-v1/roots-1-390.png) |
| ۲ | [۱۴۴۰](../storage/framework/testing/root-services-grid-v1/roots-2-1440.png) | [۳۹۰](../storage/framework/testing/root-services-grid-v1/roots-2-390.png) |
| ۳ | [۱۴۴۰](../storage/framework/testing/root-services-grid-v1/roots-3-1440.png) | [۳۹۰](../storage/framework/testing/root-services-grid-v1/roots-3-390.png) |
| ۴ | [۱۴۴۰](../storage/framework/testing/root-services-grid-v1/roots-4-1440.png) | [۳۹۰](../storage/framework/testing/root-services-grid-v1/roots-4-390.png) |

[نمونه HTML مستقل](../storage/framework/testing/root-services-grid-v1/examples.html) از Blade و CSS کامپایل‌شده واقعی است. محتوای مثال فقط در Fixture قرار دارد؛ هیچ نام یا متن LSF به Renderer اضافه نشده است.

## بررسی هدفمند

- ۲۱ تست Feature و سازگاری خدمات/وبلاگ موفق، ۱۸۴ assertion؛ به‌علاوه یک تست MCP موفق، ۹ assertion. پوشش شامل والد دارای زیرخدمت، Draft و انتشار زمان‌بندی‌شده، ترتیب، صفحه‌بندی و لینک، Preview، Grouped قدیمی، سایر آرشیوها، ذخیره/بازخوانی و حفظ چیدمان هنگام تعویض حالت است.
- یک تست Chrome موفق، **۱۲۷۲ assertion**: ۶۰ وضعیت شامل صفر تا چهار کارت، RTL/LTR و عرض‌های ۱۴۴۰، ۹۰۰، ۷۶۸، ۷۶۷، ۳۹۰ و ۳۲۰. ستون‌ها، نبود سرریز، پرشدن عرض، نسبت تصویر، fallback، ارتفاع ردیف‌ها و هم‌ترازی Actionها اندازه‌گیری شدند. [اندازه‌گیری رندر](../storage/framework/testing/root-services-grid-v1/renderer-evidence.json).
- پیش‌نمایش واقعی محلی با دو رکورد بانک توسعه در ۱۴۴۰ و ۳۹۰ نیز بدون سرریز بود. Inspector شبکه‌ای مقدار ذخیره‌شده و Section Layout را نشان داد. مرورگر بررسی‌شده Chrome محلی است.
- اجرای اولیه مجموعه سازگاری دو خطا در تست‌های نصب تازه خدمات و وبلاگ داشت: `Unknown named parameter $schemaQualified` در `DatabaseSeeder.php:34`، ناشی از ناسازگاری فراخوان `getTableListing(schemaQualified: false)` با امضای Vendor فعلی. این خطا پیش از رندر است و فایل Seeder در این مرحله تغییر نکرد. این دو تست جزو آمار موفق نیستند؛ اجرای موفق بعدی فقط این دو تست نصب را کنار گذاشت. بازطراحی نصب یا اصلاح وابستگی خارج از این درخواست انجام نشد.
- Build، قالب‌بندی PHP فایل‌های مربوط و `git diff --check` موفق‌اند. هشدارهای قبلی Browserslist و حجم chunk باقی‌اند. JavaScript تغییر نکرد؛ فقط CSS کامپایل‌شده و manifest به‌روز شدند.

```powershell
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/RootServicesGridTest.php tests/Feature/ServiceArchiveHierarchyTest.php tests/Feature/ServiceArchiveTemplateTest.php tests/Feature/BlogArchiveTemplateTest.php --filter '/^(?!.*test_fresh_database_seed)/'
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/Mcp/BlockSchemaCompletionTest.php --filter test_root_services_grid
php -d memory_limit=512M vendor/bin/phpunit tests/Browser/RootServicesGridBrowserTest.php
npm run build
```

## تنظیمات موردنیاز برای قالب Production شماره ۱۳

پس از استقرار جداگانه و تأییدشده سورس و CSS این مرحله، در **بلوک انتهایی موجود** `template_content_grid`، این مقادیر در `data` ادغام شوند؛ داده کامل بلوک یا آرایه بلوک‌ها با این نمونه جایگزین نشود:

```json
{
  "service_layout": "root_grid",
  "presentation_variant": "clean_grid",
  "columns_desktop": 2,
  "columns_tablet": 2,
  "image_ratio": "16:9",
  "show_image": true,
  "show_icon": true,
  "show_excerpt": true,
  "show_action": true,
  "action_label": "مشاهده جزئیات",
  "settings": {
    "section_layout": {
      "spacing": "spacious",
      "surface": "muted",
      "pattern": "none",
      "width": "standard"
    }
  }
}
```

در Inspector: **پویا: شبکه محتوا ← طراحی ← نمایش خدمات آرشیو ← Root Services Grid**؛ سپس ستون‌ها و Section Layout بالا. نسبت تصویر، نمایش تصویر/خلاصه/Action در کنترل‌های موجود بلوک هستند. `block_id`، عنوان احتمالی، پیام خالی، سایر تنظیمات و ترتیب هشت بلوک حفظ شوند. انتخاب Design Preset لازم نیست؛ `clean_grid` همان Presentation موجود این بلوک است. تغییر به Grouped، رفتار پیشین را برمی‌گرداند.

این تنظیمات روی Production اعمال نشده‌اند. تا زمان استقرار سورس، وجود گزینه جدید در Schema سرور اصلی ادعا نمی‌شود؛ تأیید MCP این مرحله مربوط به تست محلی کد جدید است.

## فایل‌های این مرحله

- `app/CMS/Collections/Service/ServiceArchivePresentation.php` و `app/Services/ServiceArchiveContextBuilder.php`: Collection ریشه‌ها با paginator موجود.
- `app/Filament/Resources/TemplateResource.php`: انتخاب حالت و Section Layout مشترک، محدود به آرشیو خدمات.
- `resources/views/partials/blocks/template_content_grid.blade.php` و `resources/views/partials/presentations/collection/card.blade.php`: انتخاب شاخه موجود و fallback اختیاری.
- `resources/css/components/service-root-grid.css` جدید؛ `section-layout.css` و import در `app.css`؛ CSS Build و manifest.
- `tests/Feature/RootServicesGridTest.php`، `tests/Browser/RootServicesGridBrowserTest.php` و `tests/Fixtures/RootServicesGridExample.php` جدید؛ یک تست مرتبط در `tests/Feature/Mcp/BlockSchemaCompletionTest.php`.
- ابزار یک‌باره، رسید و تصاویر شبکه‌ای در `output/root-services-grid-v1/`؛ همین گزارش.

تغییرات قبلی workspace حفظ شده‌اند. هیچ عملیات نوشتن یا استقراری روی سایت اصلی انجام نشد.
