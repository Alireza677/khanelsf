@php
    $editorialBlocks = $editorialBlocks ?? app(\App\CMS\Editorial\EditorialContent::class)->prepare($page, !empty($isPreview));
    $branding = collect($editorialBlocks)->first(fn ($b) => data_get($b, 'data.settings.editorial_layout') === 'header')['data'] ?? [];
    $paint = '';
    foreach (['paper'=>'bg-paper','ink'=>'ink-primary','accent'=>'accent-amber','blueprint'=>'bg-blueprint'] as $setting => $token) {
        $color = data_get($branding, 'settings.'.$setting);
        if (is_string($color) && preg_match('/^#[0-9a-f]{6}$/i', $color)) { $paint .= '--'.$token.':'.$color.';'; }
    }
    if (data_get($branding, 'settings.font') === 'king') { $paint .= '--font-sans:var(--theme-font-family);'; }
    $articlesRoute = !empty($editorialFixture) ? 'editorial.preview.articles' : (!empty($isPreview) ? 'editorial.preview.real-articles' : 'editorial.articles');
@endphp
<div class="editorial-root" id="top" style="{{ $paint }}" data-editorial-root data-articles-url="{{ route($articlesRoute, $page) }}" data-storage-key="king:editorial:{{ hash('sha256', config('app.url').'|'.config('database.connections.'.config('database.default').'.database').'|'.app()->getLocale().(!empty($editorialFixture) ? '|fixture' : '')) }}">
    @if (! empty($editorialFixture))<p class="ei-fixture-notice" role="note">پیش‌نمایش آزمایشی مدیر — مقاله‌ها و تصاویر نمونه‌اند و در دیتابیس ذخیره نشده‌اند. ضرایب ابزارها تأییدشده نیستند.</p>@endif
    @if (! collect($editorialBlocks)->contains(fn ($b) => data_get($b, 'data.settings.editorial_layout') === 'lead'))
        <h1 class="ei-visually-hidden">{{ $page->title }}</h1>
    @endif
    @include('partials.page-blocks', ['blocks' => $editorialBlocks, 'context' => ['page_id'=>$page->id, 'preview'=>!empty($isPreview), 'editorial'=>true]])
    @include('editorial.dialogs')
</div>
