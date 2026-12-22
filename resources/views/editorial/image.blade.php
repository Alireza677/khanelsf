@if ($article['image'])
    <img src="{{ $article['image'] }}" alt="{{ $article['title'] }}" width="1200" height="675" loading="{{ ($eager ?? false) ? 'eager' : 'lazy' }}" @if ($eager ?? false) fetchpriority="high" @endif decoding="async">
@else
    <svg class="editorial-placeholder" width="1200" height="675" viewBox="0 0 1200 675" aria-hidden="true"><rect width="1200" height="675" fill="var(--bg-blueprint)"/><g fill="none" stroke="var(--accent-amber)" stroke-width="3"><path d="M200 320 600 170 1000 320V525H200Z"/><path d="M200 320H1000M400 245V525M600 170V525M800 245V525" opacity=".45"/></g></svg>
@endif
