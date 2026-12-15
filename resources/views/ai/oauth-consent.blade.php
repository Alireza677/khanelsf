<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تأیید دسترسی به کینگ</title>
    <style>
        :root{color-scheme:light dark}*{box-sizing:border-box}body{font-family:Tahoma,sans-serif;line-height:1.9;margin:0;padding:24px;background:Canvas;color:CanvasText}main{max-width:640px;margin:5vh auto;padding:24px;border:1px solid GrayText;border-radius:16px}h1{font-size:1.4rem}code{overflow-wrap:anywhere;direction:ltr;unicode-bidi:plaintext}button{font:inherit;padding:10px 18px;min-height:44px;border-radius:8px;cursor:pointer}button:focus-visible,a:focus-visible{outline:3px solid Highlight;outline-offset:4px}.approve{background:Highlight;color:HighlightText;border:1px solid Highlight}form{display:flex;flex-wrap:wrap;gap:12px}small{display:block}ul{padding-inline-start:24px}
    </style>
</head>
<body><main>
    <h1>تأیید دسترسی به کینگ</h1>
    <p>کلاینت <b dir="auto">{{ $auth['client']->name }}</b> درخواست اتصال با مجوزهای زیر به این وب‌سایت دارد.</p>
    <p>حساب کینگ: <b dir="auto">{{ $user->name }}</b> <span dir="ltr">{{ $user->email }}</span></p>
    <p>این نام را کلاینت اعلام کرده است و تأیید هویت حساب OpenAI محسوب نمی‌شود. فقط اگر این درخواست را از Codex خودتان آغاز کرده‌اید، ادامه دهید.</p>
    <p>مقصد بازگشت: <code>{{ $auth['redirect_uri'] }}</code></p>
    <ul>@foreach ($auth['scopes'] as $scope)<li>{{ \App\Filament\Pages\AiIntegrations::scopeLabels()[$scope] ?? $scope }}</li>@endforeach</ul>
    <p>دسترسی به رکوردها و ابزارها به مجوزهای انتخاب‌شده و سیاست امنیتی این نصب محدود است. مجوزهای Write، در صورت انتخاب صریح، فقط Draft را تغییر می‌دهند. مجوز انتشار صادر نمی‌شود.</p>
    <form method="post" action="{{ app(\App\AI\OAuth\OAuthPolicy::class)->issuer() }}/oauth/king/consent">
        @csrf
        <input type="hidden" name="ticket" value="{{ $ticket }}">
        <button class="approve" type="submit" name="decision" value="approve">تأیید مجوزهای اتصال</button>
        <button type="submit" name="decision" value="deny">رد درخواست</button>
    </form>
</main></body></html>
