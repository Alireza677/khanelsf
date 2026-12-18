@php
    $content = $grid['content'];
    $settings = $grid['settings'];
    $items = $grid['items'];
    $sectionBackground = \App\CMS\Blocks\Support\SectionLayout::background($settings);
@endphp

@include('partials.blocks._image_control_styles')

@if (empty($context['isProductStandard']) || count($items) > 0)
<section data-feature-grid-section @class([
    'content-block',
    'block-feature-grid',
    'block-feature-grid--modern-icon-list' => ($grid['design_preset'] ?? null) === 'modern_icon_list',
    'block-feature-grid--custom-layout' => $grid['custom_layout'],
    'block-feature-grid--icon-list' => $settings['variant'] === 'icon_list',
    'block-feature-grid--horizontal-cards' => $settings['variant'] === 'horizontal_cards',
    'block-feature-grid--bento-grid' => $settings['variant'] === 'bento_grid',
    "content-block--{$sectionBackground}" => $sectionBackground !== 'default',
]) @include('partials.blocks._section_layout_attributes', ['sectionSettings' => $settings])
    @if (! empty($grid['design_preset'])) data-feature-design-preset="{{ $grid['design_preset'] }}" @endif
    @if ($settings['heading_alignment'] !== null) data-feature-heading-alignment="{{ $settings['heading_alignment'] }}" @endif
    @if ($settings['icon_size'] !== null) data-feature-icon-size @endif
    @if ($settings['card_background_color'] !== null) data-feature-card-background @endif
    @if ($settings['number_size'] !== null) data-feature-number-size @endif
    @if ($settings['number_color'] !== null) data-feature-number-color @endif
    @if ($settings['number_background_color'] !== null) data-feature-number-background @endif
    @if ($settings['cta_position'] !== null) data-feature-cta-position="{{ $settings['cta_position'] }}" @endif
    @if ($grid['appearance_style'] !== '') style="{{ $grid['appearance_style'] }}" @endif>
    <div class="block-feature-grid__inner">
        <div class="block-heading">
            @if (! empty($settings['eyebrow']))
                <p class="block-eyebrow">{{ $settings['eyebrow'] }}</p>
            @endif

            @if (! empty($content['section_title']))
                @include('partials.blocks._heading', ['title' => $content['section_title'], 'tag' => $settings['heading_tag']])
            @endif

            @include('partials.blocks._rich_text', ['content' => $content['section_description'] ?? null])
        </div>

        @if (! empty($grid['notice'])) <p role="status">{{ $grid['notice'] }}</p> @endif
        @include('partials.blocks.feature-grid.cards', ['grid' => $grid])
    </div>
</section>

@include('partials.blocks._section_geometry')
@endif
