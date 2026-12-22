@if ($articles->isNotEmpty())<section class="latest-section" id="{{ $sectionId }}" data-latest><div class="container">@include('editorial.heading')
    <div class="filter-bar" role="group" aria-label="فیلتر موضوعی"><button class="filter-pill is-active" aria-pressed="true" data-filter="">همه مطالب</button>@foreach ($data['categories'] ?? [] as $category)<button class="filter-pill" aria-pressed="false" data-filter="{{ $category->id }}">{{ $category->title }}</button>@endforeach</div>
    <div class="stream-list" data-stream aria-live="polite">@include('editorial.stream')</div><div class="load-more-bar"><p data-stream-status role="status"></p><button class="btn btn-outline" data-load-more @if (empty($data['has_more'])) hidden @endif>مشاهده مطالب بیشتر</button></div>
</div></section>@endif
