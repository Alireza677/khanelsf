# Surface کارت‌های Design Preset — اصلاح عمومی V1

مشکل در CSS مشترک Feature Grid اصلاح شد. هیچ داده محتوایی، قالب Production، Renderer، Schema، تنظیم مدیریتی یا Preset جدیدی تغییر/ایجاد نشد؛ استقرار انجام نشد.

## علت

قاعده مشترک Editorial/Connected کارت‌ها را با `background: transparent` نمایش می‌داد. اصلاح قبلی قیمت‌گذاری فقط در scope دقیق `connected_grid + surface=muted + pattern=blueprint` زمینه سفید اعمال می‌کرد؛ بنابراین White + Fading Blueprint و سایر ترکیب‌ها همچنان شفاف بودند. این محدودیت مربوط به CSS بود، نه داده یا Inspector.

## اصلاح

- شش Preset کارتی `classic_cards`، `horizontal_cards`، `bento_grid`، `feature_cards`، `process_cards` و `connected_grid` اکنون یک قاعده Surface مات مشترک دارند؛ این قاعده به انتخاب Pattern یا Section Layout وابسته نیست.
- زمینه پایه از `--color-surface` و زمینه Process از `--color-surface-muted` با fallback موجود `--theme-background` می‌آید. کارت‌های روشن قبلی داخل سکشن تیره پالت داخلی خوانای خود را حفظ می‌کنند.
- Connected در سکشن تیره، به تناسب پالت روشن متن موجود، از ترکیب مات `--theme-secondary` با ۸٪ `--color-surface` استفاده می‌کند. در زمینه روشن و ملایم، Surface روشن مستقل دارد.
- قاعده Surface وابسته به Muted/Blueprint حذف و به مسیر عمومی منتقل شد. کاهش شدت Pattern، fade مقدمه و هماهنگی CTA در اصلاح قبلی باقی ماندند.
- فقط رنگ زمینه و متغیر Surface تغییر کردند؛ جداکننده مشترک، gap، padding، گردی، ارتفاع و سایه Connected دست‌نخورده‌اند.
- Modern Icon List و Editorial Grid طرح‌های فهرستی/خطی بدون کارت مستقل‌اند و شفاف باقی ماندند.
- scope فقط شناسه‌های معتبر شش Preset کارتی است. حالت دستی و صفحات بدون Preset، از جمله رنگ صریح کارت و قواعد رنگ آیتم‌ها، تحت تأثیر این CSS قرار نمی‌گیرند. Runtime همچنان قرارداد قبلی انتخاب Preset و حفظ تنظیمات دستی را دارد.

## فایل‌ها

- `resources/css/components/feature-grid-presets.css`
- `tests/Browser/FeatureGridCardSurfaceBrowserTest.php` جدید
- `public/build/manifest.json` و CSS جدید `public/build/assets/app-CpHhS37J.css`؛ جایگزین `app-BfLr_toN.css`. JavaScript تغییر نکرد.
- همین گزارش.

## بررسی هدفمند

- تست مرورگر جدید: **۱ تست، ۲۸۳۶ assertion**. ماتریس اصلی شامل **۲۸۸ حالت** است: هشت Preset × White/Muted/Dark × Blueprint/Fading Blueprint/Dot Grid × RTL/LTR × ۱۴۴۰/۳۹۰. ۲۱۶ حالت مربوط به شش طرح کارتی و ۷۲ حالت مربوط به دو طرح شفاف‌اند.
- آلفای زمینه تمام کارت‌های طرح‌های کارتی ۲۵۵ و آلفای دو طرح فهرستی صفر بود. Pattern مستقل و غیرقابل‌کلیک ماند؛ سرریز مشاهده نشد. کمترین کنتراست متن نمونه‌ها **۴٫۹۴** بود.
- Connected بدون Section Layout، Surface ارث‌بری، Pattern=None و ترکیب‌های باقی‌مانده نیز بررسی شد. تغییر آزمایشی توکن‌های Surface روشن و ملایم در رنگ محاسبه‌شده کارت‌ها اعمال شد.
- رنگ صریح `#dcefe4` در سه Variant دستی حفظ شد. مقایسه تصاویر قبل/بعد Connected، برابری ستون، gap، padding، خطوط، ارتفاع، گردی و سایه را تأیید کرد.
- دو تست مرورگر سازگاری موجود: **۲ تست، ۸۶۵ assertion**؛ چیدمان هشت Preset و Editorial/Connected در عرض‌ها و جهت‌های قبلی حفظ شد.
- Feature Grid Design Preset و Section Layout: **۱۲ تست، ۱۵۸۷ assertion**؛ موفق.
- مجموع آخرین اجراهای موفق: **۱۵ تست، ۵۲۸۸ assertion**. Build، Pint فایل تست و `git diff --check` موفق بودند. هشدارهای قبلی Browserslist و حجم chunk مربوط به hero-dotted-surface باقی‌اند.
- مرورگر Chrome محلی و داده آزمون SQLite حافظه‌ای استفاده شدند؛ داده Production تغییر نکرد.

```powershell
php -d memory_limit=512M vendor/bin/phpunit tests/Browser/FeatureGridCardSurfaceBrowserTest.php
php -d memory_limit=512M vendor/bin/phpunit tests/Browser/FeatureGridEditorialConnectedBrowserTest.php tests/Browser/FeatureGridDesignPresetBrowserTest.php --filter '/test_real_examples_geometry|test_real_renderer_for_all_presets/'
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/FeatureGridDesignPresetTest.php tests/Feature/SectionLayoutTest.php
npm run build
```

## تصاویر قبل و بعد

| نمونه | قبل | بعد |
| --- | --- | --- |
| White + Fading Blueprint — دسکتاپ ۱۴۴۰ | [قبل](../storage/framework/testing/feature-grid-card-surfaces-v1/before-white-1440.png) | [بعد](../storage/framework/testing/feature-grid-card-surfaces-v1/after-white-1440.png) |
| White + Fading Blueprint — موبایل ۳۹۰ | [قبل](../storage/framework/testing/feature-grid-card-surfaces-v1/before-white-390.png) | [بعد](../storage/framework/testing/feature-grid-card-surfaces-v1/after-white-390.png) |
| Dark + Fading Blueprint — دسکتاپ ۱۴۴۰ | [قبل](../storage/framework/testing/feature-grid-card-surfaces-v1/before-dark-1440.png) | [بعد](../storage/framework/testing/feature-grid-card-surfaces-v1/after-dark-1440.png) |
| Dark + Fading Blueprint — موبایل ۳۹۰ | [قبل](../storage/framework/testing/feature-grid-card-surfaces-v1/before-dark-390.png) | [بعد](../storage/framework/testing/feature-grid-card-surfaces-v1/after-dark-390.png) |

تصاویر از Blade واقعی و CSS کامپایل‌شده قبل/بعد با متن نمونه ابزارهای تصمیم‌گیری در محیط آزمون تهیه شده‌اند؛ عکس صفحه آنلاین Production نیستند. عنوان و متن همان نمونه در هر دو تصویر استفاده شده است. این نمونه برای بررسی Surface است و Action فرم مشاوره را شبیه‌سازی نمی‌کند. CSS قبل از Build در مسیر محلی آزمون `before.css` نگه‌داری شده؛ وجود آن فقط مقایسه و تصاویر قبل را به تست اضافه می‌کند و پیش‌نیاز اجرای معمول تست نیست.

[اندازه‌گیری رندر](../storage/framework/testing/feature-grid-card-surfaces-v1/renderer-evidence.json) در مسیر محلی آزمون موجود است. تصاویر و شواهد وابستگی Runtime ایجاد نمی‌کنند.

