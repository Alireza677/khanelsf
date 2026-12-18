@php
    $content = $hero['content'];
    $settings = $hero['settings'];
    $media = $content['media'];
    $editorial = ($settings['design_preset'] ?? null) === 'editorial_split_hero';
    if ($editorial) {
        // Library IDs are authoritative for the new preset. Old Hero URL behavior stays intact.
        $sourceId = filter_var($media['source_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (! $sourceId && is_string($media['url'])) {
            $sourceId = app(\App\CMS\Blocks\Hero\HeroMediaResolver::class)->resolveSourceId($media['url']);
        }
        $libraryImage = \App\Models\Media::reusableImage($sourceId ?: null);
        $media['url'] = $libraryImage?->getUrl();
        $media['alt'] = filled($media['alt']) ? $media['alt'] : ($libraryImage?->altText() ?? '');
    }
    $primaryCta = $content['primary_cta'];
    $secondaryCta = $content['secondary_cta'];
    $link = static fn (array $cta): ?array => filled($cta['label'] ?? null) && is_array($cta['presentation'] ?? null) ? [
        'label' => $cta['label'],
        'presentation' => $cta['presentation'],
    ] : null;
    $presentation = [
        'eyebrow' => $editorial ? ($content['eyebrow']['text'] ?? $content['lead']) : $content['lead'],
        'icon' => $editorial ? ($content['eyebrow']['icon'] ?? null) : null,
        'title' => $content['title'],
        'heading_tag' => $settings['heading_tag'],
        'description' => $content['description'],
        'image' => filled($media['url']) ? [
            'url' => $media['url'],
            'alt' => $editorial ? $media['alt'] : ($content['title'] ?? ''),
            'style' => $editorial ? null : \App\Support\BlockImageStyle::normalizedImageVariables($settings['media']),
        ] : null,
        'primary_action' => $link($primaryCta),
        'secondary_action' => $link($secondaryCta),
        'meta_items' => [],
        'variant' => $editorial ? 'split' : 'default',
        'class' => 'block-hero',
        'background' => in_array($settings['color_mode'], ['muted', 'dark'], true) ? $settings['color_mode'] : 'default',
        'alignment' => ! $editorial && $settings['alignment'] === 'center' ? 'center' : 'start',
        'image_position' => 'end',
    ];
    if ($editorial) {
        $presentation['design_preset'] = 'editorial_split_hero';
        $presentation['section_layout'] = $settings['section_layout'] ?? [];
    }
@endphp

@include('partials.blocks._image_control_styles')
@include('partials.presentations.hero', ['hero' => $presentation])
