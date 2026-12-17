Design Preset نسخه اول Feature Grid

شش Preset در همان بلوک `feature_grid` و Template فعلی پیاده‌سازی شده‌اند. از Inspector طراحی در Page Builder یا Template Editor، طرح را با تصویر واقعی انتخاب و ذخیره کنید. گزینه «تنظیمات دستی / حفظ ظاهر قبلی» مسیر ویرایش پیشین را برمی‌گرداند. بلوک قدیمی خودکار وارد حالت Preset نمی‌شود.

| شناسه پایدار | نام | Variant پایه |
| --- | --- | --- |
| `classic_cards` | کارت‌های کلاسیک / Classic Cards | `default` |
| `modern_icon_list` | فهرست مدرن آیکن‌دار / Modern Icon List | `icon_list` |
| `horizontal_cards` | کارت‌های افقی / Horizontal Cards | `horizontal_cards` |
| `bento_grid` | شبکه بنتو / Bento Grid | `bento_grid` |
| `feature_cards` | کارت‌های ویژگی / Feature Cards | `default` |
| `process_cards` | کارت‌های فرایندی / Process Cards | `horizontal_cards` |

کاتالوگ سبک در `app/CMS/Blocks/FeatureGrid/FeatureGridDesignPresets.php` است؛ شناسه، نام فارسی و انگلیسی، توضیح، مسیر تصویر، Variant پایه و تنظیمات کامل طراحی هر گزینه را تعریف می‌کند. تصاویر از نمونه‌های تأییدشده کاتالوگ محلی به `public/assets/design-presets/feature-grid/` منتقل شده‌اند. هیچ وابستگی Runtime یا پنل به `output/` وجود ندارد.

قرارداد و اولویت تنظیمات

```json
{
  "type": "feature_grid",
  "data": {
    "schema_version": 1,
    "template": "default",
    "content": {},
    "settings": {"design_preset": "modern_icon_list"}
  }
}
```

این نمونه فقط محل شناسه را نشان می‌دهد؛ محتوای لازم بلوک همچنان با فرم و Normalizer موجود ساخته می‌شود.

- `settings.design_preset` اختیاری است. Normalizer فقط شناسه معتبر را نگه می‌دارد؛ مقدار خالی/نامعتبر حذف و رفتار دستی فعلی استفاده می‌شود. فرم شناسه خارج از کاتالوگ را نمی‌پذیرد.
- داده ذخیره‌شده همچنان `content/settings` و Schema نسخه ۱ است. جدول، Migration، ماژول یا Block جدیدی ساخته نشده است.
- Runtime فقط کلیدهای صرفاً ظاهری را با مقادیر کامل Preset جایگزین می‌کند؛ مقدار باقی‌مانده از طرح قبلی وارد نمایش Preset بعدی نمی‌شود.
- تنظیمات دستی در JSON حفظ می‌شوند و با حذف انتخاب Preset دوباره اثر می‌کنند؛ تغییر طرح محتوا یا تنظیمات دستی را بازنویسی نمی‌کند.
- `heading_tag` و `eyebrow` جزو محتوا/SEO هستند و از Preset کنار گذاشته شده‌اند. تنظیمات نوع آیتم، منبع، دسته و ترتیب ویدئو، تعداد دریافت، عرض و حداقل عرض مؤثر Dynamic نیز حفظ می‌شوند؛ تغییر طرح تعداد دریافت رکورد را عوض نمی‌کند.
- متن، رسانه، ابعاد تصویر، ترتیب و Action آیتم‌ها حفظ می‌شوند. اندازه آیکن و زمینه قدیمی آیتم از جنس طراحی‌اند: Preset در نمایش اندازه یکسان و زمینه پایه اعمال می‌کند، ولی مقدار ذخیره‌شده آیتم را تغییر نمی‌دهد.
- کنترل‌های دستی طراحی در حالت Preset مخفی‌اند و هنگام ذخیره حذف نمی‌شوند؛ تنظیمات محتوا و رسانه و تگ عنوان قابل استفاده می‌مانند.

Presentation

Modern Icon List با CSS محدود به `.block-feature-grid--modern-icon-list` در Presentation واقعی قرار گرفته است: دو/یک ستون، آیکن ۴۸×۴۸ با glyph خطی ۲۴، فاصله ۱۶، تراز start و خط جداکننده. جهت فقط در محدوده بلوک تنظیم می‌شود؛ `body` و سایر بلوک‌ها تغییر نکرده‌اند. `icon_list` قدیمی و استایل محصول بدون شناسه Preset وارد این scope نمی‌شوند.

Feature Cards و Process Cards تنظیمات نمونه‌های قبلی را دارند؛ لینک متنی، جداکننده، فاصله و padding برابر ۲۴ و ستون‌های ۲/۲/۱. Process از شماره خودکار و چیدمان ردیفی آیکن/شماره استفاده می‌کند. زمینه‌های سفید و ملایم در CSS Preset از surface و background سراسری استفاده می‌کنند؛ مقادیر پیش‌فرض با کاتالوگ یکسان‌اند. فونت، عنوان و رنگ اصلی از زیرساخت سراسری موجود می‌آیند.

Preview و Production از همان Runtime و Blade استفاده می‌کنند. قواعد قبلی انتشار رسانه و Action بدون تغییر باقی مانده‌اند؛ Dynamic رنگ اختصاصی هر رکورد یا شماره دستی مراحل اضافه نشده است.

فایل‌ها

ایجادشده:

- `app/CMS/Blocks/FeatureGrid/FeatureGridDesignPresets.php`
- `resources/views/filament/forms/components/feature-grid-design-presets.blade.php`
- `resources/css/components/feature-grid-presets.css`
- شش PNG در `public/assets/design-presets/feature-grid/`
- `tests/Feature/FeatureGridDesignPresetTest.php`
- `tests/Browser/FeatureGridDesignPresetBrowserTest.php`
- همین گزارش.

اصلاح‌شده:

- `FeatureGridBlock.php`: انتخابگر تصویری مشترک، اعتبارسنجی و حفظ کنترل‌های دستی.
- `FeatureGridDataNormalizer.php`: نگه‌داری شناسه اختیاری بدون تبدیل اجباری داده قدیمی.
- `FeatureGridRuntime.php`: اعمال قطعی طراحی در زمان رندر.
- `resources/views/partials/blocks/feature_grid.blade.php`: scope و نشانگر Preset.
- `resources/css/app.css`: بارگذاری CSS محدود Feature Grid.
- CSS کامپایل‌شده و `public/build/manifest.json` با یک Build لازم به‌روزرسانی شدند؛ JavaScript تولیدشده تغییر نکرد.

نتیجه بررسی هدفمند

- ۱۹ تست Feature و سازگاری موجود: موفق، ۱۳۰۷ assertion.
- ۲ تست مرورگر: موفق، ۱۴۸ assertion؛ رندر ۶ طرح × ۲ جهت × ۲ عرض، به‌علاوه انتخابگر هر دو ویرایشگر.
- ذخیره و بازخوانی هر شش Preset، تغییر پیاپی طرح‌ها، حفظ محتوا و شناسه بلوک و بازگشت دقیق تنظیمات دستی در هر دو ویرایشگر بررسی شد.
- داده قدیمی و markup کارت قدیمی، مسیر محصول، Static/Dynamic نوشته/پروژه/ویدئو، تصویر کتابخانه، آیکن و فرم Action بررسی شدند.
- در Chrome محلی، Modern Icon List با آیکن ۴۸×۴۸، دو/یک ستون و تراز start تأیید شد؛ هر شش طرح در RTL/LTR بدون سرریز بودند.
- Build موفق؛ هشدارهای غیرمسدودکننده Browserslist و chunk موجود `hero-dotted-surface` باقی‌اند. بررسی قالب‌بندی PHP و `git diff --check` موفق بود.
- تست‌ها با SQLite حافظه‌ای اجرا شدند؛ رکورد عملیاتی، صفحه منتشرشده یا Production تغییر نکرد.

دستورهای بازتولید:

```powershell
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/FeatureGridDesignPresetTest.php tests/Feature/FeatureGridPresentationTest.php tests/Feature/FeatureGridLayoutTest.php
php -d memory_limit=512M vendor/bin/phpunit tests/Browser/FeatureGridDesignPresetBrowserTest.php
```

تصاویر پنل و رندر در `storage/framework/testing/feature-grid-presets-v1/` هستند. دو تصویر پنل از HTML واقعی Inspector پس از انتخاب و ذخیره با Livewire در محیط آزمون گرفته شده‌اند؛ تب طراحی برای عکس نمایش داده شده و منوهای بسته/نشانگر بارگذاری پنهان شده‌اند. این تصاویر snapshot بصری‌اند؛ ذخیره/بازخوانی با تست Livewire بررسی شده است و ادعای تست شبکه‌ای کامل مرورگر برای پنل ندارند.

- [Page Builder](../storage/framework/testing/feature-grid-presets-v1/page-builder-inspector.png)
- [Template Editor](../storage/framework/testing/feature-grid-presets-v1/template-editor-inspector.png)
- [Modern Icon List — دسکتاپ](../storage/framework/testing/feature-grid-presets-v1/modern_icon_list-1440.png)
- [Modern Icon List — موبایل](../storage/framework/testing/feature-grid-presets-v1/modern_icon_list-390.png)
- `renderer-evidence.json`: اندازه‌گیری ۲۴ حالت رندر.

فقط Chrome محلی بررسی شده است. استقرار Production انجام نشده است.
