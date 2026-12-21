# King MCP Blog Writing V1 — Phase 1

تاریخ: ۲۰۲۶-۱۲-۲۱. این تغییر فقط در سورس Local پیاده‌سازی و آزمایش شده است. هیچ اتصال Production برای نوشتن فراخوانی نشده، هیچ Deploy انجام نشده و env واقعی تغییر نکرده است.

نسخه انتشار: **`v.248`** روی branch `upgrade/laravel13-c2`، مطابق توالی نسخه‌های پروژه تا `v.247`. نسخه پروژه در عنوان Commit ثبت می‌شود؛ مقدار نسخه داخلی MCP Server قرارداد جداگانه‌ای دارد و در این آماده‌سازی تغییر نکرده است. آماده‌سازی انتشار شامل Commit مستقل و Push مجاز به GitHub است و شامل استقرار یا تغییر تنظیمات سرور نیست.

## رفتار تحویل‌شده

روی همان MCP Server و resource فعلی `/mcp/page-builder`، یازده ابزار مقاله اضافه شده‌اند. OAuth، discovery، انتخاب Scope/Tool، محدودیت installation، ابطال، Refresh و Audit موجود استفاده می‌شوند. endpoint، سیستم احراز هویت، dependency، جدول مقاله یا renderer موازی ایجاد نشده است.

پیش‌فرض روی تمام نصب‌ها:

```dotenv
KING_MCP_BLOG_WRITING_ENABLED=false
KING_MCP_BLOG_WRITING_SCOPES=
```

تمام یازده ابزار، حتی خواندن وبلاگ، پشت همین Flag هستند. ابزارهای عمومی قبلی و Internal Link Registry حفظ می‌شوند. `get_site_context` قابلیت وبلاگ، سقف اندازه و ابزارهای واقعاً مجاز credential را معرفی می‌کند. هیچ ابزار تازه‌ای صرفاً با ارتقای سورس به allowlist اتصال‌های قبلی اضافه نمی‌شود.

فیلدهای قابل نوشتن: `title`, `slug`, `excerpt`, `content`, `category_id`, `featured_media_id`, `seo_title`, `seo_description`, `seo_image`, `seo_keywords`, `robots_index`, `robots_follow`.

ورودی `status` و `published_at` و هر فیلد ناشناخته رد می‌شود. تمام ذخیره‌های MCP به `status=draft` و `published_at=null` محدودند. تغییر رکورد published، scheduled، archived و حتی Draft دارای تاریخ انتشار رد می‌شود؛ fork مقاله منتشرشده در این فاز وجود ندارد. ابزار انتشار و حذف وجود ندارد.

## ابزار و Scope

| Tool | Scope اصلی |
| --- | --- |
| `list_posts` | `posts:read` |
| `get_post` | `posts:read` |
| `list_post_categories` | `posts:categories:read` |
| `create_post_draft` | `posts:create` |
| `update_post_draft` | `posts:write` |
| `validate_post` | `posts:validate` |
| `preview_post` | `posts:preview` |
| `check_post_duplicates` | `posts:read` |
| `list_post_revisions` | `posts:revisions:read` |
| `get_post_revision` | `posts:revisions:read` |
| `restore_post_revision` | `posts:write` |

خواندن محتوای مقاله در تمام مسیرها به `posts:read` وابسته است؛ محتوای غیرعمومی علاوه بر آن `posts:drafts:read` می‌خواهد. ساخت و اعتبارسنجی مقاله جدید نیز این دو Scope را لازم دارند. Restore علاوه بر Write به `posts:revisions:read` نیاز دارد. ارجاع به دسته به `posts:categories:read` و انتخاب تصویر شاخص به `media:read` وابسته است.

Scopeهای Page و Template هیچ مجوز Post نمی‌دهند. پنل AI Integrations برچسب فارسی تمام Scopeها و Toolها را دارد؛ Scopeهای Post در اتصال جدید هم خودکار پیش‌انتخاب نمی‌شوند.

## مرزهای مشترک و اختصاصی

- `PostTool` قرارداد صریح ورودی، اندازه، فیلدهای مجاز، envelope و خطاها را نگه می‌دارد.
- `PostWritingService`, `PostWritePolicy`, `PostInputValidator`, `PostPersistence` منطق مقاله را از Page جدا می‌کنند.
- متد موجود `PageWritingService::mutate`، همان receipt، lifecycle lock، transaction، fresh credential check و replay authorization را برای Post نیز اجرا می‌کند. تغییر آن فقط افزودن نام Audit مخصوص Post است؛ منطق Page/Template عوض نشده است.
- `PostPersistence` مرز ذخیره مشترک Filament و MCP است؛ متن، تصویر شاخص و Revision در تراکنش ذخیره می‌شوند. قفل رکورد و fingerprint تغییر هم‌زمان مدیر و Agent را تشخیص می‌دهند.
- جدول polymorphic فعلی `revisions` و سرویس `RevisionService` توسعه یافته‌اند؛ جدول Revision موازی ساخته نشده است. تاریخچه شامل metadata، HTML، دسته، تصویر شاخص، SEO و وضعیت است. Restore فقط فیلدهای محتوایی را برمی‌گرداند و وضعیت انتشار را بازیابی نمی‌کند.
- هنگام نخستین ذخیره یک مقاله قدیمی baseline ثبت می‌شود. هیچ backfill یا بازنویسی انبوهی وجود ندارد.
- legacy featured image هنگام تغییر انتخاب، در همان تراکنش به collection بازنشسته منتقل می‌شود؛ فایل آن برای rollback و تاریخچه حذف نمی‌شود. رسانه حذف‌شده/غیرمجاز در Restore مجدداً اعتبارسنجی می‌شود.

## مالکیت و record grants

Migration جدید `2026_12_21_000001_create_king_mcp_post_drafts.php` فقط جدول `king_mcp_post_drafts` را ایجاد می‌کند؛ شامل Post، installation، مدیر و authority خانواده credential است. ستون جدیدی به `posts` اضافه نمی‌شود.

authority از شناسه خانواده OAuth ساخته می‌شود، نه Access Token؛ بنابراین Refresh مالکیت را حفظ می‌کند. Draft مدیریت‌شده به خانواده دیگری واگذار نمی‌شود. مدیر همچنان آن را در پنل می‌بیند و می‌تواند بررسی، ویرایش یا منتشر کند. پس از انتشار، قواعد عادی خواندن مقاله عمومی اعمال می‌شوند؛ نوشتن MCP همچنان رد می‌شود.

کلیدهای grant جدید `posts`, `post_writes`, `post_categories` هستند. `media` و کلید `post` مربوط به Registry موجود نیز حفظ شده‌اند. `null` یعنی بدون محدودیت رکورد اضافی در چارچوب Scopeها؛ grant محدود با کلید غایب، آن رکوردها را مجاز نمی‌کند. استثنای محدود creation اجازه ادامه کار همان خانواده روی Draft جدید خودش را می‌دهد و به رکوردهای دیگر تعمیم نمی‌یابد.

رضایت مجدد در معماری فعلی یک خانواده جدید می‌سازد و خانواده قبلی را باطل می‌کند. این با Refresh تفاوت دارد؛ انتقال Draft به خانواده جدید در فاز اول پیاده نشده و مدیریت آن از پنل ممکن است.

## HTML، فارسی و ویرایش مدیریتی

`RichText` قبلی برای رندر عمومی موجود حفظ شده است. پروفایل اختصاصی مقاله با dependency موجود Symfony HtmlSanitizer به همان کلاس اضافه شده است؛ profile عمومی Page و سایر بلوک‌ها تغییر نکرده است.

پروفایل مقاله fragmentهای استاندارد، H2 تا H6، جدول و caption/head/body/cell، فهرست، نقل‌قول، figure/image، لینک داخلی و خارجی، `dir` و `lang` را حفظ می‌کند. HTTP/HTTPS و لینک نسبی، و برای لینک‌ها mailto/tel مجازند. script، event handler، iframe، object/embed، SVG/MathML، form، CSS اجرایی و URLهای executable/data حذف می‌شوند. `rel=noopener noreferrer` برای لینک‌ها اعمال می‌شود؛ nofollow به همه لینک‌ها تحمیل نمی‌شود.

HTML در ورودی MCP، مرز ذخیره Filament و خروجی عمومی/Preview ایمن‌سازی می‌شود. `blog.show` و بلوک `template_single_content` برای Post از همین پروفایل استفاده می‌کنند. مقالات قدیمی در دیتابیس دست‌نخورده می‌مانند؛ خواندن یا Preview آن‌ها عملیات ذخیره ایجاد نمی‌کند. پاسخ ابزار در صورت تغییر HTML هشدار `html_sanitized` دارد؛ `get_post` سند ذخیره‌شده را برای بازبینی می‌دهد.

Trix قادر به round-trip تمام ساختار جدول و تیترهای پیشرفته نیست. برای Draftهای ساخته‌شده با MCP و مقاله‌های دارای جدول/H3-H6، فرم Post از Textarea HTML استفاده می‌کند و پیش‌نمایش واقعی در دسترس است. فرم ساده قدیمی برای بقیه مقاله‌ها حفظ می‌شود. ذخیره metadata از پنل، جدول مقاله را حذف نمی‌کند.

اقدام «بررسی و انتشار مقاله» در EditPost، تأیید صریح مدیر می‌گیرد و سپس فرم را از همان مرز مشترک ذخیره می‌کند. انتخاب وضعیت/تاریخ در فرم مدیریتی موجود نیز در اختیار مدیر باقی است. هیچ مسیر Agent به این انتخاب‌ها دسترسی ندارد. تعارض نسخه در فرم به خطای قابل فهم تبدیل می‌شود.

## مقالات طولانی

سقف عمومی MCP همان `32768` بایت است. فقط پس از authentication و کنترل Scope/allowlist ابزار، چهار ابزار `create_post_draft`, `update_post_draft`, `validate_post`, `check_post_duplicates` اجازه envelope تا `1048576` بایت دارند. ابزارهای دیگر، handshake و درخواست‌های عمومی این استثنا را نمی‌گیرند. درخواست بزرگ‌تر از سقف مطلق پیش از پردازش رد می‌شود.

خود `content` حداکثر `262144` بایت UTF-8 دارد؛ حداکثرها در کد clamp شده‌اند. سقف envelope شامل overhead مربوط به JSON escape متن فارسی نیز هست. تنظیمات در `config/king-mcp.php` هستند؛ env عمومی برای افزایش بی‌حد تعریف نشده است.

پاسخ mutation چند کپی HTML برنمی‌گرداند: مسیر فیلدهای تغییرکرده، checksum و اندازه را می‌دهد؛ `get_post` و `get_post_revision` برای متن کامل هستند. سقف پاسخ قبلی یک MiB حفظ شده است. dry_run، validate و duplicate check هیچ receipt، Post یا Revision ایجاد نمی‌کنند.

## لینک داخلی، Preview و انتشار عمومی

`PostInternalLinkSource` در Registry موجود ثبت شده و فقط مقاله‌های واقعاً published و رسیده به زمان انتشار را می‌دهد. `list_internal_link_targets` از `target_key=post` پشتیبانی می‌کند. URL از route همان installation ساخته می‌شود و دامنه‌ای در runtime ثابت نیست. Post به enum اکشن دکمه‌ها اضافه نشده؛ قابلیت جدید مخصوص Registry لینک داخلی است.

Preview از `TemplateService::findTemplateFor('post_single', $post)` و همان `viewOrFallback` عمومی استفاده می‌کند. به session مدیر فعال نیاز دارد؛ URL عمومی دارای bearer capability تولید نمی‌شود. هدرهای `private, no-store`, `X-Robots-Tag: noindex, nofollow`, `Referrer-Policy: no-referrer` و SEO noindex اعمال می‌شوند.

فیلترهای موجود `published()` برای آرشیو عمومی، نمایش تک‌مقاله، جستجوی وبلاگ، PublicSearch و Sitemap حفظ شده‌اند. Draft و مقاله زمان‌بندی‌شده قبل از موعد در مقصد لینک عمومی نیز ظاهر نمی‌شوند.

## تشخیص تکرار

Slug با اعتبارسنجی و unique index فعلی دیتابیس محافظت می‌شود. receipt مشترک جلوی ساخت مقاله دوم در retry همان درخواست را می‌گیرد؛ استفاده مجدد از همان کلید با ورودی متفاوت `idempotency_conflict` می‌دهد.

`check_post_duplicates` فقط در رکوردهای مجاز به دنبال برابری Slug، عنوان و متن نرمال‌شده می‌گردد؛ ی/ک عربی، فاصله و نیم‌فاصله نرمال می‌شوند. حداکثر ۱۰۰۰ رکورد و ۵۰ نتیجه دارد و رسیدن به سقف را صریح اعلام می‌کند. تحلیل معنایی، شباهت پیشرفته یا تضمین نبود تکرار در کل دیتابیس ارائه نمی‌کند. درخواست تازه با Slug تازه و محتوای مشابه خودکار ممنوع نمی‌شود؛ نویسنده باید نتیجه بررسی را ببیند.

## آزمون Local

تمام آزمون‌ها با PHP 8.4.23 و dependency tree موجود و منطبق C2 (Laravel 13.46.0 / MCP 1.4.0)، سورس همین workspace، SQLite `:memory:` و storage موقت اجرا شدند. vendor قدیمی اصلی Local تعویض نشد. هیچ credential واقعی، اتصال MCP بیرونی یا دیتابیس اصلی استفاده نشد.

اجرای هدفمند:

```powershell
$env:KING_MCP_TEST_AUTOLOAD='D:/khanelsf/king-c2-integration-20261213/worktree/vendor/autoload.php'
php -d memory_limit=512M vendor/bin/phpunit -c tests/mcp-phpunit.xml tests/Feature/Mcp/PostWritingTest.php tests/Feature/Mcp/PageWritingTest.php tests/Feature/Mcp/TemplateWritingTest.php tests/Feature/Mcp/PageBuilderMcpTest.php tests/Feature/Mcp/AiOAuthTest.php tests/Feature/Mcp/RemoteMcpTest.php --no-progress --do-not-cache-result --log-junit storage/framework/testing/blog-writing-final.xml
```

روی نصب با vendor منطبق composer.lock به override مربوط به autoload نیاز نیست. نتیجه نهایی: **۸۸ تست و ۱۰۵۴ assertion؛ بدون Failure، Error یا Skip**.

| مجموعه | تست | assertion |
| --- | --- | --- |
| Post Writing جدید | ۱۴ | ۲۳۰ |
| Page Writing | ۱۵ | ۱۶۴ |
| Template Writing | ۵ | ۵۷ |
| MCP خواندنی و guard | ۱۶ | ۱۳۷ |
| OAuth | ۲۲ | ۳۴۸ |
| Remote MCP | ۱۶ | ۱۱۸ |

Pint محدود روی فایل‌های جدید و فایل‌های کوچک ویرایش‌شده، syntax تمام ۲۷ فایل PHP تغییرکرده و `git diff --check` موفق بودند. قالب‌بندی سراسری فایل‌های بزرگ قدیمی انجام نشد.

سناریوی مقاله فارسی بیش از ۵۰۰۰ کلمه با HTML برابر ۵۹٬۴۴۷ بایت، دسته موجود، تصویر کتابخانه، جدول، H4، لینک مقاله مرجع و SEO از HTTP واقعی MCP در application تست ایجاد، خوانده، ویرایش، validate و با session مدیر Preview شده است. این یک fixture فنی برای سنجش طول است؛ تکرار متن در آن جای کیفیت‌سنجی تحریریه را نمی‌گیرد.

خروجی‌های بدون credential در مسیر ignored:

- `storage/framework/testing/blog-writing-demo.json`: ورودی نمونه و پاسخ واقعی ایجاد/Preview؛
- `storage/framework/testing/blog-writing-demo.html`: HTML واقعی Preview؛
- `storage/framework/testing/blog-writing-final.xml`: نتیجه JUnit.

رکوردها و رسانه fixture بعد از teardown از بین می‌روند؛ URLهای داخل نمونه، Preview زنده پس از پایان تست نیستند. تست Livewire واقعی نیز ویرایش SEO، حفظ جدول/تصویر، باقی‌ماندن Draft بعد از Save و انتشار فقط با اقدام مدیر را بررسی می‌کند.

## استقرار آینده روی Production

این بخش دستورالعمل است و اجرا نشده است.

1. سورس release را review و در محیط staging با vendor منطبق lock تست کنید؛ از دیتابیس و فایل‌ها نسخه پشتیبان بگیرید. vendor قدیمی Local را منتقل نکنید. dependency جدید یا build فرانت‌اند لازم نشده است.
2. ابتدا Flag وبلاگ را false نگه دارید. با `php artisan migrate:status` وضعیت migrationهای release را بررسی کنید. پیش‌نیازهای افزایشی این قابلیت روی یک نصب موجود King CMS/MCP عبارت‌اند از:

   - `2026_08_19_000000_create_revisions_table.php`: تاریخچه مشترک Page، Template و Post؛
   - `2026_12_14_000001_create_king_ai_oauth_tables.php`: اتصال‌ها و artifactهای OAuth و ارتباط Access Token با خانواده؛
   - `2026_12_14_000002_create_king_mcp_page_writing_tables.php`: جدول receipt مشترک `king_mcp_page_operations`؛ روشن‌کردن Page Writing لازم نیست؛
   - `2026_12_15_000001_allow_persistent_king_oauth_connections.php`: nullable بودن expiry برای سیاست اتصال پایدار در سورس فعلی OAuth.

   در زنجیره موجود MCP نیز `2026_12_02_000001_create_king_mcp_tokens_table.php` و `2026_12_12_000001_add_remote_identity_to_king_mcp_tokens.php` باید قبلاً اعمال شده باشند. وجود schema پایه کاربران، CMS، Template، SEO و Media Library نصب موجود نیز پیش‌فرض است؛ این release نصب اولیه King CMS نیست.

   فقط پیش‌نیازهای واقعاً pending را به ترتیب و پس از بررسی release اجرا کنید؛ migrationهای نامرتبط و بررسی‌نشده را همراه این قابلیت اجرا نکنید. وضعیت migrationهای Production در این کار خوانده یا تغییر داده نشده است.
3. Migration جدید release:

   ```sh
   git fetch origin upgrade/laravel13-c2
   git checkout upgrade/laravel13-c2
   git pull --ff-only origin upgrade/laravel13-c2
   php artisan migrate:status
   php artisan migrate --path=database/migrations/2026_12_21_000001_create_king_mcp_post_drafts.php --force
   composer dump-autoload --no-dev --optimize --no-scripts
   php artisan config:cache
   ```

   دستورات Git را فقط در checkout تمیز release اجرا کنید و Commit دریافتی را با Hash اعلام‌شده انتشار تطبیق دهید؛ اگر tip شاخه جلوتر رفته باشد، پیش از استقرار تفاوت‌ها را بررسی کنید. پیش‌نیازهای pending مرحله قبل باید پیش از migration جدید اعمال شوند. دستور مهاجرت بالا فقط جدول جدید `king_mcp_post_drafts` را می‌سازد و migration عمومی بدون path اجرا نمی‌کند.

   **Composer Install/Update و npm Build برای خود این تغییر لازم نیستند**، به شرط اینکه dependencyهای نصب مقصد از قبل با `composer.lock` همین پروژه منطبق باشند. هیچ‌یک از manifest/lockهای Composer یا npm تغییر نکرده‌اند. `dump-autoload` بالا برای کشف کلاس‌های جدید است. ناسازگاری vendor قدیمی نصب مقصد مسئله جداگانه‌ای است و با انتقال vendor قدیمی Local رفع نمی‌شود.

4. مقادیر deployment-owned فعلی OAuth، APP_URL، origin، installation ID، allowed origins و redirect URIها را حفظ کنید. برای فعال‌سازی پس از آماده‌شدن schema:

   ```dotenv
   KING_MCP_BLOG_WRITING_ENABLED=true
   KING_MCP_BLOG_WRITING_SCOPES=posts:read,posts:drafts:read,posts:create,posts:write,posts:validate,posts:preview,posts:categories:read,posts:revisions:read
   ```

   سپس config cache و workerهای طولانی‌عمر همان release را بازخوانی کنید. اگر `king-mcp.tools` محدود شده، یازده نام بالا را صریح اضافه کنید. مجوزهای قبلی و محدودیت رکوردها را حفظ کنید. Page/Template Writing می‌توانند خاموش بمانند.

5. محدودیت body وب‌سرور و PHP باید envelope مجاز مقاله را عبور دهد؛ خود برنامه همچنان برای سایر ابزارها سقف ۳۲ KiB را اجرا می‌کند. تنظیم عمومی MCP را برای این کار افزایش ندهید.
6. در AI Integrations، مدیر Scopeها و Toolهای وبلاگ و برای workflow کامل `site:read`, `media:read`, `links:read` و ابزارهای discovery مربوط را انتخاب و اتصال را مجدداً تأیید کند. هیچ مجوز publication تعریف نشده است.
7. ابتدا فقط کشف ابزار و validate/dry_run را بررسی کنید. ایجاد Draft واقعی و انتشار آن روی Production نیازمند دستور مستقل مالک است و در این مرحله انجام نشده است.

بازگشت عملیاتی: Flag وبلاگ را false کنید؛ برای حفظ تاریخچه و رسیدها جدول‌ها را حذف نکنید. داده مقاله‌های نوشته‌شده همچنان در پنل قابل مدیریت است. بازگرداندن سورس قدیمی، اصلاح محافظت خروجی HTML را نیز برمی‌گرداند؛ rollback سورس باید این موضوع را در review لحاظ کند.

## اتصال مجدد Codex

پس از استقرار و انتخاب مجوزها در King، همان نام اتصال OAuth و URL فعلی را نگه دارید. برای اتصال مستقیم CLI، syntax از `codex mcp login --help` نصب Local نیز بررسی شده است:

```sh
codex mcp login <existing-server-name> --scopes site:read,media:read,links:read,posts:read,posts:drafts:read,posts:create,posts:write,posts:validate,posts:preview,posts:categories:read,posts:revisions:read
```

در مرورگر با مدیر همان installation رضایت بدهید و ابزارها را پس از بازخوانی اتصال بررسی کنید. در اپ دسکتاپ می‌توان از Authenticate و سپس Restart اتصال استفاده کرد. bearer دستی را به اتصال OAuth اضافه نکنید. ابزارهای نوشته‌شده Local، تا استقرار و رضایت مجدد روی اتصال Production ظاهر نمی‌شوند.

مرجع رسمی OpenAI Docs: [MCP در Codex](https://learn.chatgpt.com/docs/extend/mcp?surface=cli). هیچ دستور login/logout یا تغییر تنظیمات اتصال واقعی در این کار اجرا نشده است.

## محدودیت‌های باقی‌مانده

- upload، taxonomy mutation، tag، fork منتشرشده، publish/delete MCP و تحلیل معنایی خارج محدوده‌اند.
- categoryهای قابل انتخاب در MCP فعلاً published هستند؛ مسیر مدیریت category موجود تغییری نکرده است.
- رابط HTML پیشرفته، ویرایشگر بصری جدید جدول ندارد؛ مدیر از source و Preview استفاده می‌کند.
- Retention و پاک‌سازی receipt/Revision و واگذاری ownership به خانواده OAuth جدید اضافه نشده است.
- Restore منابع حذف‌شده یا دیگر غیرمجاز را خودکار زنده نمی‌کند.
- آزمون مرورگر گرافیکی، استرس چندپردازه MySQL و چندگرهی انجام نشده است؛ مدل lock فایل موجود حفظ شده است.
- کل پروژه و همه ماژول‌های نامرتبط تست نشده‌اند؛ مجموعه‌های هدفمند MCP و Post اجرا شده‌اند.

## فایل‌های تغییرکرده

جدید:

- `app/CMS/Application/Posts/PostInputValidator.php`
- `app/CMS/Application/Posts/PostPersistence.php`
- `app/CMS/Application/Posts/PostWritePolicy.php`
- `app/CMS/Application/Posts/PostWritingService.php`
- `app/CMS/InternalLinks/Sources/PostInternalLinkSource.php`
- `app/Mcp/Tools/PostTool.php`
- `app/Services/Revisions/PostRevisionSnapshot.php`
- `database/migrations/2026_12_21_000001_create_king_mcp_post_drafts.php`
- `resources/views/filament/posts/revision-history.blade.php`
- `tests/Feature/Mcp/PostWritingTest.php`
- همین گزارش.

اصلاح‌شده:

- `.env.example`, `config/king-mcp.php`
- `app/CMS/Application/Pages/PageWritingService.php`
- `app/CMS/Application/Queries/PageBuilderDiscovery.php`
- `app/Filament/Pages/AiIntegrations.php`
- `app/Filament/Resources/PostResource.php`
- `app/Filament/Resources/PostResource/Pages/CreatePost.php`
- `app/Filament/Resources/PostResource/Pages/EditPost.php`
- `app/Http/Controllers/Admin/PreviewController.php`
- `app/Mcp/Security/McpAccess.php`
- `app/Mcp/Security/McpTokenService.php`
- `app/Mcp/Servers/KingPageBuilderServer.php`
- `app/Mcp/Tools/ReadTool.php`, `app/Mcp/Tools/ToolCatalog.php`
- `app/Models/Post.php`, `app/Providers/PostServiceProvider.php`
- `app/Services/Revisions/RevisionService.php`, `app/Support/RichText.php`
- `resources/views/blog/show.blade.php`
- `resources/views/partials/blocks/template_single_content.blade.php`
- `routes/web.php`
