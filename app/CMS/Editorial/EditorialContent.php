<?php

namespace App\CMS\Editorial;

use App\Models\Category;
use App\Models\Form;
use App\Models\Page;
use App\Models\Post;
use App\Models\Template;
use App\Services\MenuService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Queries use this installation's DB and publication scope. No shared cross-site cache. */
final class EditorialContent
{
    public function query(): Builder
    {
        return Post::query()->published()->where(fn (Builder $q) => $q->whereNull('category_id')
            ->orWhereHas('category', fn (Builder $category) => $category->published()))
            ->with(['category', 'media', 'mediaUsages.media'])
            ->orderByRaw('COALESCE(published_at, created_at) DESC')->orderByDesc('id');
    }

    public function prepare(Page $page, bool $preview = false): array
    {
        $blocks = array_values(array_filter($page->blocks ?? [], fn ($b) => is_array($b)
            && EditorialLayouts::isEditorial($b['data'] ?? []) && data_get($b, 'data.settings.enabled', true)));
        $blocks = array_values(array_filter($blocks, fn ($b) => data_get($b, 'data.settings.editorial_layout') !== 'calculators'
            || data_get($b, 'data.settings.enable_shed', true) || data_get($b, 'data.settings.enable_heating', true) || data_get($b, 'data.settings.enable_steel', true)));
        foreach ($blocks as &$block) {
            $type = $block['type'];
            if (in_array($type, ['site_header', 'site_footer']) && ($templateId = data_get($block, 'data.content.template_id'))) {
                $template = Template::query()->when(! $preview, fn ($q) => $q->published())->whereIn('status', ['draft', 'published'])->where('type', $type)->find($templateId);
                $templateBlock = collect($template?->blocks ?? [])->first(fn ($b) => ($b['type'] ?? '') === $type && EditorialLayouts::isEditorial($b['data'] ?? []));
                if ($templateBlock) {
                    $block['data'] = $templateBlock['data'];
                }
            }
        }
        unset($block);
        $categories = Category::query()->published()->whereNull('parent_id')->get();
        $relatedIds = collect($blocks)->flatMap(fn ($b) => collect(data_get($b, 'data.content.items', []))->flatMap(fn ($item) => $item['post_ids'] ?? []))->unique()->all();
        $related = $relatedIds ? $this->byIds($relatedIds)->keyBy('id') : collect();
        // Reserve every manual choice before filling any automatic slot.
        $reserved = collect($blocks)->flatMap(fn ($b) => data_get($b, 'data.content.post_ids', []))->map('intval')->all();
        $used = [];
        $prepared = [];
        $ordered = $blocks;
        uasort($ordered, fn ($a, $b) => (data_get($a, 'data.settings.editorial_layout') === 'lead' ? 0 : 1) <=> (data_get($b, 'data.settings.editorial_layout') === 'lead' ? 0 : 1));
        foreach ($ordered as $position => $block) {
            $data = $block['data'];
            $layout = data_get($data, 'settings.editorial_layout');
            $selected = collect();
            if (in_array($layout, ['lead', 'editors', 'building', 'energy', 'industry', 'field', 'sponsored'])) {
                $limit = $layout === 'lead' ? 4 : max(1, min(12, (int) data_get($data, 'settings.limit', 3)));
                $ids = array_values(array_unique(array_map('intval', (array) data_get($data, 'content.post_ids', []))));
                $manual = $this->query()->whereIn('id', $ids)->where('is_sponsored', $layout === 'sponsored')->get()->keyBy('id');
                foreach ($ids as $id) {
                    if (isset($manual[$id]) && ! in_array($id, $used, true)) {
                        $selected->push($manual[$id]);
                    }
                }
                $selected = $selected->take($limit);
                if ($selected->count() < $limit && data_get($data, 'settings.automatic', true)) {
                    $query = $this->query()->where('is_sponsored', $layout === 'sponsored')
                        ->whereNotIn('id', array_unique([...($layout === 'lead' ? [] : $reserved), ...$used]));
                    if ($category = data_get($data, 'content.category_id')) {
                        $query->whereIn('category_id', Category::descendantIds((int) $category));
                    }
                    $selected = $selected->concat($query->limit($limit - $selected->count())->get());
                }
                $used = [...$used, ...$selected->pluck('id')->all()];
            }
            if ($layout === 'latest') {
                $latest = $this->query()->simplePaginate(5, ['*'], 'editorial_page', 1);
                $selected = $latest->getCollection();
                $data['has_more'] = $latest->hasMorePages();
            }
            $data['articles'] = $selected->map(fn (Post $post) => $this->card($post));
            $data['categories'] = $categories;
            if (in_array($layout, ['header', 'footer'])) {
                $menus = app(MenuService::class);
                $data['menu'] = ($menuId = data_get($data, 'content.menu_id')) ? $menus->byId((int) $menuId) : ($layout === 'header' ? $menus->header() : $menus->footer());
            }
            if ($layout === 'advertising') {
                $data['form'] = ($formId = data_get($data, 'content.form_id')) ? Form::query()->published()->find($formId) : null;
            }
            foreach ($data['content']['items'] ?? [] as $i => $item) {
                $data['content']['items'][$i]['related'] = collect($item['post_ids'] ?? [])->map(fn ($id) => $related->get($id))->filter()->values()->all();
            }
            $prepared[$position] = ['type' => $block['type'], 'data' => $data];
        }

        ksort($prepared);
        $hasLead = false;
        foreach ($prepared as &$block) {
            if (data_get($block, 'data.settings.editorial_layout') === 'lead') {
                $block['data']['primary_lead'] = ! $hasLead;
                $hasLead = true;
            }
        }
        unset($block);

        return array_values($prepared);
    }

    public function byIds(array $ids): Collection
    {
        return $this->query()->whereIn('id', array_slice(array_map('intval', $ids), 0, 100))->get()
            ->map(fn (Post $post) => $this->card($post));
    }

    public function card(Post $post): array
    {
        return [
            'id' => $post->getKey(), 'title' => $post->title, 'excerpt' => $post->excerpt,
            'url' => $post->resolveNavigationUrl(), 'category' => $post->category?->title,
            'category_id' => $post->category_id, 'image' => $post->featuredImageUrl(),
            'minutes' => max(1, (int) ceil(mb_strlen(strip_tags($post->content ?? '')) / 1000)),
            'sponsored' => (bool) $post->is_sponsored,
        ];
    }
}
