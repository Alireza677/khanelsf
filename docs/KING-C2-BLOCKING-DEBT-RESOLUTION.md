# King CMS — C2 Release Readiness: Blocking Debt Resolution

تاریخ: ۱۳ دسامبر ۲۰۲۶. معماری منتخب: Laravel 13 / Filament 3 / Livewire 3 / Laravel MCP 1.4 / King Jalali Legacy.

**Integration: Go برای انتقال کنترل‌شده به Branch مستقل. Production: No-Go برای استقرار در وضعیت فعلی شواهد.** این دو تصمیم مستقل‌اند؛ این گزارش مجوز ارتقای پروژه اصلی، فعال‌سازی Remote MCP یا استقرار نیست.

## محدوده و مبنا

اصلاحات فقط در `D:\khanelsf\king-option-c-20261212\legacy` انجام شدند. Baseline معتبر مرحله قبل و `stabilization/historical-classification.json` استفاده شد؛ تعداد موارد مسدودکننده دقیقاً **۲۸** و موارد تاریخی غیرمسدودکننده **۲۷** است. بررسی معماری از نو یا تغییر Filament انجام نشد.

شواهد این مرحله در `D:\khanelsf\king-option-c-20261212\debt-resolution` هستند. `initial-state.json` و `before/` وضعیت آغاز را ثبت می‌کنند. پوشه اصلی فقط همین گزارش جدید را دریافت می‌کند؛ سورس، Lockها، vendor، .env، تنظیمات Codex و داده Production دست‌نخورده‌اند. هیچ درخواست به سایت Production، فعال‌سازی Remote MCP یا ابزار نوشتنی جدید انجام نشد.

## تصمیم و شواهد اصلی

۲۸/۲۸ مورد مسدودکننده در اجرای کامل موفق‌اند؛ 0 Regression جدید و 0 نام حذف‌شده نسبت به Baseline. تعداد کل تست‌ها 1642 است. باقی‌ماندن ۲۷ شکست تاریخی غیرمسدودکننده پنهان نشده است. تستی برای ساختن نتیجه موفق skip نشد؛ assertion امنیتی یا حفظ داده به سکوت حذف نشد.

دو اصلاح واقعی محصول این مرحله عبارت‌اند از جلوگیری از بازنویسی Revision از مسیر Model و تصحیح مالکیت فلگ آرشیو پروژه در ModuleService. بقیه اصلاحات هدف، fixture معتبر یا قرارداد جاری تست هستند. ۱۵ فایل در شش Patch مستقل قرار دارند؛ provider جداسازی آزمایش نیز فقط در Sandbox برای پذیرش دیتابیس موقت محدود اصلاح شد و جزو Patch انتقال نیست.

## نتیجه آزمون‌ها

| مجموعه | نتیجه |
|---|---|
| King کامل | 1642 تست، 15911 assertion، 23 failure، 4 error، 4 skip |
| آزمون‌های هدفمند و مجاور پیش از guard نهایی Revision | 185 تست، 1584 assertion، 0 failure، 0 error، 0 skip |
| Revision/Audit/Footer پس از guard | 17 تست، 204 assertion، 0 failure، 0 error، 0 skip |
| MCP مستقل | 32 تست، 255 assertion، 0 failure، 0 error، 0 skip |
| تقویم و Runtime | 10 تست، 89 assertion، 0 failure، 0 error، 0 skip |
| بلوک‌ها و presentation جدید | 30 تست، 1724 assertion، 1 failure، 0 error، 0 skip |
| Migration/Bootstrap با اتصال واقعی MariaDB | 6 تست، 766 assertion، 0 failure، 0 error، 0 skip |
| هم‌زمانی و بازیابی Migration با InnoDB واقعی | 7 تست، 50 assertion، 0 failure، 0 error، 0 skip |
| Chrome Stepper | 13 موفق؛ 0 شکست |
| Chrome تقویم | 30 موفق؛ 0 شکست |
| SQL import / Decimal / Transaction / Ledger واقعی | 14 بررسی موفق؛ 0 شکست |


Baseline مرحله قبل: 1642 تست، 15640 assertion، 39 failure، 16 error، 12 skip. مقایسه بر اساس نام کامل هر تست است؛ `comparison-final.json` و `test-results.csv` وضعیت قبلی و فعلی را دارند. ۲۸ مشکل هدف رفع شده‌اند و ۲۷ مورد خارج از محدوده باقی مانده‌اند. هیچ تست موفق قبلی به fail/error/skip تبدیل نشد. محل assertion، exception و انتظار باقی‌مانده‌ها نیز با Baseline برابر است؛ UUID تصادفی HTML نرمال شده و `failure-cause-review.json` شاهد مقایسه است. اجرای کامل با فعال‌بودن fixtureهای InnoDB انجام شد؛ هشت skip محیطی قبلی اکنون pass و چهار skip قبلی باقی‌اند. این کاهش به معنی حذف تست نیست.


Skipهای نهایی:

- `Tests.Feature.ProductImportTest::test_real_lsf_workbook_in_isolated_test_database`
- `Tests.Feature.ZarinpalSandboxTest::test_actual_sandbox_irt_amount_callback_verification_and_duplicate_contract`
- `Tests.Feature.ZarinpalSandboxTest::test_actual_sandbox_missing_callback_is_recovered_through_inquiry_then_verify`
- `Tests.Feature.ZarinpalSandboxTest::test_actual_sandbox_cancel_does_not_release_an_in_bank_attempt_or_create_another_charge`


چهار skip باقی‌مانده نیازمند workbook واقعی و پیکربندی/اتصال واقعی Zarinpal Sandbox هستند؛ این داده و دسترسی‌ها برای این ارزیابی فراهم نشدند. موفقیت بخش‌های دیگر جای نتیجه این سناریوها معرفی نمی‌شود.


### کیفیت شواهد و آزمون‌های تشخیصی

آزمون‌های اولیه ناموفق نگهداری شده‌اند: اصلاح کلیدهای canonical Action، enum وضعیت Cancelled، رقم ASCII رتبه و محل مجاز metadata در `content` بخشی از تکمیل fixture بودند. یک اجرای اولیه موازی به پاک‌شدن public fake disk توسط تست دیگر و شکست ProjectMediaLibrary منجر شد؛ نتیجه آن اجرای موازی شاهد رگرسیون محصول محسوب نشد. اجرای نهایی PHP ترتیبی است و همان سناریو در مجموعه هدفمند و کامل حضور دارد. بازتولید قرمز `revision-immutability-repro.xml` امکان تغییر history با Model را قبل از guard ثبت کرده است.

تست‌های دارای نام قدیمی Gallery و «initially hidden» برای مقایسه نام‌به‌نام حفظ شدند؛ توضیح قرارداد جدید در بدنه آن‌هاست. هیچ skip تازه برای پوشاندن شکست اضافه نشد.

## پرونده هر مورد مسدودکننده

علت و فایل‌ها با شماره Patch قابل بازیابی‌اند. ستون شاهد، نتیجه همان نام در اجرای کامل نهایی است؛ assertions مجاور نیز در XML هدفمند نگهداری شده‌اند.

| # | نام دقیق تست، پس از Tests.Feature. | طبقه علت | اصلاح / فایل‌های گروه | نتیجه و ریسک باقی‌مانده |
|---|---|---|---|---|
| 1 | `BackupFoundationTest::test_pending_backup_is_polled_and_has_no_download_action` | آزمون قدیمی در سطح HTML | متن Retry در Livewire snapshot وجود داشت؛ معیار به hidden/visible بودن Action همان ردیف و دانلود واقعی مجاز تغییر کرد. فایل‌های `03-backup.patch` در جدول بعد. | **pass**، 11 assertion؛ مجوز و traversal و failure با مجموعه Backup مرتبط سنجیده شدند؛ بازیابی کامل سرور عملیاتی ادعا نمی‌شود. |
| 2 | `BackupFoundationTest::test_completed_transition_changes_status_and_enables_download` | آزمون قدیمی در سطح HTML | متن Retry در Livewire snapshot وجود داشت؛ معیار به hidden/visible بودن Action همان ردیف و دانلود واقعی مجاز تغییر کرد. فایل‌های `03-backup.patch` در جدول بعد. | **pass**، 10 assertion؛ مجوز و traversal و failure با مجموعه Backup مرتبط سنجیده شدند؛ بازیابی کامل سرور عملیاتی ادعا نمی‌شود. |
| 3 | `CalculatorWeightedConfigurationTest::test_editor_preserves_weighted_metadata_and_submission_uses_the_weighted_engine` | آزمون قدیمی Markup | متن گزارش پس از حذف تگ‌ها و decode entity مقایسه می‌شود؛ bdi عدد را از متن جدا کرده بود. محاسبه، وزن و snapshot ثابت ماندند. فایل‌های `04-calculator.patch` در جدول بعد. | **pass**، 35 assertion؛ Stepper و خروجی HTML تحت آزمون محلی‌اند؛ گزارش PDF عملیاتی موضوع این آزمون نیست. |
| 4 | `ClientProjectTaskDeliveryTest::test_generation_and_reconciliation_are_idempotent_and_cancelled_work_is_retained` | Fixture نامعتبر | ۵٫۵ واحد session با قرارداد integer ناسازگار بود؛ همان سناریوی اعشاری از hour استفاده می‌کند. assertion حفظ وضعیت Cancelled اضافه شد. فایل‌های `02-service-history.patch` در جدول بعد. | **pass**، 8 assertion؛ قرارداد numeric_format محصول تغییر نکرد؛ snapshot تاریخی همچنان دقیق مقایسه می‌شود. |
| 5 | `ConstructionCalculatorTest::test_calculator_form_renders_definition_questions_and_contact_fields` | آزمون قدیمی متن/Markup | markerهای واقعی form-page و متن جاری گزارش استفاده شدند؛ fallback بدون JS قابل دسترسی است و مخفی‌سازی را JS انجام می‌دهد. امتیاز، Submission، Lead و Attribution محفوظ‌اند. فایل‌های `04-calculator.patch` در جدول بعد. | **pass**، 8 assertion؛ ۱۳ بررسی Chrome روی پاسخ واقعی route و JS واقعی اجرا شد؛ E2E تمام مرورگرها نیست. |
| 6 | `ConstructionCalculatorTest::test_page_markers_render_as_real_initially_hidden_steps` | آزمون قدیمی متن/Markup | markerهای واقعی form-page و متن جاری گزارش استفاده شدند؛ fallback بدون JS قابل دسترسی است و مخفی‌سازی را JS انجام می‌دهد. امتیاز، Submission، Lead و Attribution محفوظ‌اند. فایل‌های `04-calculator.patch` در جدول بعد. | **pass**، 13 assertion؛ ۱۳ بررسی Chrome روی پاسخ واقعی route و JS واقعی اجرا شد؛ E2E تمام مرورگرها نیست. |
| 7 | `ConstructionCalculatorTest::test_calculator_submission_stores_result_and_creates_attributed_lead` | آزمون قدیمی متن/Markup | markerهای واقعی form-page و متن جاری گزارش استفاده شدند؛ fallback بدون JS قابل دسترسی است و مخفی‌سازی را JS انجام می‌دهد. امتیاز، Submission، Lead و Attribution محفوظ‌اند. فایل‌های `04-calculator.patch` در جدول بعد. | **pass**، 44 assertion؛ ۱۳ بررسی Chrome روی پاسخ واقعی route و JS واقعی اجرا شد؛ E2E تمام مرورگرها نیست. |
| 8 | `GalleryModuleTest::test_galleries_index_loads_and_published_gallery_loads` | آزمون معماری بازنشسته + ایراد واقعی محصول | آرشیو /galleries متعلق به Project است و URL مستقل Gallery بازنشسته و 404 است. fixture پروژه منتشرشده، sitemap/noindex و preview امن ویدئو جایگزین انتظار قدیمی شدند. ModuleService وابستگی اشتباه آرشیو به galleries_enabled را حذف کرد؛ projects_enabled همچنان الزام است. فایل‌های `05-gallery-navigation.patch` در جدول بعد. | **pass**، 8 assertion؛ نام قدیمی متدها برای ردیابی Baseline حفظ شد؛ معنای جدید در بدنه تست مستند است. |
| 9 | `GalleryModuleTest::test_disabled_galleries_return_404_hide_menu_links_and_admin_navigation` | آزمون معماری بازنشسته + ایراد واقعی محصول | آرشیو /galleries متعلق به Project است و URL مستقل Gallery بازنشسته و 404 است. fixture پروژه منتشرشده، sitemap/noindex و preview امن ویدئو جایگزین انتظار قدیمی شدند. ModuleService وابستگی اشتباه آرشیو به galleries_enabled را حذف کرد؛ projects_enabled همچنان الزام است. فایل‌های `05-gallery-navigation.patch` در جدول بعد. | **pass**، 11 assertion؛ نام قدیمی متدها برای ردیابی Baseline حفظ شد؛ معنای جدید در بدنه تست مستند است. |
| 10 | `GalleryModuleTest::test_disabled_and_noindex_galleries_are_excluded_from_sitemap` | آزمون معماری بازنشسته + ایراد واقعی محصول | آرشیو /galleries متعلق به Project است و URL مستقل Gallery بازنشسته و 404 است. fixture پروژه منتشرشده، sitemap/noindex و preview امن ویدئو جایگزین انتظار قدیمی شدند. ModuleService وابستگی اشتباه آرشیو به galleries_enabled را حذف کرد؛ projects_enabled همچنان الزام است. فایل‌های `05-gallery-navigation.patch` در جدول بعد. | **pass**، 11 assertion؛ نام قدیمی متدها برای ردیابی Baseline حفظ شد؛ معنای جدید در بدنه تست مستند است. |
| 11 | `GalleryModuleTest::test_video_gallery_renders_safe_embed_or_external_link` | آزمون معماری بازنشسته + ایراد واقعی محصول | آرشیو /galleries متعلق به Project است و URL مستقل Gallery بازنشسته و 404 است. fixture پروژه منتشرشده، sitemap/noindex و preview امن ویدئو جایگزین انتظار قدیمی شدند. ModuleService وابستگی اشتباه آرشیو به galleries_enabled را حذف کرد؛ projects_enabled همچنان الزام است. فایل‌های `05-gallery-navigation.patch` در جدول بعد. | **pass**، 11 assertion؛ نام قدیمی متدها برای ردیابی Baseline حفظ شد؛ معنای جدید در بدنه تست مستند است. |
| 12 | `HeroV2AuditCommandTest::test_json_audit_detects_versions_media_identity_and_templates_without_writes` | Fixture نامعتبر | ابتدا Page و Media معتبر ایجاد می‌شوند؛ سپس فقط برای شبیه‌سازی داده legacy خراب، مقدار نامعتبر در DB مصنوعی تزریق می‌شود. Audit با query_count و عدم نوشتن بررسی می‌شود. فایل‌های `01-media-revision.patch` در جدول بعد. | **pass**، 17 assertion؛ تزریق فساد فقط fixture کنترل‌شده است؛ مسیر عادی Media Guard بدون تغییر و فعال است. |
| 13 | `HeroV2EditorTest::test_hero_one_appearance_transitions_show_only_the_active_mode_and_preserve_effect_state` | آزمون قدیمی متن/ترجمه | متن helper فعلی و ترجمه Destination استفاده شدند؛ appearance/theme، state قالب غیرفعال و Primary Action دست‌نخورده آزموده شدند. فایل‌های `06-hero-editor.patch` در جدول بعد. | **pass**، 14 assertion؛ بازطراحی Hero یا تغییر قرارداد nested انجام نشد. |
| 14 | `HeroV2EditorTest::test_hero_two_hides_independent_primary_destination_in_page_and_template_editors` | آزمون قدیمی متن/ترجمه | متن helper فعلی و ترجمه Destination استفاده شدند؛ appearance/theme، state قالب غیرفعال و Primary Action دست‌نخورده آزموده شدند. فایل‌های `06-hero-editor.patch` در جدول بعد. | **pass**، 4 assertion؛ بازطراحی Hero یا تغییر قرارداد nested انجام نشد. |
| 15 | `MenuManagementUxTest::test_menu_renderer_excludes_inactive_and_disabled_source_items` | Fixture نامعتبر | آیتم Post اکنون reference_type و reference_id یک Post واقعی منتشرشده دارد؛ status و shop flag و فهرست دقیق آیتم‌های رندرشده حفظ شدند. فایل‌های `05-gallery-navigation.patch` در جدول بعد. | **pass**، 1 assertion؛ هیچ URL حدسی جایگزین resolver موجود نشده است. |
| 16 | `PageRevisionHistoryTest::test_first_changed_save_creates_baseline_and_new_revision_while_no_op_save_does_not_duplicate` | Fixture نامعتبر + شکاف حفاظت داده و ایراد واقعی محصول | Media واقعی Shared Foundation و Action صفحه واقعی جای ID ثابت آمدند. آزمون تغییر revision_number/checksum/snapshot، بازنویسی مدل را بازتولید کرد؛ updating مدل Revision اکنون آن را رد می‌کند. restore، undo/redo، block_id، Media/Action و content.future_payload بررسی شدند. فایل‌های `01-media-revision.patch` در جدول بعد. | **pass**، 14 assertion؛ محافظت در سطح Eloquent Model است؛ update مستقیم SQL یا update بدون event این guard را دور می‌زند. تضمین immutable در برابر DBA ادعا نمی‌شود. |
| 17 | `PageRevisionHistoryTest::test_edit_page_exposes_the_rtl_history_slide_over_with_separate_tabs` | Fixture نامعتبر + شکاف حفاظت داده و ایراد واقعی محصول | Media واقعی Shared Foundation و Action صفحه واقعی جای ID ثابت آمدند. آزمون تغییر revision_number/checksum/snapshot، بازنویسی مدل را بازتولید کرد؛ updating مدل Revision اکنون آن را رد می‌کند. restore، undo/redo، block_id، Media/Action و content.future_payload بررسی شدند. فایل‌های `01-media-revision.patch` در جدول بعد. | **pass**، 7 assertion؛ محافظت در سطح Eloquent Model است؛ update مستقیم SQL یا update بدون event این guard را دور می‌زند. تضمین immutable در برابر DBA ادعا نمی‌شود. |
| 18 | `PageRevisionHistoryTest::test_revision_restore_updates_editor_only_then_appends_immutable_restore_revision` | Fixture نامعتبر + شکاف حفاظت داده و ایراد واقعی محصول | Media واقعی Shared Foundation و Action صفحه واقعی جای ID ثابت آمدند. آزمون تغییر revision_number/checksum/snapshot، بازنویسی مدل را بازتولید کرد؛ updating مدل Revision اکنون آن را رد می‌کند. restore، undo/redo، block_id، Media/Action و content.future_payload بررسی شدند. فایل‌های `01-media-revision.patch` در جدول بعد. | **pass**، 18 assertion؛ محافظت در سطح Eloquent Model است؛ update مستقیم SQL یا update بدون event این guard را دور می‌زند. تضمین immutable در برابر DBA ادعا نمی‌شود. |
| 19 | `PageRevisionHistoryTest::test_revision_queries_are_isolated_to_the_page_being_edited` | Fixture نامعتبر + شکاف حفاظت داده و ایراد واقعی محصول | Media واقعی Shared Foundation و Action صفحه واقعی جای ID ثابت آمدند. آزمون تغییر revision_number/checksum/snapshot، بازنویسی مدل را بازتولید کرد؛ updating مدل Revision اکنون آن را رد می‌کند. restore، undo/redo، block_id، Media/Action و content.future_payload بررسی شدند. فایل‌های `01-media-revision.patch` در جدول بعد. | **pass**، 2 assertion؛ محافظت در سطح Eloquent Model است؛ update مستقیم SQL یا update بدون event این guard را دور می‌زند. تضمین immutable در برابر DBA ادعا نمی‌شود. |
| 20 | `PageRevisionHistoryTest::test_revision_list_query_omits_snapshot_and_is_bounded` | Fixture نامعتبر + شکاف حفاظت داده و ایراد واقعی محصول | Media واقعی Shared Foundation و Action صفحه واقعی جای ID ثابت آمدند. آزمون تغییر revision_number/checksum/snapshot، بازنویسی مدل را بازتولید کرد؛ updating مدل Revision اکنون آن را رد می‌کند. restore، undo/redo، block_id، Media/Action و content.future_payload بررسی شدند. فایل‌های `01-media-revision.patch` در جدول بعد. | **pass**، 6 assertion؛ محافظت در سطح Eloquent Model است؛ update مستقیم SQL یا update بدون event این guard را دور می‌زند. تضمین immutable در برابر DBA ادعا نمی‌شود. |
| 21 | `PageRevisionHistoryTest::test_session_operations_undo_redo_and_branching_preserve_block_identity` | Fixture نامعتبر + شکاف حفاظت داده و ایراد واقعی محصول | Media واقعی Shared Foundation و Action صفحه واقعی جای ID ثابت آمدند. آزمون تغییر revision_number/checksum/snapshot، بازنویسی مدل را بازتولید کرد؛ updating مدل Revision اکنون آن را رد می‌کند. restore، undo/redo، block_id، Media/Action و content.future_payload بررسی شدند. فایل‌های `01-media-revision.patch` در جدول بعد. | **pass**، 5 assertion؛ محافظت در سطح Eloquent Model است؛ update مستقیم SQL یا update بدون event این guard را دور می‌زند. تضمین immutable در برابر DBA ادعا نمی‌شود. |
| 22 | `PageRevisionHistoryTest::test_structural_builder_actions_create_checkpoints_and_field_typing_is_coalesced` | Fixture نامعتبر + شکاف حفاظت داده و ایراد واقعی محصول | Media واقعی Shared Foundation و Action صفحه واقعی جای ID ثابت آمدند. آزمون تغییر revision_number/checksum/snapshot، بازنویسی مدل را بازتولید کرد؛ updating مدل Revision اکنون آن را رد می‌کند. restore، undo/redo، block_id، Media/Action و content.future_payload بررسی شدند. فایل‌های `01-media-revision.patch` در جدول بعد. | **pass**، 14 assertion؛ محافظت در سطح Eloquent Model است؛ update مستقیم SQL یا update بدون event این guard را دور می‌زند. تضمین immutable در برابر DBA ادعا نمی‌شود. |
| 23 | `ServiceOfferingFeaturesTest::test_contract_overrides_and_future_cycles_preserve_feature_and_work_history` | Fixture نامعتبر | فقط ویژگی‌های اصلاحیه آینده numeric_format=decimal صریح دارند؛ featureها و attrs قرارداد و cycle تاریخی برابر با قبل باقی می‌مانند. فایل‌های `02-service-history.patch` در جدول بعد. | **pass**، 20 assertion؛ هیچ بازنویسی snapshot یا تغییر فرمول و قرارداد عددی انجام نشد. |
| 24 | `SiteFooterSchemaCompatibilityTest::test_v1_and_normalized_data_keep_the_same_runtime_and_html_without_writing_the_template` | Fixture نامعتبر | media_id و logo_media_id غیرتهی fixtureها به asset واقعی با فایل و metadata معتبر متصل شدند؛ assertions schema/action/preview باقی ماندند. فایل‌های `01-media-revision.patch` در جدول بعد. | **pass**، 8 assertion؛ شناسه فایل‌ها داینامیک است؛ guard یا normalizer محصول تغییر نکرد. |
| 25 | `SiteFooterSchemaCompatibilityTest::test_composition_controls_preserve_identity_order_settings_and_out_of_scope_data_after_save_reload` | Fixture نامعتبر | media_id و logo_media_id غیرتهی fixtureها به asset واقعی با فایل و metadata معتبر متصل شدند؛ assertions schema/action/preview باقی ماندند. فایل‌های `01-media-revision.patch` در جدول بعد. | **pass**، 9 assertion؛ شناسه فایل‌ها داینامیک است؛ guard یا normalizer محصول تغییر نکرد. |
| 26 | `SiteFooterSchemaCompatibilityTest::test_unknown_version_and_element_fail_save_without_changing_the_stored_document` | Fixture نامعتبر | media_id و logo_media_id غیرتهی fixtureها به asset واقعی با فایل و metadata معتبر متصل شدند؛ assertions schema/action/preview باقی ماندند. فایل‌های `01-media-revision.patch` در جدول بعد. | **pass**، 4 assertion؛ شناسه فایل‌ها داینامیک است؛ guard یا normalizer محصول تغییر نکرد. |
| 27 | `TemplateBuilderTest::test_gallery_single_template_fully_replaces_default_gallery_layout` | آزمون معماری بازنشسته | قالب Gallery قدیمی مسیر بازنشسته را زنده نمی‌کند؛ project_single و category پروژه واقعی انتخاب قالب و fallback را می‌سنجند. فایل‌های `05-gallery-navigation.patch` در جدول بعد. | **pass**، 5 assertion؛ template غیرفعال و category نامرتبط مجوز route عمومی ایجاد نمی‌کنند. |
| 28 | `TemplateBuilderTest::test_gallery_category_template_applies_to_galleries_in_that_category` | آزمون معماری بازنشسته | قالب Gallery قدیمی مسیر بازنشسته را زنده نمی‌کند؛ project_single و category پروژه واقعی انتخاب قالب و fallback را می‌سنجند. فایل‌های `05-gallery-navigation.patch` در جدول بعد. | **pass**، 6 assertion؛ template غیرفعال و category نامرتبط مجوز route عمومی ایجاد نمی‌کنند. |


### فایل‌های هر گروه قابل بازگشت

| Patch | فایل‌های تغییرکرده |
|---|---|
| `01-media-revision.patch` | `app/Models/Revision.php`<br>`tests/Support/CreatesCanonicalMedia.php`<br>`tests/Feature/PageRevisionHistoryTest.php`<br>`tests/Feature/HeroV2AuditCommandTest.php`<br>`tests/Feature/SiteFooterSchemaCompatibilityTest.php` |
| `02-service-history.patch` | `tests/Feature/ClientProjectTaskDeliveryTest.php`<br>`tests/Feature/ServiceOfferingFeaturesTest.php` |
| `03-backup.patch` | `tests/Feature/BackupFoundationTest.php` |
| `04-calculator.patch` | `tests/Feature/CalculatorWeightedConfigurationTest.php`<br>`tests/Feature/ConstructionCalculatorTest.php` |
| `05-gallery-navigation.patch` | `app/Services/ModuleService.php`<br>`tests/Feature/GalleryModuleTest.php`<br>`tests/Feature/TemplateBuilderTest.php`<br>`tests/Feature/MenuManagementUxTest.php` |
| `06-hero-editor.patch` | `tests/Feature/HeroV2EditorTest.php` |


## قراردادهای مهم و حفاظت داده

**Media و Revision:** فایل آزمایشی واقعی با Spatie، owner واقعی، ULID/asset_key، original_filename و collection عمومی media_library ساخته می‌شود. Media Guard بدون تغییر ماند. baseline، no-op، تاریخچه جداگانه صفحات، restore، undo/redo، block_id و referenceهای canonical اجرا شدند. payload ناشناخته در `content.future_payload` باقی می‌ماند؛ ادعای حفظ کلید دلخواه بیرون whitelist سطح data مطرح نیست. در تست Audit، corruption عمداً پس از ذخیره معتبر و فقط در DB مصنوعی وارد می‌شود تا داده legacy خراب بررسی شود؛ Audit خودش چیزی نمی‌نویسد. guard Revision ایجاد نسخه جدید را مجاز و updating نسخه موجود را رد می‌کند. مانع SQL مستقیم یا حذف با دسترسی مدیریتی نیست.

**تاریخچه خدمات:** session واحد integer است؛ مثال 5.5000 به hour اعشاری منتقل شد، نه اینکه قرارداد محصول برای عبور تست تغییر کند. شش work item، آخرین مقدار 0.5000، idempotence، cancellation، reconcile، دوره آینده و برابری attrs snapshot قبلی بررسی شدند. اصلاحیه آینده decimal صریح دارد؛ تاریخچه موجود با normalizer جدید بازنویسی نشده است. مقادیر مالی دقیق با رشته مقایسه می‌شوند.

**Backup:** hidden/visible بودن Action همان ردیف در Livewire معیار است، نه وجود برچسب action در snapshot سریال‌شده. Pending بدون دانلود/Retry/Restore، Completed با دانلود مجاز و بدون Retry، Failure با Retry، کنترل admin، مسیر امن و جلوگیری از restore غیرمجاز در تست‌های Foundation/Restore/Preflight/Progress/Upload/Retention اجرا شدند. تست orchestration بازیابی با داده مصنوعی، جایگزینی pages/settings/files و ترتیب safety backup را تأیید می‌کند؛ در آن تست، DatabaseRestoreService mock است. برای رفع این مرز شواهد، آزمون مستقل حاضر خود DatabaseRestoreService و client واقعی MariaDB را نیز روی DB مجزای مصنوعی اجرا کرد. این دو شاهد مکمل‌اند و E2E بازیابی Backup عملیاتی سرور محسوب نمی‌شوند. `docs/current-backup-architecture.md` درباره نبود Restore عقب‌تر از سورس و آزمون جاری است.

**Calculator:** فرمول و engine تغییر نکردند. ذخیره metadata و وزن، نتیجه، validation، submission، Lead/Attribution و گزارش متن پس از decode HTML بررسی شدند. fallback تمام panelها را بدون JS در دسترس می‌گذارد؛ JS واقعی form-page پس از init پنل غیرفعال را مخفی می‌کند. پاسخ واقعی route به Chrome داده شد؛ next/back/link، حفظ جواب، اعتبارسنجی، focus، ARIA، خطا و submit معتبر در ۱۳ بررسی موفق بودند. این harness آزمون کامل همه مرورگرها و همه امکانات Alpine/Livewire نیست.

**Gallery/Project:** `/galleries` آرشیو canonical پروژه با projects_enabled است؛ `/projects` به آن redirect می‌شود. مسیر مستقل `/galleries/{slug}` و category قدیمی 404 هستند. Gallery هنوز در admin preview و رسانه مرتبط پروژه نقش دارد. `ProjectGalleryConvergenceTest`، controller، registry و sitemap شاهد قراردادند؛ شباهت عنوان مبنا نیست. پروژه draft/disabled نباید منتشر شود. تغییر ModuleService فقط مالکیت فلگ همین URL را با route/sitemap یکسان می‌کند. YouTube و external URL امن در preview دارای مجوز و noindex بررسی می‌شوند؛ template قدیمی Gallery مسیر عمومی حذف‌شده را احیا نمی‌کند. `project_single` با category پروژه واقعی و fallback صحیح آزموده شد.

**Hero:** تغییر theme/appearance، template state غیرفعال، primary destination و Save/Reload در Page/Template Editor با همان قرارداد nested فعلی باقی مانده‌اند. تنها helper copy و label ترجمه‌شده آزمون به نسخه جاری هماهنگ شدند؛ Hero بازطراحی نشد.

## MariaDB واقعی و مرز اعتبار نتیجه

نسخه portable رسمی **MariaDB 11.4.14 Windows x64** دریافت و SHA-256 آن با metadata رسمی تطبیق داده شد:

`9d9b410eb7b65f6616f29d933d76ee90cf7af4ba179a2d437e0f09f5bf6650df`

سرور فقط روی loopback و port تصادفی، بدون ثبت سرویس Windows، config سراسری یا دیتابیس عملیاتی اجرا شد. دیتای آن در `D:\khanelsf\king-option-c-20261212\tmp\king_p2_mysql_testing_c2_debt` است. guard علاوه بر نام DB محدود `king_p2_<hex>_testing`، مقدار واقعی `@@datadir` را با مسیر موقت صریح تطبیق می‌دهد. workerهای هم‌زمان نیز همین guard را دارند. دیتابیس restore/precision جدا ساخته و در finally حذف شد. تنظیم explicit_defaults_for_timestamp=0 برای بازتولید تست تاریخی strict TIMESTAMP در همین instance اعمال شد.

منابع دریافت و راه‌اندازی: [بسته ZIP رسمی ویندوز](https://mariadb.com/docs/server/server-management/install-and-upgrade-mariadb/installing-mariadb/binary-packages/installing-mariadb-windows-zip-packages)، [ابزار رسمی ایجاد دیتادایرکتوری](https://mariadb.com/docs/server/server-management/install-and-upgrade-mariadb/installing-mariadb/installing-system-tables-mariadb-install-db/mariadb-install-db-exe)، [metadata رسمی 11.4.14](https://downloads.mariadb.org/rest-api/mariadb/11.4.14/).

شواهد این اجرا، SQLite یا Fake DDL نیستند: Fresh migration کل برنامه، bootstrap نصب تازه و حفاظت انتخاب مدیر، اجرای مجدد migrate بدون تغییر ledger، recovery FK و Index جدول دارای داده، مقدار دقیق اعشاری، rollback/commit واقعی، row lock میان اتصال‌ها، رقابت checkout در workerهای مستقل و unique constraintهای مالی روی InnoDB بررسی شدند. یکی از متدهای ServiceDeliveryMigrationCompatibilityTest همچنان صرفاً compiler DDL است؛ سایر متدهای recovery این اجرا با اتصال MariaDB واقعی اجرا شدند و این دو نوع شاهد جدا هستند. ProductPriceFreshnessMySqlMigrationTest نیز خطای اصلی strict TIMESTAMP و recovery دارای داده را بازتولید و سنجید. در اجرای کامل، ShopFilterMySqlTest هم به‌جای skip با موفقیت روی MariaDB واقعی اجرا شد و migration کاتالوگ، ترکیب فیلتر/قیمت/جست‌وجو و pagination را سنجید؛ در مجموع هشت تست محیطی قبلی فعال شدند.

اگر Migration تاریخی در ledger کامل ثبت شده ولی schema ناقص باشد، `migrate` عادی آن را دوباره اجرا نمی‌کند؛ این اصلاح خودکار جدول چنین نصبی را repair نمی‌کند. سناریوهای retry مستقیم up و نصب نیمه‌تمام از اجرای مجدد migrate با ledger کامل جدا هستند. برای نصب ناسازگار دارای ledger کامل، تشخیص schema و برنامه repair جدا لازم است؛ اجرای کور Migration تاریخی توصیه نمی‌شود.

آزمون SQL restore، جدول کسب‌وکار را جایگزین، جدول اضافه فعلی را حذف، jobs عملیاتی را حفظ و ledger مصنوعی dump را وارد کرد؛ فایل موقت اتصال پاک شد. هیچ dump عملیاتی استفاده نشد. این MariaDB از مسیر mysql PDO آزموده شده و **Oracle MySQL یا نسخه/تنظیمات Production خانه LSF نیست**. ارتقای clone کامل دیتابیس واقعی، حجم Production، crash recovery، backup عملیاتی، collation/sql_mode هم‌نسخه سرور و PHP-FPM هنوز آزموده نشده‌اند.

## MCP، تقویم، بلوک‌ها و Build

۳۲ تست MCP با حداقل ۲۵۵ assertion لازم است و نتیجه جدول بالا این شرط را کنترل می‌کند. آزمون مستقل HTTPS از گواهی آزمایشی با تأیید TLS، PHP fixture جدا و token صرفاً مصنوعی استفاده می‌کند؛ initialize، ابزارها، site context، Page، catalog/schema، رد دسترسی نامعتبر و برابری snapshot قبل/بعد سنجیده می‌شوند. عدد ۱۳ ابزار و ۵۰ نوع بلوکِ آن به fixture تعلق دارد؛ اتصال واقعی Production نیست. Remote MCP عملیاتی فعال نشده است.

مجموعه ContentTabs، PricingCards، FeatureGrid، Faq، CTABlueprint و ServiceBlocksTemplateRuntime جداگانه و در اجرای کامل آزموده شد؛ این شاهد اجرای کد C2 است، نه استقرار بلوک‌ها روی سرور. پنج کلاس presentation جدید موفق‌اند؛ در کلاس runtime مجاور، همان شکست P2 تاریخی visual_project_cards به علت lazy query رسانه باقی است و در جدول نتیجه و فهرست ۲۷ مورد گزارش می‌شود. این شکست از مجموعه حذف یا skip نشد. Chrome تقویم موتور compiled واقعی را با timezone تهران و حالت RTL اجرا کرد. watch/refهای کنترل‌شده جای E2E کامل پنل نیستند.

Composer Audit با و بدون dev، NPM Audit برنامه و پکیج تقویم، npm ci و Frontend Build تازه همگی در خروجی‌های همین مرحله ثبت شده‌اند. Auditها صفر یافته امنیتی دارند. نسخه‌ها مطابق C2 قبلی‌اند: PHP 8.4.28، Laravel 13.46.0، Filament 3.3.62، Livewire 3.8.14، MCP 1.4.0، King Jalali 1.0.1، Morilog 3.5.0، Dayjs 1.11.23، Jalaliday 3.1.1؛ ابزار ایزوله Node 24.24.0/npm 11.21.3/Composer 2.11.4. نسخه‌های دقیق در Lockها هستند. هشدار chunk بیشتر از 500KB در Vite باقی است و شکست Build یا یافته امنیتی نیست؛ بهینه‌سازی آن خارج از محدوده است.

شواهد نصب تمیز dev و --no-dev با optimize و scripts از مرحله Stabilization معتبر و بدون تغییر وابستگی‌ها حفظ شدند؛ این مرحله آن نصب‌ها را به‌عنوان اجرای تازه معرفی نمی‌کند. Build جدید فقط در Artifact مستقل اجرا شد. مسیر relative پکیج و symlink=false حفظ شدند؛ vendor، cache و .env آزمایش نباید به سرور منتقل شوند.

## فهرست دقیق انتقال کنترل‌شده

`integration-manifest.json` برای هر مسیر، منبع C2، add/modify، hash وضعیت فعلی main و hash مقصد را دارد. `patches/integration-from-current-main.patch` کل اختلاف موردنیاز C2 را بر مبنای وضعیت **فعلی و dirty** main پوشش می‌دهد، نه HEAD قدیمی. روی یک مخزن موقت مستقل از فایل‌های همان وضعیت، `git -c core.autocrlf=false apply --check` و سپس اعمال و reverse موفق شد؛ hash همه فایل‌ها پس از اعمال و بازگشت تطبیق داده شد. این override فقط برای همان فرمان است و تنظیم سراسری Git را تغییر نمی‌دهد. هیچ Patch روی main اعمال نشده است.

شش Patch گروهی فقط بدهی این مرحله را نسبت به C2 آغاز مرحله نشان می‌دهند. Patch جامع شامل همان اصلاحات است؛ **آن‌ها را دوباره پس از Patch جامع اعمال نکنید**. برای rollback یک گروه باید Patch متناظر reverse و آزمون مجاور اجرا شود؛ rollback بسته Framework/Lock باید اتمی باشد.

فایل‌های انتقال الزامی:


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


`patches/optional-calendar-runtime-tests.patch` دو کلاس قرارداد تقویم و Runtime فعلی را بدون تغییر assertions به namespace عادی `Tests\Feature\Upgrade` و مسیر `tests/Feature/Upgrade/` نگاشت می‌کند. این فایل مکمل پوشش CI است؛ کد آن با namespace ارزیابی در مجموعه مستقل موفق بوده است. harnessهای `assessment-bootstrap.php`، `assessment-phpunit.xml`، provider جداسازی، تغییر bootstrap/providers، env آزمایشی، دیتابیس‌های مصنوعی، binaries portable، vendor و خروجی storage جزو انتقال نیستند. گزارش‌ها و اسناد قبلی می‌توانند جداگانه در commit مستندسازی نگهداری شوند؛ تغییرات MCP فاز قبلی باید به‌عنوان baseline جدا حفظ شوند و Patch ارتقا جایگزین آن‌ها نشود.

مراحل بعدی پیشنهادی:

1. وضعیت dirty فعلی main، به‌ویژه فاز Remote MCP، در یک commit پایه مشخص حفظ شود؛ کار روی Branch مستقل از همان وضعیت واقعی آغاز شود. این مرحله Branch یا commit ایجاد نکرد.
2. hashهای قبل در manifest با branch مقصد تطبیق داده شوند؛ در صورت اختلاف، merge دستی بازبینی شود. Patch جامع C2 به‌صورت یک مجموعه سازگار Framework/Lock/تقویم/سازگاری/تست اعمال شود.
3. CI با PHP 8.4، Node 24، Composer رسمی پین‌شده، نصب تمیز dev و --no-dev، optimize/scripts/assets، تست کامل، ۳۲ تست MCP، HTTPS و تقویم تکرار شود. ۲۷ debt غیرمسدودکننده به‌عنوان baseline صریح باقی بمانند؛ شکست تازه مجاز نیست.
4. روی Staging با نسخه و تنظیمات دیتابیس همسان سرور، clone ناشناس‌سازی‌شده و backup قابل restore، migration ledger، recovery، upgrade دارای داده و smoke واقعی پنل/checkout/media/forms بررسی شود. rollback وابستگی و schema و داده، checkpoint و مسئول اجرا مشخص باشند.
5. پس از تأیید Staging و بررسی server PHP/extensions/queue/cron/storage/TLS، تصمیم استقرار مستقلی گرفته شود. Remote MCP فعال‌سازی جدا با هویت installation، HTTPS و دسترسی read-only دارد؛ این گزارش آن را فعال نمی‌کند.

## موارد باقی‌مانده خارج از محدوده

۲۷ مورد تاریخی غیرمسدودکننده، با همان نام‌های Baseline، باقی‌اند؛ در این مرحله اصلاح ظاهری یا بهینه‌سازی عمومی برای سبزکردن کل suite انجام نشد:


- `Tests.Feature.AdminSalesNavigationTest::test_denied_order_permission_hides_orders_and_keeps_the_other_sales_entries` — failure
- `Tests.Feature.AdminSalesNavigationTest::test_sales_navigation_has_the_five_entries_in_order_without_a_separate_shop_group` — failure
- `Tests.Feature.BlockBuilderEditorTest::test_registered_static_and_dynamic_blocks_render_as_canvas_cards_with_inspectors` — failure
- `Tests.Feature.BlockFoundationTest::test_page_builder_keeps_the_current_hero_block_schema_and_data_shape` — failure
- `Tests.Feature.BlockFoundationTest::test_registry_resolves_the_explicit_hero_definition_and_metadata` — failure
- `Tests.Feature.BlockFoundationTest::test_template_builder_keeps_the_current_hero_block_schema` — failure
- `Tests.Feature.BlogCollectionFoundationTest::test_adapter_maps_real_post_fields_without_queries_or_blog_specific_dto` — failure
- `Tests.Feature.BlogCollectionFoundationTest::test_category_archive_eager_loads_media_once_for_multiple_posts` — failure
- `Tests.Feature.BlogCollectionFoundationTest::test_search_eager_loads_media_once_for_multiple_results` — failure
- `Tests.Feature.CTAV2Test::test_image_cta_uses_a_viewport_surface_with_a_bounded_inner_container` — failure
- `Tests.Feature.CTAV2Test::test_modal_form_action_is_lazy_and_fragment_contains_cta_attribution` — failure
- `Tests.Feature.HeroNormalizedRenderingTest::test_hero_three_legacy_and_v2_render_with_stats_icon_and_media_parity` — failure
- `Tests.Feature.HeroViewLoadingTest::test_dotted_theme_settings_persist_reload_and_render_on_frontend` — error
- `Tests.Feature.HeroViewLoadingTest::test_paths_theme_settings_persist_reload_and_render_on_frontend` — error
- `Tests.Feature.HeroViewLoadingTest::test_rapid_theme_changes_persist_only_the_last_livewire_state` — error
- `Tests.Feature.HeroViewLoadingTest::test_theme_sections_follow_the_same_builder_item_without_a_full_render` — failure
- `Tests.Feature.LeadGenerationFoundationTest::test_crm_placeholders_are_replaced_by_real_resources` — failure
- `Tests.Feature.ProductFilamentFoundationTest::test_admin_can_save_a_product_specification_from_filament` — failure
- `Tests.Feature.ProjectCollectionFoundationTest::test_adapter_maps_real_project_fields_without_queries_or_project_specific_dto` — failure
- `Tests.Feature.PublicRoutesTest::test_frontend_layout_includes_the_canonical_custom_font_styles` — failure
- `Tests.Feature.PublicRoutesTest::test_hero_three_split_stats_template_renders` — failure
- `Tests.Feature.ServiceBlocksTemplateRuntimeTest::test_visual_project_cards_keep_one_two_three_and_five_items_in_the_same_grid` — failure
- `Tests.Feature.ServiceCollectionFoundationTest::test_adapter_maps_service_to_model_free_nullable_item_without_queries` — failure
- `Tests.Feature.ServiceRecipePreviewIntegrationTest::test_admin_can_preview_all_service_lifecycle_states_through_the_same_runtime` — failure
- `Tests.Feature.SettingsServiceTest::test_font_css_cannot_be_injected_through_name_or_file_value` — failure
- `Tests.Feature.SiteFooterTemplateTest::test_draft_preview_seed_and_scoped_responsive_contract_are_available` — error
- `Tests.Feature.TestimonialsSliderTest::test_multiple_items_render_first_active_navigation_indicators_and_accessibility_contract` — failure


## کنترل نهایی و توقف

1469 فایل حفاظت‌شده main دوباره SHA-256 شدند: **تغییر صفر**؛ تمام وضعیت dirty پیشین حفظ شد. تنها افزوده این مرحله در پروژه اصلی، همین گزارش است. `final-integrity.json`، `patch-check.json`، `comparison-final.json` و XML/logهای آزمون شواهد قابل بازیابی‌اند. اعمال و reverse شش Patch گروهی و Patch جامع روی کپی‌های موقت با تطبیق hash قبل/بعد تأیید شدند؛ `group-patch-roundtrip.json` و `patch-apply-roundtrip.json` شاهد آن‌اند. MariaDB موقت پس از تطبیق واقعی datadir، به‌طور عادی خاموش شد؛ `mysql-shutdown.json` نتیجه را ثبت کرده است.

**Integration Go** بر رفع ۲۸ مانع، صفر رگرسیون جدید، شواهد InnoDB واقعی و حفظ معماری C2 استوار است. **Production No-Go** به دلیل نبود Staging و اعتبارسنجی clone/نسخه و تنظیمات واقعی سرور است؛ هیچ آمادگی قطعی برای استقرار از نتیجه MariaDB محلی استنتاج نمی‌شود. کار در پایان این گزارش متوقف شده است؛ main ارتقا، Production تغییر و Remote MCP فعال نشده‌اند.
