@php($sectionLayout = \App\CMS\Blocks\Support\SectionLayout::normalize($sectionSettings['section_layout'] ?? null))
@if ($sectionLayout !== [])
    data-section-layout
    @foreach ($sectionLayout as $key => $value)
        data-section-{{ $key }}="{{ $value }}"
    @endforeach
@endif
