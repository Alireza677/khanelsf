@php($columnTag = 'h'.min(6, (int) substr($settings['heading_tag'], 1) + 1))
@if ($cards !== [])
<section data-design-preset="comparison_layout"
    @class(['content-block', 'comparison-layout', "content-block--{$background}" => $background !== 'default'])
    @include('partials.blocks._section_layout_attributes', ['sectionSettings' => $settings])>
    <div class="block-pricing-cards__inner">
        @if ($content['eyebrow'] || $content['title'] || $content['description'])
            <header class="comparison-layout__heading">
                @if ($content['eyebrow'])<p class="block-eyebrow">{{ $content['eyebrow'] }}</p>@endif
                @if ($content['title'])
                    @include('partials.blocks._heading', ['title' => $content['title'], 'tag' => $settings['heading_tag']])
                @endif
                @include('partials.blocks._rich_text', ['content' => $content['description']])
            </header>
        @endif
        <div class="comparison-layout__grid">
            @foreach ($cards as $card)
                <article class="comparison-layout__column">
                    <header class="comparison-layout__column-heading">
                        @if ($card['icon'])<span class="comparison-layout__icon" aria-hidden="true">@include('partials.blocks._icon', ['icon' => $card['icon'], 'size' => 24])</span>@endif
                        <{{ $columnTag }}>{{ $card['title'] }}</{{ $columnTag }}>
                        @if ($card['badge'])<span class="comparison-layout__badge">{{ $card['badge'] }}</span>@endif
                    </header>
                    @if ($card['subtitle'])<p class="comparison-layout__subtitle">{{ $card['subtitle'] }}</p>@endif
                    @if ($card['description'])<p>{{ $card['description'] }}</p>@endif
                    @if ($card['features'] !== [])
                        <ul class="comparison-layout__list" role="list">
                            @foreach ($card['features'] as $feature)
                                @php($marker = $feature['marker'] ?? 'none')
                                <li data-comparison-marker="{{ $marker }}">
                                    @if ($marker !== 'none')
                                        <span class="comparison-layout__marker" aria-hidden="true">{{ ['positive' => '+', 'negative' => '−', 'neutral' => '•'][$marker] }}</span>
                                        <span class="sr-only">{{ ['positive' => 'مثبت', 'negative' => 'منفی', 'neutral' => 'خنثی'][$marker] }}: </span>
                                    @endif
                                    <span>{{ $feature['text'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($card['button_label'] && $card['presentation'])
                        <div class="comparison-layout__action">
                            @include('partials.actions.render', ['label' => $card['button_label'], 'class' => 'comparison-layout__link', 'presentation' => $card['presentation']])
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
</section>
@if ($sectionLayout)
    @include('partials.blocks._section_geometry')
@endif
@endif
