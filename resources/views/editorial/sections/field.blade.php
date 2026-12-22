@if ($articles->isNotEmpty())<section class="field-section" id="{{ $sectionId }}"><div class="container">@include('editorial.heading')<div class="field-grid">
    @foreach ($articles as $article)<article class="field-card"><div class="field-thumb">@include('editorial.image')</div><div class="field-body"><h3 class="ei-card-title"><a href="{{ $article['url'] }}">{{ $article['title'] }}</a></h3><p class="ei-excerpt">{{ $article['excerpt'] }}</p></div></article>@endforeach
</div></div></section>@endif
