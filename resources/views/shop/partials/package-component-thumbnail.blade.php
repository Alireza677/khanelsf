<span class="commerce-item-icon package-component-thumbnail" aria-hidden="true">
    @if ($thumbnailUrl)
        <img src="{{ $thumbnailUrl }}" alt="" width="48" height="48" loading="lazy" decoding="async">
    @else
        <x-heroicon-o-cube />
    @endif
</span>
