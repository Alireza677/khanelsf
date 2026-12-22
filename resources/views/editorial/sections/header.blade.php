@php
    $siteSettings = app(\App\Services\SettingsService::class);
    $menu = $data['menu'] ?? null;
@endphp
<div class="utility-bar"><div class="container utility-inner"><span class="mono">{{ ($content['issue'] ?? '') ?: ($content['brand_en'] ?? '') }}</span><div class="utility-links"><a href="{{ route('blog.index') }}">آرشیو مطالب</a><a href="{{ route('contact.create') }}">ارتباط و همکاری</a></div></div></div>
<header role="banner" class="site-header" id="siteHeader"><div class="container header-main">
    <a class="brand-lockup" href="{{ route('home') }}" aria-label="صفحه اصلی {{ $content['brand_fa'] ?? $siteSettings->siteName() }}">@include('editorial.logo')<div class="brand-wordmark"><div class="brand-titles"><span class="brand-fa">{{ $content['brand_fa'] ?? $siteSettings->siteName() }}</span>@if (filled($content['brand_en'] ?? null))<span class="brand-en">{{ $content['brand_en'] }}</span>@endif</div>@if (filled($content['tagline'] ?? null))<span class="brand-tagline">{{ $content['tagline'] }}</span>@endif</div></a>
    <nav class="primary-nav" aria-label="منوی اصلی">@if ($menu)@include('editorial.menu', ['items'=>$menu->rootItems])@endif</nav>
    <div class="header-actions">
        <button type="button" class="icon-action-btn" data-open-dialog="ei-search" id="openSearchBtn" aria-label="جستجو"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m21 21-5-5"/></svg><span class="desktop-only-label">جستجو</span><span class="shortcut-hint">Ctrl+K</span></button>
        <button type="button" class="icon-action-btn" data-open-dialog="ei-saved" aria-label="مطالب ذخیره‌شده"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5h14z"/></svg><span class="saved-count-pill" data-saved-count>0</span></button>
        <button type="button" class="mobile-menu-toggle" data-open-dialog="ei-menu" id="openMobileMenuBtn" aria-label="باز کردن منو"><svg width="20" height="20" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button>
    </div>
</div></header>
<dialog id="ei-menu" class="ei-dialog ei-drawer" aria-labelledby="ei-menu-title"><div class="ei-dialog-header"><h2 id="ei-menu-title">منوی {{ $content['brand_fa'] ?? $siteSettings->siteName() }}</h2><button type="button" class="btn btn-outline" data-close-dialog aria-label="بستن منو">×</button></div><nav class="ei-mobile-nav" aria-label="منوی موبایل">@if ($menu)@include('editorial.menu', ['items'=>$menu->rootItems])@endif</nav></dialog>
