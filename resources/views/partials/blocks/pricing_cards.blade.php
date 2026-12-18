@php
    $content = $pricing['content'];
    $settings = $pricing['settings'];
    $cards = $pricing['cards'];
    $models = $pricing['template'] === 'pricing_models';
    $sectionLayout = ! empty($settings['section_layout']);
    $background = \App\CMS\Blocks\Support\SectionLayout::background($settings);
@endphp

@if (($settings['design_preset'] ?? null) === 'comparison_layout')
    @include('partials.blocks.pricing-comparison')
@elseif ($cards !== [])
    <section @class(['content-block', 'block-pricing-cards', 'block-pricing-cards--models' => $models, "content-block--{$background}" => $background !== 'default'])@if ($sectionLayout) @include('partials.blocks._section_layout_attributes', ['sectionSettings' => $settings]) @endif>
        @if ($sectionLayout)<div class="block-pricing-cards__inner">@endif
        @if ($content['eyebrow'] || $content['title'] || $content['description'])
            <div class="block-pricing-cards__heading">
                @if ($content['eyebrow'])
                    <p class="block-eyebrow">{{ $content['eyebrow'] }}</p>
                @endif
                @if ($content['title'])
                    @include('partials.blocks._heading', ['title' => $content['title'], 'tag' => $settings['heading_tag']])
                @endif
                @include('partials.blocks._rich_text', ['content' => $content['description']])
            </div>
        @endif

        <div class="block-pricing-cards__grid">
            @foreach ($cards as $card)
                <article @class(['block-pricing-cards__card', 'block-pricing-cards__card--featured' => $card['featured']])>
                    @if ($models && ($card['icon'] || $card['badge']))<div class="block-pricing-cards__top">@endif
                    @if ($card['icon'])
                        <div class="block-pricing-cards__icon" aria-hidden="true">
                            @include('partials.blocks._icon', ['icon' => $card['icon'], 'size' => 28])
                        </div>
                    @endif
                    @if ($card['badge'])
                        <span class="block-pricing-cards__badge">{{ $card['badge'] }}</span>
                    @endif
                    @if ($models && ($card['icon'] || $card['badge']))</div>@endif
                    <h3 class="block-pricing-cards__title">{{ $card['title'] }}</h3>
                    @if ($card['subtitle'])
                        <p class="block-pricing-cards__subtitle">{{ $card['subtitle'] }}</p>
                    @endif
                    @if ($card['description'])
                        <p class="block-pricing-cards__description">{{ $card['description'] }}</p>
                    @endif

                    @if ($card['price_display_mode'] !== 'hidden')
                    <div class="block-pricing-cards__price">
                        @if ($card['formatted_amount'] !== null)
                            <span class="block-pricing-cards__amount" dir="ltr">{{ $card['formatted_amount'] }}</span>
                            <span class="block-pricing-cards__currency">{{ $card['currency'] }}</span>
                            @if ($card['period_text'])
                                <span class="block-pricing-cards__period">{{ $card['period_text'] }}</span>
                            @endif
                        @else
                            <span class="block-pricing-cards__enquiry">استعلام قیمت</span>
                        @endif
                    </div>
                    @endif

                    @if ($card['outputs'])
                        <p class="block-pricing-cards__outputs">{{ $card['outputs'] }}</p>
                    @endif
                    @if ($card['features'] !== [])
                        <ul class="block-pricing-cards__features">
                            @foreach ($card['features'] as $feature)
                                <li>{{ $feature['text'] }}</li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($card['button_label'] && $card['presentation'])
                        <div class="block-pricing-cards__action">
                            @include('partials.actions.render', [
                                'label' => $card['button_label'],
                                'class' => 'button block-pricing-cards__button',
                                'presentation' => $card['presentation'],
                            ])
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
        @if ($sectionLayout)</div>@endif
    </section>
    @if ($sectionLayout)
        @include('partials.blocks._section_geometry')
    @endif
@endif
