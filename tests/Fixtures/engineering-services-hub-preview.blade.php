<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>پیش‌نویس بازبینی — خدمات مهندسی و مدیریت</title>
    <style>{!! $css !!}</style>
    <style>{!! $fontCss !!}</style>
    <style>{!! $iconCss !!}</style>
    <style>
        :root {
            @foreach ($tokens as $name => $value)
                @if ($name !== '--theme-font-family')
                    {{ $name }}: {!! $value !!};
                @endif
            @endforeach
        }
        /* Review chrome only. No block styles or section spacing are overridden. */
        .hub-review { max-width: var(--theme-container-width); margin-inline: auto; padding: 1rem; }
        .hub-review p { margin-block: 0 .75rem; }
        .hub-review nav { display: flex; flex-wrap: wrap; gap: .5rem 1rem; }
        .hub-review nav a { text-decoration: underline; color: var(--theme-primary); }
    </style>
</head>
<body>
    <aside class="hub-review" aria-label="وضعیت پیش‌نویس">
        <p><strong>فقط برای بازبینی ساختار — آماده Import یا انتشار نیست.</strong></p>
        <p>صفحه هدف، Hero تأییدشده، متن کامل، رسانه‌ها و مقصدها احراز نشده‌اند. رنگ و فونت این نمایش از پیش‌فرض‌های کد King است. هیچ ابزار یا فرم فعال و تأییدشده‌ای در این سند معرفی نمی‌شود.</p>
        <nav aria-label="فهرست بازبینی">
            @foreach ($sections as $section)
                <a href="#review-{{ $section['key'] }}">{{ $section['label'] }}</a>
            @endforeach
        </nav>
    </aside>
    <main>
        <div class="container">
            @foreach ($sections as $index => $section)
                <div id="review-{{ $section['key'] }}" data-review-section="{{ $section['key'] }}">
                    @include('partials.page-blocks', ['blocks' => [$blocks[$index]], 'context' => ['preview' => true]])
                </div>
            @endforeach
        </div>
    </main>
    {{-- Unchanged Vite application bundle. No prototype controller or CDN. --}}
    <script type="module">{!! $javascript !!}</script>
</body>
</html>
