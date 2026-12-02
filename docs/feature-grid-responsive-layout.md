# تنظیمات Responsive Layout بلوک Feature Grid

تاریخ: ۲۰۲۶-۱۲-۰۲

این تغییر همان بلوک `feature_grid` را برای همه سایت‌ها توسعه می‌دهد. بلوک، Template، قرارداد محتوا یا Action جدیدی ایجاد نشده و migration دیتابیس لازم نیست.

## نتیجه بررسی سورس

| مسیر | رفتار پیشین و نتیجه بررسی |
| --- | --- |
| `app/CMS/Blocks/FeatureGrid/FeatureGridBlock.php` | تعریف مشترک فرم Page Builder و Template Editor؛ تنظیمات ظاهری در `settings` هستند و Inspector آن‌ها را در تب طراحی قرار می‌دهد. |
| `app/CMS/Blocks/FeatureGrid/FeatureGridDataNormalizer.php` | تبدیل داده تخت قدیمی و داده canonical؛ نرمال‌سازی محتوا، رسانه و Action بدون کوئری. |
| `app/CMS/Blocks/FeatureGrid/FeatureGridRuntime.php` | مسیر مشترک Preview و Production؛ دریافت Static/Dynamic، حل رسانه و Action، محاسبه محدودیت دریافت رکوردهای Dynamic. |
| `resources/views/partials/blocks/feature_grid.blade.php` و `feature-grid/cards.blade.php` | Renderer بخش و کارت مشترک؛ partial کارت در آرشیو ویدئو نیز استفاده می‌شود و نبود کلیدهای جدید در آن پشتیبانی شده است. |
| `resources/views/partials/blocks/_feature_grid_full_bleed.blade.php` | اندازه‌گیری عرض بخش و کانتینر با ResizeObserver؛ اندازه‌گیری ستون‌های جدید در همین مسیر خصوصی بلوک توسعه یافته است. |
| `resources/css/app.css` | Static پیش‌فرض سه ستون، سپس دو و یک؛ Icon List دو ستون و سپس یک ستون. چیدمان Flex و تراز ردیف ناقص وسط بود. |
| `resources/css/components/product-standard.css` | نمایش محصول برای Icon List از CSS Grid با پیش‌فرض ۴/۲/۱ و فاصله `.85rem` استفاده می‌کند. مسیر قدیمی آن حفظ شده است. |

تنظیمات موجود Dynamic شامل `dynamic_grid_width` با پیش‌فرض ۱۱۸۰ و `dynamic_item_width` با پیش‌فرض ۲۸۰ پیکسل‌اند. اولی سقف عرض شبکه و دومی حداقل عرض ترجیحی است، نه عرض ثابت کارت. `dynamic_rows` و `dynamic_columns` همراه محدودیت عرض، تعداد رکوردهای دریافت‌شده برای نوشته‌ها و پروژه‌ها را مشخص می‌کنند. تعداد ویدئوها همچنان با `video_limit` مشخص می‌شود.

فاصله پیشین عمومی کارت‌ها `1rem`، padding کارت معمولی `1.25rem` و padding لیست `.75rem 0` بود. ارتفاع ثابت روی خود کارت وجود نداشت. منابع فضای خالی عبارت بودند از:

- کشیده‌شدن کارت‌ها تا بلندترین کارت همان ردیف با `align-items: stretch`؛
- رشد توضیحات با Flex و `margin-top: auto` روی Action؛
- رزرو حداقل دو خط برای عنوان با `min-height: 2lh`؛
- فاصله پایین توضیحات، حتی در کارت فاقد Action.

در مسیر جدید، رزرو دو خط عنوان حذف شده، توضیح انتهایی فاصله اضافی ندارد و حالت `auto` رشد توضیحات و چسبیدن اجباری Action به پایین را غیرفعال می‌کند. در `equal_height` فضای ناشی از اختلاف واقعی محتوای کارت‌های همان ردیف طبیعی است؛ هیچ ارتفاع سراسری برای همه ردیف‌ها تحمیل نمی‌شود.

## قرارداد ذخیره‌سازی

همه فیلدهای جدید اختیاری و فقط در `data.settings` هستند. نبود مقدار، مقدار خالی و مقدار نامعتبر به `null` تبدیل می‌شود. عدد صحیح معتبرِ خارج از بازه به نزدیک‌ترین حد محدود می‌شود. مقدار صفر برای فاصله‌ها معتبر است.

| کلید در `settings` | مقادیر مجاز | کاربرد |
| --- | --- | --- |
| `columns_desktop` | `null` یا عدد صحیح ۱ تا ۶ | تعداد ستون در viewport بیش از ۹۰۰ پیکسل |
| `columns_tablet` | `null` یا عدد صحیح ۱ تا ۴ | تعداد ستون در viewport ۵۶۱ تا ۹۰۰ پیکسل |
| `columns_mobile` | `null` یا عدد صحیح ۱ تا ۲ | تعداد ستون در viewport تا ۵۶۰ پیکسل |
| `card_height` | `null`, `equal_height`, `auto` | ارتفاع برابر در هر ردیف یا ارتفاع مستقل بر اساس محتوا |
| `incomplete_row_alignment` | `null`, `start`, `center`, `end` | تراز منطقی ردیف ناقص با رعایت جهت کانتینر |
| `gap` | `null` یا عدد صحیح ۰ تا ۹۶ | فاصله افقی و عمودی کارت‌ها بر حسب پیکسل |
| `card_padding` | `null` یا عدد صحیح ۰ تا ۹۶ | padding چهار طرف کارت بر حسب پیکسل |

نمونه:

```json
{
  "settings": {
    "columns_desktop": 4,
    "columns_tablet": 2,
    "columns_mobile": 1,
    "card_height": "auto",
    "incomplete_row_alignment": "start",
    "gap": 20,
    "card_padding": 16
  }
}
```

اگر همه فیلدهای جدید `null` باشند، مسیر CSS قبلی فعال می‌ماند. انتخاب هر فیلد، مسیر طراحی واکنش‌گرای مشترک را فعال می‌کند. در این مسیر، ستون‌های تعیین‌نشده پیش‌فرض ۳/۲/۱ برای کارت معمولی، ۲/۲/۱ برای Icon List و ۴/۲/۱ برای Icon List در نمایش محصول دارند. ارتفاع پیش‌فرض برابر در ردیف و تراز پیش‌فرض وسط است؛ padding تعیین‌نشده از ظاهر موجود همان قالب گرفته می‌شود.

تنظیمات محتوایی Static/Dynamic، ترتیب آیتم‌ها، تصویر، آیکون، متن و Action بدون تغییر باقی می‌مانند. `schema_version` همچنان ۱ است؛ افزودن تنظیمات nullable به migration محتوایی نیاز ندارد. فیلد قدیمی `settings.alignment` که مقادیر `left/center` دارد، برای تراز ردیف ناقص بازتعریف نشده و به‌عنوان داده قدیمی حفظ می‌شود. نام‌گذاری `columns_desktop/tablet` نیز از نام‌گذاری شبکه موجود در CMS پیروی می‌کند.

## محاسبه و رندر

- یک مسیر طراحی برای همه منابع وجود دارد. ستون‌های نمایشی جدید تعداد رکوردهای Dynamic را تغییر نمی‌دهند؛ تنظیمات قدیمی دریافت رکوردها حفظ شده‌اند و برچسب فرم این تفاوت را توضیح می‌دهد.
- متغیر موجود `--feature-grid-gap` برای فاصله استفاده شده است. `dynamic_grid_width` و `dynamic_item_width` موجود همچنان برای سقف عرض شبکه و حداقل عرض ترجیحی Dynamic استفاده می‌شوند؛ قرارداد موازی برای آن‌ها ساخته نشده است.
- عرض کارت از `(عرض کانتینر − مجموع gapها) / تعداد ستون مؤثر` به دست می‌آید. کارت `flex-grow` ندارد؛ تعداد آیتم‌ها و ناقص‌بودن ردیف، عرض کارت را تغییر نمی‌دهند.
- تعداد ستون مؤثر از تعداد انتخاب‌شده و تعداد قابل‌جاگیری در کانتینر کوچک‌تر است. حداقل ترجیحی کارت معمولی `10rem` است و با padding بزرگ افزایش می‌یابد. Dynamic علاوه بر این، حداقل عرض ترجیحی موجود خود را رعایت می‌کند. اگر کانتینر از حداقل باریک‌تر باشد، یک ستون با عرض کانتینر نمایش داده می‌شود.
- ResizeObserver موجودِ Renderer، عرض کانتینر، gap و حداقل عرض حل‌شده توسط CSS را می‌خواند و ستون مؤثر را محاسبه می‌کند. این مسیر به تقسیم واحدهای طول در CSSهای جدید وابسته نیست. fallback CSS پیش از اجرای اسکریپت نیز عرض کارت را به کانتینر محدود می‌کند؛ پرشدن دقیق عرض در حالت کاهش ستون‌ها با اندازه‌گیری انجام می‌شود.
- حالت برابر از Flex stretch هر ردیف استفاده می‌کند؛ حالت auto از `flex-start`. هیچ اندازه‌گیری یا ارتفاع ثابت جاوااسکریپتی برای کارت‌ها اضافه نشده است.
- جهت از کانتینر به ارث می‌رسد و `start/end` و تراز متن به‌صورت منطقی اعمال می‌شوند. متن بلند و Action می‌شکنند و رسانه در عرض کارت محدود می‌ماند.
- استایل‌های جدید به `block-feature-grid--custom-layout` محدودند. اندازه‌گیری Grid نیز فقط برای بلوک‌های دارای تنظیمات جدید فعال می‌شود.

## Backward Compatibility

- Normalizer همچنان بدون کوئری و idempotent است؛ تست داده تخت، canonical، نامعتبر و نرمال‌سازی مجدد وجود دارد.
- فیلدهای فرم default غیرخالی ندارند. بازکردن و ذخیره بلوک قدیمی، مسیر جدید را خودکار فعال نمی‌کند.
- چرخه بازکردن، ذخیره، تنظیم طراحی، بازخوانی و پاک‌کردن تنظیمات در هر دو ویرایشگر و با هر دو مقدار `cms.hero_v2_editor` بررسی شده است. پاک‌کردن تنظیمات، payload canonical پیش از تغییر طراحی را دقیقاً برمی‌گرداند.
- Renderer، Action Foundation، Block Foundation و Template Runtime عمومی تغییر نکرده‌اند؛ فقط Renderer خصوصی همین بلوک توسعه یافته است.
- آرشیو ویدئو که partial کارت را با قرارداد محدودتر فراخوانی می‌کند، با نبود کلیدهای جدید کار می‌کند.

## اعتبارسنجی

آزمون مرورگر از Blade واقعی و CSS خروجی production استفاده می‌کند. ۱۴۳ fixture در ۸ عرض ۱۴۴۰، ۱۰۲۴، ۹۰۰، ۷۶۸، ۶۴۰، ۵۶۰، ۳۷۵ و ۳۲۰ پیکسل و هر دو جهت RTL/LTR بررسی می‌شوند؛ در مجموع ۲۲۸۸ ترکیب fixture و viewport/جهت.

پوشش شامل ۱ تا ۷ کارت، متن کوتاه و بلند و بدون فاصله، وجود و نبود آیکون، تصویر، وجود و نبود Action، حالت‌های عادی/Icon List/محصول، Dynamic واقعی نوشته‌ها، همه تعداد ستون‌های مجاز، gap و padding صفر و ۹۶، تنظیمات جزئی و کانتینر باریک دسکتاپ است. هندسه واقعی عرض، فاصله، تراز هر ردیف، برابری ارتفاع با بلندترین کارت همان ردیف و نبود سرریز کارت، Grid و صفحه assert می‌شود. اجرای واقعی مرورگر با Chrome انجام شده است؛ Safari و Firefox در این اجرا بررسی نشده‌اند.

دستورهای اجرا:

```powershell
php -d memory_limit=512M vendor/bin/phpunit tests/Unit/FeatureGridDataNormalizerTest.php tests/Unit/FeatureGridLegacyActionAdapterTest.php tests/Unit/BlockEditorHydratorTest.php tests/Unit/BlockEditorSaveManagerTest.php tests/Unit/BlockInspectorTabsTest.php tests/Feature/FeatureGridLayoutTest.php tests/Feature/FeatureGridActionMigrationTest.php tests/Feature/FeatureGridVideoTest.php tests/Feature/BlockEditorHydratorIntegrationTest.php tests/Feature/ProductBlocksFoundationTest.php tests/Feature/HorizontalOverflowContractTest.php
php -d memory_limit=512M vendor/bin/phpunit tests/Browser/FeatureGridLayoutBrowserTest.php
node --test tests/js/feature-grid-videos.test.mjs tests/js/product-standard.test.mjs
npm run build
```

مجموعه هدفمند PHP شامل ۶۶ تست، آزمون مرورگر شامل ۱ تست با ۱۶ بررسی مجموعه سناریوها، و مجموعه JavaScript شامل ۷ تست است. بررسی سبک PHP با Pint و `git diff --check` نیز اجرا شده‌اند. تست‌های فرم Filament با سقف حافظه ۵۱۲ مگابایت اجرا شدند؛ سقف محلی ۱۲۸ مگابایت برای اجرای گسترده کافی نبود.

در اجرای گسترده‌تر ۱۷ تست دیگر نیز بررسی شدند. پنج شکست زیر با اجرای همان تست‌ها روی سورس `HEAD` پیش از تغییر بازتولید شدند و خارج از دامنه این تغییر باقی ماندند:

| تست | علت شکست موجود |
| --- | --- |
| `BlockFoundationTest::test_registry_resolves_the_explicit_hero_definition_and_metadata` | فهرست مورد انتظار رجیستری با بلوک‌های فعلی یکسان نیست. |
| `BlockFoundationTest::test_page_builder_keeps_the_current_hero_block_schema_and_data_shape` | انتظار فیلد تخت قدیمی `title` در Hero. |
| `BlockFoundationTest::test_template_builder_keeps_the_current_hero_block_schema` | انتظار فیلد تخت قدیمی `title` در Hero. |
| `BlockBuilderEditorTest::test_registered_static_and_dynamic_blocks_render_as_canvas_cards_with_inspectors` | انتظار markup قدیمی `<small>hero</small>`. |
| `ServiceBlocksTemplateRuntimeTest::test_visual_project_cards_keep_one_two_three_and_five_items_in_the_same_grid` | انتظار نبود کوئری، در حالی که رابطه `media_usages` پروژه کوئری دارد. |

تست قدیمی پاک‌سازی Rich Text به‌جای ممنوع‌کردن هر `<script>` در کل خروجی بخش، اکنون payload مخرب و نبود script داخل توضیحات کارت را بررسی می‌کند؛ بخش از قبل یک script معتبر برای full bleed داشته است.

Build موفق است. هشدارهای غیرمسدودکننده درباره قدیمی‌بودن دیتای Browserslist و chunk موجود `hero-dotted-surface` با اندازه بیش از ۵۰۰ کیلوبایت باقی‌اند.

## فایل‌های تغییرکرده

1. `app/CMS/Blocks/FeatureGrid/FeatureGridBlock.php` — فرم طراحی مشترک و توضیح تنظیمات قدیمی Dynamic.
2. `app/CMS/Blocks/FeatureGrid/FeatureGridDataNormalizer.php` — تنظیمات nullable و معتبرسازی بازه‌ها.
3. `app/CMS/Blocks/FeatureGrid/FeatureGridRuntime.php` — آماده‌سازی presentation مشترک و CSS variables.
4. `resources/views/partials/blocks/feature_grid.blade.php` — scope اختیاری طراحی.
5. `resources/views/partials/blocks/feature-grid/cards.blade.php` — حالت responsive و ارتفاع/padding؛ سازگاری آرشیو ویدئو.
6. `resources/views/partials/blocks/_feature_grid_full_bleed.blade.php` — اندازه‌گیری ستون‌های قابل‌جاگیری با Observer موجود.
7. `resources/css/app.css` — عرض محاسباتی، ارتفاع، تراز، فاصله، محدودسازی رسانه و حذف فضای غیرضروری در مسیر جدید.
8. `resources/css/components/product-standard.css` — معرفی gap موجود با متغیر مشترک، با حفظ مقدار قبلی.
9. `tests/Unit/FeatureGridDataNormalizerTest.php` — null، صفر، بازه‌ها، داده نامعتبر و idempotence.
10. `tests/Feature/FeatureGridLayoutTest.php` — فرم، ذخیره/بازخوانی/پاک‌کردن، Preview/Production و تعداد رکورد Dynamic.
11. `tests/Browser/FeatureGridLayoutBrowserTest.php` — اعتبارسنجی هندسی responsive در مرورگر.
12. `tests/Feature/FeatureGridActionMigrationTest.php` — اصلاح scope بررسی امنیت Rich Text.
13. `docs/feature-grid-responsive-layout.md` — این گزارش و قرارداد.

خروجی build در `public/build` و اسکرین‌شات‌ها و گزارش‌های اجرایی در `storage/framework/testing` تولید می‌شوند و طبق `.gitignore` جزو تغییرات سورس نیستند.
