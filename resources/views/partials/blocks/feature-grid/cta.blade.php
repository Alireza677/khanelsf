@php
    $customCta = ($settings['cta_style'] ?? null) === 'text_link'
        || ($settings['cta_separator'] ?? false)
        || ($settings['cta_position'] ?? null) === 'bottom';
    $hasCta = filled($item['button_label'] ?? null)
        && in_array($item['presentation']['kind'] ?? null, ['link', 'form'], true);
@endphp
@if ($customCta && $hasCta)
    <div @class(['feature-grid-card__cta', 'feature-grid-card__cta--separator' => $settings['cta_separator']])>
        @include('partials.actions.render', [
            'label' => $item['button_label'],
            'class' => $settings['cta_style'] === 'text_link' ? 'feature-grid-card__link' : 'button block-card__button',
            'presentation' => $item['presentation'],
        ])
    </div>
@else
    @include('partials.actions.render', ['label' => $item['button_label'] ?? null, 'class' => 'button block-card__button', 'presentation' => $item['presentation'] ?? null])
@endif
