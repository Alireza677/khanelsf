<?php

namespace App\CMS\Blocks\ContentTabs;

use App\CMS\Actions\Contracts\ActionResolver;
use App\CMS\Actions\Data\ActionDestination;
use App\CMS\Actions\Data\ResolutionContext;
use App\CMS\Actions\Enums\ResolutionMode;
use App\CMS\Actions\Presentation\ActionPresentation;
use App\Models\Media;
use Illuminate\Support\Str;

final class ContentTabsRuntime
{
    public function __construct(
        private readonly ContentTabsDataNormalizer $normalizer,
        private readonly ActionResolver $actions,
        private readonly ActionPresentation $presentation,
    ) {}

    public function prepare(array $data, array $context = [], bool $preview = false): array
    {
        $block = $this->normalizer->normalize($data);
        // Render identity is deliberately separate from persisted identity: even
        // the same stored block included twice must have unique ARIA targets.
        $block['dom_id'] = 'content-tabs-'.strtolower((string) Str::ulid());
        $resolution = new ResolutionContext($preview ? ResolutionMode::Preview : ResolutionMode::Production);
        $actionContext = [
            'page_id' => $context['page_id'] ?? null,
            'page_url' => $context['page_url'] ?? request()->getRequestUri(),
            'block_id' => $block['block_id'],
        ];
        $images = [];

        foreach ($block['content']['items'] as $index => $item) {
            $mediaId = $item['media_id'];
            if ($mediaId !== null && ! array_key_exists($mediaId, $images)) {
                $media = Media::reusableImage($mediaId);
                $images[$mediaId] = $media ? ['url' => $media->getUrl(), 'alt' => $media->altText()] : null;
            }
            $item['image'] = $images[$mediaId] ?? null;
            foreach (['button', 'secondary_button'] as $key) {
                $button = $item[$key];
                $item[$key]['presentation'] = $button['label'] && $button['action']
                    ? $this->presentation->present($this->actions->resolve(ActionDestination::fromArray($button['action']), $resolution), $actionContext)
                    : null;
            }
            $block['content']['items'][$index] = $item;
        }

        return $block;
    }
}
