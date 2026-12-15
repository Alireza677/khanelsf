@php
    $horizontal = $settings['variant'] === 'horizontal_cards';
@endphp
<div class="block-grid block-grid--responsive {{ $grid['dynamic'] ? 'block-grid--dynamic' : '' }}"
    @if (($settings['card_height'] ?? null) !== null) data-feature-card-height="{{ $settings['card_height'] }}" @endif
    @if (($settings['card_padding'] ?? null) !== null) data-feature-card-padding @endif
    @if ($grid['grid_style']) style="{{ $grid['grid_style'] }} --feature-grid-item-count: {{ count($grid['items']) }};" @endif>
    @foreach ($grid['items'] as $item)
        @php
            $hasMedia = ! empty($item['image']) || ! empty($item['icon']) || ! empty($item['video']);
            $numbered = $horizontal && $settings['show_numbers'];
            $iconNumberRow = $numbered && $settings['icon_number_layout'] === 'row'
                && ! empty($item['icon']) && empty($item['image']) && empty($item['video']);
            $background = $horizontal ? 'default' : ($item['card_background'] ?? 'default');
        @endphp
        <article @class(['block-card', 'feature-grid-card',
            'feature-grid-card--icon-number-row' => $iconNumberRow,
            'feature-grid-card--with-image' => ! empty($item['image']) || ! empty($item['video']),
            "feature-grid-card--{$background}" => $background !== 'default'])>
            @if ($hasMedia || $numbered)
                <div class="feature-grid-card__media">
                    @if ($numbered && ! $iconNumberRow)<span class="feature-grid-card__number" aria-hidden="true">{{ $loop->iteration }}</span>@endif
                    @if (! empty($item['video']))
                        <button type="button" class="feature-video" data-feature-video-play
                            data-video-embed="{{ $item['video']['embed_url'] }}" data-video-title="{{ $item['video']['title'] }}"
                            aria-label="پخش ویدئو: {{ $item['title'] ?? $item['video']['title'] }}" aria-haspopup="dialog">
                            <img src="{{ $item['image'] }}" alt="{{ $item['title'] ?? '' }}" loading="lazy" referrerpolicy="no-referrer">
                            <span class="feature-video__play" aria-hidden="true">▶</span>
                            @if ($item['video']['duration'] !== null)<span class="feature-video__duration" dir="ltr">{{ $item['video']['duration'] }}</span>@endif
                        </button>
                    @elseif (! empty($item['image']))
                        <img @class(['block-configured-image' => ! $grid['dynamic']]) src="{{ $item['image'] }}"
                            alt="{{ $item['image_alt'] ?? $item['title'] ?? '' }}" loading="lazy" decoding="async"
                            @if (! $grid['dynamic']) style="{{ \App\Support\BlockImageStyle::imageVariables($item, 'image') }}" @endif>
                    @elseif (! empty($item['icon']))
                        <div class="block-card__icon" aria-hidden="true">@include('partials.blocks._icon', ['icon' => $item['icon'], 'size' => $settings['icon_size'] ?? $item['icon_size'] ?? 32])</div>
                    @endif
                    @if ($iconNumberRow)<span class="feature-grid-card__number" aria-hidden="true">{{ $loop->iteration }}</span>@endif
                </div>
            @endif
            <div class="feature-grid-card__content">
                @if (! empty($item['title']))<h3>{{ $item['title'] }}</h3>@endif
                @if (! empty($item['video_unavailable']))<p role="status">{{ $item['video_unavailable'] }}</p>@endif
                @include('partials.blocks._rich_text', ['content' => $item['description'] ?? null, 'class' => 'block-card__description'])
                @include('partials.actions.render', ['label' => $item['button_label'] ?? null, 'class' => 'button block-card__button', 'presentation' => $item['presentation'] ?? null])
            </div>
        </article>
    @endforeach
</div>
