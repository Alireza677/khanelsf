# Editorial Grid و Connected Grid — Feature Grid

دو Preset به کاتالوگ موجود اضافه شد؛ انتخابگر تصویری اکنون هشت طرح دارد. مرجع، بخش‌های Construction Challenges و Pricing Transparency فایل Concept 02 ارائه‌شده است. نمونه‌های خانه LSF فقط Fixture و HTML آزمون‌اند؛ صفحه عملیاتی، داده Production و استقرار تغییر نکرده‌اند.

## معماری و سازگاری

- هر دو طرح از Variant پایه `horizontal_cards`، همان Runtime، Blade، Media Picker و Action استفاده می‌کنند. Renderer، بلوک، جدول، Migration یا وابستگی جدیدی ساخته نشد. Preview و Production مسیر مشترک قبلی را دارند.
- `editorial_grid`: هدر و شبکه با نسبت ۵/۷ از ابتدای جهت متن، آیتم‌های دو ستونی و شماره خودکار. زیر ۱۰۲۴ پیکسل هدر بالای شبکه قرار می‌گیرد؛ زیر ۷۶۸ پیکسل آیتم‌ها تک‌ستونی‌اند.
- `connected_grid`: شبکه بدون فاصله، ستون‌های هم‌عرض، جداکننده یک‌پیکسلی مشترک و Actionهای هم‌تراز در پایین هر آیتم. دسکتاپ ۲، ۳ یا ۴ ستون با پیش‌فرض ۳؛ تبلت دو و موبایل یک ستون. ردیف ناقص عرض سلول‌ها را حفظ می‌کند و فضای خالی به آیتم ساختگی تبدیل نمی‌شود.
- هر دو طرح بدون سایه و گردی کارت‌اند. CSS فقط به شناسه‌های جدید محدود است؛ تنظیمات شش طرح قبلی تغییر نکردند. رنگ، فونت و پالت روشن/تیره از متغیرهای سراسری می‌آیند. Spacing، Surface، Pattern و Width همان Section Layout قبلی‌اند.
- تنظیم اختیاری `settings.connected_grid_columns` فقط مقادیر ۲/۳/۴ را می‌پذیرد و تنها هنگام انتخاب Connected Grid در Inspector دیده می‌شود. در حالت خالی/نامعتبر وارد JSON نمی‌شود. این کلید با `columns_desktop` دستی جداست؛ تغییر Preset، محتوا، رسانه، Action، تنظیمات دستی و Section Layout را بازنویسی نمی‌کند. Schema همچنان نسخه ۱ است.

```json
{"settings":{"design_preset":"connected_grid","connected_grid_columns":4}}
```

CTA تمام‌عرض متصل به کف شبکه در قرارداد Feature Grid وجود ندارد. Actionهای فعلی هر آیتم حفظ و در پایین آن نمایش داده می‌شوند؛ بلوک CTA موجود نیز می‌تواند پس از شبکه قرار گیرد. اتصال خودکار دو بلوک یا افزودن قرارداد جدید Footer در این مرحله انجام نشد.

## فایل‌های این مرحله

- `app/CMS/Blocks/FeatureGrid/FeatureGridDesignPresets.php`: دو ورودی کاتالوگ و resolve تعداد ستون.
- `app/CMS/Blocks/FeatureGrid/FeatureGridBlock.php` و `FeatureGridDataNormalizer.php`: کنترل مشترک و پالایش کلید اختیاری.
- `resources/css/components/feature-grid-presets.css`: CSS محدود دو طرح.
- `public/assets/design-presets/feature-grid/editorial_grid.png` و `connected_grid.png`: PNG رندر واقعی؛ CSS کامپایل‌شده و `public/build/manifest.json` نیز به‌روز شدند. JavaScript در این مرحله تغییر نکرد.
- `tests/Fixtures/FeatureGridEditorialConnectedExample.php` و `tests/Browser/FeatureGridEditorialConnectedBrowserTest.php`: نمونه‌های واقعی و شواهد جدید.
- `tests/Feature/FeatureGridDesignPresetTest.php` و `tests/Browser/FeatureGridDesignPresetBrowserTest.php`: گسترش پوشش به هشت طرح و ستون‌های انتخابی.
- `tests/Feature/Mcp/BlockSchemaCompletionTest.php`: اصلاح setup و بررسی محدود علت خطای پیشین.
- همین گزارش. تغییرات پیشین Section Layout و Interactive Steps در workspace حفظ شده‌اند.

## بررسی هدفمند

- ۲۵ تست Feature و سازگاری Feature Grid/Section Layout موفق: ذخیره و بازخوانی هر هشت طرح، تغییر پیاپی طرح‌ها، اعتبارسنجی ستون، حفظ محتوا/شناسه/چیدمان و بازگشت تنظیمات دستی در هر دو ویرایشگر؛ همچنین رسانه، Action، منابع Dynamic، markup قدیمی و مسیر محصول.
- ۴ تست مرورگر موفق، مجموعاً ۸۹۷ assertion در آخرین اجرای هر تست: ۴۸ حالت دو طرح جدید در RTL/LTR، سفید/تیره و عرض‌های ۱۴۴۰، ۱۰۲۴، ۹۰۰، ۷۶۸، ۳۹۰ و ۳۲۰؛ به‌علاوه ستون‌های ۲/۳/۴ با ردیف ناقص، هر هشت طرح، انتخابگر هر دو ویرایشگر و Full Bleed قبلی. سرریز مشاهده نشد؛ کمترین کنتراست متن نمونه‌ها ۵٫۱۶ بود.
- Build، قالب‌بندی PHP و `git diff --check` موفق. هشدارهای قبلی Browserslist و حجم chunk مربوط به `hero-dotted-surface` باقی‌اند.
- تست‌های داده با SQLite حافظه‌ای اجرا شدند؛ بررسی مرورگر محدود به Chrome محلی است.

### علت خطای MCP

`McpTokenService::authorize()` برای نبود شناسه معتبر نصب نیز همان پیام `An active installation administrator is required` را صادر می‌کند. کاربر Fixture مدیر فعال بود، اما `KING_MCP_INSTALLATION_ID` در `.env.testing` و `phpunit.xml` تعریف نشده بود و setup این مجموعه نیز آن را تعیین نمی‌کرد. خطا پیش از خواندن Schema رخ می‌داد؛ ناشی از setup تست بود و رگرسیون Renderer یا Preset نبود.

تنها setup همین مجموعه، شناسه نصب آزمایشی مشخص و فعال‌بودن MCP را تعیین می‌کند. آزمون بازتولید با حذف شناسه و مدیر فعال همان خطا را تأیید کرد؛ با setup اصلاح‌شده، تست قدیمی Schema و خواندن تنظیمات Feature Grid از مسیر MCP در هر دو ویرایشگر موفق‌اند. بررسی محدود MCP: ۳ تست، ۵۸ assertion. کد، مجوزها و سیاست امنیتی MCP در Production تغییر نکردند.

```powershell
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/FeatureGridDesignPresetTest.php tests/Feature/FeatureGridLayoutTest.php tests/Feature/FeatureGridPresentationTest.php tests/Feature/SectionLayoutTest.php
php -d memory_limit=512M vendor/bin/phpunit tests/Browser/FeatureGridEditorialConnectedBrowserTest.php tests/Browser/FeatureGridDesignPresetBrowserTest.php tests/Browser/FeatureGridLayoutBrowserTest.php
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/Mcp/BlockSchemaCompletionTest.php --filter 'test_missing_installation_identity|test_nested_helpers_variants_conditions|test_feature_grid_heading_and_icon_settings'
npm run build
```

## تصاویر و نمونه‌ها

| طرح | دسکتاپ | موبایل |
| --- | --- | --- |
| Editorial Grid | [۱۴۴۰](../storage/framework/testing/feature-grid-editorial-connected-v1/editorial_grid-white-1440.png) | [۳۹۰](../storage/framework/testing/feature-grid-editorial-connected-v1/editorial_grid-white-390.png) |
| Connected Grid | [۱۴۴۰](../storage/framework/testing/feature-grid-editorial-connected-v1/connected_grid-white-1440.png) | [۳۹۰](../storage/framework/testing/feature-grid-editorial-connected-v1/connected_grid-white-390.png) |

- [Editorial تیره](../storage/framework/testing/feature-grid-editorial-connected-v1/editorial_grid-dark-1440.png) و [Connected تیره](../storage/framework/testing/feature-grid-editorial-connected-v1/connected_grid-dark-390.png).
- انتخابگر هشت‌طرحی: [Page Builder](../storage/framework/testing/feature-grid-presets-v1/page-builder-presets.png) و [Template Editor](../storage/framework/testing/feature-grid-presets-v1/template-editor-presets.png).
- نمونه HTML: [چالش‌های ساخت](../storage/framework/testing/feature-grid-editorial-connected-v1/editorial_grid-white.html) و [مدل‌های قیمت‌گذاری](../storage/framework/testing/feature-grid-editorial-connected-v1/connected_grid-white.html)؛ مقصد Actionها صرفاً آزمایشی است.
- [اندازه‌گیری ۴۸ حالت](../storage/framework/testing/feature-grid-editorial-connected-v1/renderer-evidence.json).

تصاویر خروجی از Blade و CSS کامپایل‌شده واقعی‌اند؛ همین تصاویر دسکتاپ به Assetهای انتخابگر منتقل شده‌اند. تصاویر Inspector، snapshot آفلاین HTML واقعی پس از ذخیره و بازخوانی Livewire هستند؛ تب طراحی نمایش داده شده و منوها/نشانگرهای بارگذاری پنهان‌اند. viewport بلند برای ثبت تمام انتخابگر استفاده شده است. این تصاویر ادعای آزمون شبکه‌ای کامل پنل ندارند؛ ذخیره/بازخوانی و اعتبارسنجی جداگانه با Livewire آزموده شده‌اند. فایل‌های شواهد وابستگی Runtime ایجاد نمی‌کنند.
