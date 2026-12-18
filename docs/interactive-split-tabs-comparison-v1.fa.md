# Interactive Split Tabs و Comparison Layout

دو طرح با استفاده از بلوک‌های موجود اضافه شدند؛ بلوک، Registry موازی، جدول، Migration یا وابستگی تازه‌ای ساخته نشد. نمونه‌های آزمایشی از محتوای بخش‌های ۰۵ و ۰۶ فایل Concept 02 تهیه شده‌اند. صفحه عملیاتی، داده Production و استقرار تغییر نکرده‌اند.

## تصمیم معماری

| الگو | محل انتخاب در Inspector | قرارداد |
| --- | --- | --- |
| Interactive Split Tabs | محتوای تب‌بندی‌شده ← طراحی ← طرح آماده | `content_tabs` با `settings.design_preset = interactive_split_tabs`؛ Schema نسخه ۱ |
| Comparison Layout | کارت‌های قیمت‌گذاری و مقایسه ← طراحی ← طرح آماده | `pricing_cards` با `settings.design_preset = comparison_layout`؛ Schema نسخه ۲ موجود |

Content Tabs عنوان، توضیحات، شناسه پایدار، رسانه کتابخانه و دو Action هر پنل را دارد؛ همان قرارداد و Runtime حفظ شدند. طرح Split روی همان Blade و `content-tabs.js` موجود قرار گرفت. شماره‌ها از ترتیب جاری تولید می‌شوند و ذخیره نمی‌شوند. فهرست در ابتدای جهت متن و پنل در سمت مقابل با نسبت ۵/۷ قرار دارد. زیر ۱۰۲۴ پیکسل، کنترل‌ها به ردیف قابل پیمایش بالای پنل تبدیل می‌شوند؛ فاصله پنل با کنترل‌ها ۱۶ پیکسل است.

برای مقایسه، قرارداد `content.cards` در Pricing Cards از قبل شامل عنوان، فهرست `features` و Action مستقل بود؛ بنابراین بلوک جدید لازم نبود. طرح جدید دو ستون متصل با خطوط مشترک، بدون سایه و فاصله دارد و زیر ۷۶۸ پیکسل تک‌ستونی می‌شود. در صورت افزودن گروه‌های بیشتر، ردیف‌های بعدی همین شبکه تشکیل می‌شوند. قیمت و برجسته‌سازی در این طرح نمایش داده نمی‌شوند؛ مقدار ذخیره‌شده آن‌ها حفظ می‌شود. عنوان بلوک در پنل به «کارت‌های قیمت‌گذاری و مقایسه» گسترش یافت تا کاربرد جدید قابل پیدا کردن باشد؛ شناسه بلوک تغییر نکرد.

تنها افزوده محتوایی، فیلد اختیاری `content.cards.*.features.*.marker` با مقادیر `positive`، `negative`، `neutral` و `none` است. نبود یا نامعتبر بودن آن، کلیدی به JSON قدیمی اضافه نمی‌کند. نشانگرها به رنگ متکی نیستند و برای Screen Reader نام متنی دارند. متن‌ها escape می‌شوند؛ HTML، SVG خام یا JavaScript وارد قرارداد مقایسه نشده است. رسانه تب‌ها همچنان فقط با Media Picker و `media_id` موجود دریافت می‌شود.

## سازگاری

- انتخاب یا حذف Preset، محتوا، رسانه، Action، ترتیب، شناسه، قالب قبلی و تنظیمات دستی را بازنویسی نمی‌کند. کنترل‌های ناسازگار با طرح انتخاب‌شده مخفی می‌شوند و هنگام ذخیره حفظ می‌مانند. کلید Preset اختیاری و مقدار خارج از فهرست در فرم نامعتبر است.
- Content Tabs و Pricing Cards به همان Section Layout مشترک افزوده شدند؛ Spacing، Surface، Pattern، Width و محاسبات Full Bleed تکرار نشده‌اند. Wrapper داخلی فقط در مسیر انتخاب جدید اضافه می‌شود. نبود انتخاب جدید، markup و ظاهر پیشین را نگه می‌دارد.
- رنگ و فونت از تنظیمات سراسری می‌آیند؛ خوانایی زمینه تیره در scope جدید تنظیم شده است. Preview و Production همان Registry، Normalizer، Runtime، Blade و قواعد Action را دارند.
- انتخابگر تصویری قبلی Feature Grid به View مشترک منتقل شد؛ فایل قبلی نقش فراخوان سازگار را دارد و گزینه‌ها و تصاویر هشت طرح آن حفظ شدند.
- کنترلر JavaScript در این مرحله تغییر نکرد. تب‌ها بدون reload انتخاب می‌شوند؛ Up/Down در دسکتاپ، Left/Right مطابق جهت متن، Home/End و Enter/Space، Focus قابل مشاهده و کاهش حرکت از همان کنترلر/استایل موجود استفاده می‌کنند. بدون کنترلر، همه پنل‌ها و Actionها در HTML حاضر و لینک‌های انتخاب قابل استفاده‌اند.
- Schema Catalog و فراخوانی `get_block_schema` در MCP، هر دو Preset، نشانگرهای اختیاری و کنترل‌های مشترک سکشن را در هر دو ویرایشگر ارائه می‌کنند. سیاست امنیتی MCP تغییر نکرد.

## فایل‌های این مرحله

- `app/CMS/Blocks/ContentTabs/ContentTabsBlock.php` و `ContentTabsDataNormalizer.php`؛ `app/CMS/Blocks/Pricing/PricingCardsBlock.php` و `PricingCardsDataNormalizer.php`: معرفی طرح، فرم مشترک و کلیدهای اختیاری.
- `app/CMS/Blocks/Support/SectionLayout.php`، `resources/css/components/section-layout.css` و `app/CMS/Capabilities/BlockDesignMetadata.php`: گسترش همان زیرساخت و معرفی کاربردها.
- Bladeهای `content_tabs` و `pricing_cards`؛ فایل جدید `resources/views/partials/blocks/pricing-comparison.blade.php`.
- View جدید `resources/views/filament/forms/components/design-preset-options.blade.php` و فراخوان سازگار `feature-grid-design-presets.blade.php`.
- CSS جدید `resources/css/components/editorial-content-presets.css`، import در `app.css`، CSS کامپایل‌شده و manifest. فایل JavaScript تولیدشده نسبت به ابتدای این مرحله تغییر نکرد.
- دو PNG واقعی: `public/assets/design-presets/content-tabs/interactive_split_tabs.png` و `public/assets/design-presets/pricing-cards/comparison_layout.png`.
- تست‌های جدید `tests/Feature/EditorialContentPresetsTest.php` و `tests/Browser/EditorialContentPresetsBrowserTest.php`؛ Fixtureهای `EditorialPatternsExample.php`، `editorial-patterns-examples.json` و دو Blade ثابت پیشین در `tests/Fixtures/`.
- `tests/Feature/Mcp/BlockSchemaCompletionTest.php` و `tests/Feature/SectionLayoutTest.php`؛ تست قدیمیِ عدم پشتیبانی Content Tabs/Pricing از Section Layout با محدوده جدید به‌روز شد. همین گزارش نیز اضافه شد. تغییرات مراحل قبلی workspace حفظ شده‌اند.

## بررسی هدفمند

- ۲۹ تست Feature/Unit/MCP موفق در آخرین اجرای هر تست: قرارداد اختیاری، خروجی ثابت چهار قالب قدیمی، ذخیره/بازخوانی و reorder، حفظ داده‌های قیمت و چیدمان، بازگشت Preset، رسانه و Actionهای قبلی، سازگاری Section Layout و Interactive Steps، و کشف Schema از مسیر MCP. بررسی MCP محدود به سه تست مرتبط بود؛ مجموعه کامل اجرا نشد.
- پنج تست مرورگر موفق، مجموعاً ۱۷۰۸ assertion در آخرین اجرای هر تست: تست تعاملی جدید، Inspector جدید در هر دو ویرایشگر، دو رگرسیون Content Tabs/Pricing و انتخابگر هشت‌طرحی Feature Grid.
- ۱۰۸ حالت سکشن در شش عرض ۱۴۴۰، ۱۰۲۴، ۱۰۲۳، ۷۶۸، ۳۹۰ و ۳۲۰ و دو جهت اندازه‌گیری شد؛ شامل روشن/تیره، صفر/یک/ده گزینه، نمونه‌های تکراری مستقل، تصویر کتابخانه، سه فاصله و عرض، خطوط متصل و نبود سرریز. کمترین کنتراست متن نمونه‌ها ۴٫۹۳ بود. تغییر آزمایشی توکن‌های عرض، عنوان، رنگ اصلی و زمینه تیره در خروجی واقعی اعمال شد.
- کلیک واقعی، صفحه‌کلید، ARIA، یک کنترل در ترتیب Tab، HTML پیش از enhancement و `prefers-reduced-motion` بررسی شدند. آزمون دستی با Screen Reader انجام نشد. بررسی مرورگر محدود به Chrome محلی است.
- Build، قالب‌بندی PHP و `git diff --check` موفق. هشدارهای قبلی Browserslist و حجم chunk مربوط به `hero-dotted-surface` باقی‌اند. تست‌های داده SQLite حافظه‌ای و رسانه‌ها آزمایشی بودند.

```powershell
php -d memory_limit=512M vendor/bin/phpunit tests/Unit/ContentTabsDataNormalizerTest.php tests/Unit/PricingCardsDataNormalizerTest.php tests/Feature/ContentTabsBlockTest.php tests/Feature/PricingCardsPresentationTest.php tests/Feature/EditorialContentPresetsTest.php tests/Feature/SectionLayoutTest.php tests/Feature/InteractiveStepsTest.php
php -d memory_limit=512M vendor/bin/phpunit tests/Feature/Mcp/BlockSchemaCompletionTest.php --filter 'test_editorial_presets|test_nested_helpers_variants_conditions|test_feature_grid_heading_and_icon_settings'
php -d memory_limit=512M vendor/bin/phpunit tests/Browser/EditorialContentPresetsBrowserTest.php tests/Browser/ContentTabsBrowserTest.php tests/Browser/PricingCardsPresentationBrowserTest.php
php -d memory_limit=512M vendor/bin/phpunit tests/Browser/FeatureGridDesignPresetBrowserTest.php --filter test_both_real_editor_inspectors
npm run build
```

## تصاویر و نمونه

| طرح | دسکتاپ | موبایل |
| --- | --- | --- |
| Interactive Split Tabs | [۱۴۴۰](../storage/framework/testing/editorial-content-presets-v1/interactive_split_tabs-1440.png) | [۳۹۰](../storage/framework/testing/editorial-content-presets-v1/interactive_split_tabs-390.png) |
| Comparison Layout | [۱۴۴۰](../storage/framework/testing/editorial-content-presets-v1/comparison_layout-1440.png) | [۳۹۰](../storage/framework/testing/editorial-content-presets-v1/comparison_layout-390.png) |

- زمینه تیره: [Split Tabs](../storage/framework/testing/editorial-content-presets-v1/interactive_split_tabs-dark-1440.png) و [Comparison](../storage/framework/testing/editorial-content-presets-v1/comparison_layout-dark-390.png).
- Inspector تب‌ها: [Page Builder — طراحی](../storage/framework/testing/editorial-content-presets-v1/page-builder-content_tabs-design.png)، [محتوا](../storage/framework/testing/editorial-content-presets-v1/page-builder-content_tabs-content.png)، [Template Editor — طراحی](../storage/framework/testing/editorial-content-presets-v1/template-editor-content_tabs-design.png)، [محتوا](../storage/framework/testing/editorial-content-presets-v1/template-editor-content_tabs-content.png).
- Inspector مقایسه: [Page Builder — طراحی](../storage/framework/testing/editorial-content-presets-v1/page-builder-pricing_cards-design.png)، [محتوا](../storage/framework/testing/editorial-content-presets-v1/page-builder-pricing_cards-content.png)، [Template Editor — طراحی](../storage/framework/testing/editorial-content-presets-v1/template-editor-pricing_cards-design.png)، [محتوا](../storage/framework/testing/editorial-content-presets-v1/template-editor-pricing_cards-content.png).
- [نمونه HTML مستقل](../storage/framework/testing/editorial-content-presets-v1/examples.html) با کنترلر واقعی و حالت‌های آزمون؛ مقصد Actionها آزمایشی است.
- [اندازه‌گیری رندر](../storage/framework/testing/editorial-content-presets-v1/renderer-evidence.json).

تصاویر خروجی از Blade، CSS کامپایل‌شده و کنترلر واقعی تهیه شده‌اند؛ PNGهای معرفی طرح از همین خروجی دسکتاپ‌اند. تصاویر Inspector، snapshot آفلاین HTML واقعی پس از ذخیره و بازخوانی Livewire هستند؛ تب مربوط نمایش داده شده، منوها و نشانگرهای بارگذاری پنهان و مقدار ورودی‌های بومی از state ذخیره‌شده منعکس شده است. viewport بلند برای ثبت فرم استفاده شد. RichEditor و Media Picker جاوااسکریپتی در این snapshot راه‌اندازی نشده‌اند؛ تصاویر پنل ادعای آزمون شبکه‌ای کامل ندارند. ذخیره، بازخوانی و اعتبارسنجی جداگانه با Livewire آزموده شده‌اند. Fixtureها و فایل‌های شواهد وابستگی Runtime ایجاد نمی‌کنند.
