<div class="section-header">
    <div class="section-title-group"><span class="section-index">{{ $content['index'] ?? '' }}</span><h2 class="section-heading">{{ $content['title'] ?? '' }}</h2></div>
    @if (filled($content['description'] ?? null))<p class="section-subtitle">{{ $content['description'] }}</p>@endif
</div>
