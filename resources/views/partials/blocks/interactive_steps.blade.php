@php
    $content = $steps['content'];
    $settings = $steps['settings'];
    $items = $content['items'];
    $domId = $steps['dom_id'];
    $background = \App\CMS\Blocks\Support\SectionLayout::background($settings);
    $panelTag = 'h'.min(6, (int) substr($settings['heading_tag'], 1) + 1);
@endphp

@if ($content['title'] || $content['eyebrow'] || $content['description'] || count($items))
<section id="{{ $domId }}" data-interactive-steps data-content-tabs data-tabs-orientation="responsive"
    @if (count($items)) data-default-item="{{ $items[0]['id'] }}" @endif
    @class(['content-block', 'interactive-steps', "content-block--{$background}" => $background !== 'default'])
    @include('partials.blocks._section_layout_attributes', ['sectionSettings' => $settings])>
    <div class="interactive-steps__inner">
        <header class="interactive-steps__heading">
            <div>
                @if ($content['eyebrow'])<p class="block-eyebrow">{{ $content['eyebrow'] }}</p>@endif
                @if ($content['title'])
                    <{{ $settings['heading_tag'] }} id="{{ $domId }}-heading" class="block-title">{{ $content['title'] }}</{{ $settings['heading_tag'] }}>
                @endif
            </div>
            @include('partials.blocks._rich_text', ['content' => $content['description']])
        </header>

        @if (count($items))
            <div class="interactive-steps__split">
                {{-- Anchors and all panels remain usable before progressive enhancement. --}}
                <nav class="interactive-steps__list" data-tabs-list
                    @if ($content['title']) aria-labelledby="{{ $domId }}-heading" @else aria-label="{{ __('Steps') }}" @endif>
                    @foreach ($items as $item)
                        <a class="interactive-steps__step" data-tabs-tab data-item-id="{{ $item['id'] }}"
                            id="{{ $domId }}-tab-{{ $item['id'] }}" href="#{{ $domId }}-panel-{{ $item['id'] }}">
                            <span class="interactive-steps__number" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="interactive-steps__step-copy">
                                <span class="interactive-steps__step-title">
                                    @if ($item['icon'])<span class="interactive-steps__icon" aria-hidden="true">@include('partials.blocks._icon', ['icon' => $item['icon'], 'size' => 22])</span>@endif
                                    <span>{{ $item['title'] ?? __('Step').' '.$loop->iteration }}</span>
                                </span>
                                @if ($item['description'])<span class="interactive-steps__summary">{{ trim(html_entity_decode(strip_tags((string) \App\Support\RichText::render($item['description'])), ENT_QUOTES | ENT_HTML5, 'UTF-8')) }}</span>@endif
                            </span>
                        </a>
                    @endforeach
                </nav>
                <div class="interactive-steps__panels">
                    @foreach ($items as $item)
                        <div class="interactive-steps__panel" id="{{ $domId }}-panel-{{ $item['id'] }}" data-tabs-panel role="region"
                            aria-labelledby="{{ $domId }}-tab-{{ $item['id'] }}" tabindex="0">
                            <figure class="interactive-steps__media">
                                @if ($item['image'])
                                    <img src="{{ $item['image']['url'] }}" alt="{{ $item['image']['alt'] }}" loading="{{ $loop->first ? 'eager' : 'lazy' }}" decoding="async">
                                @else
                                    <span class="interactive-steps__placeholder" aria-hidden="true">
                                        @if ($item['icon']) @include('partials.blocks._icon', ['icon' => $item['icon'], 'size' => 64])
                                        @else {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }} @endif
                                    </span>
                                @endif
                                <span class="interactive-steps__media-count" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }} / {{ str_pad((string) count($items), 2, '0', STR_PAD_LEFT) }}</span>
                            </figure>
                            <div class="interactive-steps__details">
                                <{{ $panelTag }} class="interactive-steps__panel-title">{{ $item['panel_title'] ?? $item['title'] ?? __('Step').' '.$loop->iteration }}</{{ $panelTag }}>
                                <div class="interactive-steps__mobile-description">@include('partials.blocks._rich_text', ['content' => $item['description']])</div>
                                @include('partials.blocks._rich_text', ['content' => $item['panel_description']])
                                @if ($item['button']['presentation'])
                                    <div class="block-actions">@include('partials.actions.render', [
                                        'label' => $item['button']['label'], 'class' => 'interactive-steps__action', 'presentation' => $item['button']['presentation'],
                                    ])</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
@if (! empty($settings['section_layout']))
    @include('partials.blocks._section_geometry')
@endif
@endif
