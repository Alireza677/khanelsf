# King AI Integration — Implementation Roadmap

تاریخ: 2026-12-05. وضعیت: **برنامهٔ اجرایی برای تأیید، نه مجوز اجرا**. نام‌گذاری MCP-1/2/3 اسناد قبلی حفظ شده است؛ roadmap زیر بسته‌های تحویل محصول عمومی King را روی آن می‌چیند.

## اولویت‌ها و dependency graph

```mermaid
flowchart LR
    A[0: approve architecture] --> B[1: dependency and production security]
    A --> C[2: PAT manager and delegation policies]
    B --> D[3: staging and remote read-only pilot]
    C --> D
    C --> E[4: MCP-2 shared contracts and workspace]
    E --> F[5: preview approval publish rollback]
    D --> G[6: one-page LSF content pilot]
    F --> G
    D --> H[Later: OAuth and zero-command onboarding]
```

کارهای معماری و پنل می‌توانند در Local آماده شوند، اما remote activation پیش از عبور gate20 مجاز نیست. در این مرحله هیچ‌کدام پیاده نمی‌شوند و کار محلی تأییدشدهٔ MCP-1 دوباره نوشته نمی‌شود.

## بسته‌های قابل بازبینی

| اولویت/مرحله | خروجی مشخص | وابستگی و پذیرش | دامنه/پیچیدگی |
|---|---|---|---|
| 0 — تأیید طرح | اسناد14 تا23، تصمیم‌های زیر و scope اجرای بعد | تأیید انسانی طرح؛ Production همچنان بسته | این تحویل |
| 1a — ADR dependency | target maintained برای Laravel/Filament/Livewire/MCP/PHP با solver و triage، بدون bypass | مجوز جدا برای هر upgrade؛ نسخهٔ نهایی از روی سازگاری کل lock | زیاد؛ PR مستقل |
| 1b — release security | runtime dependency واقعی، proxy/auth/host/TLS، limits، security storage و logging | P01 تاP06 و P10 تاP14 سند20؛ staging، نه production اول | زیاد |
| 2a — authority و service | issuer/owner policy، scope/record mapper، تکمیل TokenService و rotate/revoke-all | subset rule، active owner، no Shell، حفظ token hashing | متوسط |
| 2b — Manager در Filament | overview/CRUD محدود، one-time secret، audit و guide | bypass/CSRF/secret lifecycle tests؛ enable زیر deployment gate | متوسط |
| 3 — remote read-only | اتصال Desktop به staging/سپس نصب مجاز، 13 read tool | تمام P gateها، no-write، negative privacy، acceptance نشست واقعی | متوسط؛ نخستین milestone آنلاین |
| 4a — MCP-2 save extraction | PageSaveService، actor، media/Revision atomicity و concurrency | parity UI، versioned aggregate و no stale overwrite | زیاد |
| 4b — block contracts | allowlist کوچک موردنیاز Pilot، validation واقعی، preserve legacy | contract parity؛ unknown/schema ناقص write نمی‌گیرد | زیاد و محدود به types لازم |
| 4c — MCP-2 workspace commands | scope authorization، workspace، draft create/update/block operations، idempotency | public ثابت؛ frozen boundary؛ schema و record tests | زیاد |
| 5 — MCP-3 controlled publication | preview/diff، review، approval و publish/rollback انسانی | W01 تاW09؛ exact snapshot و transaction failures | زیاد |
| 6 — House LSF Pilot | یک صفحهٔ تأییدشده، Hero محفوظ، محتوای کارفرما، انتشار دستی | سند22 و23؛ sign-off پیش/پس از انتشار | دامنهٔ کوچک عملیاتی |
| بعدی — safe Custom HTML | HTML fragment محدود با scope مستقل | W10؛ فقط اگر نیاز واقعی Pilot/مشتری باشد | اختیاری؛ موتور کدساز نیست |
| بعدی — OAuth Phase2 | login/consent و lifecycle استاندارد روی همان policy | client واقعی، PKCE/audience/metadata/revoke tests | پس از foundation امنیتی |

پیچیدگی برآورد نسبی است؛ زمان/هزینه بدون انتخاب target ارتقا و نمونهٔ candidate تضمین نمی‌شود. هر PR خروجی/تست/rollback خودش را دارد؛ قفل Production در PR پنل یا write extraction بی‌صدا حذف نمی‌شود.

## حداقل لازم برای شروع آنلاین خانه LSF

### milestone A — شناخت و برنامه‌ریزی آنلاین فقط‌خواندنی

مرحله1 تا3: dependencies پشتیبانی‌شده و triage، remote secure transport، PAT Manager با subset/owner/page grants، revoke/emergency و audit، backup/restore و Desktop acceptance. خروجی AI می‌تواند شناخت صفحه، catalog، رسانه و برنامهٔ تغییر باشد؛ هیچ write/publish نمی‌گیرد. OAuth برای یک Pilot کنترل‌شده با client PAT سازگار شرط اجباری نیست.

این milestone هنوز وعدهٔ self-service همهٔ مشتریان نیست. اگر build هدف Desktop مسیر PAT امنِ بدون خط فرمان نداشته باشد، شرط no-PowerShell آن cohort تا تکمیل OAuth باز است؛ به‌جای workaround محرمانه در فایل یا نصب bridge برای مشتری، محدودیت صریح ثبت می‌شود.

### milestone B — مدیریت محتوای آنلاین با انتشار کنترل‌شده

همهٔ A به‌اضافهٔ مرحله4 و5: قرارداد مشترک معتبر برای چند block لازم، workspace همان صفحه، تأیید محدوده، freeze Hero، version/idempotency، preview/diff همان snapshot، approval نهایی و publication/rollback انسانی. فقط سپس مرحله6 اجرا می‌شود. scheduled publish، AI publish token، template-wide authoring و media upload برای اولین صفحه لازم نیستند.

اگر محتوای کارفرما فقط با بلوک‌های استاندارد موجود قابل ساخت است، Custom HTML نیز شرط شروع نیست؛ سیاست secure HTML در معماری حفظ می‌شود و زمان اجرای آن براساس نیاز واقعی تعیین می‌شود. ساخت block جدید توسط AI یا تغییر CSS/JS پروژه راه جبران کمبود طراحی نیست.

## مرز MCP-2 با MCP-3

MCP-2 حفظ می‌شود: create/update draft، schema معتبر، shared Page save/validation، block commands و concurrency. برای Page منتشرشده، این commandها فقط در workspace می‌نویسند؛ shortcut تبدیل live status بهdraft ممنوع است. scaffold workspace باید پیش از اولین آزمایش روی صفحهٔ published آماده باشد.

MCP-3 review/preview/approval/publication را کامل می‌کند. نام‌های `publish_page` یا `apply_approved_changes` در موجودی پیشنهادی قدیمی، تعهد عرضهٔ فوری به AI نیستند. Pilot publication از UI انسانی service مشترک را اجرا می‌کند؛ داشتن scope نوشتن، authority صدور approval یا انتشار نمی‌دهد.

## تعویق‌های صریح و جلوگیری از توسعهٔ بیش‌ازحد

موتور AI داخلی، انتخاب/صورتحساب مدل، schedule، AI automation runner، multi-agent orchestration، SaaS multi-tenant control plane، marketplaces، source-code agent، remote file fetch/import آزاد، bulk page edits، خودکارسازی تأیید انسانی، global redesign و تبدیل هم‌زمان49 type در این roadmap اجرایی اولیه نیستند.

آمادگی automation فقط از principal و grant مستقل، tool/record boundaries، idempotency، audit و expiry نتیجه می‌شود. در آینده هر Agent task credential حداقلی خودش را می‌گیرد؛ هویت وظیفه مجوز سیستمی یا انتشار خودکار نمی‌آورد. scheduling/agent runtime وقتی درخواست جدا داشته باشد بررسی می‌شود.

## تصمیم‌هایی که اکنون برای تأیید ارائه می‌شوند

1. foundation PAT فعلی و TokenService مشترک حفظ و توسعه یابد؛ هیچ authenticator موازی برای Phase1 ساخته نشود.
2. پنل با scopeهای read-only و owner مدیر فعال آغاز کند؛ delegation جزئی با policy صریح، بدون افزودن RBAC framework بزرگ.
3. remote activation و upgradeها مأموریت‌های اجرایی جدا با gate20 باشند؛ این تأیید طرح، تأیید خود upgrade/deploy نیست.
4. اول milestoneA و سپسB تحویل شوند؛ اولین content Pilot یک صفحهٔ انتخاب‌شده با Hero frozen و انتشار فقط انسانی باشد.
5. Custom HTML فقط safe fragment و scope جدا؛ raw script/CSS/PHP/Blade و source write همچنان خارج مرز AI.
6. برای no-command onboarding عمومی، client GUI/PAT باید اثبات شود و در نبود آن OAuth آینده شرط تکمیل وعدهٔ محصول است.

پس از تأیید، اولین مأموریت اجرایی پیشنهادی **ADR و برنامهٔ اصلاح dependency/security در Local** است؛ هم‌زمان implementation plan پنل می‌تواند ریز شود، ولی هیچ کلید Production، migration آنلاین یا client config در این مرحله تغییر نمی‌کند.
