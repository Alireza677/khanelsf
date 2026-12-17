<?php

namespace App\CMS\Blocks\FeatureGrid;

use App\CMS\Actions\Data\ActionDestination;
use App\CMS\Actions\Data\ResolutionContext;
use App\CMS\Actions\Enums\ResolutionMode;
use App\CMS\Actions\Presentation\ActionPresentation;
use App\CMS\Actions\Resolution\RuntimeActionResolver;
use App\Models\Media;
use App\Models\Post;
use App\Models\Project;

final class FeatureGridRuntime
{
    public function __construct(
        private readonly FeatureGridDataNormalizer $normalizer,
        private readonly RuntimeActionResolver $actions,
        private readonly ActionPresentation $presentation,
        private readonly FeatureGridVideoResolver $videos,
    ) {}

    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function prepare(
        array $data,
        array $context = [],
        bool $preview = false,
    ): array {
        $grid = $this->normalizer->normalize($data);
        $content = $grid['content'];
        $settings = FeatureGridDesignPresets::resolve($grid['settings']);
        $preset = FeatureGridDesignPresets::find($settings['design_preset'] ?? null);
        $layout = $this->layout($settings, $context);
        $dynamic = $content['items_mode'] === 'dynamic';
        $items = $dynamic
            ? $this->dynamicItems($content, $settings)
            : $this->videos->resolve($content['items'], $preview);
        if ($preset !== null) {
            // Per-item legacy paint is presentation, not content. Keep stored items intact.
            $items = array_map(fn (array $item): array => [...$item, 'card_background' => 'default'], $items);
        }
        $images = [];
        foreach ($items as $index => $item) {
            if (($item['media_type'] ?? 'image') === 'video' || empty($item['media_id'])) {
                continue;
            }
            $id = $item['media_id'];
            if (! array_key_exists($id, $images)) {
                $images[$id] = Media::reusableImage($id);
            }
            $items[$index]['image'] = $images[$id]?->getUrl();
            $items[$index]['image_alt'] = $images[$id]?->altText();
        }
        $destinations = array_map(
            fn (array $item): ActionDestination => ActionDestination::fromArray(
                is_array($item['action'] ?? null) ? $item['action'] : [],
            ),
            $items,
        );
        $resolved = $this->actions->resolveMany(
            $destinations,
            new ResolutionContext(
                $preview ? ResolutionMode::Preview : ResolutionMode::Production,
            ),
        );
        $actionContext = [
            'page_id' => $context['page_id'] ?? null,
            'page_url' => $context['page_url'] ?? null,
            'block_id' => $grid['block_id'],
        ];

        foreach ($items as $index => $item) {
            $items[$index]['presentation'] = $this->presentation->present(
                $resolved[$index],
                $actionContext,
            );
        }

        return [
            'design_preset' => $preset['id'] ?? null,
            'block_id' => $grid['block_id'],
            'content' => $content,
            'settings' => $settings,
            'items' => $items,
            'dynamic' => $dynamic,
            'custom_layout' => $layout['custom'],
            'notice' => $preview && $dynamic && $content['dynamic_source'] === 'videos' && $items === []
                ? 'ویدئوی قابل‌نمایش برای این منبع وجود ندارد؛ انتشار، دسته‌بندی و فعال بودن کتابخانه را بررسی کنید.' : null,
            'effective_columns' => $dynamic
                ? $this->effectiveColumns($settings)
                : 3,
            'grid_style' => ($dynamic ? $this->gridStyle($settings) : '').$layout['style'],
            'appearance_style' => collect(['icon_size', 'card_background_color', 'number_size', 'number_color', 'number_background_color'])
                ->filter(fn (string $key): bool => $settings[$key] !== null)
                ->map(fn (string $key): string => '--feature-grid-'.str_replace('_', '-', $key).': '.$settings[$key].(in_array($key, ['icon_size', 'number_size'], true) ? 'px' : '').';')
                ->implode(' '),
        ];
    }

    /** Presentation only: dynamic query limits continue to use the legacy settings. */
    private function layout(array $settings, array $context): array
    {
        $newVariant = in_array($settings['variant'], ['horizontal_cards', 'bento_grid'], true);
        $custom = $newVariant || collect(['columns_desktop', 'columns_tablet', 'columns_mobile', 'card_height', 'incomplete_row_alignment', 'gap', 'card_padding'])
            ->contains(fn (string $key): bool => $settings[$key] !== null);
        $style = '';

        // A single optional presentation path serves every source and variant.
        // Product cards retain their four-column desktop default when opting in.
        $productList = ! empty($context['isProductStandard']) && $settings['variant'] === 'icon_list'
            && empty($settings['design_preset']);
        if ($custom) {
            $defaults = [$productList ? 4 : ($newVariant || $settings['variant'] === 'icon_list' ? 2 : 3), 2, 1];
            foreach (['desktop', 'tablet', 'mobile'] as $index => $device) {
                $columns = $settings["columns_{$device}"] ?? $defaults[$index];
                if ($newVariant && $device === 'mobile') {
                    $columns = 1;
                } elseif ($settings['variant'] === 'bento_grid') {
                    $columns = min(2, $columns);
                }
                $style .= " --feature-grid-columns-{$device}: {$columns};";
            }
        }
        if ($settings['gap'] !== null) {
            $style .= " --feature-grid-gap: {$settings['gap']}px;";
        }
        if ($settings['card_padding'] !== null) {
            $style .= " --feature-grid-card-padding: {$settings['card_padding']}px;";
        }
        if ($settings['incomplete_row_alignment'] !== null) {
            $alignment = ['start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end'][$settings['incomplete_row_alignment']];
            $style .= " --feature-grid-justify: {$alignment};";
        }

        return ['custom' => $custom, 'style' => $style];
    }

    /** @return array<int, array<string, mixed>> */
    private function dynamicItems(array $content, array $settings): array
    {
        $source = $content['dynamic_source'];
        if ($source === 'videos') {
            return $this->videos->dynamicCards($content['video_category_id'], $settings['video_limit'], $content['video_sort']);
        }
        $limit = $settings['dynamic_rows'] * $this->effectiveColumns($settings);
        $overrides = collect($content['dynamic_button_overrides'])
            ->keyBy(fn (array $override): string => (string) $override['record_id']);

        if ($source === 'projects') {
            return Project::query()
                ->published()
                ->with('media')
                ->latest('published_at')
                ->take($limit)
                ->get()
                ->map(function (Project $project) use ($content, $overrides): array {
                    $override = $overrides->get((string) $project->getKey());

                    return [
                        'title' => $project->title,
                        'description' => $project->excerpt,
                        'image' => $project->featuredImageUrl('thumb'),
                        'icon' => null,
                        'button_label' => $override['button_label']
                            ?? $content['dynamic_button_label'],
                        'action' => ActionDestination::fromArray([
                            'type' => 'project',
                            'reference_id' => $project->getKey(),
                        ])->toArray(),
                    ];
                })
                ->all();
        }

        return Post::query()
            ->published()
            ->with('media')
            ->latest('published_at')
            ->take($limit)
            ->get()
            ->map(function (Post $post) use ($content, $overrides): array {
                $override = $overrides->get((string) $post->getKey());

                return [
                    'title' => $post->title,
                    'description' => $post->excerpt,
                    'image' => $post->featuredImageUrl('thumb'),
                    'icon' => null,
                    'button_label' => $override['button_label']
                        ?? $content['dynamic_button_label'],
                    'action' => ActionDestination::fromArray([
                        'type' => 'custom_url',
                        'value' => route('blog.show', $post->slug),
                    ])->toArray(),
                ];
            })
            ->all();
    }

    private function effectiveColumns(array $settings): int
    {
        $gap = 16;
        $widthLimited = max(1, (int) floor(
            ($settings['dynamic_grid_width'] + $gap)
            / ($settings['dynamic_item_width'] + $gap),
        ));

        return max(1, min($settings['dynamic_columns'], $widthLimited));
    }

    private function gridStyle(array $settings): string
    {
        return sprintf(
            '--feature-grid-width: %dpx; --feature-grid-item-width: %dpx; --feature-grid-columns: %d;',
            $settings['dynamic_grid_width'],
            $settings['dynamic_item_width'],
            $this->effectiveColumns($settings),
        );
    }
}
