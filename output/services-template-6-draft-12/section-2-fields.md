# استخراج MCP: سکشن دوم آرشیو خدمات خانه LSF

قالب مبنا: ۶؛ پیش‌نویس مستقل: ۱۲. هر شش بلوک با شناسه، محتوا و تنظیمات عیناً حفظ شده‌اند. قالب ۶ همچنان فعال و منتشرشده است.

Preview: https://khanelsf.ir/admin/preview/templates/12 (نیازمند نشست فعال مدیر)

بلوک سکشن دوم: `01M2HHVYEFQAVA97PXGD1X9CAV` — `feature_grid` نسخهٔ ۱؛ قالب رندر `default`.

عنوان فعلی: چرا بیشتر پروژه‌های ساختمانی دچار کسری بودجه و تاخیر می‌شوند؟

حالت فعلی: static، چیدمان icon_list، ستون‌های دسکتاپ/تبلت/موبایل ۴/۴/۱، عنوان h2، پس‌زمینه default.

Schema دریافتی complete است. فایل section-2-schema.json پاسخ کامل MCP، شامل قواعد، شروط، پیش‌فرض‌ها، قراردادهای مرجع و درخت‌های توصیفی را نگه می‌دارد. این درخت‌ها اجرا نشده‌اند و جای اعتبارسنجی سمت سرور را نمی‌گیرند.

## فیلدها و تنظیمات

مسیرها نسبت به data همین بلوک هستند. * به هر کارت یا ردیف اشاره می‌کند. «ثبت نشده» با null تفاوت دارد؛ هیچ پیش‌فرضی به نسخهٔ فعلی اضافه نشده است. فیلدهای پنهان، کنترل طراحیِ نمایان در ویرایشگر نیستند.

| مسیر | عنوان | نوع | مقدار ذخیره‌شده | گزینه‌ها | حدود | نمایش |
| --- | --- | --- | --- | --- | --- | --- |
| `block_id` | — | string | "01M2HHVYEFQAVA97PXGD1X9CAV" | — | — | داخلی/پنهان |
| `schema_version` | — | integer | 1 | — | — | داخلی/پنهان |
| `template` | قالب | string | "default" | default | — | داخلی/پنهان |
| `settings.variant` | نوع چیدمان | string | "icon_list" | default، icon_list، horizontal_cards، bento_grid | — | نمایان |
| `settings.show_numbers` | شماره‌گذاری کارت‌ها | boolean | ثبت نشده | — | — | مشروط |
| `settings.section_background` | پس‌زمینه بخش | string | "default" | default، muted، dark | — | نمایان |
| `settings.alignment` | — | string | "center" | — | — | داخلی/پنهان |
| `settings.columns_desktop` | ستون‌های دسکتاپ | integer | 4 | 1، 2، 3، 4، 5، 6 | — | نمایان |
| `settings.columns_tablet` | ستون‌های تبلت | integer | 4 | 1، 2، 3، 4 | — | نمایان |
| `settings.columns_mobile` | ستون‌های موبایل | integer | 1 | 1، 2 | — | نمایان |
| `settings.card_height` | ارتفاع کارت‌ها | string | null | equal_height، auto | — | نمایان |
| `settings.incomplete_row_alignment` | تراز ردیف ناقص | string | null | start، center، end | — | نمایان |
| `settings.gap` | فاصله بین کارت‌ها | integer | null | — | min=0، max=96 | نمایان |
| `settings.card_padding` | فاصله داخلی کارت‌ها | integer | null | — | min=0، max=96 | نمایان |
| `settings.eyebrow` | برچسب بالای عنوان | string | null | — | max_length=255 | نمایان |
| `content.section_title` | عنوان بخش | string | "چرا بیشتر پروژه‌های ساختمانی دچار کسری بودجه و تاخیر می‌شوند؟" | — | max_length=255 | نمایان |
| `settings.heading_tag` | سطح عنوان | string | "h2" | h1، h2، h3 | — | نمایان |
| `content.section_description` | توضیحات بخش | string | "<p dir=\"rtl\">در سیستم سنتی ساخت و ساز و مهندسی، کارفرمایان معمولاً با ۴ دردسر تکراری روبرو هستند:&nbsp;</p>" | — | — | نمایان |
| `content.items_mode` | نوع موارد | string | "static" | static، dynamic | — | نمایان |
| `content.dynamic_source` | منبع پویا | string | "posts" | posts، projects، videos | — | مشروط |
| `content.video_category_id` | دسته‌بندی ویدئوها | string | null | — | — | مشروط |
| `settings.video_limit` | تعداد ویدئوها | integer | 6 | — | min=1، max=72 | مشروط |
| `content.video_sort` | ترتیب ویدئوها | string | "newest" | newest، oldest، manual | — | مشروط |
| `settings.dynamic_rows` | تعداد ردیف | number | 1 | — | min=1، max=6 | مشروط |
| `settings.dynamic_columns` | Requested columns for fetching items | number | 3 | — | min=1، max=12 | مشروط |
| `settings.dynamic_grid_width` | عرض شبکه | number | 1180 | — | min=240، max=2400 | مشروط |
| `settings.dynamic_item_width` | حداقل عرض هر مورد | number | 280 | — | min=120، max=800 | مشروط |
| `content.dynamic_button_label` | متن پیش‌فرض دکمه | string | "مشاهده بیشتر" | — | max_length=255 | مشروط |
| `content.dynamic_button_overrides` | متن اختصاصی دکمه‌ها | array | [] | — | — | مشروط |
| `content.dynamic_button_overrides.*.record_id` | نوشته / پروژه | string | ثبت نشده | — | — | مشروط |
| `content.dynamic_button_overrides.*.button_label` | متن دکمه | string | ثبت نشده | — | max_length=255 | مشروط |
| `content.items` | موارد | array | در section-2-current.json | — | — | مشروط |
| `content.items.*.card_background` | پس‌زمینه کارت | string | ثبت نشده | default، muted، dark | — | مشروط |
| `content.items.*.media_id` | — | integer | ثبت نشده | — | — | داخلی/پنهان |
| `content.items.*.media_type` | Media type | string | "image" / "image" / "image" / "image" | image، video | — | مشروط |
| `content.items.*.video_id` | ویدئو از کتابخانه | integer | null / null / null / null | — | — | مشروط |
| `content.items.*.video_text_mode` | عنوان و توضیحات کارت | string | "dynamic" / "dynamic" / "dynamic" / "dynamic" | dynamic، custom | — | مشروط |
| `content.items.*.title` | عنوان | string | "برآوردهای مالی غیرواقعی" / "دوباره‌کاری‌های هزینه‌بر" / "تأخیر در تحویل نقشه‌ها و مجوزها" / "پرت سنگین مصالح" | — | max_length=255 | مشروط |
| `content.items.*.icon` | آیکن | string | "icon-bitcoin-convert" / "icon-back-square" / "icon-clock" / "icon-trash" | — | — | مشروط |
| `content.items.*.icon_size` | اندازه آیکن | number | 40 / null / null / null | — | min=1، max=240 | مشروط |
| `content.items.*.image` | تصویر | string | null / null / null / null | — | — | مشروط |
| `content.items.*.image_width_value` | عرض | number | null / null / null / null | — | min=0 | مشروط |
| `content.items.*.image_width_unit` | واحد عرض | string | "%" / "%" / "%" / "%" | %، px | — | مشروط |
| `content.items.*.image_height_value` | ارتفاع | number | null / null / null / null | — | min=0 | مشروط |
| `content.items.*.image_height_unit` | واحد ارتفاع | string | "px" / "px" / "px" / "px" | %، px | — | مشروط |
| `content.items.*.image_fit` | نحوه قرارگیری تصویر | string | "normal" / "normal" / "normal" / "normal" | normal، cover، contain | — | مشروط |
| `content.items.*.image_mobile_width_value` | عرض | number | null / null / null / null | — | min=0 | مشروط |
| `content.items.*.image_mobile_width_unit` | واحد عرض | string | "%" / "%" / "%" / "%" | %، px | — | مشروط |
| `content.items.*.image_mobile_height_value` | ارتفاع | number | null / null / null / null | — | min=0 | مشروط |
| `content.items.*.image_mobile_height_unit` | واحد ارتفاع | string | "px" / "px" / "px" / "px" | %، px | — | مشروط |
| `content.items.*.image_mobile_fit` | نحوه قرارگیری تصویر | string | "normal" / "normal" / "normal" / "normal" | normal، cover، contain | — | مشروط |
| `content.items.*.description` | توضیحات | string | در section-2-current.json | — | — | مشروط |
| `content.items.*.button_label` | متن دکمه | string | null / null / null / null | — | max_length=255 | مشروط |
| `content.items.*.action` | مقصد دکمه | object | null / null / null / null | custom_url، page، project، product، service، form، anchor، email، phone | — | مشروط |
| `content.items.*.action.schema_version` | — | integer | ثبت نشده | — | — | داخلی/پنهان |
| `content.items.*.action.type` | نوع مقصد | string | ثبت نشده | custom_url، page، project، product، service، form، anchor، email، phone | — | نمایان |
| `content.items.*.action.reference_id` | {"expression":"e27e5d791a38794a9"} | integer | ثبت نشده | — | — | مشروط |
| `content.items.*.action.value` | {"expression":"e9dade20adeb4b2af"} | string | ثبت نشده | — | — | مشروط |
| `content.items.*.action.display` | نحوه نمایش فرم | string | ثبت نشده | modal، page | — | مشروط |
| `content.items.*.action.open_in_new_tab` | بازکردن در تب جدید | boolean | ثبت نشده | — | — | مشروط |

## شروط مهم

- show_numbers فقط در horizontal_cards نمایش داده می‌شود.
- card_background هر کارت فقط در bento_grid نمایش داده می‌شود.
- items و تنظیمات هر کارت متعلق به حالت static هستند.
- dynamic_source و تنظیمات شبکهٔ پویا متعلق به حالت dynamic هستند؛ منبع posts، projects یا videos است.
- تنظیمات دسته، تعداد و مرتب‌سازی ویدئو برای منبع پویا از نوع videos هستند؛ تنظیم تعداد ردیف و متن دکمهٔ رکوردها برای posts/projects است.
- برای کارت ویدئو، video_text_mode مشخص می‌کند عنوان و توضیح از منبع بیایند یا دستی باشند.
- ابعاد تصویر دسکتاپ و موبایل برای کارت دارای رسانهٔ غیر ویدئویی است.
- در Action، reference_id برای page/project/product/service/form و value برای custom_url/anchor/email/phone استفاده می‌شود. display برای فرم modal یا page است؛ تب جدید فقط برای انواع مجاز لینک است.
- سایر شروط required_when، options_source و visibility با شناسه و تعریف کامل در JSON اصلی موجودند.

## یادداشت اعتبارسنجی

ساخت کپی از قالب منتشرشده موفق بود و بازخوانی، برابری کامل بلوک‌ها را تأیید کرد. فراخوانی validate_template روی Draft در مسیر blocks.0.data.content.description با خطای پالایش HTML فعلی Hero متوقف شد. Hero تغییر داده نشده است. این خطا ممکن است مانع ویرایش بعدی Draft شود؛ آماده‌بودن ویرایش همهٔ بخش‌ها بدون رفع این محدودیت تأیید نشده است.

هیچ تغییر سورس، زیرساخت یا محتوای طراحی انجام نشده است.