# King CMS — Option C2 Stabilization & Migration Readiness

تاریخ: ۱۳ دسامبر ۲۰۲۶؛ محیط Windows ایزوله.

**تصمیم: No-Go برای انتقال فعلی به Repository اصلی.** شش ناسازگاری هدف اصلاح شدند؛ نتیجه آزمون‌ها و Audit در ادامه ثبت شده است. باقی‌ماندن شکاف پوشش Media/Revision و صحت تاریخچه داده، صرفاً با قدیمی‌بودن شکست‌ها قابل چشم‌پوشی نیست. این تصمیم مجوز استقرار Production یا فعال‌سازی Remote MCP نیست.

## محدوده و حفاظت

تمام اصلاحات محصول در `D:\khanelsf\king-option-c-20261212\legacy` انجام شد. پروژه اصلی فقط همین گزارش تازه را دریافت می‌کند؛ سورس، composer.json، composer.lock، vendor، تنظیمات، .env و تغییرات ثبت‌نشده قبلی آن ارتقا داده نشدند. Production تماس یا تغییری دریافت نکرد. قابلیت نوشتنی MCP ایجاد نشد.

شواهد در `D:\khanelsf\king-option-c-20261212\stabilization` قرار دارند. نسخه قبل از اصلاحات در `before` و فهرست هش‌ها در `initial-state.json` نگهداری شده است. فایل‌های Frontend ریشه، علاوه بر کپی اولیه Release، با فایل‌های اصلیِ تغییرنکرده تطبیق داده شدند.

Probe جداسازی، ۱۴۰۰ کلاس و مسیرهای Composer PSR-4، Reflection، فایل‌های includeشده، base/storage/public/database/config، view/cache و diskهای نوشتنی را بررسی کرد: تخطی صفر؛ دیتابیس SQLite حافظه‌ای، mail از نوع array و جلوگیری از HTTP نامنتظره برقرار بود. Fixtureهای چندپردازشی فقط فایل SQLite با نام محدود `king_p2_<hex>_testing.sqlite` در tmp همین Sandbox را می‌پذیرند. هیچ junction برای vendor یا remapping به سورس اصلی استفاده نشده است.

## ترکیب نهایی

| جزء | نسخه واقعی |
|---|---|
| PHP CLI ایزوله | 8.4.28 NTS x64 |
| laravel/framework | v13.46.0 |
| filament/filament | v3.3.62 |
| livewire/livewire | v3.8.14 |
| laravel/mcp | v1.4.0 |
| king-cms/filament3-jalali-legacy | 1.0.1 |
| morilog/jalali | v3.5.0 |
| Jalaliday | 3.1.1 |
| Dayjs | 1.11.23 |
| esbuild تقویم | 0.28.2 |
| Node / npm ابزار Build ایزوله | 24.24.0 / 11.21.3 |
| vite | 6.4.6 |
| laravel-vite-plugin | 1.3.0 |
| postcss | 8.5.35 |
| esbuild | 0.25.12 |
| three | 0.185.1 |

**تصحیح گزارش قبلی:** نسخه واقعی Dayjs در Lock قبلی C2، 1.11.23 بود؛ عبارت 1.11.21 در گزارش قبلی دقیق نبود. نسخه واقعی حفظ و pin شد. PHP و Node سراسری تغییر نکردند.

## نتیجه شش ناسازگاری

| مورد | علت و اصلاح محدود | نتیجه |
|---|---|---|
| بازیابی FK در Migration | Blueprint در Laravel 13 اتصال را در سازنده می‌گیرد؛ اتصال پیش از ساخت به آن داده شد و `toSql()` بدون آرگومان صدا زده شد. | بازیابی FK، حفظ رکورد و retry موفق |
| بازیابی Index در همان Migration | همان ناسازگاری API مانع رسیدن به منطق مقایسه Index بود؛ منطق مقایسه و محافظت داده تغییر نکرد. | بازیابی Index و حفظ پروژه موفق |
| Bootstrap نصب جدید | `getTableListing(schemaQualified: false)` جایگزین خروجی پیش‌فرض schema-qualified شد؛ منطق prefix و رد نصب دارای داده حفظ شد. | هر سه سناریوی StandardProductTemplateBootstrapTest موفق |
| پیام Validation ایمیل | تست صریحاً متن فارسی یکسان در JSON، Session و صفحه را قرارداد قرار می‌دهد؛ max:255 پیش از email قرار گرفت، در ثبت‌نام و Profile یکسان. nullable، email، max و unique حفظ شدند. | ایمیل نامعتبر/بلند رد می‌شود؛ پیام قبلی و جلوگیری از ایجاد کاربر حفظ شد |
| تست CSRF | Laravel 13 در web stack از PreventRequestForgery استفاده می‌کند؛ binding و کلاس enforce تست به همان Middleware منتقل شدند. | 419 و session_expired؛ Guest، users=0، orders=0 و سبد حفظ شدند |
| MySQL DDL fixture | Fake اتصال، `isMaria=false` و server version مشخص 8.0.36 را فراهم می‌کند؛ PDO resolver همچنان در صورت اجرا Exception می‌اندازد. | DDL واقعی هر سه Migration و محدودیت ۶۴ کاراکتر همه identifiers، FK و Index حفظ شد |

53 تست هدفمند با **1338 assertion** موفق شدند. آزمون تکمیلی CSRF، هم token غایب و هم token نادرست را با payload معتبر رد کرد و token صحیح را به ثبت‌نام واقعی رساند؛ بنابراین fixture یک رد سراسری نمایشی نیست. تست تزریق CSS نیز نبود URL و declaration مخرب را مستقل از فونت fallback بررسی کرد.

### رفتار Migration تاریخی

نصب‌هایی که Migration را در ledger کامل ثبت کرده‌اند، با `migrate` عادی آن را دوباره اجرا نمی‌کنند؛ این اصلاح خودبه‌خود DDL روی آن‌ها اجرا نمی‌کند. نصب جدید از Schema::create استفاده می‌کند. نصب نیمه‌تمام که ledger کامل ندارد وارد createOrResume می‌شود. کد حذف جدول/رکورد یا backfill تازه‌ای اضافه نشد. مقایسه FK/Index، رد ستون مفقود/کلید متعارض و محافظت leaf table در SQLite حفظ شدند.

علاوه بر دو تست بازیابی، آزمون تکمیلی دو بار اجرای up روی شش جدول دارای داده، برابری کامل ردیف‌ها، FKها و Indexها را تأیید کرد؛ مقدار دقیق `12345678901234.1234` نیز حفظ شد. این اصلاح وابسته به Laravel 13 است؛ نباید به‌تنهایی روی Laravel 11 backport شود. برای نصب دارای ledger کامل ولی schema ناقص، تشخیص و برنامه repair جدا لازم است؛ اجرای کور Migration تاریخی توصیه نمی‌شود.

MySQL/MariaDB یا Docker ایزوله در ابزارهای موجود پیدا نشد؛ هیچ اتصال MySQL واقعی برقرار نشد. نسخه 8.0.36 در fixture، metadata تست است و ادعای نسخه Production نیست. سازگاری DDL با Grammar تأیید شده، اما اجرای واقعی InnoDB و رفتار FK روی MySQL معادل Production همچنان تأییدنشده است.

## نتیجه آزمون‌ها

| مجموعه | نتیجه واقعی |
|---|---|

| مجموعه کامل | 1642 تست؛ 15640 assertion؛ 39 failure؛ 16 error؛ 12 skip |

| Migration/Bootstrap/Auth/Checkout هدفمند | 53 تست؛ 1338 assertion؛ 0 failure؛ 0 error؛ 0 skip |

| MCP مستقل | 32 تست؛ 255 assertion؛ 0 failure؛ 0 error؛ 0 skip |

| تقویم و Runtime | 10 تست؛ 89 assertion؛ 0 failure؛ 0 error؛ 0 skip |

| امنیت تکمیلی | 2 تست؛ 18 assertion؛ 0 failure؛ 0 error؛ 0 skip |

| ایمنی تکرار Migration | 1 تست؛ 3 assertion؛ 0 failure؛ 0 error؛ 0 skip |

| Chrome موتور تقویم | 30/30 موفق؛ 0 شکست؛ Asia/Tehran؛ RTL |


Chrome 132 موتور compiled واقعی را اجرا کرد. `$watch` و `$refs` کنترل‌شده‌اند؛ این آزمون، E2E کامل Alpine/Livewire یا تأیید دیداری کل پنل نیست. ۱۰ تست قبلی حذف یا کاهش داده نشدند. هیچ تست جدیدی برای سبزکردن نتیجه skip نشد. ۱۲ skip موجود مربوط به نیازهای محیطی پیشین هستند و نام دقیق آن‌ها در CSV/XML آمده است؛ از جمله InnoDB، MySQL، MariaDB، Zarinpal Sandbox و workbook واقعی که به محیط کپی نشده است.

### مقایسه با Baseline معتبر

Baseline فیزیکی جدا با همین PHP 8.4.28 و محیط SQLite/array، 1642 تست داشت: 41 failure و 16 error؛ دو failure اضافی آن به guard فایل worker مربوط بود و در مرحله قبل پس از اصلاح guard با rerun مستقل موفق شدند. 55 شکست تاریخی، مبنای پرونده فعلی هستند. C2 پیش از اصلاح 41 failure و 20 error داشت؛ شش مورد تازه هدف همین مرحله بودند.


نتیجه مقایسه نام‌به‌نام: **0 شکست خارج از فهرست تاریخی**؛ **0 مورد تاریخی اکنون موفق/غایب از شکست‌ها**. پیام‌ها با علت و محل assertion مقایسه شدند؛ تفاوت HTML دارای شناسه تصادفی، timestamp، root path و token ساختگی به‌عنوان تغییر علت تلقی نمی‌شود. فایل `comparison-current.json` متن کامل خروجی آزمون و `test-results.csv` نام، وضعیت، assertion و پیام خلاصه همه 1642 مورد را نگه می‌دارند.


### پوشش کلاس‌های مرتبط

همه کلاس‌های زیر در همان اجرای کامل حضور داشتند؛ این جدول ادعای سبزبودن کل Page Builder یا Revision نمی‌کند.

| کلاس | تعداد | موفق | failure | error | skip |
|---|---:|---:|---:|---:|---:|

| AuthValidationLocalizationTest | 25 | 25 | 0 | 0 | 0 |

| AuthenticatedCheckoutTest | 22 | 22 | 0 | 0 | 0 |

| BlockBuilderEditorTest | 4 | 3 | 1 | 0 | 0 |

| BlockEditorHydratorIntegrationTest | 7 | 7 | 0 | 0 | 0 |

| BlockFoundationTest | 3 | 0 | 3 | 0 | 0 |

| BlockMediaPickerTest | 2 | 2 | 0 | 0 | 0 |

| BlogArchiveTemplateTest | 8 | 8 | 0 | 0 | 0 |

| CTABlueprintPresentationTest | 4 | 4 | 0 | 0 | 0 |

| CTARuntimeActionTest | 11 | 11 | 0 | 0 | 0 |

| CTAV2Test | 11 | 9 | 2 | 0 | 0 |

| CheckoutIdempotencyTest | 12 | 12 | 0 | 0 | 0 |

| CheckoutTransactionIntegrityTest | 31 | 31 | 0 | 0 | 0 |

| ClientAuthenticationFoundationTest | 12 | 12 | 0 | 0 | 0 |

| ContentTabsBlockTest | 4 | 4 | 0 | 0 | 0 |

| DynamicShopMediaPickerTest | 3 | 3 | 0 | 0 | 0 |

| FaqPresentationTest | 4 | 4 | 0 | 0 | 0 |

| FeatureGridActionMigrationTest | 13 | 13 | 0 | 0 | 0 |

| FeatureGridLayoutTest | 6 | 6 | 0 | 0 | 0 |

| FeatureGridPresentationTest | 4 | 4 | 0 | 0 | 0 |

| FeatureGridVideoTest | 9 | 9 | 0 | 0 | 0 |

| FormBlockTest | 13 | 13 | 0 | 0 | 0 |

| HeroNormalizedRenderingTest | 17 | 16 | 1 | 0 | 0 |

| HeroV2AuditCommandTest | 5 | 4 | 0 | 1 | 0 |

| HeroV2EditorTest | 15 | 13 | 2 | 0 | 0 |

| HeroViewLoadingTest | 5 | 1 | 1 | 3 | 0 |

| MediaDeletionCommitTest | 3 | 3 | 0 | 0 | 0 |

| MediaDependencyManagementTest | 22 | 22 | 0 | 0 | 0 |

| MediaLibraryDetailsTest | 7 | 7 | 0 | 0 | 0 |

| NavigationSourceBackfillMigrationTest | 1 | 1 | 0 | 0 | 0 |

| PageBlockRichTextTest | 4 | 4 | 0 | 0 | 0 |

| PageRevisionHistoryTest | 7 | 0 | 0 | 7 | 0 |

| PricingCardsPresentationTest | 4 | 4 | 0 | 0 | 0 |

| ProductBlocksFoundationTest | 5 | 5 | 0 | 0 | 0 |

| ProductMediaLibraryGalleryTest | 1 | 1 | 0 | 0 | 0 |

| ProductMediaSeoContractTest | 4 | 4 | 0 | 0 | 0 |

| ProductPriceFreshnessMySqlMigrationTest | 1 | 0 | 0 | 0 | 1 |

| ProductStandardTemplateTest | 20 | 20 | 0 | 0 | 0 |

| ProductTemplateEditorIntegrationTest | 5 | 5 | 0 | 0 | 0 |

| ProductTemplateRecipeRuntimeTest | 3 | 3 | 0 | 0 | 0 |

| ProductTemplateRuntimeTest | 8 | 8 | 0 | 0 | 0 |

| ProjectBlocksFoundationTest | 4 | 4 | 0 | 0 | 0 |

| ProjectMediaLibraryGalleryTest | 6 | 6 | 0 | 0 | 0 |

| ProjectTemplateRuntimeHardeningTest | 6 | 6 | 0 | 0 | 0 |

| ServiceArchiveTemplateTest | 8 | 8 | 0 | 0 | 0 |

| ServiceBlocksTemplateRuntimeTest | 10 | 9 | 1 | 0 | 0 |

| ServiceDeliveryMigrationCompatibilityTest | 3 | 3 | 0 | 0 | 0 |

| SharedHeroPresentationTest | 10 | 10 | 0 | 0 | 0 |

| SharedMediaAssetTest | 2 | 2 | 0 | 0 | 0 |

| SiteFooterTemplateTest | 6 | 5 | 0 | 1 | 0 |

| SiteHeaderTemplateTest | 22 | 22 | 0 | 0 | 0 |

| StandardProductTemplateBootstrapTest | 3 | 3 | 0 | 0 | 0 |

| StandardServiceTemplateSeederTest | 6 | 6 | 0 | 0 | 0 |

| TemplateBlockPickerTest | 1 | 1 | 0 | 0 | 0 |

| TemplateBuilderTest | 24 | 22 | 2 | 0 | 0 |

| TemplatePreviewTest | 6 | 6 | 0 | 0 | 0 |

| TextImageBlockTest | 4 | 4 | 0 | 0 | 0 |


## 55 مشکل تاریخی

طبقه‌بندی زیر تحلیل منشأ شکست است، نه ادعای رفع آن. شواهد، نام و پیام Baseline و C2 در `comparison-current.json`، `historical-classification.json` و گزارش قبلی محفوظ‌اند. گروه «Fixture» نیز اگر مانع سنجش حفظ داده شود، همچنان مسدودکننده است. 19 مورد تست قدیمی، 13 مورد fixture/محیط، 6 مورد coupling/query واقعی و 17 مورد نیازمند بررسی بیشتر شناسایی شدند. تعداد و وضعیت نهایی هر مورد در جدول آمده است.

| # | نام دقیق تست (Tests.Feature.) | گروه | اولویت | مانع ورود فعلی | وضعیت فعلی | علت/اقدام بعدی |
|---|---|---|---|---|---|---|

| 1 | `AdminSalesNavigationTest::test_sales_navigation_has_the_five_entries_in_order_without_a_separate_shop_group` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | failure | انتظار پنج عضو ناوبری با افزوده‌شدن برند و برچسب محصول قدیمی شده است. |

| 2 | `AdminSalesNavigationTest::test_denied_order_permission_hides_orders_and_keeps_the_other_sales_entries` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | failure | انتظار پنج عضو ناوبری با افزوده‌شدن برند و برچسب محصول قدیمی شده است. |

| 3 | `BackupFoundationTest::test_pending_backup_is_polled_and_has_no_download_action` | نیازمند بررسی بیشتر | P1 | بله | failure | HTML برخلاف assertDontSee شامل «تلاش مجدد» است؛ باید متن snapshot/action مشترک از دکمه واقعاً قابل اجرا تفکیک و وضعیت دانلود/بازیابی بررسی شود. |

| 4 | `BackupFoundationTest::test_completed_transition_changes_status_and_enables_download` | نیازمند بررسی بیشتر | P1 | بله | failure | HTML برخلاف assertDontSee شامل «تلاش مجدد» است؛ باید متن snapshot/action مشترک از دکمه واقعاً قابل اجرا تفکیک و وضعیت دانلود/بازیابی بررسی شود. |

| 5 | `BlockBuilderEditorTest::test_registered_static_and_dynamic_blocks_render_as_canvas_cards_with_inspectors` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | failure | انتظار HTML قدیمی <small>hero</small> با ساختار فعلی کارت و Inspector هم‌خوان نیست. |

| 6 | `BlockFoundationTest::test_registry_resolves_the_explicit_hero_definition_and_metadata` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | failure | فهرست ثابت رجیستری و فیلدهای flat Hero متعلق به قرارداد قدیمی هستند؛ Hero V2 ساختار nested دارد. |

| 7 | `BlockFoundationTest::test_page_builder_keeps_the_current_hero_block_schema_and_data_shape` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | failure | فهرست ثابت رجیستری و فیلدهای flat Hero متعلق به قرارداد قدیمی هستند؛ Hero V2 ساختار nested دارد. |

| 8 | `BlockFoundationTest::test_template_builder_keeps_the_current_hero_block_schema` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | failure | فهرست ثابت رجیستری و فیلدهای flat Hero متعلق به قرارداد قدیمی هستند؛ Hero V2 ساختار nested دارد. |

| 9 | `BlogCollectionFoundationTest::test_adapter_maps_real_post_fields_without_queries_or_blog_specific_dto` | ایراد واقعی محصول | P2 | خیر، بازبینی معمول | failure | نگاشت/رندر با lazy query به media_usages و افزایش تعداد query انجام می‌شود؛ خلوص adapter و eager loading نقض شده است. |

| 10 | `BlogCollectionFoundationTest::test_category_archive_eager_loads_media_once_for_multiple_posts` | ایراد واقعی محصول | P2 | خیر، بازبینی معمول | failure | نگاشت/رندر با lazy query به media_usages و افزایش تعداد query انجام می‌شود؛ خلوص adapter و eager loading نقض شده است. |

| 11 | `BlogCollectionFoundationTest::test_search_eager_loads_media_once_for_multiple_results` | ایراد واقعی محصول | P2 | خیر، بازبینی معمول | failure | نگاشت/رندر با lazy query به media_usages و افزایش تعداد query انجام می‌شود؛ خلوص adapter و eager loading نقض شده است. |

| 12 | `CTAV2Test::test_image_cta_uses_a_viewport_surface_with_a_bounded_inner_container` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | failure | assertion متن کامل layout و نبود کلی input ایمیل، با container فعلی و modal مشترک احراز هویت هم‌خوان نیست. |

| 13 | `CTAV2Test::test_modal_form_action_is_lazy_and_fragment_contains_cta_attribution` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | failure | assertion متن کامل layout و نبود کلی input ایمیل، با container فعلی و modal مشترک احراز هویت هم‌خوان نیست. |

| 14 | `CalculatorWeightedConfigurationTest::test_editor_preserves_weighted_metadata_and_submission_uses_the_weighted_engine` | نیازمند بررسی بیشتر | P1 | بله | failure | متن «میزان تطابق: ۱۰۰٪» هنوز در گزارش موجود است؛ اعتبار متن/محاسبه باید جدا بازبینی شود. |

| 15 | `ClientProjectTaskDeliveryTest::test_generation_and_reconciliation_are_idempotent_and_cancelled_work_is_retained` | اشکال Fixture یا محیط تست | P1 | بله | error | fixture مقدار اعشاری را برای unit با قرارداد integer می‌سازد؛ Validation پیش از ارزیابی حفظ تاریخچه متوقف می‌شود. |

| 16 | `ConstructionCalculatorTest::test_calculator_form_renders_definition_questions_and_contact_fields` | نیازمند بررسی بیشتر | P1 | بله | failure | اختلاف marker چندمرحله‌ای، hidden و متن اطلاعات کاربر؛ صحت ورودی/گزارش باید مستقل از متن HTML تأیید شود. |

| 17 | `ConstructionCalculatorTest::test_page_markers_render_as_real_initially_hidden_steps` | نیازمند بررسی بیشتر | P1 | بله | failure | اختلاف marker چندمرحله‌ای، hidden و متن اطلاعات کاربر؛ صحت ورودی/گزارش باید مستقل از متن HTML تأیید شود. |

| 18 | `ConstructionCalculatorTest::test_calculator_submission_stores_result_and_creates_attributed_lead` | نیازمند بررسی بیشتر | P1 | بله | failure | اختلاف marker چندمرحله‌ای، hidden و متن اطلاعات کاربر؛ صحت ورودی/گزارش باید مستقل از متن HTML تأیید شود. |

| 19 | `GalleryModuleTest::test_galleries_index_loads_and_published_gallery_loads` | نیازمند بررسی بیشتر | P1 | بله | failure | اختلاف feature flag، مسیرهای Gallery/Projects، sitemap و 404؛ قرارداد مسیر و وضعیت انتشار باید تثبیت شود. |

| 20 | `GalleryModuleTest::test_disabled_galleries_return_404_hide_menu_links_and_admin_navigation` | نیازمند بررسی بیشتر | P1 | بله | failure | اختلاف feature flag، مسیرهای Gallery/Projects، sitemap و 404؛ قرارداد مسیر و وضعیت انتشار باید تثبیت شود. |

| 21 | `GalleryModuleTest::test_disabled_and_noindex_galleries_are_excluded_from_sitemap` | نیازمند بررسی بیشتر | P1 | بله | failure | اختلاف feature flag، مسیرهای Gallery/Projects، sitemap و 404؛ قرارداد مسیر و وضعیت انتشار باید تثبیت شود. |

| 22 | `GalleryModuleTest::test_video_gallery_renders_safe_embed_or_external_link` | نیازمند بررسی بیشتر | P1 | بله | failure | اختلاف feature flag، مسیرهای Gallery/Projects، sitemap و 404؛ قرارداد مسیر و وضعیت انتشار باید تثبیت شود. |

| 23 | `HeroNormalizedRenderingTest::test_hero_three_legacy_and_v2_render_with_stats_icon_and_media_parity` | نیازمند بررسی بیشتر | P2 | خیر، بازبینی معمول | failure | اختلاف parity/markup Hero 3؛ بدون بررسی قرارداد فعلی نباید فقط تست قدیمی فرض شود. |

| 24 | `HeroV2AuditCommandTest::test_json_audit_detects_versions_media_identity_and_templates_without_writes` | اشکال Fixture یا محیط تست | P1 | بله | error | fixture با source_id=999 ناموجود در model guard رد می‌شود؛ مسیر read-only audit هنوز با fixture معتبر آزموده نشده است. |

| 25 | `HeroV2EditorTest::test_hero_one_appearance_transitions_show_only_the_active_mode_and_preserve_effect_state` | نیازمند بررسی بیشتر | P1 | بله | failure | اختلاف نمایش theme/action در Inspector؛ نیازمند تطبیق مستقل با قرارداد فعلی editor است. |

| 26 | `HeroV2EditorTest::test_hero_two_hides_independent_primary_destination_in_page_and_template_editors` | نیازمند بررسی بیشتر | P1 | بله | failure | اختلاف نمایش theme/action در Inspector؛ نیازمند تطبیق مستقل با قرارداد فعلی editor است. |

| 27 | `HeroViewLoadingTest::test_theme_sections_follow_the_same_builder_item_without_a_full_render` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | failure | تست‌ها flat hero_1_theme/entangle را انتظار دارند؛ ذخیره فعلی Hero V2 nested است. |

| 28 | `HeroViewLoadingTest::test_dotted_theme_settings_persist_reload_and_render_on_frontend` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | error | تست‌ها flat hero_1_theme/entangle را انتظار دارند؛ ذخیره فعلی Hero V2 nested است. |

| 29 | `HeroViewLoadingTest::test_paths_theme_settings_persist_reload_and_render_on_frontend` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | error | تست‌ها flat hero_1_theme/entangle را انتظار دارند؛ ذخیره فعلی Hero V2 nested است. |

| 30 | `HeroViewLoadingTest::test_rapid_theme_changes_persist_only_the_last_livewire_state` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | error | تست‌ها flat hero_1_theme/entangle را انتظار دارند؛ ذخیره فعلی Hero V2 nested است. |

| 31 | `LeadGenerationFoundationTest::test_crm_placeholders_are_replaced_by_real_resources` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | failure | نام گروه CRM به «فروش و ارتباط با مشتری» تغییر کرده است. |

| 32 | `MenuManagementUxTest::test_menu_renderer_excludes_inactive_and_disabled_source_items` | نیازمند بررسی بیشتر | P1 | بله | failure | منوی موردانتظار خالی شده است؛ resolver، status و fixture لینک منبع باید بررسی شوند. |

| 33 | `PageRevisionHistoryTest::test_first_changed_save_creates_baseline_and_new_revision_while_no_op_save_does_not_duplicate` | اشکال Fixture یا محیط تست | P1 | بله | error | fixture صفحه source_id=125 ناموجود دارد؛ guard رسانه پیش از checkpoint/restore اجرا می‌شود. پوشش Revision مسدود است. |

| 34 | `PageRevisionHistoryTest::test_edit_page_exposes_the_rtl_history_slide_over_with_separate_tabs` | اشکال Fixture یا محیط تست | P1 | بله | error | fixture صفحه source_id=125 ناموجود دارد؛ guard رسانه پیش از checkpoint/restore اجرا می‌شود. پوشش Revision مسدود است. |

| 35 | `PageRevisionHistoryTest::test_revision_restore_updates_editor_only_then_appends_immutable_restore_revision` | اشکال Fixture یا محیط تست | P1 | بله | error | fixture صفحه source_id=125 ناموجود دارد؛ guard رسانه پیش از checkpoint/restore اجرا می‌شود. پوشش Revision مسدود است. |

| 36 | `PageRevisionHistoryTest::test_revision_queries_are_isolated_to_the_page_being_edited` | اشکال Fixture یا محیط تست | P1 | بله | error | fixture صفحه source_id=125 ناموجود دارد؛ guard رسانه پیش از checkpoint/restore اجرا می‌شود. پوشش Revision مسدود است. |

| 37 | `PageRevisionHistoryTest::test_revision_list_query_omits_snapshot_and_is_bounded` | اشکال Fixture یا محیط تست | P1 | بله | error | fixture صفحه source_id=125 ناموجود دارد؛ guard رسانه پیش از checkpoint/restore اجرا می‌شود. پوشش Revision مسدود است. |

| 38 | `PageRevisionHistoryTest::test_session_operations_undo_redo_and_branching_preserve_block_identity` | اشکال Fixture یا محیط تست | P1 | بله | error | fixture صفحه source_id=125 ناموجود دارد؛ guard رسانه پیش از checkpoint/restore اجرا می‌شود. پوشش Revision مسدود است. |

| 39 | `PageRevisionHistoryTest::test_structural_builder_actions_create_checkpoints_and_field_typing_is_coalesced` | اشکال Fixture یا محیط تست | P1 | بله | error | fixture صفحه source_id=125 ناموجود دارد؛ guard رسانه پیش از checkpoint/restore اجرا می‌شود. پوشش Revision مسدود است. |

| 40 | `ProductFilamentFoundationTest::test_admin_can_save_a_product_specification_from_filament` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | failure | Repeater با orderColumn ترتیب را از موقعیت فهرست بازمی‌نویسد؛ مقدار واقعی sort_order=1 در برابر انتظار دستی 2 است. |

| 41 | `ProjectCollectionFoundationTest::test_adapter_maps_real_project_fields_without_queries_or_project_specific_dto` | ایراد واقعی محصول | P2 | خیر، بازبینی معمول | failure | adapter به media_usages کوئری lazy می‌زند؛ قرارداد بدون query نقض شده است. |

| 42 | `PublicRoutesTest::test_frontend_layout_includes_the_canonical_custom_font_styles` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | failure | فونت bundled fallback همراه فونت سفارشی باعث دو @font-face معتبر شده است؛ تست انتظار یک مورد دارد. |

| 43 | `PublicRoutesTest::test_hero_three_split_stats_template_renders` | نیازمند بررسی بیشتر | P2 | خیر، بازبینی معمول | failure | اختلاف rendering Hero یا تعداد فونت‌ها؛ هر نام تست باید با قرارداد خروجی فعلی تطبیق داده شود. |

| 44 | `ServiceBlocksTemplateRuntimeTest::test_visual_project_cards_keep_one_two_three_and_five_items_in_the_same_grid` | ایراد واقعی محصول | P2 | خیر، بازبینی معمول | failure | رندر کارت‌های پروژه lazy query رسانه ایجاد می‌کند؛ eager loading/خلوص نگاشت ناقص است. |

| 45 | `ServiceCollectionFoundationTest::test_adapter_maps_service_to_model_free_nullable_item_without_queries` | ایراد واقعی محصول | P2 | خیر، بازبینی معمول | failure | adapter خدمت به media_usages کوئری lazy می‌زند؛ DTO بدون query محقق نیست. |

| 46 | `ServiceOfferingFeaturesTest::test_contract_overrides_and_future_cycles_preserve_feature_and_work_history` | تست قدیمی و ناسازگار با قرارداد فعلی | P1 | بله | failure | snapshot اکنون numeric_format=decimal را صریح نگه می‌دارد؛ equality قدیمی این کلید افزوده را نمی‌پذیرد. حفظ تاریخچه هنوز باید با قرارداد جدید تکمیل شود. |

| 47 | `ServiceRecipePreviewIntegrationTest::test_admin_can_preview_all_service_lifecycle_states_through_the_same_runtime` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | failure | عنوان fixture انگلیسی با عنوان فارسی فعلی تفاوت دارد. |

| 48 | `SettingsServiceTest::test_font_css_cannot_be_injected_through_name_or_file_value` | تست قدیمی و ناسازگار با قرارداد فعلی | P1 | خیر، بازبینی معمول | failure | assertion نبود هر @font-face اشتباه است: خروجی فقط فونت bundled امن را دارد. دو assertion امنیتی بعدی با تست تکمیلی مستقل تأیید شدند. |

| 49 | `SiteFooterSchemaCompatibilityTest::test_v1_and_normalized_data_keep_the_same_runtime_and_html_without_writing_the_template` | اشکال Fixture یا محیط تست | P1 | بله | error | fixture رسانه ناموجود توسط guard رد می‌شود؛ assertions حفظ سند/عدم نوشتن به مرحله اجرا نمی‌رسند. |

| 50 | `SiteFooterSchemaCompatibilityTest::test_composition_controls_preserve_identity_order_settings_and_out_of_scope_data_after_save_reload` | اشکال Fixture یا محیط تست | P1 | بله | error | fixture رسانه ناموجود توسط guard رد می‌شود؛ assertions حفظ سند/عدم نوشتن به مرحله اجرا نمی‌رسند. |

| 51 | `SiteFooterSchemaCompatibilityTest::test_unknown_version_and_element_fail_save_without_changing_the_stored_document` | اشکال Fixture یا محیط تست | P1 | بله | error | fixture رسانه ناموجود توسط guard رد می‌شود؛ assertions حفظ سند/عدم نوشتن به مرحله اجرا نمی‌رسند. |

| 52 | `SiteFooterTemplateTest::test_draft_preview_seed_and_scoped_responsive_contract_are_available` | تست قدیمی و ناسازگار با قرارداد فعلی | P2 | خیر، بازبینی معمول | error | Seeder اکنون نیازمند intent نصب pending است؛ فراخوانی مستقیم بدون intent نباید قالب نصب جدید ایجاد کند. |

| 53 | `TemplateBuilderTest::test_gallery_single_template_fully_replaces_default_gallery_layout` | نیازمند بررسی بیشتر | P1 | بله | failure | مسیر single/category گالری 404 دارد؛ با قرارداد فعلی route/entity/انتشار باید تطبیق یابد. |

| 54 | `TemplateBuilderTest::test_gallery_category_template_applies_to_galleries_in_that_category` | نیازمند بررسی بیشتر | P1 | بله | failure | مسیر single/category گالری 404 دارد؛ با قرارداد فعلی route/entity/انتشار باید تطبیق یابد. |

| 55 | `TestimonialsSliderTest::test_multiple_items_render_first_active_navigation_indicators_and_accessibility_contract` | اشکال Fixture یا محیط تست | P2 | خیر، بازبینی معمول | failure | assertion چندخطی LF روی فایل CSS دارای CRLF شکست می‌خورد؛ آزمون به line ending محیط وابسته است. |


موارد Media/Revision با source_id ناموجود در guard متوقف می‌شوند؛ این شاهد حذف داده نیست، اما ادامه assertions مربوط به snapshot، restore و isolation را مسدود می‌کند. پیش از ورود اصلی، باید fixture معتبر ساخته و همان assertions حفظ و اجرا شوند. تطبیق snapshot تاریخچه خدمات، ارزیابی رفتار Backup و موارد مبهم صحت Calculator نیز صرفاً به علت قدمت non-blocking نشده‌اند. ایرادهای query در adapterها مشاهده واقعی هستند؛ نشانه اثبات‌شده نشت یا ازبین‌رفتن داده از این شکست‌ها به دست نیامد. شکست CSS از assert نبود فونت bundled ناشی می‌شد و قرارداد امنیتی آن با آزمون تکمیلی مستقل تأیید شد.

## Audit و اعتبارسنجی Release

Composer Audit کامل و بدون dev، هر دو advisory و abandoned صفر و filter/cooldown خالی داشتند؛ Audit نهایی NPM تقویم و Frontend نیز total=0 دارد. هیچ یافته‌ای ignore نشده است. Audit اولیه Frontend پروژه 8 dependency آسیب‌پذیر داشت: 5 high و 3 moderate. اصلاح محدود ابزار Build شامل Vite 6.4.6، Laravel Vite Plugin 1.3.0 و به‌روزرسانی transitiveهای مجاز در Lock شد. Tailwind 3 و کد رابط کاربری حفظ شدند؛ `npm audit fix --force` یا override امنیتی استفاده نشد. Vite 6.4 طبق [صفحه رسمی پشتیبانی](https://vite.dev/releases) وصله امنیتی دریافت می‌کند؛ [peer رسمی Plugin 1.x](https://github.com/laravel/vite-plugin/blob/1.x/package.json) Vite 5/6 را می‌پذیرد.

Node 20 نصب سیستم EOL است؛ ابزار portable Node 24.24.0 از nodejs.org در همین محیط جدا استخراج و SHA-256 با SHASUMS رسمی تطبیق داده شد. [جدول رسمی Node](https://nodejs.org/en/about/previous-releases) مبنای انتخاب LTS است. نسخه و checksum دانلود در `node24.json` و `.node-version` ثبت شد. تنظیمات سراسری تغییر نکرد.

| کنترل | exit | زمان (ثانیه) | شواهد |
|---|---|---:|---|

| composer-validate | 0 | 1.27 | `composer-validate.txt` |

| composer-clean-install | 0 | 438.49 | `composer-clean-install.txt` |

| composer-audit-all | 0 | 6.78 | `composer-audit-all.txt` |

| composer-platform-all | 0 | 0.94 | `composer-platform-all.txt` |

| composer-scripts | 0 | 4.43 | `composer-scripts.txt` |

| composer-laravel-assets | 0 | 2.19 | `composer-laravel-assets.txt` |

| artisan-about | 0 | 1.56 | `artisan-about.txt` |

| filament-assets | 0 | 5.53 | `filament-assets.txt` |

| artisan-config-cache | 0 | 1.24 | `artisan-config-cache.txt` |

| artisan-route-cache | 0 | 1.21 | `artisan-route-cache.txt` |

| artisan-route-list | 0 | 1.14 | `artisan-route-list.txt` |

| artisan-route-clear | 0 | 1.12 | `artisan-route-clear.txt` |

| artisan-config-clear | 0 | 1.08 | `artisan-config-clear.txt` |

| composer-production-install | 0 | 264.7 | `composer-production-install.txt` |

| composer-audit-prod | 0 | 11.18 | `composer-audit-prod.txt` |

| composer-platform-prod | 0 | 0.78 | `composer-platform-prod.txt` |

| production-about | 0 | 1.22 | `production-about.txt` |

| frontend-node24-ci | 0 | 48.71 | `frontend-node24-ci.txt` |

| frontend-node24-audit | 0 | 6.3 | `frontend-node24-audit.txt` |

| frontend-node24-build | 0 | 12.32 | `frontend-node24-build.txt` |

| calendar-node24-ci | 0 | 32.22 | `calendar-node24-ci.txt` |

| calendar-node24-audit | 0 | 6.9 | `calendar-node24-audit.txt` |

| calendar-node24-build | 0 | 3.81 | `calendar-node24-build.txt` |

| https | 0 | 12.11 | `https.txt` |


نصب dev و نصب `--no-dev` از دو پوشه بدون vendor آغاز شدند؛ نصب Production، dry-run نیست. هر دو از Lock و Composer رسمی ایزوله 2.11.4 استفاده کردند. مسیر relative پکیج و `symlink=false` حفظ شد. `post-autoload-dump` شامل ComposerScripts و package:discover و `post-update-cmd` شامل انتشار laravel-assets اجرا شدند. اسکریپت‌های create-project/key:generate به نصب ارتقای موجود تعلق ندارند و اجرا نشدند. هیچ migration واقعی، queue، email، SMS یا gateway واقعی اجرا نشد.

فایل‌های Cache ساخته‌شده در محیط آزمایشی پاک شدند. این Artifacts دارای provider جداسازی و تنظیمات مصنوعی هستند و نباید همان‌طور به سرور کپی شوند. خروجی Production نصب بدون dev را اثبات می‌کند، نه تأیید PHP-FPM یا زیرساخت Production واقعی. Build فرانت‌اند هشدار chunk بزرگ‌تر از 500KB دارد؛ شکست Build یا یافته Audit نیست و بهینه‌سازی آن خارج از این مرحله است.

### Optimized Autoloader

اجرای اول پس از استخراج 163 آرشیو (به‌علاوه پکیج path) در مرحله Generating optimized autoload files طولانی ماند و برای تشخیص متوقف شد. نسخه کپی‌شده Composer فقط برای trace اسکن فایل‌ها instrument شد؛ Composer سیستم و پروژه اصلی دست‌نخورده ماندند. Trace پیشرفت واقعی اسکن را ثبت کرد و در 120 ثانیه به timeout تشخیصی رسید؛ تعداد کل PHPهای vendor حدود 13838 و حجم آن‌ها حدود 56MB بود. این شواهد، توقف قطعی الگوریتم را اثبات نمی‌کنند. نسبت‌دادن قطعی مشکل به Defender یا deadlock بدون شاهد انجام نشده است. نتیجه نهایی واقعی: نصب تمیز dev با optimize در 438.49 ثانیه و نصب تازه --no-dev با optimize و scripts در 264.70 ثانیه، هر دو exit=0. نصب بدون dev دارای 131 بسته، dev=false و فهرست dev خالی است. زمان بلند install در محیط حاضر قابل مشاهده است؛ علت دقیق اختلاف آن با dump مستقل مشخص نشده است. وجود timeoutهای تشخیصی قبلی پنهان نشده است. برای CI، Composer 2.11.4 پین شود. خروجی Artisan about نسخه 2.8.8 را از composer موجود در PATH سیستم نمایش می‌دهد؛ log و argv نصب صریحاً PHAR ایزوله 2.11.4 را ثبت می‌کنند. [منبع رسمی نسخه و checksum Composer](https://getcomposer.org/download/) مبنای دریافت ابزار بوده است.

## Remote MCP

آزمون مستقل HTTPS از fixture محلی با گواهی آزمایشی معتبر برای همان میزبان استفاده می‌کند. initialize، tools/list، هویت سایت، site context، pages، Block Catalog و schema بررسی شدند. TLS خاموش نشده است؛ snapshot محتوای CMS قبل/بعد باید یکسان باشد و raw credential نباید وارد audit شود. نتیجه 13 ابزار و 50 نوع بلوک، متعلق به این fixture است و ادعای کشف ابزار Production خانه LSF نیست. هیچ Token عملیاتی در گزارش یا تنظیمات جدید درج نشده و MCP واقعی Production فعال نشده است.

## پکیج اختصاصی تقویم

namespace `Mokhosh\FilamentJalali`، PHP/JS source upstream 3.5.0، macroها، LICENSE و THIRD-PARTY-NOTICES حفظ شدند. upstream commit برابر `ab965d91f3f75d6786cac6c0d2a4e420b5cd2b3a` و hash آرشیو تأییدشده `cf6762a754e7b266fd5149bebc46e231c4a224b54c4a6e6615524288fe1503d3` است. README-KING.md، provenance و RELEASE-MANIFEST.json قرارداد نگهداری و Build را مشخص می‌کنند. Override فعلی King در `resources/views/vendor/filament-jalali/jalali-date-time-picker.blade.php` حفظ شده است. ذخیره Gregorian، نمایش شمسی، timezone، nullable، min/max، روز کبیسه و مرز ماه/سال آزموده شدند.

SHA-256 Asset در دو نصب npm ci مستقل و Build با Node 24 یکسان بود:

`9a33f2567a17f3a0978e2ac2968e07a4f897cdd4ddb2625179c9bccd44a030b2`

Composer Lock برنامه، وابستگی‌های PHP را قفل می‌کند و package-lock.json داخل پکیج، درخت Build جاوااسکریپت را. نسخه npm پکیج از metadata اشتباه 1.0.0 به 1.0.1 هماهنگ شد. Dayjs/Jalaliday/esbuild اکنون دقیق pin هستند. Calidy وجود ندارد. فایل compiled بازتولید شد؛ source تقویم و macroها بازنویسی نشدند. ZIP داخلی با نام candidate و checksum در `package-artifact.json` آماده است؛ هیچ مخزن/registry یا سرویس خارجی ایجاد نشد.

برای Monorepo، path repository نسبی `packages/king-filament3-jalali-legacy` با کپی واقعی و بدون symlink قابل استفاده است؛ پوشه packages باید در release برنامه بماند. برای استفاده چندسایتی، مخزن private مستقل با tag امضاشده SemVer و dist archive immutable همراه checksum توصیه می‌شود. هر سایت Lock مستقل commit کند؛ tagها جابه‌جا نشوند و credential وارد URL/Lock نشود. 1.0.1 فعلاً candidate منتشرنشده است؛ تثبیت و امضای release پس از پذیرش انجام می‌شود. تغییر macro/data/Blade نیازمند major و اصلاح سازگار نیازمند patch است. Advisory upstream Mokhosh نیز جدا رصد شود، زیرا نام fork ممکن است در feed امنیتی شناخته نشود. هیچ مسیر مطلق Sandbox در قرارداد نصب پکیج یا Lock Composer نیست.

## فایل‌ها و Diff

فهرست تغییرات نسبت به C2 قبلی، همراه هش قبل/بعد در `source-changes.json` و Diff قابل بازبینی در `source-diff.patch` ذخیره شد. Lockهای NPM نیز جزو خروجی‌اند؛ هیچ تغییر سورس عمومی CMS خارج از ناسازگاری‌های هدف انجام نشد.

- `.node-version`
- `app/Http/Controllers/Client/ProfileController.php`
- `app/Http/Controllers/Client/RegisteredUserController.php`
- `composer.json`
- `database/migrations/2026_10_11_100000_create_service_offering_contract_foundation.php`
- `database/seeders/DatabaseSeeder.php`
- `package-lock.json`
- `package.json`
- `packages/king-filament3-jalali-legacy/KING-FORK-PROVENANCE.md`
- `packages/king-filament3-jalali-legacy/README-KING.md`
- `packages/king-filament3-jalali-legacy/RELEASE-MANIFEST.json`
- `packages/king-filament3-jalali-legacy/package-lock.json`
- `packages/king-filament3-jalali-legacy/package.json`
- `tests/Feature/AuthenticatedCheckoutTest.php`
- `tests/Feature/ServiceDeliveryMigrationCompatibilityTest.php`

تغییر provider جداسازی در نسخه‌های Release فقط مسیر همان Artifact آزمایشی را محدود می‌کند و جزو patch محصول برای انتقال نیست. Snapshotها، scriptهای اعتبارسنجی و fixtureهای اضافی همگی در staging همین Sandbox هستند.

## برنامه انتقال کنترل‌شده و مانع‌های باقی‌مانده

1. ابتدا پرونده Media/Revision و حفظ تاریخچه را با fixture معتبر و assertions فعلی تعیین تکلیف کنید؛ رفتار Backup و موارد مبهم صحت داده نیازمند شاهد مستقل است. هیچ guard امنیتی برای سبزشدن تست خاموش نشود.
2. روی MySQL/MariaDB هم‌نسخه سرور در محیط مجزا، fresh migration، ledger کامل و DDL نیمه‌تمام همراه رکورد/Index/FK آزموده شود. نسخه Production و baseline schema از طریق دسترسی مجاز آینده استخراج شود؛ در این مرحله ادعایی درباره آن نشده است.
3. تغییرات قبلی پروژه اصلی، به‌ویژه فاز Remote MCP، ابتدا در commit/branch مشخص ثبت و از ارتقای Framework تفکیک شوند. انتقال روی branch جدا از همان وضعیت واقعی انجام شود و هیچ فایل dirty بازنویسی نشود.
4. نسخه‌های PHP/Laravel/Filament/Livewire/MCP، fork relative و Composer/NPM Lock به‌صورت یک مجموعه سازگار منتقل شوند. اصلاح Migration وابسته به Laravel 13 را جدا روی Laravel 11 اعمال نکنید. harness جداسازی، .env مصنوعی، vendor و cache این ارزیابی منتقل نشوند.
5. پس از رفع مانع‌ها، بسته immutable تقویم تثبیت و checksum آن ثبت شود؛ install بدون dev، optimized autoloader، scripts، assets و Build با toolchain پین‌شده در CI تکرار شوند.
6. سپس با checkpoint/backup قابل بازیابی و برنامه rollback schema سازگار، مهاجرت Repository اصلی به‌صورت کنترل‌شده بازبینی شود. مجوز جدا برای استقرار Production لازم است؛ Remote MCP در آن مرحله هم باید با HTTPS، هویت installation و توکن read-only مجاز راه‌اندازی شود.

**توقف این مرحله:** گزارش و شواهد محلی آماده‌اند؛ Repository اصلی ارتقا، Production تغییر و Remote MCP فعال نشده‌اند. No-Go به معنی رد معماری C2 نیست؛ به معنی کافی‌نبودن شواهد پذیرش فعلی برای انتقال اصلی با شکاف‌های حفظ داده است.

## کنترل نهایی پروژه اصلی

1466 فایل حفاظت‌شده دوباره hash شدند: تغییر صفر. وضعیت dirty قبلی حفظ شد. فایل‌های Frontend ریشه نیز با کپی قبل از اصلاح برابرند. تنها فایل افزوده مجاز این مرحله در پروژه اصلی، همین گزارش است. `final-integrity.json` شاهد ماشین‌خوان است.
