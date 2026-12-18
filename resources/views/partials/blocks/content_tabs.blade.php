@php
    $content = $tabs['content'];
    $settings = $tabs['settings'];
    $items = $content['items'];
    $split = ($settings['design_preset'] ?? null) === 'interactive_split_tabs';
    $steps = ! $split && $tabs['template'] === 'steps';
    $sectionLayout = ! empty($settings['section_layout']);
    $wrapped = $split || $sectionLayout;
    $background = \App\CMS\Blocks\Support\SectionLayout::background($settings);
    $domId = $tabs['dom_id'];
    $panelTag = 'h'.min(6, (int) substr($settings['heading_tag'], 1) + 1);
@endphp

@if ($content['title'] || $content['eyebrow'] || $content['description'] || count($items))
<section id="{{ $domId }}" data-content-tabs data-default-item="{{ $settings['default_item_id'] }}"
    @if ($split) data-design-preset="interactive_split_tabs" data-tabs-orientation="responsive" @endif
    @class(['content-block', 'content-tabs', 'content-tabs--steps' => $steps,
        'content-tabs--image-start' => $settings['image_position'] === 'start',
        "content-block--{$background}" => $background !== 'default'])
    @include('partials.blocks._section_layout_attributes', ['sectionSettings' => $settings])>
    @if ($wrapped)<div class="content-tabs__inner">@endif
    <header class="content-tabs__heading">
        @if ($content['eyebrow'])<p class="block-eyebrow">{{ $content['eyebrow'] }}</p>@endif
        @if ($content['title'])
            <{{ $settings['heading_tag'] }} id="{{ $domId }}-heading" class="block-title">{{ $content['title'] }}</{{ $settings['heading_tag'] }}>
        @endif
        @include('partials.blocks._rich_text', ['content' => $content['description']])
    </header>

    @if (count($items))
        @if ($split)<div class="content-tabs__split">@endif
        {{-- Ordinary anchor navigation and visible panels are the no-JavaScript fallback.
             The local controller adds the tab roles and roving focus together. --}}
        <nav class="content-tabs__list" data-tabs-list
            @if ($content['title']) aria-labelledby="{{ $domId }}-heading" @else aria-label="{{ __('Content tabs') }}" @endif>
            @foreach ($items as $item)
                <a class="content-tabs__tab" data-tabs-tab data-item-id="{{ $item['id'] }}"
                    id="{{ $domId }}-tab-{{ $item['id'] }}" href="#{{ $domId }}-panel-{{ $item['id'] }}">
                    @if ($steps || $split)<span class="content-tabs__number" aria-hidden="true">{{ $loop->iteration }}</span>@endif
                    @if ($item['icon'])
                        <span class="content-tabs__icon" aria-hidden="true">@include('partials.blocks._icon', ['icon' => $item['icon'], 'size' => 24])</span>
                    @endif
                    <span class="content-tabs__tab-text">
                        @if ($item['badge'])<span class="content-tabs__badge">{{ $item['badge'] }}</span>@endif
                        <span>{{ $item['title'] ?? $item['panel_title'] ?? __('Tab').' '.$loop->iteration }}</span>
                    </span>
                </a>
            @endforeach
        </nav>
        @if ($steps)
            <div class="content-tabs__progress" data-tabs-progress hidden aria-hidden="true"><span data-tabs-progress-fill></span></div>
        @endif

        <div class="content-tabs__panels">
            @foreach ($items as $item)
                <div id="{{ $domId }}-panel-{{ $item['id'] }}" data-tabs-panel role="region"
                    aria-labelledby="{{ $domId }}-tab-{{ $item['id'] }}" tabindex="0"
                    @class(['content-tabs__panel', 'content-tabs__panel--with-image' => $item['image'] !== null])>
                    <div class="content-tabs__copy">
                        <{{ $panelTag }} class="content-tabs__panel-title">{{ $item['panel_title'] ?? $item['title'] ?? __('Tab').' '.$loop->iteration }}</{{ $panelTag }}>
                        @include('partials.blocks._rich_text', ['content' => $item['description']])
                        @if ($item['highlight'])<p class="content-tabs__highlight">{{ $item['highlight'] }}</p>@endif
                        @if ($item['button']['presentation'] || $item['secondary_button']['presentation'])
                            <div class="block-actions content-tabs__actions">
                                @foreach (['button', 'secondary_button'] as $buttonKey)
                                    @include('partials.actions.render', [
                                        'label' => $item[$buttonKey]['label'],
                                        'class' => $buttonKey === 'button' ? 'button' : 'button button--outline',
                                        'presentation' => $item[$buttonKey]['presentation'],
                                    ])
                                @endforeach
                            </div>
                        @endif
                    </div>
                    @if ($item['image'])
                        <figure class="content-tabs__media"><img src="{{ $item['image']['url'] }}" alt="{{ $item['image']['alt'] }}" loading="lazy" decoding="async"></figure>
                    @endif
                </div>
            @endforeach
        </div>
        @if ($steps)
            <div class="content-tabs__navigation" data-tabs-navigation hidden>
                <button type="button" class="button button--outline" data-tabs-previous>{{ __('Previous step') }}</button>
                <span data-tabs-counter dir="ltr" aria-live="polite" aria-atomic="true"></span>
                <button type="button" class="button button--outline" data-tabs-next>{{ __('Next step') }}</button>
            </div>
        @endif
        @if ($split)</div>@endif
    @endif
    @if ($wrapped)</div>@endif
</section>
@if ($sectionLayout)
    @include('partials.blocks._section_geometry')
@endif
@endif
