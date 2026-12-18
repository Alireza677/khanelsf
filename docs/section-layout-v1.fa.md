# Section Layout V1

چیدمان بیرونی سکشن برای `feature_grid`، `text_image` و `faq` پیاده‌سازی شد. بخش «چیدمان سکشن» در تب طراحی Inspector هر دو ویرایشگر یکسان است؛ زمینه و الگو انتخابگر تصویری CSS دارند. Hero، CTA، بلوک‌های دارای پس‌زمینه اختصاصی و سایر بلوک‌ها وارد این قابلیت نشده‌اند. Interactive Steps و بلوک جدیدی اضافه نشده است.

## نتیجه بررسی معماری

| قابلیت موجود | مسیر و تصمیم |
| --- | --- |
| رندر مشترک | `partials/page-blocks.blade.php` → Registry → Blade هر بلوک؛ Preview و Production همین مسیر را استفاده می‌کنند. Wrapper دوم ساخته نشد. |
| پوسته و فاصله | `.content-block` و `content-block--muted/dark` در `app.css`؛ استایل قدیمی margin/padding فقط در صورت انتخاب گزینه‌های جدید وارد scope جدید می‌شود. |
| زمینه قدیمی | `settings.section_background` در Normalizer و Blade سه بلوک؛ مقدار قبلی حفظ و کنترل تکراری آن در فرم مشترک مخفی شد. |
| عرض سراسری | `.container`، `--theme-container-width` و نسخه موبایل؛ مقدار از `SettingsService::themeVariables()` و تنظیمات `ManageSiteSettings` می‌آید. |
| رنگ سراسری | `--theme-background/text/heading/secondary/primary` و fallbackهای surface موجود استفاده شدند. |
| Inspector مشترک | `AbstractBlock::filamentBlock()` محل افزودن فرم مشترک است؛ گروه‌بندی موجود `BlockInspectorTabs` بدون تغییر کار می‌کند. |
| Full Bleed | اندازه‌گیری موجود Feature Grid به `_section_geometry.blade.php` منتقل و برای سه سکشن مشترک شد؛ محاسبات قدیمی Feature Grid حفظ شدند. |
| Design Preset | Normalizer فیلد اختیاری را حفظ می‌کند؛ Resolver طرح داخلی آن را بازنویسی نمی‌کند. انتخاب surface جدید در Blade بر زمینه قدیمی/Preset اولویت دارد. |

## قرارداد و مقادیر

```json
{
  "settings": {
    "design_preset": "modern_icon_list",
    "section_layout": {
      "spacing": "standard",
      "surface": "dark",
      "pattern": "fading_blueprint",
      "width": "wide"
    }
  }
}
```

هر کلید اختیاری است؛ خالی یا نامعتبر حذف می‌شود. نبودن کلیدها داده قدیمی را وارد حالت جدید نمی‌کند. Schema نسخه ۱، محتوا، رسانه، Action، تنظیمات دستی و شناسه بلوک حفظ می‌شوند. پاک‌کردن همه انتخاب‌ها مسیر قبلی را بازمی‌گرداند. فرم مقدار خارج از گزینه‌های مجاز را نمی‌پذیرد.

- **Spacing:** padding بالا و پایین؛ Compact برابر `2.5rem / 1.5rem`، Standard برابر `5rem / 3rem` و Spacious برابر `7rem / 4rem` در دسکتاپ/موبایل. در اندازه پایه ۱۶ پیکسل: ۴۰/۲۴، ۸۰/۴۸ و ۱۱۲/۶۴. breakpoint موبایل همان ۷۶۷ پیکسل موجود است. انتخاب فاصله، margin بیرونی قدیمی را حذف می‌کند تا فاصله دوباره جمع نشود.
- **Surface:** ارث‌بری شفاف، سفید، ملایم و تیره. زمینه تیره از secondary سایت می‌آید؛ متن روی سکشن معکوس می‌شود و کارت‌های دارای زمینه، پالت داخلی خود را حفظ می‌کنند. «حفظ ظاهر فعلی» با ارث‌بری صریح متفاوت است: گزینه خالی زمینه فعلی بلوک/Preset را نگه می‌دارد.
- **Pattern:** None، Blueprint Grid، Fading Blueprint Grid و Dot Grid؛ gradient و mask در `::after` مستقل، با `pointer-events:none` و بدون تصویر یا وابستگی جدید. رنگ الگو روی زمینه تیره از surface روشن و روی زمینه روشن از text سایت گرفته می‌شود.
- **Width:** Narrow سقف ۷۶۰، Standard متغیر سراسری سایت با پیش‌فرض ۱۲۰۰، Wide سقف ۱۴۴۰ پیکسل. ۷۶۰ و ۱۴۴۰ از اندازه‌های موجود heading و industrial header گرفته شده‌اند؛ توکن سه‌حالته مشترکی پیش از این وجود نداشت. gutter و سقف موبایل از قواعد/متغیرهای موجود می‌آیند. خالی‌ماندن عرض، محدودیت داخلی فعلی بلوک را نگه می‌دارد.

## فایل‌ها

ایجادشده:

- `app/CMS/Blocks/Support/SectionLayout.php`
- `resources/views/filament/forms/components/section-layout-options.blade.php`
- `resources/views/partials/blocks/_section_layout_attributes.blade.php`
- `resources/css/components/section-layout.css`
- `tests/Feature/SectionLayoutTest.php`
- `tests/Browser/SectionLayoutBrowserTest.php`
- همین گزارش.

اصلاح‌شده:

- `AbstractBlock.php`: فرم مشترک و حفظ فیلد زمینه قبلی.
- Normalizerهای Feature Grid، Text Image و FAQ: حفظ و پالایش `settings.section_layout` اختیاری.
- Bladeهای `feature_grid`، `text_image` و `faq`: attribute مشترک و اولویت surface.
- `_feature_grid_full_bleed.blade.php` به `_section_geometry.blade.php` منتقل و تعمیم داده شد.
- `resources/css/app.css`، CSS کامپایل‌شده و `public/build/manifest.json`. JavaScript کامپایل‌شده تغییر نکرد.

## اعتبارسنجی

- ۳۲ تست Feature هدفمند موفق، مجموعاً ۲۰۷۵ assertion: قرارداد اختیاری، پالایش ورودی، ذخیره/بازخوانی و بازگشت در هر دو ویرایشگر، حفظ محتوا و تنظیمات قدیمی، استقلال Preset و سازگاری سه بلوک.
- ۲ تست مرورگر جدید موفق، ۳۵۵۴ assertion: ۵۶ ترکیب × دو جهت × عرض‌های ۱۴۴۰ و ۳۹۰؛ سه فاصله و عرض، شش Preset، چهار زمینه، چهار الگو، نبود سرریز و کنتراست متن حداقل ۴٫۵ در نمونه‌ها. کلیک واقعی FAQ و قابل‌دسترسی‌بودن لینک‌ها از روی لایه الگو بررسی شدند.
- ۳ تست مرورگر قبلی Feature Grid نیز موفق، ۱۶۴ assertion؛ از جمله Full Bleed در عرض‌های ۳۲۰ تا ۱۴۴۰.
- تغییر آزمایشی توکن‌های سراسری: عرض Standard به ۹۸۰، زمینه تیره به `#10283f` و زمینه ملایم به `#eef4f8` در خروجی واقعی اعمال شد.
- Build، قالب‌بندی PHP و `git diff --check` موفق. هشدارهای قبلی Browserslist و حجم chunk مربوط به `hero-dotted-surface` باقی‌اند.
- همه تست‌های داده با SQLite حافظه‌ای بودند. Migration، تغییر داده عملیاتی، انتشار صفحه یا استقرار Production انجام نشد. بررسی مرورگر محدود به Chrome محلی است.

```powershell
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/SectionLayoutTest.php tests/Feature/FeatureGridDesignPresetTest.php tests/Feature/FeatureGridLayoutTest.php tests/Feature/FeatureGridPresentationTest.php tests/Feature/TextImageBlockTest.php tests/Feature/FaqPresentationTest.php
php -d memory_limit=512M vendor/bin/phpunit tests/Browser/SectionLayoutBrowserTest.php tests/Browser/FeatureGridLayoutBrowserTest.php tests/Browser/FeatureGridDesignPresetBrowserTest.php
npm run build
```

## تصاویر و شواهد

- [Inspector — Page Builder](../storage/framework/testing/section-layout-v1/page-builder-inspector.png)
- [Inspector — Template Editor](../storage/framework/testing/section-layout-v1/template-editor-inspector.png)
- [زمینه تیره و Blueprint — دسکتاپ](../storage/framework/testing/section-layout-v1/dark-pattern-1440.png)
- [زمینه تیره و Blueprint — موبایل](../storage/framework/testing/section-layout-v1/dark-pattern-390.png)
- [ریتم زمینه‌ها — دسکتاپ](../storage/framework/testing/section-layout-v1/rhythm-1440.png)
- [ریتم زمینه‌ها — موبایل](../storage/framework/testing/section-layout-v1/rhythm-390.png)
- [اندازه‌گیری ۲۲۴ حالت رندر](../storage/framework/testing/section-layout-v1/renderer-evidence.json)

تصاویر رندر از Blade و CSS کامپایل‌شده واقعی تهیه شده‌اند. تصاویر Inspector، snapshot آفلاین HTML واقعی پس از ذخیره و بازخوانی Livewire هستند؛ تب طراحی نمایش داده شده، منوها و نشانگرهای بارگذاری بسته شده‌اند و مقدار selectهای بومی از داده ذخیره‌شده نمایش داده شده است. این تصاویر ادعای اجرای شبکه‌ای کامل پنل در مرورگر ندارند؛ ذخیره/بازخوانی جداگانه با Livewire آزموده شده است. فایل‌های شواهد در مسیر آزمون محلی‌اند و وابستگی Runtime ایجاد نمی‌کنند.
