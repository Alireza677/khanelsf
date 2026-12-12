# King MCP-1 — شواهد Verification

تاریخ اجرا: 2026-12-02. محیط: Windows / PHP8.4.23 / Laravel11.54.0 / MCP0.9.7. نتیجهٔ فاز محلی: **Implemented، Tested و Verified با fixture ایزوله**؛ Production تأیید نشده است.

## ایزولاسیون پیش از دیتابیس

`tests/mcp-bootstrap.php` قبل از Laravel و Dotenv، APP_ENV=testing، SQLite و DB_URL خالی را تحمیل می‌کند. مسیر config/routes/services/packages cache جدا است و config/routes cache غیرمنتظره باعث توقف می‌شود. `McpFixture::assertIsolation()` پیش از migration/seed فقط SQLite با `:memory:` یا مسیر دقیق sandbox با نام `mcp_client_testing.sqlite` را می‌پذیرد. هیچ connection سایت برای اجرای تست استفاده نشد.

مجموعهٔ Feature روی SQLite در حافظه اجرا شد. Client واقعی از فایل اختصاصی `storage/framework/testing/mcp_client_testing.sqlite` استفاده کرد. Harness پیش از بازسازی فایل، parent و نام دقیق را بررسی می‌کند. فایل تصویر مثبت هم در public disk جداگانهٔ `storage/framework/testing/mcp-fixture-media` ساخته شد. migration جدید auth تنها در همین محیط‌های ایزوله اجرا شد.

## تست‌های برنامه

```powershell
php vendor/phpunit/phpunit/phpunit --configuration tests/mcp-phpunit.xml --stop-on-failure
```

نتیجهٔ نهایی: **15 tests،125 assertions، exit0**. فایل تست: `tests/Feature/Mcp/PageBuilderMcpTest.php`.

| حوزه | شاهد اجراشده |
|---|---|
|Protocol|initialize، discovery دقیق13 ابزار، invocation تمام ابزارها|
|Authentication|bearer معتبر/نامعتبر، expired، revoked، actor غیرفعال، installation متفاوت|
|Authorization|scope، credential allowlist و installation allowlist؛ هم discovery و هم dispatch؛ method نوشتن/ابزار ناشناخته رد می‌شود|
|Record privacy|grants در list، direct lookup و مقصد داخلی؛ ID مستقیم bypass ندارد|
|Draft|صفحهٔ draft و published آینده پنهان؛ permission draft صفحه و قالب مستقل|
|Media|تصویر shared عمومی مثبت، CRM/private منفی، direct ID و record grants، owner/disk خام در DTO نیست|
|Catalog|registry/inline، disabled module، source completeness/diagnostics، عدم افشای PHP|
|Picker consistency|مقایسه با Block picker واقعی Form در PageResource با business network خاموش و روشن|
|Page|persisted در برابر normalized، legacy hero، unknown block، عدم تولید ID، version ثابت و snapshot برابر|
|Validation|pagination، integer واقعی، enum/range، فیلد ناشناخته و SQL input رد می‌شود|
|Boundary|flag خاموش، production، remote IP، Origin و rate limit رد می‌شوند|
|Redaction|secret در خروجی و audit نیست؛ exception حاوی secret هم redact می‌شود|
|Audit failure|خرابی logger پاسخ امن503 می‌دهد و exception/secret به debug renderer نمی‌رسد|
|Read-only|snapshot جدول‌ها برابر؛ adapter آزمایشی با تلاش واقعی SQL UPDATE مسدود می‌شود|

Snapshot شامل جدول‌های CMS fixture، media/usage و auth است. read guard قبل از اجرای queryهای connection فعال، دستور غیرSELECT را رد می‌کند. این دفاع مکمل queryهای ثابت و عدم وجود write Tool است؛ محیط حاضر credential دیتابیس read-only Production ندارد و چنین تضمینی برای Production ادعا نمی‌شود.

## Client واقعی

```powershell
python tests/Support/verify-mcp-client.py --inspector-cli C:/Users/Marco/AppData/Local/npm-cache/_npx/5a9d879542beca3a/node_modules/@modelcontextprotocol/inspector-cli/build/index.js
```

Client اجراشده **MCP Inspector CLI0.15.0** بود. این CLI برای اتصال مستقیم HTTP bearer با path سفارشی محدودیت داشت؛ bridge آزمایشی stdio→HTTP در `tests/Support/mcp-inspector-http-bridge.mjs` تنها پیام‌های همان Client را به endpoint ثابت loopback و bearer محیطی منتقل کرد. سرور، transport HTTP واقعی رسمی پکیج را اجرا کرد؛ client یا query layer mock نشدند.

نتیجه: exit0، handshake و schema discovery موفق، tools/list شامل13 ابزار، و فراخوانی موفق تمام13 نام:

```text
get_site_context       list_pages                  get_page
list_block_types       get_block_schema            get_block_capabilities
search_media           get_media                   list_block_templates
list_templates         list_recipes                list_action_targets
list_internal_link_targets
```

`get_media` علاوه بر نتیجهٔ مثبت تصویر fixture، برای999 نیز با `isError=true` و `not_found` آزموده شد؛ پاسخ خطا نیز envelope سازگار با outputSchema دارد. Inspector خروجی schema را قبول کرد. snapshot DB پیش و پس از کل اجرا برابر بود. خلاصهٔ قابل بازتولید بدون secret در `storage/framework/testing/mcp-client-verification.json` ذخیره شد؛ سرور آزمایشی در finally بسته شد.

هیچ اتصال به دادهٔ واقعی خانه LSF انجام نشد. صفحهٔ فارسی fixture برای آزمون projection است؛ نتیجه به‌عنوان خواندن صفحهٔ واقعی «خدمات مهندسی و مدیریت» معرفی نمی‌شود. secret تنها در حافظهٔ parent/child بود و در گزارش/Repository/log ذخیره نشد.

## خروجی Runtime

گزارش11 از اجرای واقعی `BlockCapabilityCatalog` و Tool contracts ساخته شد؛ گزارش02 ورودی generator نیست. محیط تولید export، `isolated_testing_fixture` است و JSON هیچ credential یا محتوای Page ندارد.

| مورد | نتیجهٔ runtime |
|---|---|
|Tools|13|
|Distinct blocks|49|
|Registry / Inline|33 /16|
|Page eligible در fixture با business network خاموش|14|
|Page eligible با ماژول روشن در تست Form واقعی|15|
|Template-only|34|
|Schema completeness|source_declarations؛ unresolvedها اعلام می‌شوند|

این شمارش خروجی نصب فعلی است؛ هیچ49/15 در logic کاتالوگ ثابت نشده است. schema inspector closureها را اجرا نمی‌کند. metadata طراحی تکمیلی با قرارداد تکنیکی سورس تفکیک شده است.

## Dependency و بررسی تکمیلی

Composer dry-run ایزوله برای0.9.7: دو install، صفر update/remove. dry-run نسخه1.3.0 با Laravel11 ناسازگار و exit2 بود. مقایسهٔ lock نهایی با HEAD: هیچ نسخهٔ پکیج قبلی عوض نشده؛ فقط `laravel/mcp v0.9.7` و `illuminate/json-schema v12.72.0` اضافه شده‌اند. `nikic/php-parser 5.8.0` همان نسخهٔ قبلی lock و اکنون dependency مستقیم است.

`composer validate --no-check-publish --no-interaction`: exit0 با warning برای exact pinها. Pint روی همهٔ PHPهای افزوده‌شده: pass؛ PHP lint هر24 فایل جدید نیز بدون خطا بود. Composer audit: **exit1 / fail**،57 advisory یکتا روی21 dependency موجود؛ صفر advisory شناخته‌شده برای laravel/mcp در پاسخ فعلی. هیچ security bypass، framework upgrade یا پذیرش Production انجام نشده است. جزئیات و منابع رسمی در [ADR](08-MCP-DEPENDENCY-ADR.md) است.

Codex CLI0.171.0 با CODEX_HOME ایزوله، `mcp add/list --json` را برای streamable_http URL و bearer_token_env_var parse کرد. تنظیم شخصی کاربر تغییر نکرد. این شاهد config compatibility است؛ **اجرای end-to-end مدل Codex انجام نشده**.

## Pending و محدودیت نتیجه

رفع advisoryها و پشتیبانی Framework/MCP، مجوز upgrade، remote auth و production deployment هنوز pending هستند و کد فعال‌سازی Production را ممنوع می‌کند. تکمیل schemaهای پویا، validation دقیق تمام data DTOها در outputSchema، audit متمرکز/retention و اتصال مستقیم مدل Codex/دادهٔ واقعی خارج نتیجهٔ تأییدشدهٔ این فازند. موارد اجراشده فقط local/testing روی loopback با fixture و قراردادهای read-only فعلی را تأیید می‌کنند.
