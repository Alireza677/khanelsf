@forelse ($articles as $article)
    <article class="stream-item" data-post-id="{{ $article['id'] }}">
        <div class="stream-meta"><span class="kicker">{{ $article['category'] }}</span><span>{{ $article['minutes'] }} دقیقه مطالعه</span></div>
        <div><h3 class="stream-title"><a href="{{ $article['url'] }}">{{ $article['title'] }}</a></h3>@if ($article['sponsored'])<span class="sponsored-pill">محتوای حمایت‌شده • گزارش تجاری</span>@endif<p class="stream-excerpt">{{ $article['excerpt'] }}</p></div>
        @include('editorial.bookmark')
    </article>
@empty
    <p class="editorial-empty">مطلبی یافت نشد.</p>
@endforelse
