# MCP-0 — ممیزی مرز نوشتن Page Builder

مبنای سورس و دامنه در [گزارش 01](01-MCP-PAGE-BUILDER-SOURCE-AUDIT.md). همهٔ نام‌های service/action در بخش «پیشنهاد» هنوز پیاده نشده‌اند.

## منطق مستقل و منطق محصور در UI

| عملیات | مسیر واقعی موجود | آیا Canonical Application Action مستقل است؟ |
|---|---|---|
| Create Page | `PageResource::form` → Filament `CreateRecord::create/handleRecordCreation` → trait `mutateFormDataBeforeCreate` → Eloquent؛ `CreatePage::afterCreate` تصویر شاخص | خیر؛ create lifecycle، validation و media hook در UI |
| Update Page | `ManagesBlockEditorIdentity::mutateFormDataBeforeSave` → `EditPage::handleRecordUpdate` → transaction/lock/update/Revision → `afterSave` | خیر؛ بخش transaction/revision در EditPage محصور است |
| Add Block | `BlockBuilder` و Builder والد؛ state `blocks` در Livewire؛ ذخیره با کل سند | Action مستقل ندارد؛ identity service مستقل هست |
| Update Block | تغییر data در فرم؛ Save کل blocks | patch معتبر برحسب block_id وجود ندارد |
| Remove Block | Builder state → Save | Action مستقل و policy جزئی ندارد؛ حذف آخرین block شاخهٔ legacy content را فعال می‌کند |
| Reorder | `reorderable()` در PageResource و TemplateResource؛ ترتیب array | سرویس permutation/ordering ندارد |
| Select BlockTemplate | select template در schema خود Block؛ Normalizer و `AbstractBlock::renderView` fallback | API مستقل ندارد؛ metadata/templates مستقل قابل reuse است |
| Attach Media | pickerهای trait `UsesMediaLibraryImages`؛ `syncFeaturedImage`؛ Hero save reconciliation؛ MediaUsage/GuardsBlockMediaReferences | foundation مشترک هست، orchestration Page مستقل نیست |
| Configure CTA | `ActionPicker`, `ActionPickerService`, ActionDestinationNormalizer/Validator، RuntimeActionResolver | قرارداد/validator/runtime مستقل‌اند؛ ویرایش Page و nested patch مستقل نیست |
| Validate Page | Filament component rules + afterValidate advisory | Validator مستقل Page/Block کامل وجود ندارد؛ normalizer به‌معنی validator نیست |
| Preview Page | `Admin\PreviewController::page`، route `admin.preview.pages.show` | خواندن رکورد ذخیره‌شده؛ render draft payload یا preview token مستقل ندارد |
| Publish Page | Select status و DateTimePicker published_at در PageResource؛ query scopePublished | Publish action، approval و snapshot قابل انتشار مستقل وجود ندارد |

هیچ endpoint نوشتن Page یا MCP در مخزن موجود نیست. عملیات Foundation مانند `TemplateRecipeInstantiator::createDraft()` برای **Template** است و نباید به‌عنوان create Page معرفی شود.

## قرارداد Save Boundary فعلی

```text
Filament form validation
  -> mutateFormDataBeforeCreate/Save
  -> BlockEditorSaveManager::prepare(blocks, true)
       -> BlockEditorHydrator::hydrateV2
          -> Registry BlockNormalizerها + HeroDataNormalizer + CTADataNormalizer
          -> فقط rootهای block_id/schema_version/template/content/settings برای normalizableها
          -> BlockIdentityManager::ensureUniqueBlockIds
       -> template_shop_complete: canonical media IDs و حذف URL متناظر در صورت حضور ID
       -> Hero 3: alignment=right فقط هنگام save
       -> selector خالی -> null؛ canonical stat/social/selector item keys
       -> Hero source_id/poster_source_id از HeroMediaResolver، نه اعتماد به ورودی
  -> create یا EditPage transaction
       -> GuardsBlockMediaReferences::save (nested transaction + media locks)
       -> EditPage: RevisionService::recordPageSave
  -> afterCreate/afterSave: UsesMediaLibraryImages::syncFeaturedImage
```

شواهد اصلی: `BlockEditorSaveManager::prepare():16`، `BlockEditorHydrator::hydrateV2():32`، `BlockIdentityManager::ensureUniqueBlockIds():17`، `ManagesBlockEditorIdentity`، `EditPage::handleRecordUpdate():261`، `UsesMediaLibraryImages::syncFeaturedImage():72`، `GuardsBlockMediaReferences::save():12`. شماره‌ها باید با snapshot کاتالوگ سنجیده شوند؛ نام متد مرجع پایدارتر است.

مرز normalization مشترک **موجود** است؛ مرز transaction/authorization/validation کامل Application **موجود نیست**. `BlockEditorSaveManager` به‌تنهایی صفحه را ذخیره نمی‌کند، scope token را نمی‌سنجد و schema ناشناخته را رد نمی‌کند. normalization برخی داده‌ها را fallback/drop می‌کند؛ Tool باید پیش از تغییر ذخیره، canonical diff و خطای دقیق بدهد.

### موارد حساس حفظ رفتار

- Hero و CTA خودشان `BlockNormalizer` را روی Definition پیاده نکرده‌اند؛ Hydrator آنها را صریحاً اضافه می‌کند. صرف `Registry::normalizers()` کافی نیست.
- Hero در `hydrateV2` فعال است، حتی اگر comment کلاس یا default flag قدیمی چیز دیگری بگوید. MCP نباید از flag قدیمی نتیجه بگیرد که schema flat باید نوشته شود.
- `ensureUniqueBlockIds` repair می‌کند؛ API ویرایش باید ID خراب/تکراریِ ارسالی Client را پیش از repair رد کند. حفظ ID موجود در update/reorder ضروری است؛ create/clone ID تازهٔ server-side می‌گیرد. add new block با ID Client راه idempotency نیست.
- بلوک ناشناخته در Hydrator دست‌نخورده می‌ماند؛ legacy باید حفظ شود، اما Client نباید بتواند type/View جدید یا `custom_html` وارد کند. patch allowlist باید برای create/update هر type و path اعمال شود.
- در Template editor، eligibility فقط افزودن/clone جدید را محدود می‌کند و بلوک قبلی ناسازگار حذف نمی‌شود (`BlockRegistry::supportsTemplateTarget` و `TemplateResource::blockDefinitions`). مهاجرت یا cleanup سراسری هنگام read/save مجاز نیست.
- `TemplatePublicationValidator` برای همهٔ Pageها و همهٔ Template typeها جاری نیست. trait `ValidatesTemplatePublication` برای service_single/service_index/blog_index/projects_index/site_footer آن را فراخوانی می‌کند؛ project_discovery_index فقط وجود grid را می‌سنجد. از آن به‌عنوان Validator کامل Page استفاده نشود.
- همهٔ block_idها در `data` هستند؛ keyهای داخلی Builder پس از hydration کلید persisted business نیستند.

## حدود تراکنش و Revision

`EditPage::handleRecordUpdate()` رکورد تازه را `lockForUpdate` می‌خواند، snapshot قبل را می‌گیرد، `update($data)` و `recordPageSave()` را در تراکنش با retry=3 انجام می‌دهد. **این lock مانع stale overwrite نیست**: هیچ expected_version/checksum با نسخه‌ای که کاربر خوانده مقایسه نمی‌شود. دو Editor متوالی می‌توانند آخرین‌نویسنده‌برنده باشند.

تصویر شاخص بعد از transaction اصلی sync می‌شود و در snapshot نیست. شکست sync می‌تواند Page ذخیره‌شده با تصویر قبلی ایجاد کند. Create baseline در Revision ثبت نمی‌کند. Revision checksum فیلدهای publication را ندارد؛ برای concurrency یا publish approval باید aggregate token جدا تعریف شود. media deletion guard تنها قراردادهای audited ID-based (`text_image`, `template_shop_complete`, Hero و traversal فوتر) را می‌شناسد؛ تمام URLهای legacy یا form media تحت این قفل نیستند.

status و published_at روی همان Page ذخیره می‌شوند. update یک Page منتشرشده، متن زنده را عوض می‌کند. **Draft یک status است؛ workspace جدا از نسخهٔ public نیست.** تبدیل status صفحهٔ published به draft نیز خروجی فعلی را از سایت حذف می‌کند و جایگزین امن workspace نیست.

## Refactor محدود پیشنهادی

پیشنهاد مرحله‌ای، بدون تغییر رفتار مشاهده‌شدهٔ Filament:

1. **`PageReadService` و DTO allowlist**: فقط query/serialization مجاز؛ read خام persisted از normalized projection تفکیک و هر projection برچسب‌گذاری شود. خواندن نباید هویت را repair و ذخیره کند.
2. **`PageInputValidator` / block-owned contract adapter**: قواعد مشترک Page و Block، required/conditional/default/options و media/action checks استخراج شوند. ترجمهٔ closureهای Filament به قواعد مشترک زیر مالکیت Block، با تست parity؛ یک `Validator::make` با چند rule سطح Page کافی نیست. ابتدا typeهای محدود MVP.
3. **`PageSaveService`**: actor/context صریح، allowlist، validation، `BlockEditorSaveManager::prepare`، transaction/revision؛ Filament و MCP هر دو آن را فراخوانی کنند. `Auth::id()` از درون سرویس جای خود را به actor صریح بدهد؛ Tool به session متکی نباشد. استخراج media-sync از trait UI به service مشترک، با حفظ sentinel قدیمی `__keep_existing__` برای UI و منع آن در ورودی عمومی API.
4. تغییر atomicity تصویر شاخص و کامل‌سازی snapshot به‌صورت تصمیم جدا و تست‌شده انجام شود؛ صرف انتقال کد به Service نباید بی‌صدا رفتار rollback/validation/publication UI را عوض کند. Legacy snapshotها version=قدیمی و restore محدود باقی بمانند.
5. **Commandهای block** روی aggregate document، نه SQL جزئی: Add/Update/Remove/Reorder/SelectTemplate همه candidate جدید را می‌سازند و همان validator/save boundary را اجرا می‌کنند. `UpdateBlock` فقط data مجاز همان type را تغییر دهد؛ type/block_id/schema_version با patch آزاد قابل تعویض نباشند.
6. **Draft workspace / ChangeSet** برای صفحهٔ published: base aggregate version، canonical candidate، diff، diagnostics و revision مرجع؛ تا تأیید/انتشار، public row تغییر نکند. تا آماده‌شدن این زیرساخت، write فقط روی Page واقعاً draft و با کنترل server-side مجاز باشد.
7. **Preview service** با همان view/context/SEO production، sandbox و no-store/noindex؛ برای workspace، دادهٔ همان snapshot را render کند. روی DB محتوا ننویسد و فرم/پرداخت در preview submission واقعی نداشته باشد.
8. **Publication service** با authorization جدا، approval معتبر، expected base version، revalidation و transaction؛ publish/schedule/status توسط generic update ممنوع باشد.

این نام‌ها پیشنهادی‌اند؛ extraction serviceهای لازم قبل از ارائه Tool نوشتن انجام می‌شود. لازم نیست در فاز read-only کل PageResource بازنویسی شود یا Registry یک‌باره مهاجرت کند.

## اعتبارسنجی Commandها در فاز آینده

| Command | invariantهای ضروری افزوده بر قواعد موجود |
|---|---|
| Create | title/slug معتبر و unique، reserved-route collision بررسی‌شده، template مجاز؛ status ثابت draft؛ blockهای allowlisted با نسخه نصب‌شده؛ token idempotency |
| Update | فقط draft یا workspace؛ expected_version؛ allowlist فیلد؛ غایب=حفظ و null=پاک‌کردنِ صریح؛ منع status/published_at و nested pathهای ناشناخته |
| Add | type در Page picker و module فعال، schema_version/template سازگار، insertion anchor معتبر؛ server-generated block_id |
| Update block | block_id دقیق و یکتا روی سند تازه؛ type ثابت؛ conditional requirements و CTA/media resolution؛ preview diff normalization |
| Remove | ID موجود؛ منع حذف پنهان legacy content؛ هشدار تغییر شاخهٔ رندر در حذف آخرین block؛ مجوز و base version |
| Reorder | لیست **جایگشت کامل** همهٔ block_idهای فعلی، بدون duplicate/missing/extra؛ data و ID تغییر نکنند |
| Select template | key داخل Definition::templates، schema version معتبر؛ hidden content قبلی طبق قرارداد حفظ شود؛ پیامد canonicalization گزارش شود |
| Attach media | رسانهٔ موجود، reusable/public مجاز، نوع فایل/وجود object، policy و deletion lock؛ URL/فایل سرور arbitrary ممنوع |
| CTA | ActionDestinationNormalizer + Validator + registry + resolution mode/context، module/publication و reference access؛ renderer URL تولید کند |
| Validate | بدون persistence؛ diagnostics path-based، canonicalization diff و advisory H1؛ هیچ ادعای audit approval از client |
| Publish | تأیید انسانی server-side برای snapshot/hash دقیق؛ وضعیت/زمان هم در hash؛ dependency revalidation و revocation؛ approval یک‌بارمصرف |

## حفظ Freeze Rules در مسیر تغییر

Registry صاحب تعریف؛ schema version روشن؛ ULID پایدار؛ Normalizer مشترک؛ SaveManager مشترک؛ Template matching و recipe جدا از Page؛ Action/Media foundation بدون rewrite؛ query در runtime/context، نه schema/renderer جدید؛ unknown legacy دست‌نخورده. تست‌های موجود `BlockIdentityManagerTest`, `BlockEditorHydratorTest`, `BlockEditorSaveManagerTest`, `HeroV2EditorLifecycle*`, `TemplateRecipeInfrastructureTest`, `Actions/*` شواهد intended behavior هستند، نه ادعای قبولی تست در این ممیزی.

معیار اتمام extraction: برای payloadهای یکسان UI و Command، canonical blocks، IDها، reconciliation رسانه، Revision و public HTML یکسان باشند؛ خطاها، زمان side effectها و قواعد انتشار نیز با تصمیم‌های صریح کنترل شوند. تا آن زمان MCP نوشتن روی سورس موجود آماده نیست.
