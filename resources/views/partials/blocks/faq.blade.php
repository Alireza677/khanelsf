@php
    $data = $faq['view_data'];
    $split = $faq['template'] === 'split';
    $descriptionPresent = $split
        ? filled(preg_replace('/[\s\x{00a0}]+/u', '', html_entity_decode(strip_tags((string) \App\Support\RichText::render($data['section_description'] ?? '')))))
        : filled($data['section_description']);
    $hasIntro = filled($data['eyebrow']) || filled($data['section_title']) || $descriptionPresent || ($split && $faq['image']);
    $background = \App\CMS\Blocks\Support\SectionLayout::background($faq['settings']);
    $alignment = ($data['alignment'] ?? 'center') === 'left' ? 'left' : 'center';
@endphp

@if (! empty($faq['settings']['section_layout']))
    @include('partials.blocks._section_geometry')
@endif

<section @class([
    'content-block',
    'block-faq-section',
    'block-faq-section--split' => $split,
    'block-faq-section--intro-end' => $split && $data['intro_position'] === 'end',
    'block-faq-section--with-intro' => $split && $hasIntro,
    "content-block--{$background}" => $background !== 'default',
    "content-block--align-{$alignment}",
]) @include('partials.blocks._section_layout_attributes', ['sectionSettings' => $faq['settings']])>
    <div class="block-faq-section__inner">
        @if ($hasIntro)
            <div class="block-heading block-faq-section__heading">
                @if (! empty($data['eyebrow']))
                    <p class="block-eyebrow">{{ $data['eyebrow'] }}</p>
                @endif

                @if (! empty($data['section_title']))
                    @include('partials.blocks._heading', ['title' => $data['section_title'], 'tag' => $data['heading_tag'] ?? 'h2'])
                @endif

                @include('partials.blocks._rich_text', ['content' => $data['section_description'] ?? null])

                @if ($split && $faq['image'])
                    <img class="block-faq-section__image" src="{{ $faq['image']['url'] }}" alt="{{ $faq['image']['alt'] }}" loading="lazy" decoding="async">
                @endif
            </div>
        @endif

        <div class="block-stack block-faq-section__items">
            @foreach (collect($data['items'] ?? [])->filter() as $item)
                <details class="block-faq" @if ($loop->first && $data['first_open']) open @endif>
                    <summary class="block-faq__question" @if ($split) id="{{ $faq['dom_id'] }}-question-{{ $loop->index }}" aria-controls="{{ $faq['dom_id'] }}-answer-{{ $loop->index }}" @endif>
                        <span class="block-faq__label">{{ filled($item['question'] ?? null) ? $item['question'] : __('Question') }}</span>
                        <span class="block-faq__icon" aria-hidden="true"></span>
                    </summary>

                    <div class="block-faq__answer" @if ($split) id="{{ $faq['dom_id'] }}-answer-{{ $loop->index }}" aria-labelledby="{{ $faq['dom_id'] }}-question-{{ $loop->index }}" @endif>
                        <div class="block-faq__answer-content">
                            @include('partials.blocks._rich_text', ['content' => $item['answer'] ?? null])
                        </div>
                    </div>
                </details>
            @endforeach
        </div>
    </div>
</section>
