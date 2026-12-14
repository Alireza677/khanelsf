<div class="space-y-4 text-sm leading-7">
    <p>این پنجره را باز نگه دارید و در Codex دسکتاپ یا افزونه IDE مراحل زیر را انجام دهید:</p>
    <ol class="list-decimal space-y-3 ps-5">
        <li>در تنظیمات، بخش <b dir="ltr">MCP servers</b> و سپس <b dir="ltr">Add server</b> را باز کنید.</li>
        <li>نام دلخواه مانند <b dir="ltr">King CMS</b> و نوع <b dir="ltr">Streamable HTTP</b> را انتخاب کنید.</li>
        <li>این نشانی را در فیلد URL وارد کنید؛ فیلد Bearer Token را خالی بگذارید:</li>
    </ol>
    <label class="block font-medium" for="king-mcp-connection-url">نشانی اتصال این وب‌سایت</label>
    <input id="king-mcp-connection-url" type="url" readonly dir="ltr" value="{{ app(\App\AI\OAuth\OAuthPolicy::class)->resource() }}"
        class="w-full rounded-lg border-gray-300 bg-gray-50 text-sm dark:border-gray-600 dark:bg-gray-800" onclick="this.select()">
    <ol start="4" class="list-decimal space-y-3 ps-5">
        <li>ذخیره و گزینه Restart یا Restart extension را انتخاب کنید. اگر <b dir="ltr">Authenticate</b> نمایش داده می‌شود، آن را بزنید. اگر نمایش داده نمی‌شود، در ترمینال <code dir="ltr">codex mcp login SERVER_NAME</code> را اجرا کنید؛ به‌جای <code dir="ltr">SERVER_NAME</code> نام همین سرور ثبت‌شده در Codex را بگذارید.</li>
        <li>در صفحه کینگ با حساب همین مدیر وارد شوید و مجوزها و نشانی بازگشت را بررسی و تأیید کنید.</li>
        <li>در Codex فهرست ابزارهای سرور را باز کنید یا درخواست خواندن اطلاعات وب‌سایت بدهید، سپس به مرحله بعد برگردید.</li>
    </ol>
    <p>کینگ فقط اشتراک مجوزهای درخواستی Codex و انتخاب مرحله قبل را صادر می‌کند. صفحه تأیید، مجوزهای نهایی را نشان می‌دهد.</p>
    <p>اتصال لوکال فقط از همان دستگاه در دسترس است. برای دسترسی راه دور، نشانی HTTPS را مسئول استقرار آماده می‌کند.</p>
    <a class="font-medium text-primary-600 underline dark:text-primary-400" href="https://learn.chatgpt.com/docs/extend/mcp" target="_blank" rel="noopener noreferrer">راهنمای رسمی اتصال MCP در Codex</a>
</div>
