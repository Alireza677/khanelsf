@foreach ($items as $item)
    @php($url = $item->resolvedUrl())
    @if ($url && \App\CMS\Editorial\EditorialNavigation::safe($url))
        @if ($item->children->isNotEmpty())<details class="ei-nav-group"><summary class="nav-link">{{ $item->title }} <span aria-hidden="true">⌄</span></summary><div class="ei-submenu {{ ($level ?? 0) === 0 ? 'ei-mega' : '' }}">@if (($level ?? 0) === 0)<div class="mega-intro"><h3>{{ $item->title }}</h3><a class="text-link" href="{{ $url }}">مشاهده پرونده‌های این بخش ←</a></div>@endif<div class="mega-sublinks"><a href="{{ $url }}" class="mega-sublink">همه مطالب {{ $item->title }}</a>@include('editorial.menu', ['items'=>$item->children,'level'=>($level ?? 0)+1])</div></div></details>
        @else<a class="nav-link" href="{{ $url }}" @if ($item->target === '_blank') target="_blank" rel="noopener" @endif>{{ $item->title }}</a>@endif
    @endif
@endforeach
