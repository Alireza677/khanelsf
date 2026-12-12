@php
    $hasPrimary = filled($primaryCta['label']) && is_array($primaryPresentation);
    $hasSecondary = filled($secondaryCta['label']) && is_array($secondaryPresentation);
    $descriptionText = html_entity_decode(strip_tags((string) \App\Support\RichText::render($content['description'])));
    $hasDescription = filled(preg_replace('/[\s\x{00a0}]+/u', '', $descriptionText));
    $hasText = filled($content['eyebrow']) || filled($content['title']) || $hasDescription;
@endphp

@if ($hasText || $hasPrimary || $hasSecondary)
    <section @class([
        'content-block',
        'block-cta-blueprint',
        "block-cta-blueprint--{$settings['background']}",
        'block-cta-blueprint--center' => $settings['alignment'] === 'center',
    ])>
        <div class="block-cta-blueprint__inner">
            @if ($hasText)
                <div class="block-cta-blueprint__content">
                    @if (filled($content['eyebrow']))
                        <p class="block-eyebrow">{{ $content['eyebrow'] }}</p>
                    @endif

                    @if (filled($content['title']))
                        @include('partials.blocks._heading', ['title' => $content['title'], 'tag' => $settings['heading_tag']])
                    @endif

                    @if ($hasDescription)
                        @include('partials.blocks._rich_text', ['content' => $content['description']])
                    @endif
                </div>
            @endif

            @if ($hasPrimary || $hasSecondary)
                <div class="block-cta-blueprint__actions">
                    @include('partials.actions.render', [
                        'label' => $primaryCta['label'],
                        'class' => 'button block-cta-blueprint__primary',
                        'presentation' => $primaryPresentation,
                    ])
                    @include('partials.actions.render', [
                        'label' => $secondaryCta['label'],
                        'class' => 'button block-cta-blueprint__secondary',
                        'presentation' => $secondaryPresentation,
                    ])
                </div>
            @endif
        </div>
    </section>
@endif
