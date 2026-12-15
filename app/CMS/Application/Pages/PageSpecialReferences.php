<?php

namespace App\CMS\Application\Pages;

use App\CMS\Application\DTOs\McpActor;
use App\Models\Post;
use App\Models\ProductCategory;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\VideoCategory;
use App\Services\ModuleService;
use App\Services\ShopCategoryTree;
use App\Services\VideoLibrarySettings;
use App\Services\VideoQueryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/** Fixed, record-scoped choices missing from existing media/action discovery. */
final class PageSpecialReferences
{
    public const KINDS = ['video', 'video_category', 'post', 'project_category', 'product_category'];

    private function query(string $kind, McpActor $actor): Builder
    {
        $modules = app(ModuleService::class);
        $query = match ($kind) {
            'video' => app(VideoQueryService::class)->archiveQuery()->withoutEagerLoads(),
            'video_category' => VideoCategory::query()->when(! app(VideoLibrarySettings::class)->enabled(), fn ($q) => $q->whereRaw('1 = 0')),
            'post' => Post::query()->published(),
            'project' => Project::query()->published()->when(! $modules->projectsEnabled(), fn ($q) => $q->whereRaw('1 = 0')),
            'project_category' => ProjectCategory::query()->active()->when(! $modules->projectsEnabled(), fn ($q) => $q->whereRaw('1 = 0')),
            'product_category' => ProductCategory::query()->whereIn('id', $modules->shopEnabled() ? app(ShopCategoryTree::class)->ids() : []),
            default => throw new PageMutationException('validation_failed'),
        };
        if (($ids = $actor->recordIds($kind)) !== null) {
            $query->whereIn('id', $ids);
        }

        return $query;
    }

    public function assert(string $kind, int $id, McpActor $actor, string $path): void
    {
        if (! $actor->has($kind === 'project' ? 'actions:read' : 'references:read') || $id < 1 || ! $this->query($kind, $actor)->whereKey($id)->exists()) {
            throw ValidationException::withMessages([$path => 'مرجع موجود و مجاز را از ابزار کشف مرتبط انتخاب کنید.']);
        }
    }

    public function list(array $input, McpActor $actor): array
    {
        $kind = $input['kind'];
        $query = $this->query($kind, $actor);
        $label = in_array($kind, ['video', 'post'], true) ? 'title' : 'name';
        if (($term = $input['query'] ?? '') !== '') {
            $query->whereRaw($query->getQuery()->getGrammar()->wrap($label)." LIKE ? ESCAPE '!'", ['%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%']);
        }
        $page = $input['page'] ?? 1;
        $limit = $input['per_page'] ?? 20;
        $rows = $query->reorder()->orderBy('id')->offset(($page - 1) * $limit)->limit($limit + 1)->get(['id', $label]);

        return ['items' => $rows->take($limit)->map(fn ($row) => ['kind' => $kind, 'reference_id' => (int) $row->id, 'label' => $row->$label])->all(),
            'page' => $page, 'per_page' => $limit, 'has_more' => $rows->count() > $limit];
    }
}
