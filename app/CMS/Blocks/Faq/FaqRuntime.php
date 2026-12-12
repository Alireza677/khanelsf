<?php

namespace App\CMS\Blocks\Faq;

use App\Models\Media;
use Illuminate\Support\Str;

final class FaqRuntime
{
    public function __construct(private readonly FaqDataNormalizer $normalizer) {}

    public function prepare(array $data): array
    {
        $block = $this->normalizer->normalize($data);
        $block['dom_id'] = 'faq-'.strtolower((string) Str::ulid());
        $media = $block['template'] === 'split' && $block['content']['media_id'] !== null
            ? Media::reusableImage($block['content']['media_id']) : null;
        $block['image'] = $media ? ['url' => $media->getUrl(), 'alt' => $media->altText()] : null;
        // Reuse the legacy renderer and accordion for both presentations.
        $block['view_data'] = [
            'eyebrow' => $block['content']['eyebrow'],
            'section_title' => $block['content']['title'],
            'section_description' => $block['content']['description'],
            'items' => $block['content']['items'],
            ...$block['settings'],
        ];

        return $block;
    }
}
