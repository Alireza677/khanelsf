<?php

namespace App\CMS\Application\Queries;

use App\CMS\Actions\Data\ActionDestination;
use App\CMS\Actions\Data\ResolutionContext;
use App\CMS\Actions\Enums\FormDisplay;
use App\CMS\Actions\Registry\ActionTargetRegistry;
use App\CMS\Actions\Resolution\RuntimeActionResolver;
use App\CMS\Application\DTOs\McpActor;
use App\CMS\Blocks\BlockRegistry;
use App\CMS\Blocks\Contracts\BlockNormalizer;
use App\CMS\Blocks\CTA\CTADataNormalizer;
use App\CMS\Blocks\Hero\HeroDataNormalizer;
use App\CMS\Capabilities\BlockCapabilityCatalog;
use App\CMS\InternalLinks\Contracts\BrowsesInternalLinkTargets;
use App\CMS\InternalLinks\Registry\InternalLinkSearchRegistry;
use App\CMS\Templates\Recipes\TemplateRecipeCompatibilityValidator;
use App\CMS\Templates\Recipes\TemplateRecipeRegistry;
use App\Mcp\Tools\ReadTool;
use App\Mcp\Tools\ToolCatalog;
use App\Mcp\Tools\PostTool;
use App\Models\Form;
use App\Models\Media;
use App\Models\Page;
use App\Models\Template;
use App\Services\ModuleService;
use App\Services\SettingsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

final class PageBuilderDiscovery
{
    public function __construct(private readonly McpReadPolicy $policy, private readonly BlockCapabilityCatalog $catalog) {}

    public function execute(string $name, array $input, McpActor $actor): array
    {
        return match ($name) {
            'get_site_context' => $this->site($actor),
            'list_pages' => $this->pages($input, $actor),
            'get_page' => $this->page($input, $actor),
            'list_block_types' => ['items' => array_map(fn ($b) => array_intersect_key($b, array_flip(['key', 'label', 'version', 'eligible', 'available', 'availability_reason', 'origin', 'page_builder_eligible', 'supported_contexts', 'supported_targets', 'template_only', 'domain_specific', 'module_dependent', 'legacy', 'capabilities'])), $this->catalog->forContext($input['context'] ?? 'page', $input['target'] ?? null)), 'catalog_version' => $this->catalog->version()],
            'get_block_schema', 'get_block_capabilities' => $this->block($input),
            'list_block_templates' => $this->blockTemplates($input),
            'list_templates' => $this->templates($input, $actor),
            'list_recipes' => $this->recipes($input),
            'search_media' => $this->searchMedia($input, $actor),
            'get_media' => $this->media($input['media_id'], $actor),
            'list_action_targets' => $this->actionTargets($input, $actor),
            'list_internal_link_targets' => $this->links($input, $actor),
            default => throw new NotFoundHttpException,
        };
    }

    private function site(McpActor $actor): array
    {
        $settings = app(SettingsService::class);
        $modules = app(ModuleService::class);

        return ['installation_public_id' => hash('sha256', config('king-mcp.installation_id')), 'site_name' => $settings->siteName(),
            'locale' => config('app.locale'), 'direction' => in_array(config('app.locale'), ['fa', 'ar', 'he'], true) ? 'rtl' : 'ltr',
            'base_url' => config('app.url'), 'homepage_page_id' => $actor->has('pages:read') && ($id = $settings->homepagePageId()) && $actor->mayRead('pages', $id) && $this->policy->pages(Page::query(), $actor)->whereKey($id)->exists() ? $id : null,
            'modules' => ['projects' => $modules->projectsEnabled(), 'shop' => $modules->shopEnabled(), 'galleries' => $modules->galleriesEnabled(), 'services' => $modules->publicServicesEnabled(), 'business_network' => $modules->businessNetworkEnabled()],
            'theme' => $settings->themeVariables(), 'catalog_version' => $actor->has('catalog:read') ? $this->catalog->version() : null,
            'available_tools' => array_values(array_filter(ToolCatalog::names(), fn ($name) => ToolCatalog::allowed($name, $actor))),
            'blog_writing' => ['enabled' => (bool) config('king-mcp.blog_writing.enabled'), 'version' => 1, 'draft_only' => true,
                'available_tools' => array_values(array_filter(array_keys(PostTool::CONTRACTS), fn ($name) => ToolCatalog::allowed($name, $actor))),
                'max_content_bytes' => \App\CMS\Application\Posts\PostInputValidator::contentLimit(),
                'max_request_bytes' => PostTool::requestLimit(), 'publication' => 'explicit_admin_panel_action']];
    }

    private function pages(array $input, McpActor $actor): array
    {
        $query = $this->policy->pages(Page::query(), $actor);
        if (isset($input['status'])) {
            $query->where('status', $input['status']);
        }
        $this->search($query, $input['query'] ?? '', ['title', 'slug']);
        $paginator = $query->with(['mediaUsages', 'media'])->orderByDesc('updated_at')->orderByDesc('id')
            ->simplePaginate($input['per_page'] ?? 20, ['*'], 'page', $input['page'] ?? 1);

        return $this->listing($paginator->getCollection()->map(fn ($p) => $this->pageSummary($p))->all(), $paginator->currentPage(), $paginator->perPage(), $paginator->hasMorePages());
    }

    private function page(array $input, McpActor $actor): array
    {
        $page = $this->policy->pages(Page::with(['mediaUsages', 'media']), $actor)->findOrFail($input['page_id']);
        $blocks = is_array($page->blocks) ? $page->blocks : [];
        $diagnostics = [];
        $normalized = ($input['projection'] ?? 'persisted') === 'normalized';
        $ids = [];
        foreach ($blocks as $position => &$block) {
            if (! is_array($block)) {
                $diagnostics[] = $this->diagnostic('invalid_block', "blocks.$position");

                continue;
            }
            $type = $block['type'] ?? '';
            $id = data_get($block, 'data.block_id');
            if (! is_string($id) || ! preg_match('/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/iD', $id) || isset($ids[strtoupper($id)])) {
                $diagnostics[] = $this->diagnostic('missing_invalid_or_duplicate_block_id', "blocks.$position.data.block_id");
            } else {
                $ids[strtoupper($id)] = true;
            }
            if (! is_string($type) || ! isset($this->catalog->all()[$type])) {
                $diagnostics[] = $this->diagnostic('unknown_block_preserved', "blocks.$position");

                continue;
            }
            if ($normalized && is_array($block['data'] ?? null)) {
                $registry = app(BlockRegistry::class);
                $normalizer = match ($type) {
                    'hero' => app(HeroDataNormalizer::class), 'cta' => app(CTADataNormalizer::class), default => $registry->has($type) ? $registry->find($type) : null
                };
                if ($normalizer instanceof BlockNormalizer) {
                    try {
                        $block['data'] = $normalizer->normalize($block['data']);
                    } catch (Throwable) {
                        $diagnostics[] = $this->diagnostic('normalization_unavailable_data_preserved', "blocks.$position");
                    }
                }
            }
        }
        unset($block);
        $featured = $page->featuredImage();
        $mediaDto = $featured instanceof Media && $this->publicMedia($featured, $actor) ? $this->mediaDto($featured) : null;

        return ['page' => [...$this->pageSummary($page), 'content' => $page->content, 'blocks' => $blocks, 'block_order' => array_map(fn ($b) => is_array($b) ? data_get($b, 'data.block_id') : null, $blocks), 'template' => $page->template,
            'seo' => ['title' => $page->seo_title, 'description' => $page->seo_description, 'image_url' => $this->safeUrl($page->seo_image), 'keywords' => $page->seo_keywords, 'robots_index' => (bool) $page->robots_index, 'robots_follow' => (bool) $page->robots_follow],
            'featured_media_id' => $mediaDto['id'] ?? null, 'featured_media' => $mediaDto],
            'projection' => $normalized ? 'normalized' : 'persisted', 'projection_diagnostics' => $diagnostics];
    }

    private function pageSummary(Page $page): array
    {
        $visible = $page->status === 'published' && ($page->published_at === null || $page->published_at->lte(now()));
        $version = $page->only($page->getFillable());
        $version['media_usage_refs'] = $page->mediaUsages->sortBy('id')->values()->map(fn ($u) => $u->only(['id', 'media_id', 'collection_name', 'order_column']))->all();
        $version['owned_media_refs'] = $page->media->sortBy('id')->values()->map(fn ($m) => $m->only(['id', 'collection_name', 'updated_at']))->all();

        return ['id' => $page->id, 'title' => $page->title, 'slug' => $page->slug, 'status' => $page->status,
            'published_at' => $page->published_at?->toAtomString(), 'updated_at' => $page->updated_at?->toAtomString(),
            'version' => hash('sha256', json_encode($version, JSON_THROW_ON_ERROR)),
            'fingerprint' => app(\App\CMS\Application\Pages\PagePersistence::class)->fingerprint($page), 'public_url' => $visible ? $page->resolveNavigationUrl() : null];
    }

    private function block(array $input, bool $expand = true): array
    {
        $block = collect($this->catalog->forContext($input['context'] ?? 'page', $input['target'] ?? null))->firstWhere('key', $input['type']);
        if (! $block || (isset($input['version']) && $input['version'] !== $block['version'])) {
            throw new NotFoundHttpException;
        }

        return $expand ? $this->catalog->schema($input['type'], $input['context'] ?? 'page', $input['target'] ?? null) : $block;
    }

    private function blockTemplates(array $input): array
    {
        $b = $this->block($input, false);

        return ['type' => $b['key'], 'default_template' => $b['default_template'], 'items' => $b['templates'], 'legacy_renderer_only' => $b['origin'] === 'inline'];
    }

    private function templates(array $input, McpActor $actor): array
    {
        $query = $this->policy->templates(Template::query(), $actor);
        if (isset($input['target'])) {
            $query->where('type', $input['target']);
        }
        if (isset($input['status'])) {
            $query->where('status', $input['status']);
        }
        $paginator = $query->orderByDesc('updated_at')->orderByDesc('id')->simplePaginate($input['per_page'] ?? 20, ['*'], 'page', $input['page'] ?? 1);
        $items = $paginator->getCollection()->map(fn ($t) => ['id' => $t->id, 'title' => $t->title, 'slug' => $t->slug, 'target' => $t->type,
            'status' => $t->status, 'priority' => $t->priority, 'is_default' => $t->is_default,
            'conditions' => array_intersect_key($t->conditions ?? [], array_flip(['type', 'item_id', 'category_id'])),
            'version' => hash('sha256', json_encode($t->only($t->getFillable()), JSON_THROW_ON_ERROR))])->all();

        return $this->listing($items, $paginator->currentPage(), $paginator->perPage(), $paginator->hasMorePages());
    }

    private function recipes(array $input): array
    {
        $items = [];
        foreach (app(TemplateRecipeRegistry::class)->all() as $recipe) {
            if (isset($input['target']) && $input['target'] !== $recipe->targetType()) {
                continue;
            }
            $diagnostics = [];
            try {
                app(TemplateRecipeCompatibilityValidator::class)->assertCompatible($recipe);
            } catch (Throwable) {
                $diagnostics[] = $this->diagnostic('recipe_incompatible', 'recipe');
            }
            $items[] = ['key' => $recipe->key(), 'label' => $recipe->label(), 'description' => $recipe->description(), 'version' => $recipe->version(),
                'target' => $recipe->targetType(), 'required_block_types' => array_keys($recipe->compatibility()['blocks'] ?? []), 'compatible' => $diagnostics === [], 'diagnostics' => $diagnostics];
        }

        return ['items' => $items];
    }

    private function mediaQuery(McpActor $actor): Builder
    {
        return $this->policy->constrain(Media::where('collection_name', 'media_library')->whereIn('disk', config('king-mcp.public_media_disks')), $actor, 'media');
    }

    private function publicMedia(Media $media, McpActor $actor): bool
    {
        return $actor->has('media:read') && $actor->mayRead('media', (int) $media->id) && $media->collection_name === 'media_library'
            && in_array($media->disk, config('king-mcp.public_media_disks'), true)
            && Storage::disk($media->disk)->exists($media->getPathRelativeToRoot()) && $this->safeUrl($media->getUrl()) !== null;
    }

    private function searchMedia(array $input, McpActor $actor): array
    {
        $query = $this->mediaQuery($actor);
        $this->search($query, $input['query'] ?? '', ['name', 'file_name']);
        $query->where(function ($q) use ($input): void {
            $group = $input['mime_group'] ?? null;
            if ($group === null || $group === 'image') {
                $q->orWhere('mime_type', 'like', 'image/%');
            }
            if ($group === null || $group === 'video') {
                $q->orWhere('mime_type', 'like', 'video/%');
            }
            if ($group === null || $group === 'document') {
                $q->orWhere('mime_type', 'application/pdf');
            }
        });
        // Filter existence before pagination, bounded scan prevents unbounded library reads.
        $limit = $input['per_page'] ?? 20;
        $page = $input['page'] ?? 1;
        $rows = $query->orderBy('id')->limit(1001)->get();
        $public = $rows->take(1000)->filter(fn ($m) => $this->publicMedia($m, $actor))->values();

        return [...$this->listing($public->slice(($page - 1) * $limit, $limit)->map(fn ($m) => $this->mediaDto($m))->values()->all(), $page, $limit, $public->count() > $page * $limit),
            'diagnostics' => $rows->count() > 1000 ? [$this->diagnostic('search_scan_limit_narrow_query', 'query')] : []];
    }

    private function media(int $id, McpActor $actor): array
    {
        $media = $this->mediaQuery($actor)->findOrFail($id);
        if (! $this->publicMedia($media, $actor) || ! (str_starts_with($media->mime_type ?? '', 'image/') || str_starts_with($media->mime_type ?? '', 'video/') || $media->mime_type === 'application/pdf')) {
            throw new NotFoundHttpException;
        }

        return $this->mediaDto($media);
    }

    private function mediaDto(Media $media): array
    {
        return ['id' => $media->id, 'asset_key' => $media->asset_key, 'title' => $media->displayTitle(), 'url' => $this->safeUrl($media->getUrl()),
            'mime_type' => $media->mime_type, 'size' => $media->size, 'alt' => $media->altText(), 'dimensions' => $media->imageDimensions(), 'public_reusable' => true];
    }

    private function actionTargets(array $input, McpActor $actor): array
    {
        $types = [];
        foreach (app(ActionTargetRegistry::class)->all() as $definition) {
            if (isset($input['type']) && $input['type'] !== $definition->key) {
                continue;
            }
            $types[] = ['key' => $definition->key, 'reference_based' => $definition->referenceBased,
                'allowed_displays' => $definition->key === 'form' ? array_column(FormDisplay::cases(), 'value') : []];
        }

        return ['types' => $types, 'targets' => $this->links([...$input, 'target_key' => $input['type'] ?? null], $actor, true)];
    }

    private function links(array $input, McpActor $actor, bool $includeForms = false): array
    {
        $requested = $input['target_key'] ?? null;
        $page = $input['page'] ?? 1;
        $limit = $input['per_page'] ?? 20;
        $rows = [];
        $diagnostics = [];
        // Stable key + source order pagination; capped source scans are explicit.
        foreach (app(InternalLinkSearchRegistry::class)->all() as $key => $source) {
            if (($requested !== null && $requested !== $key) || ! $source->isAvailable() || ! $source instanceof BrowsesInternalLinkTargets
                || $includeForms && ! app(ActionTargetRegistry::class)->has($key)) {
                continue;
            }
            for ($n = 1; $n <= 20; $n++) {
                $results = $source->browse($input['query'] ?? '', $n, 50);
                foreach ($results->items() as $row) {
                    if ($actor->mayRead($key, (int) $row['reference_id']) && ($key !== 'page' || $actor->mayRead('pages', (int) $row['reference_id']))
                        && ($key !== 'post' || $actor->mayRead('posts', (int) $row['reference_id'])) && ! empty($row['selectable'])) {
                        $rows[] = ['target_key' => $key, 'reference_id' => (int) $row['reference_id'], 'title' => $row['title'], 'url' => $this->safeUrl($row['url']), 'subtitle' => $row['subtitle'] ?? null];
                    }
                }
                if (! $results->hasMorePages()) {
                    break;
                }
                if ($n === 20) {
                    $diagnostics[] = $this->diagnostic('target_scan_limit_narrow_query', 'query');
                }
            }
        }
        if ($includeForms && ($requested === null || $requested === 'form') && app(ActionTargetRegistry::class)->has('form')) {
            $forms = $this->policy->constrain(Form::query()->published(), $actor, 'form');
            $this->search($forms, $input['query'] ?? '', ['name', 'slug']);
            $forms = $forms->orderBy('id')->limit(1001)->get(['id', 'name', 'slug']);
            if ($forms->count() > 1000) {
                $diagnostics[] = $this->diagnostic('target_scan_limit_narrow_query', 'query');
            }
            foreach ($forms->take(1000) as $form) {
                $resolved = app(RuntimeActionResolver::class)->resolve(ActionDestination::fromArray(['type' => 'form', 'reference_id' => $form->id, 'display' => 'page']), new ResolutionContext);
                if ($resolved->url) {
                    $rows[] = ['target_key' => 'form', 'reference_id' => $form->id, 'title' => $form->name, 'url' => $this->safeUrl($resolved->url), 'subtitle' => $form->slug];
                }
            }
        }
        usort($rows, fn ($a, $b) => [$a['target_key'], $a['reference_id']] <=> [$b['target_key'], $b['reference_id']]);

        return [...$this->listing(array_slice($rows, ($page - 1) * $limit, $limit), $page, $limit, count($rows) > $page * $limit), 'diagnostics' => $diagnostics];
    }

    private function search(Builder $query, string $term, array $columns): void
    {
        if ($term === '') {
            return;
        }
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
        $query->where(function ($q) use ($columns, $pattern): void {
            foreach ($columns as $column) {
                $q->orWhereRaw($column." LIKE ? ESCAPE '!'", [$pattern]);
            }
        });
    }

    private function listing(array $items, int $page, int $limit, bool $more): array
    {
        return ['items' => array_values($items), 'page' => $page, 'per_page' => $limit, 'has_more' => $more];
    }

    private function diagnostic(string $code, string $path): array
    {
        return ['severity' => 'warning', 'code' => $code, 'path' => $path, 'message' => $code];
    }

    private function safeUrl(?string $url): ?string
    {
        return is_string($url) && ! preg_match('/[\x00-\x20\x7f]/', $url) && (str_starts_with($url, '/') && ! str_starts_with($url, '//') || preg_match('~^https?://~i', $url)) ? $url : null;
    }
}
