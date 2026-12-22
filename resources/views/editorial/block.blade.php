@php
    $layout = data_get($data, 'settings.editorial_layout');
    $content = $data['content'] ?? [];
    $articles = collect($data['articles'] ?? []);
    $sectionId = preg_match('/^[a-z][a-z0-9-]*$/', $content['anchor'] ?? '') ? $content['anchor'] : 'editorial-'.($data['block_id'] ?? $layout);
    $blockKey = 'ei-'.substr(hash('sha256', $data['block_id'] ?? $layout), 0, 12);
@endphp
@if (data_get($data, 'settings.enabled', true) && view()->exists('editorial.sections.'.$layout))
    @include('editorial.sections.'.$layout)
@endif
