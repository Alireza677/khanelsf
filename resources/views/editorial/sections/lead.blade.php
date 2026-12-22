@php($leadTag = ($data['primary_lead'] ?? true) ? 'h1' : 'h2')
<section class="hero-section" id="{{ $sectionId }}" aria-labelledby="{{ $blockKey }}-title"><div class="container"><div class="hero-grid">
    @if ($article = $articles->first())
        <article class="hero-lead"><div class="hero-lead-media media-frame">@include('editorial.image', ['eager'=>true])</div><div class="hero-lead-body">
            <div class="ei-between"><span class="kicker">{{ $article['category'] }}</span><span class="ei-meta">{{ $article['minutes'] }} دقیقه مطالعه</span></div>
            <{{ $leadTag }} class="hero-headline" id="{{ $blockKey }}-title"><a href="{{ $article['url'] }}">{{ $article['title'] }}</a></{{ $leadTag }}>
            <p class="hero-deck">{{ $article['excerpt'] }}</p><div class="hero-lead-footer"><a class="btn btn-primary" href="{{ $article['url'] }}">مطالعه پرونده کامل <span aria-hidden="true">←</span></a>@include('editorial.bookmark')</div>
        </div></article>
    @else
        <div class="hero-lead"><div class="hero-lead-body"><span class="kicker">{{ app(\App\Services\SettingsService::class)->siteName() }}</span><{{ $leadTag }} class="hero-headline" id="{{ $blockKey }}-title">{{ $content['title'] ?? $page->title }}</{{ $leadTag }}><p class="hero-deck">{{ $content['description'] ?? '' }}</p></div></div>
    @endif
    @if ($articles->count() > 1)<aside class="hero-sidebar" aria-label="مطالب مکمل"><div class="sidebar-header">پرسش‌های کلیدی تصمیم‌گیرندگان</div>
        @foreach ($articles->skip(1) as $article)<article class="supporting-item"><span class="supporting-num">{{ sprintf('%02d', $loop->iteration) }}</span><div class="supporting-content"><span class="kicker kicker--cobalt">{{ $article['category'] }}</span><h2 class="supporting-title"><a href="{{ $article['url'] }}">{{ $article['title'] }}</a></h2><p class="supporting-excerpt">{{ $article['excerpt'] }}</p></div>@include('editorial.bookmark')</article>@endforeach
    </aside>@endif
</div></div></section>
