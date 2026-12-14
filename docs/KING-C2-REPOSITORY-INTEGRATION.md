# King CMS — C2 Repository Integration

تاریخ گزارش: 2026-12-14، منطقه زمانی Asia/Tehran. **تصمیم نهایی: Staging No-Go تا تکمیل پذیرش تعاملی مرورگر.** انتقال به Branch مستقل و آزمون‌های خودکار انجام شد و Regression جدیدی مشاهده نشد؛ آزمون تعاملی پنل به علت خرابی دسترسی مرورگر کامل نشد. این نتیجه شکست محصول را اثبات نمی‌کند، اما شرط پذیرش صریح این مرحله را نیز تأمین نمی‌کند. هیچ استقرار، اتصال به سرور واقعی، Merge یا Push انجام نشده است.

## شاخه، Checkpoint و حفاظت main

- Repository اصلی: `D:\khanelsf\khanelsf`؛ Branch اصلی همچنان `main` و HEAD آن `d006c3ffeb3a0b5e2bd82faee274ff316b7e6248` است.
- Worktree مستقل: `D:\khanelsf\king-c2-integration-20261213\worktree`، Branch: `upgrade/laravel13-c2`.
- مبنای Branch شامل تمام 25 مسیر dirty/untracked لازم پروژه اصلی است؛ مبنا صرفاً HEAD قدیمی نیست. تغییرات Remote MCP پیش از ارتقا در Commit مستقل ثبت شدند.
- Checkpoint: `checkpoint/pre-c2-20261213` در Commit `896bea90a75f6d0c8eb2333b5cd9a92ed5bacb87`.
- Bundle قابل بازیابی: `D:\khanelsf\king-c2-integration-20261213\checkpoint\pre-c2.bundle`؛ SHA-256: `9e7a27d4b2e59f025073099eb39d26991ffbf5f86f98f8b1e9ee7aaa5f52810c`. صحت bundle با `git bundle verify` تأیید شد. این bundle افزایشی و نیازمند original HEAD ذکرشده است؛ نسخه کامل تاریخچه نیست. snapshot فایل‌های تغییرکرده و هش‌ها نیز بیرون سورس در `checkpoint/files` حفظ شدند.
- کنترل نهایی: هش 1630 فایل حفاظت‌شده بدون اختلاف؛ HEAD، Branch، status و index/staged diff پروژه اصلی همان وضعیت آغاز هستند. `.env`، token یا تنظیم سراسری Codex/PHP/Node تغییر نکرد.
- Dump قدیمی `backups/noor-before-template-work-2026-08-16.sql` از قبل در تاریخچه/درخت main بود؛ در این مرحله اضافه یا بازنویسی نشده و از Artifact حذف شده است. خروجی‌های runtime قدیمی و Workbook موجود در Git نیز از Artifact حذف شدند. تاریخچه موجود پاک‌سازی نشد.

Commitهای Integration تا مبنای Artifact:

| Commit | موضوع |
| --- | --- |
| `dfe47dd10a6bafc950049f4c2329c5594884b7b1` | feat(mcp): checkpoint secure remote read-only access |
| `896bea90a75f6d0c8eb2333b5cd9a92ed5bacb87` | docs: preserve approved C2 assessment and release evidence |
| `c882f870752fc0fe494d4d13d89eddae67e04b8b` | build: integrate approved Laravel 13 C2 stack and release fixes |
| `b10fdeecdf72089cd362afb60758730e25560496` | build: prepare package builds and staging acceptance checklist |
| `e942c18a50fa3dd438cebfeddc6672130e678243` | build: publish assets from the approved Filament and Jalali packages |
| `feba7df2949d995c2fac59cdee2e71c710f54c50` | docs: record integration baseline changes and pending browser acceptance |

Commit گزارش نهایی پس از این Commitها فقط مستندات و خلاصه شواهد را اضافه می‌کند؛ مبنای دقیق سورس Artifact `feba7df2949d995c2fac59cdee2e71c710f54c50` است.

## تطبیق بسته انتقال و دامنه تغییر

Manifest پیش از اعمال: 48 فایل، صفر drift؛ `git apply --check` موفق. patch جامع `patches/integration-from-current-main.patch` یک بار اعمال شد؛ شش patch گروهی دوباره اعمال نشدند. کنترل نهایی نیز هش هر 48 فایل را با `c2_after_sha256` یکسان یافت.

دو فایل `optional-calendar-runtime-tests.patch` پس از بازبینی منتقل شدند: `tests/Feature/Upgrade/JalaliCompatibilityTest.php` و `tests/Feature/Upgrade/RuntimeSmokeTest.php`؛ ده تست دائمی، 89 assertion. bootstrap بومی PHPUnit همان `vendor/autoload.php` است؛ Provider/Bootstrap ارزیابی منتقل نشد.

اختلاف‌های مجاز افزوده بر 48 فایل: قاعده `/packages/*/node_modules/` در `.gitignore` برای خروجی Build پکیج، چک‌لیست Staging و گزارش حاضر، و انتشار 16 asset موجود Filament/Jalali از نصب تمیز Lock. فهرست 16 فایل در `generated-asset-changes.json` ثبت است. این موارد قابلیت جدید CMS ایجاد نمی‌کنند. یک PDF نمونه ردیابی‌شده که تست‌ها بازتولید کردند، دقیقاً از HEAD همین Branch بازگردانده شد؛ هیچ `reset --hard` یا `clean` اجرا نشد.

پکیج تقویم در مسیر واقعی `packages/king-filament3-jalali-legacy` نگهداری شد: Composer path نسبی، `symlink=false`، Source/Compiled، NPM Lock، LICENSE، THIRD-PARTY-NOTICES، RELEASE-MANIFEST و provenance حفظ شدند. Upstream ثبت‌شده `mokhosh/filament-jalali` نسخه 3.5.0 و commit `ab965d91f3f75d6786cac6c0d2a4e420b5cd2b3a` است. هیچ رجیستری یا مخزن عمومی ساخته نشد. پکیج path مستقل Composer Lock ندارد؛ قفل Composer آن در Lock ریشه پروژه و NPM Lock داخل پکیج است.

## نسخه‌ها و نصب تمیز

| جزء | نسخه واقعی آزموده‌شده |
| --- | --- |
| PHP | 8.4.28، runtime مجزای محلی |
| Laravel | 13.46.0 |
| Filament | 3.3.62 |
| Livewire | 3.8.14 |
| Laravel MCP | 1.4.0 |
| King Filament Jalali Legacy | 1.0.1 |
| Morilog Jalali | 3.5.0 |
| Jalaliday / Dayjs / esbuild تقویم | 3.1.1 / 1.11.23 / 0.28.2 |
| Node / npm | 24.24.0 / 11.21.3 |
| Vite / Tailwind | 6.4.6 / 3.4.19 |
| Composer نصب‌کننده | PHAR مجزای 2.11.4 |
| PHPUnit | 11.5.58 |
| MariaDB | 11.4.14، InnoDB ایزوله |

`artisan about` نسخه Composer قابل‌کشف سراسری 2.8.8 را نشان می‌دهد؛ فرمان‌های نصب/validate/audit با مسیر صریح PHAR 2.11.4 اجرا شدند و Composer سراسری تغییر نکرد.

- Worktree پیش از نصب vendor نداشت: نصب واقعی 164 پکیج از Lock، بدون update، همراه optimized autoload، package discovery و scripts موفق؛ 346.87 ثانیه. Validate، platform requirements، audit کامل و audit بدون dev موفق؛ advisory و abandoned خالی.
- `npm ci`، audit و Frontend Build موفق؛ audit شامل صفر vulnerability در تمام شدت‌ها. هش Lockها با بسته مصوب یکسان ماند. npm هشدار allowScripts درباره اسکریپت esbuild داد؛ تنظیم global یا allowlist تغییر نکرد و Build موفق بود.
- پکیج تقویم: npm ci، audit، Build و Build دوباره از copy تمیز مستقل موفق. SHA-256 asset committed و هر دو Build یکسان: `9a33f2567a17f3a0978e2ac2968e07a4f897cdd4ddb2625179c9bccd44a030b2`.
- Artisan boot، Filament Assets، config cache، route cache/list و clear موفق. cache محیط آزمایش داخل ZIP نیست.
- Reflection runtime نشان داد 1408 فایل includeشده و کلاس‌های کلیدی از Worktree همان Branch بارگیری می‌شوند؛ escape به Sandbox صفر، path package بدون symlink.
- نصب no-dev در `production-candidate` مستقل و بدون vendor قبلی انجام شد: 131 پکیج، dev=false، بدون dev-package؛ 275.90 ثانیه. platform/audit/boot/assets/config cache/route cache موفق. ابزارهای portable، اسکریپت‌های ارزیابی، credential و DB fixture بیرون سورس باقی ماندند.
- ZIP نهایی در مسیر مستقل `relocated-release` استخراج شد؛ platform check، Artisan boot و probe پیش‌فرض‌ها از همان مسیر استخراج‌شده انجام شد. جزئیات خروجی در شواهد `relocated-*` است.

## آزمون‌ها و مقایسه بر اساس نام و علت

اعداد جدول به ترتیب تعداد تست / assertion / failure / error / skip هستند. خروجی غیرصفر full و new-blocks پنهان یا bypass نشد.

| مجموعه | نتیجه |
| --- | --- |
| Baseline آخرین مرحله | 1642 / 15911 / 23 / 4 / 4؛ pass=1611 |
| Full جدید | 1652 / 16241 / 22 / 4 / 3؛ pass=1623 |
| زیرمجموعه 1642 تست اصلی در Full جدید | 1642 / 16152 / 22 / 4 / 3؛ pass=1613 |
| ده تست دائمی اضافه | 10 / 89 / 0 / 0 / 0؛ همه موفق |
| MCP مستقل | 32 / 255 / 0 / 0 / 0 |
| Critical: Revision، Migration، auth/checkout، calculator، gallery و سایر مسیرهای تعریف‌شده | 188 / 2577 / 0 / 0 / 0 |
| بلوک‌های جدید | 30 / 1724 / 1 / 0 / 0؛ یک failure تاریخی همان P2 |
| Migration/Bootstrap روی MariaDB واقعی ایزوله | 6 / 766 / 0 / 0 / 0 |
| تقویم در Chrome headless | 30 بررسی موفق |
| Stepper در Chrome headless با JS واقعی محصول | 13 بررسی موفق |

تمام 1642 نام اصلی حفظ شدند؛ missing=0، pass→failure/error/skip=0، Regression جدید=0. هر ده تست افزوده pass است. هر 26 شکست باقی‌مانده با نام، وضعیت، محل assertion/exception و عبارت مورد انتظار Baseline تطبیق دارد؛ UUID و timestamp تولیدی برای مقایسه علت نرمال شدند. گزارش کامل در `integration-comparison.json` است.

دو تفاوت با Baseline به صورت مستقل توضیح داده شدند، بدون توسعه رفع بدهی:

1. `ProductImportTest::test_real_lsf_workbook_in_isolated_test_database` از skip به pass تبدیل شد؛ Workbook از قبل tracked در این Repository موجود است، در Sandbox مرجع در دسترس نبود. تست روی DB ایزوله اجرا شد و 240 assertion افزود. Workbook به‌عنوان fixture جدید ساخته یا به Git اضافه نشد و در Artifact نیست.
2. `TestimonialsSliderTest::test_multiple_items_render_first_active_navigation_indicators_and_accessibility_contract` از failure به pass تبدیل شد؛ Baseline در assertion خط 84 به رشته LF حساس است، فایل CSS مرجع CRLF داشت و checkout این Branch LF دارد. هش بایت و مقایسه متن نرمال‌شده برای این اختلاف ثبت شده است. یک assertion اضافی اجرا شد. هیچ تست یا منطق Testimonials تغییر نکرد؛ این مورد از فهرست بدهی اصلی حذف نشده است.

جمع اختلاف assertion نسبت به Baseline: 240 + 1 + 89 = 330؛ 15911 + 330 = 16241. سه skip باقی‌مانده آزمون‌های واقعی Zarinpal Sandbox هستند و اجرا/موفقیت آن‌ها ادعا نمی‌شود. بانک، سایت واقعی و اطلاعات عملیاتی استفاده نشدند.

### امنیت MCP و HTTPS

32 تست و 255 assertion مستقل موفق. آزمون HTTPS جدا با گواهی واقعاً validateشده، Streamable HTTP، initialize/notification/tools list، هویت سایت fixture و read tools موفق: 13 ابزار، 50 نوع بلوک. `get_site_context`، `list_pages`، `list_block_types` و `get_block_schema` اجرا شدند؛ snapshot CMS قبل/بعد بدون تغییر بود. این آزمون از fixture محلی با APP_ENV production استفاده کرد و به `khanelsf.ir` متصل نشد. موقتاً remote فقط در fixture مستقل امنیتی آزموده شد؛ پیش‌فرض سورس/Artifact غیرفعال است و Production یا تنظیم Codex تغییری نکرد.

### MariaDB، Media و Revision

MariaDB portable مرحله قبل با binary hash و datadir واقعی کنترل‌شده مجدداً استفاده شد؛ سرویس Windows نصب نشد. bind فقط 127.0.0.1، پورت 57336، datadir `king_p2_mysql_testing_c2_debt` و DB جدید `king_p2_c2131213_testing` بود. guard علاوه بر نام، @@datadir واقعی را پیش از نوشتن تأیید کرد؛ workerها همان guard را دارند. TMP/TEMP فقط برای فرمان‌های آزمون به مسیر fixture شناخته‌شده اشاره داشتند.

Migration/Bootstrap واقعی: 6 تست، 766 assertion موفق. در Full، CommerceInnoDbConcurrency شامل 6 تست/40 assertion، ProductPriceFreshnessMySqlMigration شامل 1/10 و ShopFilterMySql شامل 1/6 همگی موفق و فعال بودند. `explicit-defaults-for-timestamp=0` در این fixture برای سازگاری تاریخی مشخص شد؛ پذیرش نسخه و sql_mode واقعی سرور هنوز لازم است. این شواهد ادعای نسخه یا schema Production نیست.

در Full، کلاس‌های دارای Media در نام 50 تست/381 assertion و PageRevisionHistory هفت تست/66 assertion همگی موفق بودند. این پوشش خودکار، آزمون تعاملی ذخیره و restore در مرورگر را جایگزین نمی‌کند.

## آزمون تعاملی مرورگر واقعی

تست با یک تب جدید Chrome، runtime مستقل no-dev و DB مصنوعی `browser_testing.sqlite` انجام شد؛ مسیرها loopback بودند و ارتباط خارجی Laravel HTTP با guard رد می‌شد. هیچ صفحه واقعی ساخته یا منتشر نشد. اطلاعات ورود مصنوعی خارج Git/Artifact نگهداری و نمایش داده نشد؛ گزینه ذخیره گذرواژه انتخاب نشد.

| مسیر | مشاهده و حد تأیید |
| --- | --- |
| ورود مدیر، Dashboard و فهرست Page | موفق در Chrome واقعی |
| ایجاد و ذخیره صفحه | Page 4 با slug `c2-ui-created` و status=draft از UI ساخته و پس از redirect در DB خواندنی تأیید شد |
| تاریخ جلالی | انتخاب 1405/09/15 ساعت 00:00 در picker واقعی، ذخیره Gregorian برابر `2026-12-06 00:00:00` تأیید شد |
| Page Builder | editor و inspector بلوک‌ها باز و کنترل‌ها مشاهده شدند |
| Action picker | فقط صفحات منتشرشده نمایش داده شدند؛ انتخاب Page 2 در UI مشاهده شد؛ ذخیره این تغییر تکمیل نشد |
| Media picker | Media 1 انتخاب شد و دکمه به «تغییر تصویر» تبدیل شد؛ ذخیره/بازخوانی تکمیل نشد. thumbnail اولیه به Router بیرون سورس و junction مربوط بود؛ با اصلاح فقط harness، URL canonical تصویر HTTP 200 و JPEG معتبر داد؛ مشاهده thumbnail پس از reload تأیید نشد |
| تغییر ترتیب | Drag واقعی انجام شد و ترتیب feature_grid سپس hero در UI مشاهده شد؛ ذخیره انجام نشده و DB هنوز ترتیب اولیه دارد |
| Template Editor | تست خودکار load موفق؛ آزمون تعاملی کامل نشده |
| Revision save/reload/restore | تست‌های خودکار موفق؛ آزمون تعاملی کامل نشده |
| Preview و تعامل Default/Steps، Pricing Models، Horizontal/Bento، Split FAQ، Blueprint روشن/تیره | تست‌های خودکار مربوط اجرا شدند؛ پذیرش بصری/تعاملی مرورگر کامل نشده |

خرابی ابزار دسترسی: `The browser access host is unavailable`؛ مسیر Windows جایگزین نیز `could not capture accessibility state for browser window 1246546` داد. انتخاب دوباره پنجره، فعال‌سازی و capture بدون AX بازیابی موفق نداشت؛ پس از شکست بازیابی از input کور خودداری شد. تغییرات Action/Media/Reorder ناتمام «ذخیره‌شده» گزارش نشده‌اند. تب آزمایشی باز مانده، چون بستن آن با ابزار خراب قابل تأیید نبود؛ تب‌های دیگر کاربر دست‌نخورده‌اند. PHP helper و MariaDB اختصاصی پس از آزمون خاموش شدند.

## بدهی فنی باقیمانده

27 مورد ثبت‌شده مرحله قبل در دامنه رفع دوباره قرار نگرفتند. 26 مورد زیر همچنان شکست دارند؛ مورد Testimonials حساس به پایان‌خط به عنوان بدهی Baseline حفظ می‌شود. هیچ شواهد تازه‌ای در این مرحله برای مسدودکننده امنیت/حفاظت داده بودن این موارد به دست نیامد. با این حال suite سبز کامل نیست و این محدودیت باید در پذیرش Staging دیده شود.

| تست | وضعیت | محل شکست، برابر Baseline |
| --- | --- | --- |
| `AdminSalesNavigationTest::test_sales_navigation_has_the_five_entries_in_order_without_a_separate_shop_group` | failure | `tests/Feature/AdminSalesNavigationTest.php:36` |
| `AdminSalesNavigationTest::test_denied_order_permission_hides_orders_and_keeps_the_other_sales_entries` | failure | `tests/Feature/AdminSalesNavigationTest.php:87` |
| `BlockBuilderEditorTest::test_registered_static_and_dynamic_blocks_render_as_canvas_cards_with_inspectors` | failure | `tests/Feature/BlockBuilderEditorTest.php:185` |
| `BlockFoundationTest::test_registry_resolves_the_explicit_hero_definition_and_metadata` | failure | `tests/Feature/BlockFoundationTest.php:36` |
| `BlockFoundationTest::test_page_builder_keeps_the_current_hero_block_schema_and_data_shape` | failure | `tests/Feature/BlockFoundationTest.php:114` |
| `BlockFoundationTest::test_template_builder_keeps_the_current_hero_block_schema` | failure | `tests/Feature/BlockFoundationTest.php:144` |
| `BlogCollectionFoundationTest::test_adapter_maps_real_post_fields_without_queries_or_blog_specific_dto` | failure | `tests/Feature/BlogCollectionFoundationTest.php:39` |
| `BlogCollectionFoundationTest::test_category_archive_eager_loads_media_once_for_multiple_posts` | failure | `tests/Feature/BlogCollectionFoundationTest.php:221` |
| `BlogCollectionFoundationTest::test_search_eager_loads_media_once_for_multiple_results` | failure | `tests/Feature/BlogCollectionFoundationTest.php:345` |
| `CTAV2Test::test_image_cta_uses_a_viewport_surface_with_a_bounded_inner_container` | failure | `tests/Feature/CTAV2Test.php:59` |
| `CTAV2Test::test_modal_form_action_is_lazy_and_fragment_contains_cta_attribution` | failure | `tests/Feature/CTAV2Test.php:224` |
| `HeroNormalizedRenderingTest::test_hero_three_legacy_and_v2_render_with_stats_icon_and_media_parity` | failure | `tests/Feature/HeroNormalizedRenderingTest.php:46` |
| `HeroViewLoadingTest::test_theme_sections_follow_the_same_builder_item_without_a_full_render` | failure | `tests/Feature/HeroViewLoadingTest.php:57` |
| `HeroViewLoadingTest::test_dotted_theme_settings_persist_reload_and_render_on_frontend` | error | `tests/Feature/HeroViewLoadingTest.php:80` |
| `HeroViewLoadingTest::test_paths_theme_settings_persist_reload_and_render_on_frontend` | error | `tests/Feature/HeroViewLoadingTest.php:116` |
| `HeroViewLoadingTest::test_rapid_theme_changes_persist_only_the_last_livewire_state` | error | `tests/Feature/HeroViewLoadingTest.php:147` |
| `LeadGenerationFoundationTest::test_crm_placeholders_are_replaced_by_real_resources` | failure | `tests/Feature/LeadGenerationFoundationTest.php:213` |
| `ProductFilamentFoundationTest::test_admin_can_save_a_product_specification_from_filament` | failure | `tests/Feature/ProductFilamentFoundationTest.php:40` |
| `ProjectCollectionFoundationTest::test_adapter_maps_real_project_fields_without_queries_or_project_specific_dto` | failure | `tests/Feature/ProjectCollectionFoundationTest.php:42` |
| `PublicRoutesTest::test_frontend_layout_includes_the_canonical_custom_font_styles` | failure | `tests/Feature/PublicRoutesTest.php:52` |
| `PublicRoutesTest::test_hero_three_split_stats_template_renders` | failure | `tests/Feature/PublicRoutesTest.php:511` |
| `ServiceBlocksTemplateRuntimeTest::test_visual_project_cards_keep_one_two_three_and_five_items_in_the_same_grid` | failure | `tests/Feature/ServiceBlocksTemplateRuntimeTest.php:238` |
| `ServiceCollectionFoundationTest::test_adapter_maps_service_to_model_free_nullable_item_without_queries` | failure | `tests/Feature/ServiceCollectionFoundationTest.php:32` |
| `ServiceRecipePreviewIntegrationTest::test_admin_can_preview_all_service_lifecycle_states_through_the_same_runtime` | failure | `tests/Feature/ServiceRecipePreviewIntegrationTest.php:72` |
| `SettingsServiceTest::test_font_css_cannot_be_injected_through_name_or_file_value` | failure | `tests/Feature/SettingsServiceTest.php:227` |
| `SiteFooterTemplateTest::test_draft_preview_seed_and_scoped_responsive_contract_are_available` | error | `tests/Feature/SiteFooterTemplateTest.php:216` |

## Artifact مستقل

- ZIP: `D:\khanelsf\king-c2-integration-20261213\artifacts\king-c2-feba7df2949d-no-dev.zip`
- اندازه: 91266545 بایت؛ 15736 فایل به همراه manifest درون ZIP.
- SHA-256: `6b6375713d1a4b166acda826ec74e7e58fa447d1eb8767f28ffe391f8237e1b6`
- Manifest: `D:\khanelsf\king-c2-integration-20261213\artifacts\king-c2-files.json`؛ SHA-256: `2368983361c608ac616efdb1fbef9c13eb1bacdf28ab9470f4305e0849a20724`.
- checksumها در `artifacts/SHA256SUMS.txt`؛ CRC ZIP و SHA-256 تمام ورودی‌ها بعد از ساخت بررسی شدند. نصب no-dev واقعی است؛ vendor از Sandbox/Worktree کپی نشده است.
- سورس بسته دقیقاً با Commit `feba7df2949d995c2fac59cdee2e71c710f54c50` تطبیق دارد؛ assets خروجی npm و vendor نصب‌شده از Lock افزوده شده‌اند. گزارش نهایی بعداً در Commit مستندات قرار می‌گیرد و داخل همین ZIP نیست.
- `.env` واقعی، DB/dump، fixture CMS، Workbook، credential، تست‌های CMS، node_modules، ابزارهای PHP/Node، cache، log، media مصنوعی، session، junction `public/storage` و output/tmp/runtimeهای قدیمی از ZIP حذف شدند. LICENSE/NOTICE و package source/compiled داخل بسته هستند. manifest فهرست حذف‌های tracked را دارد؛ فایل‌های قدیمی از Repository حذف نشدند.
- cache آزمون داخل ZIP نیست. در probe استخراج‌شده، هر دو `king-mcp.enabled` و `king-mcp.remote.enabled` بدون env override برابر false بودند. اسرار و APP_KEY آزمون در ZIP ذخیره نشده‌اند.
- فایل `.zip.incomplete` حاصل قطع قبلی، Artifact معتبر نیست و برای جلوگیری از اشتباه با پسوند مشخص خارج سورس باقی مانده است؛ فقط ZIP و SHA بالا مرجع‌اند.

## مسیر Staging و Rollback

چک‌لیست اجرایی: [KING-C2-STAGING-CHECKLIST.md](KING-C2-STAGING-CHECKLIST.md). شامل تطبیق PHP CLI/FPM و افزونه‌ها، DB/sql_mode/engine/timezone، Composer/Node، مجوزهای storage، queue/scheduler، Nginx/HTTPS، Backup/Restore drill، migration ledger/schema پیش و پس، Smoke پنل و سایت و بازگشت هماهنگ کد/DB/storage است.

پیش‌شرط رفع No-Go فعلی: دسترسی سالم مرورگر و تکمیل Save/Reload Media/Action/Reorder، Revision Restore، Template Editor و Preview بصری/تعاملی تمام قالب‌های خواسته‌شده روی fixture مستقل. سپس باید گزارش و تصمیم با شواهد جدید به‌روز شوند. توسعه CMS یا رفع 27 بدهی تاریخی به این شرط اضافه نشده است.

پس از پذیرش تعاملی، ورود به Staging همچنان نیازمند محیط مستقل، اسرار همان نصب، backup و restore drill، تطبیق platform، بررسی schema/ledger و migration روی clone است. downgrade صرف Composer یا `migrate:rollback` کور، Rollback مطمئن نیست. Remote MCP باید غیرفعال بماند؛ فعال‌سازی آن بررسی مستقل آینده دارد.

**Production Go صادر نشده است.** هیچ سرور، دیتابیس اصلی، Remote Git یا تنظیمات عملیاتی Codex لمس نشده است. در پایان این مرحله کار متوقف می‌شود.

## فهرست دقیق 48 فایل بسته مصوب

- `.node-version` — add
- `app/Http/Controllers/Client/ProfileController.php` — modify
- `app/Http/Controllers/Client/RegisteredUserController.php` — modify
- `app/Models/Revision.php` — modify
- `app/Services/ModuleService.php` — modify
- `composer.json` — modify
- `composer.lock` — modify
- `database/migrations/2026_10_11_100000_create_service_offering_contract_foundation.php` — modify
- `database/seeders/DatabaseSeeder.php` — modify
- `package-lock.json` — modify
- `package.json` — modify
- `packages/king-filament3-jalali-legacy/CHANGELOG.md` — add
- `packages/king-filament3-jalali-legacy/KING-FORK-PROVENANCE.md` — add
- `packages/king-filament3-jalali-legacy/LICENSE.md` — add
- `packages/king-filament3-jalali-legacy/README-KING.md` — add
- `packages/king-filament3-jalali-legacy/README.md` — add
- `packages/king-filament3-jalali-legacy/RELEASE-MANIFEST.json` — add
- `packages/king-filament3-jalali-legacy/SYNC.md` — add
- `packages/king-filament3-jalali-legacy/THIRD-PARTY-NOTICES.md` — add
- `packages/king-filament3-jalali-legacy/_ide_helper.php` — add
- `packages/king-filament3-jalali-legacy/bin/build.js` — add
- `packages/king-filament3-jalali-legacy/composer.json` — add
- `packages/king-filament3-jalali-legacy/config/filament-jalali.php` — add
- `packages/king-filament3-jalali-legacy/package-lock.json` — add
- `packages/king-filament3-jalali-legacy/package.json` — add
- `packages/king-filament3-jalali-legacy/resources/js/components/filament-jalali.js` — add
- `packages/king-filament3-jalali-legacy/resources/js/dist/components/filament-jalali.js` — add
- `packages/king-filament3-jalali-legacy/resources/views/jalali-date-time-picker.blade.php` — add
- `packages/king-filament3-jalali-legacy/src/Commands/FilamentJalaliCommand.php` — add
- `packages/king-filament3-jalali-legacy/src/Facades/FilamentJalali.php` — add
- `packages/king-filament3-jalali-legacy/src/FilamentJalali.php` — add
- `packages/king-filament3-jalali-legacy/src/FilamentJalaliServiceProvider.php` — add
- `resources/views/vendor/filament-jalali/jalali-date-time-picker.blade.php` — modify
- `tests/Feature/AuthenticatedCheckoutTest.php` — modify
- `tests/Feature/BackupFoundationTest.php` — modify
- `tests/Feature/CalculatorWeightedConfigurationTest.php` — modify
- `tests/Feature/ClientProjectTaskDeliveryTest.php` — modify
- `tests/Feature/ConstructionCalculatorTest.php` — modify
- `tests/Feature/GalleryModuleTest.php` — modify
- `tests/Feature/HeroV2AuditCommandTest.php` — modify
- `tests/Feature/HeroV2EditorTest.php` — modify
- `tests/Feature/MenuManagementUxTest.php` — modify
- `tests/Feature/PageRevisionHistoryTest.php` — modify
- `tests/Feature/ServiceDeliveryMigrationCompatibilityTest.php` — modify
- `tests/Feature/ServiceOfferingFeaturesTest.php` — modify
- `tests/Feature/SiteFooterSchemaCompatibilityTest.php` — modify
- `tests/Feature/TemplateBuilderTest.php` — modify
- `tests/Support/CreatesCanonicalMedia.php` — add

## شواهد قابل بازیابی

ریشه شواهد محلی خارج Git: `D:\khanelsf\king-c2-integration-20261213\evidence`. خلاصه بدون credential در `docs/evidence/c2-integration-summary.json` نگهداری می‌شود. raw logها، XML نام تست‌ها و cause review در همین ریشه باقی‌اند؛ این‌ها داخل release نیستند.

| فایل شاهد | SHA-256 |
| --- | --- |
| `manifest-preflight.json` | `561399b42a076fa673868e0edf1fa68a79279bec6ad325e499b0443731243118` |
| `manifest-final.json` | `997ff0fd868550510e24845e0163cf878450e0db63ee8f1e9ffa89d789d23b89` |
| `checkpoint.json` | `7e0e74bf57d0791d566250d7cba8e91600debc77787cca9072aa2f277b90b3f8` |
| `main-integrity.json` | `0feb246807672c2a06b5c909c2edf153c28843b1f55fa16b6966f510abed25c7` |
| `integration-comparison.json` | `e4f3772d712073baa284db4e6eeddb41b59b61fe0d942b5dbccd1168c1ee0f81` |
| `css-line-endings.json` | `3fab342f12efe886cfe2206bed5a013a76f4f735886bfbb30bb2742ad0dcde1d` |
| `generated-asset-changes.json` | `ee6ddd2cc2d22677c0e41586fb2e5ab20a71bc79b9990956ac414b98a1ead4a4` |
| `full.xml` | `ef3b99c46580dff69725126f430f4f3cde7eea63f45bd75c668e67361d7513df` |
| `mcp.xml` | `73535d249b209690b92c870725cc88feb28fe4e235437c915de47561a7313a5d` |
| `https.txt` | `8a612bd3eac7606a1c3fe794474818c8d89d0b006388375beac67e0c6024fd49` |
| `calendar-runtime.xml` | `23efc341c2b6965067613eeb31203715ce1848d3a52b8b42341ba0aabf0ae862` |
| `critical.xml` | `ecc4fae4042246cb0e75ac156eb4b60ad14a42bb891845d179254edcee0f8afc` |
| `new-blocks.xml` | `42663582133efba20a2869336f43c74b3691b34f2f6ee3f2c748bef0ff062726` |
| `mysql-migration-bootstrap.xml` | `fb754aa61562ae199df6046c0a35e7f1d32e2e8a071ba394f4c6fc433baa763f` |
| `mysql-instance.json` | `fbc93532507b5ed1970fa2bc8cd20a5e40cf49f917bd7d19a81c405aada723a4` |
| `native-ui.json` | `588ccd6c3872336ea20f03d2d91a5cdcfae60c21c61d52283f9385e803ddf634` |
| `calendar-browser.json` | `e5147c492ce9353c7fb387e772061a97744e4dbedb5c05a11b6b5faba77bda65` |
| `stepper-browser.json` | `0a9d41fb6d38ed5ff96693a927ab30ee773abbeb03881f9a48d0d6517b4e0dda` |
| `release-artifact.json` | `89671b6c65166da6e7325fa12cc0c4c6f466a0f015fb082bb83898244f1386f8` |
| `release-content-check.json` | `d540706e63196480e25196ee45b492969486782d256cacaf9e7eac39b341f5c9` |
| `production-inventory.json` | `a63be300635dfd89bb94467121bef1344fa8cc5b4febbe28bf9010f9d4bda680` |
| `runtime-isolation.json` | `024d93d65cf67efcd8a27c6a50d1ab0bacfb201c09a76858831be29e1f8569c5` |
| `relocated-defaults.txt` | `b1e9ffc31d499becfe389a57410560d0fbabfa58387e42c0f8a3c1d4673b1d30` |
| `shutdown.json` | `385738239bd13585f1b7a6af480766c1465b111e4508c41f810e51eb34049179` |
| `composer-audit-all.txt` | `851e471fba40aa9f3097e61faea3df7fb5583a200d95e5dd571aabfc22cc75d7` |
| `composer-audit-prod.txt` | `851e471fba40aa9f3097e61faea3df7fb5583a200d95e5dd571aabfc22cc75d7` |
| `production-audit.txt` | `851e471fba40aa9f3097e61faea3df7fb5583a200d95e5dd571aabfc22cc75d7` |
| `frontend-audit.txt` | `8456761b0eb44dc1bbb51d83a276177d05d0eb05cbff04163daafd525dd7c649` |
| `calendar-audit.txt` | `5a6e3b56f831b14e1d3927220756e80d49e84d43a9160f6f1391f8b79e72d4b6` |
