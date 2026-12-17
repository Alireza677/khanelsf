کاتالوگ اولیه Design Preset برای Feature Grid — ۲۰۲۶/۱۲/۱۷

این پوشه فقط خروجی بررسی است: چهار Variant موجود و دو ترکیب تنظیمات موجود. فایل‌های برنامه، Block، Variant، Migration و داده عملیاتی تغییر نکرده‌اند. `feature_cards` و `process_cards` فقط نام فایل نمونه‌اند و در CMS ثبت نشده‌اند.

از `index.html` برای مشاهده کاتالوگ و لینک تمام تصاویر، HTMLها و JSONها استفاده کنید. هر فایل HTML مستقل است و CSS، فونت فارسی و فونت آیکن را در خود دارد. تصویرهای دسکتاپ و موبایل از Chrome محلی و HTML واقعی گرفته شده‌اند؛ تصویرسازی یا بازسازی دستی کارت‌ها نیستند.

روش تولید و محدوده اعتبار

- همان `BlockRegistry`، Normalizer، View Composer، Runtime و Blade واقعی برنامه اجرا شدند.
- CSS از خروجی موجود `public/build/assets/app-CYHLpDZl.css` بارگذاری شد؛ هیچ Build جدیدی اجرا نشد. SHA-256 فایل در `catalog.json` ثبت شده است.
- رنگ‌ها، فونت و اندازه‌ها از پیش‌فرض سرویس‌های واقعی `SettingsService` و `SiteFontStyleResolver` در محیط آزمایشی گرفته شدند؛ تنظیمات سایت عملیاتی خوانده نشدند.
- فقط CSS پوسته سند برای عرض کانتینر و برچسب نمونه اضافه شده؛ هیچ selector کارت یا بلوک بازنویسی نشده است.
- محتوای یکسان هر شش نمونه: «از ایده تا نتیجه»، چهار آیتم شناخت نیاز، انتخاب مسیر، انجام کار و بررسی نتیجه؛ عنوان، متن، ترتیب، آیکن و CTA یکسان‌اند. منبع: `json/shared-content.json`.
- CTAها `custom_url` با مقدار `#` هستند؛ مقصد نمایشی‌اند و صفحه یا رکورد جدیدی ایجاد نشده است.
- دیتابیس به SQLite حافظه‌ای محدود شد؛ Migration اجرا نشد. در مرحله رندر نمونه‌ها صفر کوئری ثبت شد. فایل‌های JSON در CMS ذخیره یا منتشر نشده‌اند.
- عرض‌های تصویربرداری: دسکتاپ ۱۴۴۰ و موبایل ۳۹۰ پیکسل؛ جهت RTL؛ حداکثر عرض پوسته ۱۱۸۰ پیکسل با padding افقی ۱۶ پیکسل.
- برای هر خروجی، وجود چهار کارت، چهار CTA، بارگذاری فونت و نبود سرریز افقی بررسی شد. آزمون گسترده اجرا نشد. ادعایی درباره مرورگرهای دیگر یا تطبیق پیکسلی با طرح مرجع ارائه نمی‌شود.

فایل‌ها و تنظیمات دقیق

هر فایل `json/<name>.json` یک شیء کامل `{type, data}` دارد؛ شامل `content` یکسان و همه پیش‌فرض‌های نرمال‌شده `settings`، نسخه Schema و Template. `catalog.json` نیز ورودی تنظیمات، خروجی نرمال‌شده، محیط و اندازه‌گیری واقعی مرورگر را ثبت می‌کند. چهار نمونه پایه فقط `variant` را تغییر می‌دهند و باقی تنظیمات در پیش‌فرض فعلی باقی می‌مانند.

| نمونه | Variant پایه | تنظیمات ورودی | تصویر دسکتاپ | تصویر موبایل | JSON کامل |
| --- | --- | --- | --- | --- | --- |
| پیش‌فرض | `default` | `{"variant":"default"}` | `images/default-1440.png` | `images/default-390.png` | `json/default.json` |
| لیست آیکن | `icon_list` | `{"variant":"icon_list"}` | `images/icon_list-1440.png` | `images/icon_list-390.png` | `json/icon_list.json` |
| کارت افقی | `horizontal_cards` | `{"variant":"horizontal_cards"}` | `images/horizontal_cards-1440.png` | `images/horizontal_cards-390.png` | `json/horizontal_cards.json` |
| بنتو | `bento_grid` | `{"variant":"bento_grid"}` | `images/bento_grid-1440.png` | `images/bento_grid-390.png` | `json/bento_grid.json` |
| Feature Cards | `default` | تنظیمات زیر | `images/feature_cards-1440.png` | `images/feature_cards-390.png` | `json/feature_cards.json` |
| Process Cards | `horizontal_cards` | تنظیمات زیر | `images/process_cards-1440.png` | `images/process_cards-390.png` | `json/process_cards.json` |

تنظیمات دقیق Feature Cards:

```json
{
  "variant": "default",
  "heading_alignment": "center",
  "icon_size": 32,
  "columns_desktop": 2,
  "columns_tablet": 2,
  "columns_mobile": 1,
  "card_height": "equal_height",
  "incomplete_row_alignment": "center",
  "gap": 24,
  "card_padding": 24,
  "card_background_color": "#ffffff",
  "cta_style": "text_link",
  "cta_separator": true,
  "cta_position": "bottom"
}
```

تنظیمات دقیق Process Cards:

```json
{
  "variant": "horizontal_cards",
  "heading_alignment": "center",
  "icon_size": 32,
  "columns_desktop": 2,
  "columns_tablet": 2,
  "columns_mobile": 1,
  "card_height": "equal_height",
  "incomplete_row_alignment": "center",
  "gap": 24,
  "card_padding": 24,
  "card_background_color": "#f8fafc",
  "show_numbers": true,
  "icon_number_layout": "row",
  "number_size": 48,
  "number_color": "#64748b",
  "number_background_color": "transparent",
  "cta_style": "text_link",
  "cta_separator": true,
  "cta_position": "bottom"
}
```

محدودیت‌های هر طرح

| نمونه | محدودیت فعلی |
| --- | --- |
| `default` | رسانه بالای محتوا، عنوان وسط و توضیح راست‌چین؛ بدون تنظیم مستقل تراز متن کارت. در نمونه چهارآیتمی دسکتاپ، سه کارت در ردیف اول و یک کارت وسط ردیف دوم قرار می‌گیرد. شماره‌گذاری این Variant رندر نمی‌شود. |
| `icon_list` | زمینه پایه شفاف و بدون قاب و سایه؛ رسانه کنار متن است. مسیر قدیمی بدون تنظیم Layout جدید RTL ثابت دارد. عنوان کارت همچنان وسط است؛ انتخاب طرح تراز جداگانه‌ای برای متن کارت فراهم نمی‌کند. |
| `horizontal_cards` | رسانه در کنار متن است؛ موبایل همیشه تک‌ستونی می‌شود. در نمونه پایه شماره‌گذاری خاموش است. تنظیم زمینه هر آیتم Bento در این Variant اثر ندارد. |
| `bento_grid` | اندازه و موقعیت کارت‌ها دستی نیست؛ الگو با `nth-child` و ترتیب آیتم تعیین می‌شود. حداکثر دو کارت در ردیف، تبلت متقارن و موبایل تک‌ستونی است. در این نمونه همه زمینه‌ها پیش‌فرض‌اند تا محتوای مقایسه یکسان بماند. |
| Feature Cards | با همین تنظیمات فعلی دقیقاً رندر شده است. تراز عنوان کارت وسط و توضیح از ابتدای متن است؛ رنگ حاشیه، شدت سایه، تراز اختصاصی متن و شعاع مستقل کارت فیلد جداگانه ندارند. ارتفاع برابر فقط داخل هر ردیف برقرار است. |
| Process Cards | با همین تنظیمات فعلی دقیقاً رندر شده است. شماره‌ها از ترتیب نمایش و از ۱ تولید می‌شوند؛ شماره دلخواه، شروع سفارشی، پیشوند و خط اتصال مراحل وجود ندارد. چیدمان `row` فقط برای کارت دارای آیکن و فاقد تصویر/ویدئو فعال می‌شود؛ جایگزینی آیکن با تصویر همان آرایش بالا را حفظ نمی‌کند. |

نتیجه بررسی Feature Cards و Process Cards

برای دو ظاهر نمایش‌داده‌شده، تغییر Presentation لازم نیست. Feature Cards از کارت عمودی `default` با دو ستون، فاصله و padding مشخص، لینک متنی و جداکننده ساخته شده است. Process Cards از `horizontal_cards` با `show_numbers=true` و `icon_number_layout=row` ساخته شده و مرورگر شماره‌های ۱ تا ۴، چهار لینک متنی و چهار جداکننده را ثبت کرده است.

این دو عنوان به‌تنهایی مشخصات تصویری یکتایی ندارند و مرجع تصویری جداگانه‌ای ارائه نشده است؛ نتیجه بالا درباره همین نمونه‌های قابل مشاهده است. موارد خارج از کنترل‌های فعلی مانند خط اتصال مراحل یا شماره سفارشی با JSON فعلی قابل ایجاد نیستند و برای افزودن آن‌ها تغییر در Presentation لازم خواهد بود؛ چنین تغییری انجام نشده است.

مسیرهای سورس مورد استفاده

- `app/CMS/Blocks/FeatureGrid/FeatureGridBlock.php` — کنترل‌های مجاز فرم.
- `app/CMS/Blocks/FeatureGrid/FeatureGridDataNormalizer.php` — قرارداد و پیش‌فرض‌های JSON.
- `app/CMS/Blocks/FeatureGrid/FeatureGridRuntime.php` — آماده‌سازی داده و ستون‌ها.
- `app/Providers/BlockServiceProvider.php` — View Composer واقعی.
- `resources/views/partials/blocks/feature_grid.blade.php` — Renderer بخش.
- `resources/views/partials/blocks/feature-grid/cards.blade.php` — دو Variant قدیمی.
- `resources/views/partials/blocks/feature-grid/presentation-cards.blade.php` — افقی، Bento و شماره‌گذاری.
- `resources/views/partials/blocks/feature-grid/cta.blade.php` — لینک متنی و جداکننده.
- `resources/views/partials/blocks/_feature_grid_full_bleed.blade.php` — اندازه‌گیری واکنش‌گرا.
- `resources/css/app.css` — قواعد طراحی؛ خروجی کامپایل‌شده موجود با Manifest انتخاب شده است.

تولید مجدد محلی از ریشه پروژه، بدون Build یا Migration:

```powershell
php output/design-preset-catalog/render-catalog.php
```

این دستور فقط فایل‌های همین پوشه را تولید/بازنویسی می‌کند؛ پیش‌فرض مسیر Chrome در اسکریپت موجود است و با `CHROME_PATH` قابل تعیین است. شناسه بلوک داخل JSONها صرفاً آزمایشی و بین نمونه‌ها مشترک است؛ فایل‌ها نمونه‌های مستقل‌اند و برای واردکردن هم‌زمان در یک سند آماده نشده‌اند.
