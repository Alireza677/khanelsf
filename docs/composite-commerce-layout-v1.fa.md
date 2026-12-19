# Composite Commerce Shop Layout V1 — تحویل Local

پیاده‌سازی در ۱۹ دسامبر ۲۰۲۶ انجام شد. هیچ Push، انتشار قالب یا استقرار Production انجام نشد. قالب فعال فروشگاه همچنان **۸** است.

## انتخاب و پیش‌نمایش

- [ویرایش پیش‌نویس آرشیو اصلی، شناسه ۱۳](http://localhost:8000/admin/templates/13/edit)
- [پیش‌نمایش آرشیو اصلی](http://localhost:8000/admin/preview/templates/13)
- [ویرایش پیش‌نویس دسته‌بندی‌ها، شناسه ۱۴](http://localhost:8000/admin/templates/14/edit)

مسیر مدیریت: **Template Builder / Templates → ایجاد یا ویرایش قالب → نوع Shop index یا Product category → بلوک Dynamic: Complete Shop Page → Layout فروشگاه → Composite Commerce**.

انتخاب Classic یا نبودن مقدار Layout، همان خروجی قبلی را اجرا می‌کند. عملیات Preview، وضعیت Draft/Published، Default، Conditions و Priority همان عملیات فعلی King هستند. هر دو قالب جدید Draft و غیرپیش‌فرض‌اند. برای فعال‌سازی آینده در تمام مسیرهای فروشگاه باید قالب Shop index و قالب Product category جداگانه انتخاب و منتشر شوند؛ King این دو مقصد را مستقل حل می‌کند. اولویت و شرایط قالب‌های منتشرشده موجود نیز در انتخاب نهایی مؤثرند. این کار در این تحویل انجام نشده است.

## معماری و تغییرات

- `ShopController` و `PreviewController` همان `ShopArchiveService`، `ShopFilterParser`، `ProductQueryService` و `TemplateService` را مصرف می‌کنند. Resolver، مسیر فروشگاه یا سیستم انتشار موازی ایجاد نشد.
- به بلوک موجود `template_shop_complete` یک گزینه `shop_layout` اضافه شد. شاخه Classic درون فایل موجود بدون تغییر حفظ شد؛ نمای مستقل جدید در `shop/composite-commerce.blade.php` است.
- فیلتر نوع `product_type=simple/package` و ورودی‌های `area/area_unit` در Parser فعلی نرمال و حفظ می‌شوند. جستجو، دسته‌بندی سلسله‌مراتبی، قیمت، موجودی، مرتب‌سازی و Pagination در همان SQL و قرارداد URL قبلی اجرا می‌شوند. صفحات فیلترشده از سیاست SEO فعلی و پیش‌نمایش از `noindex,nofollow` پیروی می‌کنند.
- هدر و فوتر اصلی از Layout فعلی سایت می‌آیند. رنگ‌ها، فونت و گردی از Tokenهای King و آیکون‌ها از Heroicons نصب‌شده استفاده می‌کنند. هیچ Framework یا وابستگی جدیدی نصب نشد.
- دو مسیر خرید، سه حالت نمایش، دسته‌های مرتبط با نوع محصول، تصویر موجود دسته از `seo_image`، فیلتر آکاردئونی دسکتاپ و پنل موبایل، کارت‌های مستقل و Grid مهندسی پکیج اضافه شدند.
- در موبایل محصولات تکی دو ستون و پکیج‌ها یک ستون‌اند. دسته‌ها پیمایش افقی دارند. نوار پایین، تعداد واقعی سبد را از `CartService::count()` می‌گیرد؛ Safe Area و ارتفاع واقعی نوار در فضای پایین محتوا لحاظ می‌شود. Layout جدید جهت RTL/LTR را رعایت می‌کند.

## برآورد و خرید

محاسبه‌گر با GET معمولی و بدون نیاز به JavaScript نیز کار می‌کند. مقدار با `PackageDecimal` فعلی اعتبارسنجی می‌شود؛ قیمت فقط برای پکیج با **واحد مبنای دقیقاً یکسان** محاسبه می‌شود. تبدیل واحد یا حدس‌زدن معنای واحد وجود ندارد. برآورد فقط برای محصولات صفحه جاری انجام می‌شود. با تغییر ورودی یا واحد، مبلغ و مقدار خرید قبلی در مرورگر فوراً حذف می‌شوند.

`PackagePricingService::quoteMany()` گراف مشترک را بر اساس عمق گروهی می‌خواند و همان محاسبات قبلی `quote()` را فراخوانی می‌کند. گردکردن، تخفیف، اعتبار قیمت، کنترل حلقه و قواعد اجزا بازنویسی نشده‌اند. مسیر عادی `quote()` و قفل‌گذاری خرید همان رفتار قبلی را دارند. کش قیمت مشتق‌شده ایجاد نشده است. سقف بارگذاری مشترک ۲۰۰۰ محصول و ۳۲ سطح است؛ داده ناقص یا خارج از ظرفیت مبلغ نهایی نمی‌سازد.

کارت ساده به مسیر POST فعلی سبد با CSRF متصل است. افزودن مستقیم فقط با قیمت مثبت، واحد ثبت‌شده، موجودی و اعتبار قیمت مجاز و گام صحیح بین ۱ و ۹۹ نمایش داده می‌شود؛ درخواست نیز همان کنترل‌های موجود سبد را طی می‌کند. گام‌های اعشاری و موارد فاقد داده لازم به صفحه محصول هدایت می‌شوند، چون سبد تکی فعلی مقدار صحیح می‌پذیرد. خرید از پیش‌نمایش مدیر عمداً فعال نیست. صفحه محصول، سبد و Checkout ویرایش نشدند.

## داده و محدودیت‌ها

هیچ محصول، قیمت، دسته یا مشخصات جدیدی وارد دیتابیس نشد؛ تنها دو رکورد قالب پیش‌نویس ایجاد شدند. مقایسه SHA-256 محصولات، ترکیب‌ها، دسته‌ها و قالب‌های منتشرشده قبل و بعد برابر بود؛ [نتیجه Local](../output/composite-commerce/local-state.json).

کاتالوگ فعلی Local شامل ۱۳ محصول تکی و یک پکیج منتشرشده است. ۱۱ محصول تکی واحد فروش ندارند؛ واحد حدس زده نشده و افزودن مستقیم آن‌ها فعال نیست. تصاویر موجود استفاده شده‌اند و موارد فاقد تصویر، Placeholder دارند. مدل دسته‌بندی تصویر نمایشی مستقل ندارد؛ در صورت وجود `seo_image` استفاده می‌شود. محدوده قیمت ثابت طبق رفتار فعلی، پکیج‌ها را کنار می‌گذارد و در حالت پکیج نمایش داده نمی‌شود.

تصاویر از کاتالوگ **موجود Local** هستند. پکیج موجود در توضیحات خودش «داده آزمایشی Local» معرفی شده است؛ مبلغ آن قیمت تأییدشده فروش واقعی محسوب نمی‌شود. این داده پیش از این کار وجود داشت و تغییر نکرده است. داده‌های تست جدید فقط در SQLite حافظه‌ای ساخته شدند.

## بررسی و تصاویر

- **۹۷ تست مرتبط، ۶۰۴ assertion، موفق**: Layout جدید، Query Engine، Parser، Performance، Template Builder، پیش‌نمایش، محصولات ترکیبی و خرید پکیج.
- اجرای گسترده با `ShopTest`: **۱۱۲ موفق و ۴ شکست قدیمی**. همان ۴ شکست با کلاس‌های Parser/Query/Pricing نسخه HEAD قبل از تغییر بازتولید شدند: دو انتظار مبلغ با ارقام قدیمی و دو انتظار متن قدیمی سبد خالی. [خروجی مقایسه پایه](../output/composite-commerce/baseline-shop.xml). فایل تست و صفحه سبد برای رفع این اختلاف خارج از محدوده تغییر نکردند.
- تست گروهی هشت پکیج با زیرپکیج مشترک حداکثر چهار Query برای محصولات و ترکیب‌ها داشت؛ خروجی همه با `quote()` تک‌محصول برابر بود و تغییر قیمت جزء در درخواست بعدی اعمال شد.
- Chrome در عرض‌های **۱۴۴۰ و ۳۹۰**: دو/یک ستون موبایل، نبود سرریز RTL/LTR، پنل فیلتر، فوکوس، Tab/Escape، فاصله نوار پایین و حذف برآورد قدیمی بررسی شدند؛ [جزئیات مرورگر](../output/composite-commerce/browser-checks.json).
- Build و بررسی Diff موفق‌اند. هشدار موجود Browserslist و chunk بزرگ `hero-dotted-surface` باقی است؛ وابستگی‌ها ارتقا داده نشدند.

تصاویر، HTML واقعی پاسخ HTTP پیش‌نمایش را با دارایی‌های Local در Chrome رندر می‌کنند. دسترسی خصوصی مسیرها و منطق خرید در Feature Test بررسی شده‌اند. نسخه‌های `-full` کل صفحه را نشان می‌دهند و نوار ثابت در موقعیت viewport ثبت می‌شود.

| حالت | دسکتاپ | موبایل |
| --- | --- | --- |
| همه محصولات | [تصویر](../output/composite-commerce/desktop-all.png) · [صفحه کامل](../output/composite-commerce/desktop-all-full.png) | [تصویر](../output/composite-commerce/mobile-all.png) · [صفحه کامل](../output/composite-commerce/mobile-all-full.png) |
| محصولات تکی | [تصویر](../output/composite-commerce/desktop-simple.png) · [صفحه کامل](../output/composite-commerce/desktop-simple-full.png) | [تصویر](../output/composite-commerce/mobile-simple.png) · [صفحه کامل](../output/composite-commerce/mobile-simple-full.png) |
| پکیج‌ها | [تصویر](../output/composite-commerce/desktop-package.png) · [صفحه کامل](../output/composite-commerce/desktop-package-full.png) | [تصویر](../output/composite-commerce/mobile-package.png) · [صفحه کامل](../output/composite-commerce/mobile-package-full.png) |
| پکیج با برآورد | [صفحه کامل](../output/composite-commerce/desktop-package-estimate-full.png) | [صفحه کامل](../output/composite-commerce/mobile-package-estimate-full.png) |
| قالب فعال قبلی | [تصویر](../output/composite-commerce/desktop-legacy.png) | [تصویر](../output/composite-commerce/mobile-legacy.png) |

ابزار بازتولید Local: `php output/composite-commerce/setup-local.php` سپس `php output/composite-commerce/capture.php`. ابزار اول فقط روی APP_ENV=local و دیتابیس loopback اجرا می‌شود و پیش‌نویس موجود را تغییر نمی‌دهد. ابزار دوم به سرور Local روی پورت ۸۰۰۰ و Chrome نیاز دارد.
