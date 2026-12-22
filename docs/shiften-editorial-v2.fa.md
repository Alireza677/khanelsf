# شیفتن V2 — توسعه، مدیریت و استقرار

## اصلاح پس از v.249: انتخاب صریح Recipe و صرف‌نظر از بکاپ

طبق گزارش مالک، سورس v.249، هر دو migration، بازسازی کش‌ها و dry run روی Production شیفتن انجام شده‌اند. اصلاح حاضر فقط سورس را تغییر می‌دهد؛ هیچ فرمان نصب، انتشار، migration یا تغییر دیتابیس توسط عامل اجرا نشده است.

پس از انتقال **تمام فایل‌های اصلاح حاضر** به `/var/www/shiften`، ادامه نصب بدون بکاپ با تصمیم صریح مالک:

```bash
cd /var/www/shiften
php8.4 artisan king:editorial --expected-origin=https://shiften.ir --recipe=shiften-editorial-v2 --install --skip-backup
```

پیش‌نمایش واقعی چاپ‌شده (`/admin/preview/pages/{PAGE_ID}`) را با نشست مدیر بررسی کنید؛ سپس:

```bash
php8.4 artisan king:editorial --expected-origin=https://shiften.ir --publish --preview-reviewed --skip-backup
```

برای این اصلاح migration جدید یا build فرانت‌اند لازم نیست. اگر Recipeها در Filament کش شده‌اند، کش کامپوننت‌ها را طبق رویه همان نصب بازسازی کنید. اگر autoload سرور با classmap authoritative ساخته شده، پس از انتقال کلاس‌های جدید `composer dump-autoload --optimize --no-scripts` اجرا کنید. سیاست OPcache همان نصب نیز باید نسخه جدید PHP/Blade را ببیند.

`--skip-backup` فقط برای `--install` یا `--publish` همان فراخوانی پذیرفته می‌شود و هشدار آشکار دارد. ترکیب آن با `--backup-manifest`، `--backup` یا `--rollback` رد می‌شود. هیچ waiver، تنظیم پایداری یا تغییر در سیاست عمومی پشتیبان‌گیری King ذخیره نمی‌شود. بدون این گزینه، manifest خصوصی با origin و checksum معتبر همچنان الزامی است. کنترل HTTPS و تطابق دقیق APP_URL، محدودیت Production، بازبینی پیش‌نمایش، تراکنش، مالکیت نصب و جلوگیری از بازنویسی انتخاب جدید مدیر حفظ شده‌اند. Dry run هیچ تراکنشی اجرا نمی‌کند.

**Rollback بدون manifest معتبر متوقف می‌شود و تغییری نمی‌دهد؛ `--skip-backup` راه دورزدن آن نیست.** اگر نصب و انتشار بدون بکاپ انجام شوند، بکاپ پیش از نصب در اختیار این فرایند نیست. در صورت نیاز به فرمان rollback، ابتدا با `--backup` یک manifest معتبر از وضعیت جاری بسازید؛ آن manifest مجوز بازگرداندن انتخاب خانه از marker نصب است و بکاپ دیتابیسِ پیش از نصب محسوب نمی‌شود. Rollback فقط خانه قبلی را انتخاب و برگه جدید را Draft می‌کند؛ بازیابی کامل دیتابیس یا حذف رکوردهای ساخته‌شده انجام نمی‌دهد.

### اثر روی سایر نصب‌های King

- دو migration v.249 فقط schema عمومی را توسعه می‌دهند: `is_sponsored=false` و `parent_id=NULL`. هیچ Seeder، Provider یا hook استقرار، محتوای شیفتن یا انتخاب خانه/قالب/منو را ایجاد یا تغییر نمی‌دهد.
- یک نشت برند در preset عمومی اصلاح شد: Recipe با کلید قبلی `editorial-industrial-v2` و گزینه Page Builder اکنون عمومی‌اند؛ نام، شعار، چک‌لیست‌ها و مقایسه‌های اختصاصی در `ShiftenHomepageRecipe` با کلید مستقل `shiften-editorial-v2` هستند. fallback نشان شیفتن نیز فقط برای برند صریح شیفتن استفاده می‌شود؛ سایر برندها نشان عمومی دارند و لوگوی تنظیمات سایت مقدم است.
- ساخت دسته‌ها، منوها، فرم و برگه شیفتن به `ShiftenHomepageInstaller` منتقل شده و فقط با `--install --recipe=shiften-editorial-v2` فراخوانی می‌شود. ثبت Recipe در Provider صرفاً ثبت قابلیت است و هیچ داده‌ای نمی‌سازد. فرمان عمومی مدیریت بکاپ/فعال‌سازی از provision اختصاصی جداست؛ فعلاً تنها Recipe دارای نصب خودکار، شیفتن است.
- نامک‌ها، کلید قالب صفحه و marker مالکیت v.249 تغییر نکرده‌اند. رکوردهای نصب‌شده و ویرایش‌های دستی دوباره ساخته یا بازنویسی نمی‌شوند. تغییر پیش‌فرض Recipe روی برگه‌های ذخیره‌شده اعمال نمی‌شود.
- رندرگر و normalizer قدیمی بدون انتخاب صریح Layout جدید همان مسیر قبلی را دارند. CSS، JavaScript و فونت Editorial فقط برای برگه دارای `editorial_industrial_v2` درخواست می‌شوند؛ ثبت entrypoint در Vite به معنی بارگذاری آن روی سایر سایت‌ها نیست.

بنابراین انتقال این سورس و اجرای migrationهای مربوط روی یک نصب دیگر، صرفاً قابلیت‌های انتخابی و دو فیلد عمومی اضافه می‌کند؛ ظاهر، محتوا، خانه، منوها، دسته‌ها یا قالب فعال آن نصب را تغییر نمی‌دهد. راهنمای استقرار اولیه در ادامه، مسیر عادی **با بکاپ** را حفظ می‌کند.

اعتبارسنجی اصلاح: **۴۴ تست PHP با ۳۲۳ assertion موفق**، شامل ۸ مورد جدید برای تفکیک برند و سیاست فرمان؛ Pint فایل‌های PHP مربوط و `git diff --check` موفق. PDO در آزمون Editorial مسدود است و callback تراکنش فرمان در آزمون waiver اجرا نمی‌شود. مقایسه مستقیم با سورس v.249 تأیید کرد که منطق انتقال‌یافته ساخت رکوردها، تراکنش و کنترل‌های فعال‌سازی/rollback، ساخت و بررسی بکاپ و payload طراحی شیفتن حفظ شده‌اند. نصب و rollback واقعی روی دیتابیس اجرا نشده‌اند.

## وضعیت تحویل اولیه v.249

این تغییر بر مبنای سورس `a356b28`، نسخه `v.248` ساخته شده است. مطابق آخرین دستور مالک، هیچ اتصال SSH یا استقراری توسط عامل ادامه نیافته، هیچ رکوردی در دیتابیس Local ایجاد یا ویرایش نشده و Production فقط از اتصال `king_shiften_oauth` خوانده شده است. صفحه جدید هنوز روی دامنه منتشر نشده است.

پیش‌نمایش قابل مشاهده فعلی، رندر واقعی Blade و layout خود King با مدل‌های مصنوعی در حافظه است:

`http://127.0.0.1:8786/fixture-24.html`

این آدرس یک harness آزمون روی loopback است؛ مسیر استاتیک عمومی به برنامه اضافه نشده است. هنگام رندر fixture، دسترسی PDO پیش از BootProviders مسدود می‌شود. هیچ جدول، مقاله یا صفحه‌ای برای این پیش‌نمایش ساخته نمی‌شود.

## معماری و بازاستفاده

مسیر `/` همچنان `HomeController` را اجرا می‌کند، صفحه را از `homepage_page_id` یا fallback قدیمی `home` می‌گیرد و SEO را از `SeoService` می‌سازد. گزینه جدید برگه `editorial_industrial_v2` از همان `page.blade.php`، Block Registry، شناسه‌های پایدار، ویرایشگر، تکثیر و نسخه‌بندی فعلی استفاده می‌کند.

| بخش | پیاده‌سازی |
|---|---|
| تیتر اصلی و سه مطلب مکمل | Layout جدید `hero` |
| چهار مسیر تصمیم | Layout جدید `content_tabs` |
| انتخاب تحریریه، سه فصل، گزارش میدانی، تجاری، جدیدترین‌ها | Layoutهای `feature_grid` |
| چهار جدول مقایسه | Layout جدید `pricing_cards`؛ بلوک تکراری ساخته نشده |
| همکاری تبلیغاتی | Layout جدید `cta` متصل به Form موجود King |
| هدر و فوتر | Layoutهای بلوک‌های `site_header` و `site_footer` در Template Builder |
| سه محاسبه‌گر | تنها بلوک جدید: `editorial_calculators` |

Recipe عمومی انتخاب‌پذیر `editorial-industrial-v2` و Recipe مستقل `shiften-editorial-v2` برای هدف `page` ثبت شده‌اند. انتخاب قالب رسانه‌ای روی یک برگه بدون بلوک، ساختار عمومی را به همان ویرایشگر می‌آورد؛ محتوای موجود برگه بازنویسی نمی‌شود. Installer صریح شیفتن از Recipe دوم استفاده می‌کند.

صفحه از ۱۲ بخش مستقل و دو ارجاع هدر/فوتر تشکیل می‌شود. قالب‌های هدر و فوتر جدا، غیرپیش‌فرض و دارای ارجاع اختصاصی در صفحه‌اند؛ تنظیمات سراسری هدر و فوتر نصب عوض نمی‌شوند. CSS فقط روی صفحه دارای کلاس `king-editorial` اعمال می‌شود. فونت وزیرمتن همراه با مجوز و به‌صورت محلی build می‌شود.

## امکانات مدیر

پس از نصب، فرمان شناسه واقعی رکوردها را چاپ می‌کند:

- برگه: `/admin/pages/{PAGE_ID}/edit`، تب بلوک‌ها؛ ترتیب، فعال‌سازی، عنوان، توضیح، لنگر، دسته واقعی، گزینش دستی و تکمیل خودکار.
- قالب‌ها: `/admin/templates`؛ دو قالب «هدر Editorial Industrial V2» و «فوتر Editorial Industrial V2». منو، نام لاتین، شعار، شماره نشریه، رنگ‌های خانواده و انتخاب فونت اینجا مدیریت می‌شوند. نام فارسی برند در قالب قابل تنظیم است و فایل لوگو از تنظیمات سایت می‌آید؛ نشان هندسی fallback است.
- مقاله‌ها: `/admin/posts`؛ عنوان، متن، خلاصه، تصویر شاخص و گزینه «محتوای حمایت‌شده / گزارش تجاری».
- دسته‌ها: `/admin/categories`؛ فیلد والد اضافه شده و انتخاب خود/فرزندان به‌عنوان والد در فرم منع می‌شود.
- منوها: `/admin/menus`؛ دو منوی رسانه‌ای مستقل با لینک آرشیوهای واقعی و زیرمنوها.
- فرم مدیاکیت: `/admin/forms`؛ از اعتبارسنجی، ذخیره پاسخ و پیام موفقیت واقعی King استفاده می‌کند. در نبود فرم منتشرشده، CTA همکاری رندر نمی‌شود.
- ابزارها: بلوک محاسبه‌گر؛ فعال‌سازی مستقل هزینه، گرمایش و وزن، چگالی و ضریب تأییدشده اختیاری. پیش‌فرض نرخ یا ضریب دمو وارد نمی‌شود.

کلیدهای Layout داخل `settings.editorial_layout` ذخیره می‌شوند. داده جدید با schema_version خود بلوک موجود سازگار است و قرارداد انتشار Template فعلی را می‌گذراند.

## رفتار محتوا و ابزارها

مقالات از scope انتشار King خوانده می‌شوند؛ پیش‌نویس، بایگانی، انتشار آینده یا دسته غیرعمومی وارد خروجی عمومی نمی‌شود. رسانه و دسته‌ها eager load می‌شوند. این King بر پایه دیتابیس جدا برای هر نصب است؛ جدول tenant یا زبانِ جدا در مدل مقاله فعلی وجود ندارد و ادعای چندمستاجری جدیدی اضافه نشده است.

تیتر اصلی در انتخاب داده اولویت دارد، سپس انتخاب‌های دستی و پیشنهادهای خودکار. تکرار خودکار در بخش‌های ثابت حذف می‌شود؛ جدیدترین‌ها و پیشنهاد مسیر تصمیم اجازه تکرار مرتبط دارند. گزارش تجاری از تیتر و انتخاب خودکار تحریریه کنار گذاشته می‌شود و در کارت، جست‌وجو، ذخیره‌ها، آرشیو استاندارد و صفحه مقاله برچسب دارد.

جدیدترین‌ها ابتدا پنج مقاله SSR دارد. فیلتر و جست‌وجو و بارگذاری پنج‌تایی از backend انجام می‌شود، ترتیب با تاریخ و شناسه پایدار است و انتهای نتایج دکمه را حذف می‌کند. HTML نتایج را Blade escape می‌کند؛ متن خام جست‌وجو به innerHTML داده نمی‌شود.

ذخیره‌ها در localStorage با کلید هش‌شده مختص نصب و زبان نگهداری می‌شوند؛ JSON خراب تحمل می‌شود و شناسه‌های دیگر عمومی‌نبودنی با سرور پالایش می‌شوند. حالت fixture کلید مجزا دارد. پنجره‌های native dialog، Escape، بازگرداندن فوکوس، تب‌های قابل کنترل با صفحه‌کلید، کشوی موبایل، هدر چسبان، فوتر آکاردئونی و نوار چهارگزینه‌ای safe-area اضافه شده‌اند.

محاسبات:

- هزینه: `Area × (Steel_kg_m2 × Steel_Rate + Civil_Rate)`، تومان؛ بدون زمین و انشعابات مگر کاربر آن را در نرخ وارد کند.
- گرمایش اولیه: `Length × Width × Height × ΔT × K / 1000`، کیلووات؛ K بر حسب W/m³.K.
- وزن ورق مستطیلی: `Length_mm × Width_mm × Thickness_mm × Quantity × Density / 1e9`، کیلوگرم.

ورودی فارسی، عربی، لاتین، اعشار و جداکننده هزارگان عربی پشتیبانی می‌شود. خالی، منفی، NaN، Infinity، رشته آمیخته و خارج از مرز رد می‌شود؛ تعداد ورق صحیح است. ابزار وزن در این نسخه برای ورق مستطیلی است و محاسبه مقاطع هندسی دیگر اضافه نشده است. خروجی گرمایش تخمین اولیه است و جایگزین طراحی مهندس نیست.

## نصب چه داده‌ای می‌سازد؟

فرمان نصب در Production و فقط با origin دقیق کار می‌کند. حالت پیش‌فرض read-only است؛ `--install --recipe=shiften-editorial-v2` صریح لازم است. marker نصب مانع تکثیر یا بازنویسی تنظیمات دستی در اجرای مجدد می‌شود. اختلاف slug رزروشده یا والد/وضعیت دسته موجود باعث توقف تراکنش می‌شود، نه بازنویسی پنهان.

- یک برگه جدید Draft با نامک `shiften-editorial-v2`.
- دو Template جدید Draft برای هدر/فوتر، بدون تغییر انتخاب سراسری.
- دو منوی جدید؛ هفت مقصد اصلی و زیرمنوهای دسته‌ها.
- سه دسته والد، ۲۰ زیر‌دسته و دسته «راهنمای خرید»؛ حداکثر ۲۴ دسته جدید، با بازاستفاده از موارد مطابق موجود.
- یک فرم مدیاکیت واقعی؛ بدون ساخت پاسخ نمونه یا اطلاعات تماس ساختگی.
- یک تنظیم مالکیت نصب و snapshot اولیه برگه در Revisionهای فعلی King.
- هیچ مقاله، قیمت نمونه یا رسانه خارجی نمایشی ساخته نمی‌شود.

دو migration افزایشی: `posts.is_sponsored` با پیش‌فرض false و `categories.parent_id` اختیاری با foreign key. migration عمومی rollback/fresh/refresh یا حذف داده لازم نیست.

گزارش میدانی و تجاری تا گزینش دستی مقاله واقعی پنهان می‌مانند. جدول‌های مقایسه چهار عنوان آماده دارند ولی تا تکمیل و تأیید ردیف‌ها غیرفعال‌اند. دیگر بخش‌های فاقد مقاله هم فضای خالی ایجاد نمی‌کنند. در حالت صفر مقاله، H1، راهنمای تصمیم و ابزارها باقی می‌مانند.

## آزمون‌های اجراشده و حدود اعتبار

نتیجه نهایی: **۳۶ تست PHP با ۲۵۵ assertion، ۹ تست JavaScript، build موفق، بررسی syntax چهل فایل PHP و Pint فایل‌های جدید موفق**. آزمون مرورگر در هر هشت عرض و حالت‌های کم‌محتوا موفق است؛ گزارش ماشینی در `output/editorial-industrial/browser-results.json` قرار دارد. حبس و بازگرداندن فوکوس، چسبندگی هدر، عرض سند هنگام بازبودن منو و تحمل ذخیره خراب نیز در ۳۹۰ و ۱۴۴۰ بررسی شدند.

آزمون‌های جدید PHP دسترسی PDO را کاملاً مسدود می‌کنند. انتخاب recipe، رندرگرها، نسخه قرارداد، شناسه و تکثیر، scope SQL انتشار، preload روابط، fixtureهای ۰/۱/۳/۸ مطلب، مجوز مدیر، جست‌وجو و صفحه‌بندی fixture، escape، اعتبارسنجی فرم و منع نصب Local بررسی شده‌اند. آزمون‌های موجود BlockIdentity، Hydrator، SaveManager و Recipe Infrastructure نیز اجرا شده‌اند.

آزمون JS اعداد و هر سه فرمول و حدود نامعتبر اجرا شده است. دمو با `shiften-v2/verify.py` در ۱۳ عرض موفق شد. رندر واقعی Blade در ۳۶۰، ۳۹۰، ۴۳۰، ۷۶۸، ۱۰۲۴، ۱۲۸۰، ۱۴۴۰ و ۱۹۲۰ پیکسل بررسی و اسکرین‌شات گرفته شد؛ جست‌وجو، ذخیره و reload، بارگذاری بیشتر، فیلتر، تب‌ها، ابزار و منو در ۳۹۰ و ۱۴۴۰ بررسی می‌شوند. خطاهای جاوااسکریپت و عرض سند نیز بررسی می‌شوند.

`npm run build` موفق است. محیط node_modules فعلی Vite 5.4.21 دارد؛ package.json پروژه نسخه دیگری را تعریف می‌کند. وابستگی‌ها یا lock این تغییر عوض نشده‌اند. برای build سرور از lock همان release با `npm ci` استفاده کنید. هشدار اندازه chunk قدیمی hero و قدیمی‌بودن دیتای Browserslist وجود دارد؛ build شکست نخورده است.

مقایسه بصری با مرجع، مشکل padding کارت‌ها و تحمیل اندازه تیتر عمومی King را آشکار کرد و اصلاح شد. هشت اسکرین‌شات خروجی در `output/editorial-industrial/king-{width}.png` و تصویر مرجع متناظر نگهداری می‌شوند. تصاویر fixture fallback هندسی‌اند، نه عکس واقعی کتابخانه؛ تطابق عکس‌ها پس از تأمین رسانه واقعی باید روی سرور بررسی شود.

به دلیل منع تغییر دیتابیس Local، migration، ساخت واقعی رکوردها، نصب تکراری، rollback واقعی و ارسال موفق فرم با ذخیره دیتابیس اجرا نشده‌اند. آزمون فرم، قواعد اعتبارسنجی واقعی را می‌سنجد؛ ادعای ذخیره واقعی پاسخ یا E2E دیتابیس نیست. تست کامل Feature که از RefreshDatabase استفاده می‌کند اجرا نشده است. این آزمون‌ها باید روی محیط آزمایشی جدا پیش از فعال‌سازی نهایی انجام شوند؛ هیچ تست resetکننده روی Production اجرا نکنید.

## بسته استقرار

`python scripts/deploy/package-editorial.py` فایل `output/editorial-industrial/shiften-editorial-v2-release.zip` و checksum را می‌سازد. بسته فقط سورس مرتبط، assetهای build، مجوز فونت، fixture خصوصی مدیر، تست‌ها و راهنمای این تغییر را دارد؛ `.env`، vendor، node_modules، فایل ZIP ورودی و `shiften-v2` در آن نیستند.

اسکریپت `ops/verify-source.php` قبل از کپی، checksum payload و fingerprint فایل‌های موجود سرور را با مبنای بررسی‌شده مقایسه می‌کند. فایل متفاوت سرور را بازنویسی نمی‌کند. اگر خطای اختلاف داشت، همان فایل‌ها را ادغام و دوباره بسته را بسازید؛ با حذف کنترل یا کپی اجباری ادامه ندهید. نسخه Git واقعی سرور در این نشست قابل خواندن نبوده است.

## دستورات سرور — اجرای مالک

ابتدا بسته و فایل sha256 را خارج از public، مثلاً `/root/shiften-editorial-release`، منتقل و همان‌جا استخراج کنید. این نمونه مسیر را در فرمان‌ها یکسان نگه دارید. PHP باید با composer پروژه سازگار و حداقل 8.4 باشد؛ اگر نام binary سرور فرق دارد، فقط `php8.4` را جایگزین کنید.

```bash
cd /root/shiften-editorial-release
sha256sum -c shiften-editorial-v2-release.zip.sha256
unzip shiften-editorial-v2-release.zip -d release
php8.4 release/ops/verify-source.php /var/www/shiften

cd /var/www/shiften
git status --short
git rev-parse HEAD
php8.4 -v
```

وضعیت Git و شناسه چاپ‌شده را در پوشه بکاپ ثبت کنید. اگر تغییرات سرور در فایل‌های بسته وجود دارد، قبل از استقرار ادغام لازم است. ابزار بررسی سورس هیچ ارتباطی با دیتابیس ندارد.

پشتیبان DB و snapshot تنظیمات **پیش از کپی سورس برنامه**، با سرویس موجود King:

```bash
php8.4 /root/shiften-editorial-release/release/ops/backup-before-deploy.php /var/www/shiften
```

مسیر دقیق manifest چاپ می‌شود؛ آن را در متغیر زیر بگذارید. فایل SQL، snapshot صفحه‌ها/قالب‌ها/منوها/دسته‌ها/تنظیمات فعال و checksum در `storage/app/private/editorial-backups/{timestamp}/` با دسترسی محدود نگهداری می‌شوند. خوانایی SQL، parse شدن JSON و checksum قبل از ادامه بررسی می‌شود؛ این بررسی جایگزین restore drill روی دیتابیس جدا نیست. سیاست خروجی DB همان DatabaseBackupProducer موجود King است.

```bash
BACKUP_MANIFEST='/var/www/shiften/storage/app/private/editorial-backups/REPLACE_WITH_PRINTED_DIRECTORY/manifest.json'
RELEASE='/root/shiften-editorial-release/release'
SOURCE_BACKUP='/root/shiften-editorial-source-before.tar.gz'

cd /var/www/shiften
php8.4 artisan down
tar --exclude='./.git' --exclude='./vendor' --exclude='./node_modules' --exclude='./storage' --exclude='./public/storage' --exclude='./.env' --exclude='./backups' --exclude='./output' --exclude='./tmp' -czf "$SOURCE_BACKUP" .
tar -tzf "$SOURCE_BACKUP" > /root/shiften-editorial-source-before.files.txt
cp -a "$RELEASE/payload/." /var/www/shiften/

# فقط دو migration این تغییر؛ migrationهای نامرتبط اجرا نمی‌شوند.
php8.4 artisan migrate --path=database/migrations/2026_12_22_000001_add_sponsorship_to_posts.php --force
php8.4 artisan migrate --path=database/migrations/2026_12_22_000002_add_parent_to_blog_categories.php --force

# اگر asset آماده بسته را استفاده می‌کنید، این دو فرمان الزامی نیستند.
npm ci
npm run build

php8.4 artisan view:clear
php8.4 artisan config:cache
php8.4 artisan route:cache
php8.4 artisan filament:clear-cached-components
php8.4 artisan king:editorial --expected-origin=https://shiften.ir --dry-run
php8.4 artisan king:editorial --expected-origin=https://shiften.ir --recipe=shiften-editorial-v2 --install --backup-manifest="$BACKUP_MANIFEST"
php8.4 artisan up
```

در این مرحله صفحه قبلی `/` فعال است. برگه و قالب‌های جدید Draft هستند. با نشست مدیر، آدرس‌های چاپ‌شده را باز کنید:

- `/admin/preview/pages/{PAGE_ID}`: فقط داده واقعی.
- `/admin/preview/pages/{PAGE_ID}?editorial_fixture=1`: طراحی کامل با داده مصنوعی در حافظه، noindex و دسترسی مدیر.

روی سرور، فرم مدیاکیت، عنوان/توضیح سایت، لوگو، منو، عکس‌های موجود، نمایش کم‌محتوا و سایر صفحات را بررسی کنید. قالب‌های رسانه‌ای را به‌عنوان قالب سراسری سایر برگه‌ها انتخاب نکنید؛ صفحه جدید ارجاع اختصاصی خود را دارد.

پس از بررسی پیش‌نمایش، انتشار و انتخاب خانه:

```bash
cd /var/www/shiften
php8.4 artisan king:editorial --expected-origin=https://shiften.ir --publish --preview-reviewed --backup-manifest="$BACKUP_MANIFEST"
curl -I https://shiften.ir/
curl -I https://shiften.ir/blog
curl -I https://shiften.ir/about
curl -I https://shiften.ir/contact
tail -n 100 storage/logs/laravel.log
```

`--publish` تنها رکوردهای متعلق به نصب را منتشر و `homepage_page_id` را تغییر می‌دهد؛ اگر انتخاب خانه از زمان نصب توسط مدیر دیگری تغییر کرده باشد، فعال‌سازی متوقف می‌شود. اجرای نصب مجدد marker را می‌خواند و تنظیمات دستی را بازنویسی نمی‌کند. انتشار مجدد همان نصب مجاز است. تنظیمات SEO خانه قبلی برای برگه جدید حفظ می‌شوند و canonical از مسیر واقعی King می‌آید.

از restart سرویس مشترک، تغییر Nginx یا عملیات روی نصب‌های دیگر استفاده نکنید. اگر سیاست OPcache سرور timestamp validation را غیرفعال کرده، تازه‌سازی فقط در pool اختصاصی همین نصب و مطابق رویه مدیر سرور انجام شود.

## بازگشت

بازگشت محتوایی، بدون حذف رکوردها و بدون rollback عمومی DB:

```bash
cd /var/www/shiften
php8.4 artisan king:editorial --expected-origin=https://shiften.ir --rollback --backup-manifest="$BACKUP_MANIFEST"
```

انتخاب خانه قبلی برمی‌گردد و برگه جدید Draft می‌شود. قالب‌های قبلی، مقاله‌ها، پاسخ فرم‌ها و منوها حذف نمی‌شوند؛ schema افزایشی باقی می‌ماند. فرمان فقط وقتی خانه فعال همین نصب باشد عمل می‌کند تا انتخاب جدید مدیر دیگری را بازنویسی نکند.

اگر خود کد اختلال ایجاد کرد، قبل از تغییر دوباره بکاپ بگیرید؛ ابتدا خانه قبلی را با فرمان بالا بازگردانید، برنامه هدف را موقتاً down کنید، سورس قبلی و assetهای متناظر را از `SOURCE_BACKUP` برگردانید و cacheهای فایل همان نصب را بازسازی کنید. بکاپ SQL قدیمی را روی DB دارای پاسخ/مقاله جدید restore نکنید مگر با برنامه حفظ داده‌های جدید. دستور `migrate:rollback` عمومی لازم نیست.

## مسیرهای فایل

منطق و schema خانواده در `app/CMS/Editorial/`، رندرها در `resources/views/editorial/`، CSS و JS در `resources/css/editorial-industrial.css` و `resources/js/editorial-*`، fixture خصوصی در `resources/editorial/`، فرمان در `app/Console/Commands/InstallEditorialHomepage.php`، آزمون‌ها در `tests/Unit/EditorialIndustrialTest.php` و `tests/Fixtures/editorial/` هستند. فهرست دقیق فایل‌ها، hashها و مبنای سورس در manifest بسته تحویل است.

قابلیت‌ها و کمبودهای MCP فعلی، جداگانه در `docs/shiften-editorial-mcp-audit.fa.md` ثبت شده‌اند. هیچ ابزار، scope یا سیاست انتشار MCP در این تغییر گسترش داده نشده است.
