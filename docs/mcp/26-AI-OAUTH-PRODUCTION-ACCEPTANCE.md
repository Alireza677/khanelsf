# پذیرش واقعی OAuth و ثبت اصلاحات استقرار

تاریخ ثبت: ۱۴ دسامبر ۲۰۲۶. شاخه سورس Local: `upgrade/laravel13-c2`.

## نتیجه گزارش‌شده توسط مالک

مالک اعلام کرد اتصال واقعی OAuth به Production خانه LSF موفق شده است. ابزار `get_site_context` از **اتصال OAuth** اجرا شده و پنل کینگ وضعیت **Connected** را نمایش داده است. مبنای استقرار، بسته `king-ai-oauth-cd8ff5830572.tar.gz` بود و سه اصلاح زیر در جریان استقرار اعمال شدند.

این نتیجه، گزارش پذیرش دستی مالک است. عامل در این نوبت هیچ تست مجدد، مرورگر، Build، ممیزی، درخواست MCP، Push یا استقراری انجام نداده است. شمارش تست‌های تاریخی گزارش شماره ۲۴ تغییری نکرده و به‌عنوان تست اصلاحات کنونی معرفی نمی‌شود.

## اصلاحات منتقل‌شده به سورس Local و اسکریپت

1. **دسترسی پوشه‌های جدید:** در اسکریپت اولیه، `umask 077` روی `mkdir(..., 0755)` اثر می‌گذاشت و پوشه تازه سورس می‌توانست `0700` و متعلق به root بماند. `files.php` اکنون پوشه‌های لازم سورس را مرحله‌به‌مرحله ایجاد و فقط برای پوشه‌های تازه، chmod صریح `0755` و مالک/گروه `KING_APP_USER` اعمال می‌کند؛ روی سرور گزارش‌شده app user برابر www-data بود. فایل‌های تازه همچنان `0644` هستند. پوشه‌های موجود برنامه و پوشه‌های خصوصی بکاپ/استخراج بسته دستکاری بازگشتی نمی‌شوند. helper بازگشت نیز از stdin به PHP تحت هویت app user داده می‌شود تا نیاز به بازکردن پوشه خصوصی بسته برای www-data نداشته باشد.
2. **Origin canonical:** `KING_MCP_ALLOWED_ORIGINS` باید canonical origin همان نصب را داشته باشد. آماده‌سازی استقرار، origin را از APP_URL معتبر و یکسان با Remote Origin استخراج می‌کند؛ helper فعال‌سازی آن را به allowlist می‌افزاید و مقادیر قبلی را نگه می‌دارد. مقدار موجود در env بر config cache قدیمی اولویت دارد. در هسته، allowlist همچنان صریح و پیش‌فرض خالی است؛ هیچ دامنه خانه LSF یا دامنه دیگری به کد هسته اضافه نشده است. پنل نیز env را بازنویسی نمی‌کند.
3. **Referrer-Policy صفحه authorize:** `OAuthBoundary` فقط برای درخواست `GET` با مسیر دقیق `oauth/king/authorize` مقدار `strict-origin` می‌گذارد تا Origin فرم رضایت حفظ شود؛ این policy آدرس و query کامل را در Referer منتقل نمی‌کند. همه مسیرها و روش‌های دیگر، از جمله token، revoke و consent، `no-referrer` باقی می‌مانند.

APP_KEY، credentialهای DB، Installation ID، سیاست Scope/Tool/Record، محدودیت نرخ و Emergency Disable تغییر نکرده‌اند. اصلاحات هسته سایت‌ویژه نیستند و برای هر نصب King از پیکربندی canonical همان نصب استفاده می‌کنند. این ثبت محلی، تغییری روی اعتبارنامه یا اتصال فعال Production ایجاد نکرده است.

## رفتار نسخه دسکتاپ Codex

طبق گزارش مالک، گزینه **Authenticate** در نسخه دسکتاپ استفاده‌شده نمایش داده نشد. شروع احراز هویت از طریق فرمان زیر موفق بود:

```bash
codex mcp login SERVER_NAME
```

`SERVER_NAME` نام سرور ثبت‌شده در تنظیمات Codex است. پس از این login، اجرای `get_site_context` از OAuth و نمایش Connected مشاهده شد. بنابراین پذیرش اتصال OAuth ثبت شده است؛ مسیر کاملاً گرافیکی در آن نسخه دسکتاپ در دسترس نبود. راهنمای ویزارد و متن معرفی Local برای توضیح روش جایگزین اصلاح شدند و وعده بی‌قید «هیچ فرمانی لازم نیست» حذف شد. ورود شناسه عددی کاربر یا کپی Bearer Token برای این login لازم نبود.

## وضعیت بسته و مستندات

آرشیو اولیه، `manifest.json` و checksum آن برای حفظ سابقه تحویل تغییر نکرده‌اند. اصلاحات بعد از پذیرش در سورس Local و راهنمای جاری ثبت شدند؛ بسته تازه‌ای در این نوبت تولید نشده است. راهنمای مستقل `D:\khanelsf\king-ai-oauth-release-20261214\artifacts\DEPLOY-FA.md` با راهنمای جاری همگام می‌شود، اما این به‌معنی تغییر محتوای آرشیو اولیه نیست. بسته اولیه را برای بازنویسی hotfixهای Production دوباره اجرا نکنید.

فایل‌های مرجع:

- `app/AI/OAuth/OAuthBoundary.php`
- `app/Filament/Pages/AiIntegrations.php`
- `resources/views/filament/pages/ai-integration-instructions.blade.php`
- `scripts/deploy/ai-oauth/files.php`
- `scripts/deploy/ai-oauth/database.php`
- `scripts/deploy/ai-oauth/deploy.sh`
- `scripts/deploy/ai-oauth/rollback.sh`
- `.env.example` و `config/king-mcp.php`: توضیح پیکربندی عمومی Origin، بدون دامنه ثابت.
- گزارش‌های شماره ۲۴ و ۲۵: وضعیت فعلی و مرز شواهد تاریخی/پذیرش دستی.
