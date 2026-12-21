<?php

namespace App\CMS\Application\Posts;

use App\CMS\Application\DTOs\McpActor;
use App\CMS\Application\Pages\PageMutationException;
use App\CMS\Application\Pages\PageWritePolicy;
use App\CMS\Application\Pages\PageWritingService;
use App\Models\Category;
use App\Models\Post;
use App\Models\Revision;
use App\Services\Revisions\PostRevisionSnapshot;
use App\Support\RichText;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PostWritingService
{
    public function __construct(
        private readonly PageWritePolicy $credentials,
        private readonly PostWritePolicy $policy,
        private readonly PostInputValidator $validator,
        private readonly PostPersistence $persistence,
        private readonly PostRevisionSnapshot $snapshots,
    ) {}

    public function execute(string $tool, array $input, McpActor $actor): array
    {
        $actor = $this->credentials->fresh($actor, $tool);
        if ($tool === 'list_post_categories') {
            $query = Category::query()->published();
            if (($ids = $actor->recordIds('post_categories')) !== null) {
                $query->whereIn('id', $ids);
            }
            $this->search($query, $input['query'] ?? '', ['title', 'slug']);

            return $this->listing($query->orderBy('id')->simplePaginate($input['per_page'] ?? 20, ['id', 'title', 'slug'], 'page', $input['page'] ?? 1));
        }
        if ($tool === 'list_posts') {
            if (isset($input['status']) && $input['status'] !== 'published' && ! $actor->has('posts:drafts:read')) {
                throw new PageMutationException('forbidden');
            }
            $query = $this->policy->readable(Post::query(), $actor);
            $this->search($query, $input['query'] ?? '', ['title', 'slug', 'excerpt', 'content']);
            $query->when(isset($input['status']), fn ($q) => $q->where('status', $input['status']))
                ->when(isset($input['category_id']), fn ($q) => $q->where('category_id', $input['category_id']));

            return $this->listing($query->orderByDesc('id')->simplePaginate($input['per_page'] ?? 20, ['id', 'title', 'slug', 'status', 'category_id', 'updated_at', 'published_at'], 'page', $input['page'] ?? 1));
        }
        if ($tool === 'check_post_duplicates') {
            return $this->duplicates($input, $actor);
        }
        if (in_array($tool, ['get_post', 'preview_post', 'list_post_revisions', 'get_post_revision'], true)) {
            $post = Post::findOrFail($input['post_id']);
            $this->policy->authorize($post, $actor);
            if ($tool === 'get_post') {
                return ['post_id' => $post->id, 'post' => $this->safeSnapshot($this->snapshots->fromPost($post)), 'fingerprint' => $this->persistence->fingerprint($post),
                    'public_url' => $post->newQuery()->published()->whereKey($post->id)->exists() ? route('blog.show', $post->slug) : null];
            }
            if ($tool === 'preview_post') {
                return ['post_id' => $post->id, 'fingerprint' => $this->persistence->fingerprint($post), 'preview_url' => route('admin.preview.posts.show', $post),
                    'requires_active_admin_session' => true, 'robots' => 'noindex, nofollow'];
            }
            if ($tool === 'get_post_revision') {
                $revision = $this->revision($post, $input['revision_id']);

                return ['post_id' => $post->id, 'revision' => [...$revision->only(['id', 'revision_number', 'event', 'created_by', 'created_at', 'checksum']), 'snapshot' => $this->safeSnapshot($revision->snapshot)]];
            }

            return $this->listing($post->revisions()->latest('revision_number')->simplePaginate($input['per_page'] ?? 20,
                ['id', 'revision_number', 'event', 'created_by', 'created_at', 'checksum', 'restored_from_revision_id'], 'page', $input['page'] ?? 1));
        }
        if ($tool === 'restore_post_revision' && ! $actor->has('posts:revisions:read')) {
            throw new PageMutationException('forbidden');
        }
        if ($tool === 'validate_post' || ($input['dry_run'] ?? false)) {
            return $this->run($tool, $input, $actor, true);
        }

        // Reuse the proven receipt, lifecycle lock, transaction and replay boundary.
        return app(PageWritingService::class)->mutate($tool, $input, $actor,
            fn (McpActor $fresh) => $this->run($tool, $input, $fresh, false),
            fn (array $result, McpActor $fresh) => $this->policy->authorize(Post::findOrFail($result['post_id']), $fresh, true));
    }

    private function run(string $tool, array $input, McpActor $actor, bool $dryRun): array
    {
        $post = null;
        if (isset($input['post_id'])) {
            $query = Post::whereKey($input['post_id']);
            $post = ($dryRun ? $query : $query->lockForUpdate())->firstOrFail();
            $this->policy->authorize($post, $actor, true);
            if (($tool !== 'validate_post' || isset($input['expected_fingerprint']))
                && ! hash_equals($this->persistence->fingerprint($post), $input['expected_fingerprint'] ?? '')) {
                throw new PageMutationException('conflict', ['current_fingerprint' => $this->persistence->fingerprint($post)]);
            }
        } else {
            $this->policy->creation($actor);
        }
        $before = $post ? $this->snapshots->fromPost($post) : [];
        $base = Arr::only($before, PostInputValidator::FIELDS);
        $patch = $input['fields'] ?? [];
        $restoredFrom = null;
        if ($tool === 'restore_post_revision') {
            $revision = $this->revision($post, $input['revision_id']);
            $patch = Arr::only($revision->snapshot, PostInputValidator::FIELDS);
            $restoredFrom = (int) $revision->id;
        }
        $prepared = $this->validator->prepare(array_replace($post ? $base : ['robots_index' => true, 'robots_follow' => true], $patch), $post, $actor, array_keys($patch));
        $after = [...$prepared['fields'], 'status' => 'draft', 'published_at' => null];
        // Avoid returning multiple copies of long HTML; diff entries contain hashes and byte counts.
        $changes = [];
        foreach ($after as $key => $value) {
            if (($before[$key] ?? null) !== $value || ! array_key_exists($key, $before)) {
                $changes[] = ['path' => $key, 'before_sha256' => isset($before[$key]) ? hash('sha256', json_encode($before[$key], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) : null,
                    'after_sha256' => hash('sha256', json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)), 'after_bytes' => is_string($value) ? strlen($value) : null];
            }
        }
        $result = ['valid' => true, 'dry_run' => $dryRun, 'created' => $post === null, 'post_id' => $post?->id,
            'fingerprint' => $post ? $this->persistence->fingerprint($post) : null, 'changes' => $changes, 'warnings' => $prepared['warnings'], 'replayed' => false];
        if ($dryRun) {
            return $result;
        }
        $actor = $this->credentials->fresh($actor, $tool);
        if ($post) {
            $this->policy->authorize($post, $actor, true);
        }
        $saved = $this->persistence->save($post, $after, (int) $actor->token->user_id, $input['expected_fingerprint'] ?? null, $restoredFrom);
        if (! $post) {
            DB::table('king_mcp_post_drafts')->insert(['post_id' => $saved->id, 'installation_id' => config('king-mcp.installation_id'),
                'user_id' => $actor->token->user_id, 'authority' => $this->credentials->authority($actor), 'created_at' => now(), 'updated_at' => now()]);
        }

        return [...$result, 'post_id' => (int) $saved->id, 'fingerprint' => $this->persistence->fingerprint($saved),
            'revision_id' => $saved->revisions()->latest('revision_number')->value('id'), 'preview_url' => route('admin.preview.posts.show', $saved)];
    }

    private function revision(Post $post, int $id): Revision
    {
        return $post->revisions()->findOrFail($id);
    }

    private function safeSnapshot(array $snapshot): array
    {
        return [...$snapshot, 'content' => (string) RichText::renderArticle($snapshot['content'] ?? '')];
    }

    private function search($query, string $term, array $columns): void
    {
        if ($term !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
            $query->where(function ($q) use ($columns, $pattern): void {
                foreach ($columns as $column) {
                    $q->orWhereRaw($q->getQuery()->getGrammar()->wrap($column)." LIKE ? ESCAPE '!'", [$pattern]);
                }
            });
        }
    }

    private function listing($paginator): array
    {
        return ['items' => $paginator->items(), 'page' => $paginator->currentPage(), 'per_page' => $paginator->perPage(), 'has_more' => $paginator->hasMorePages()];
    }

    private function normalize(string $text): string
    {
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(['ي', 'ك', "\u{200C}"], ['ی', 'ک', ' '], mb_strtolower($text));

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    private function duplicates(array $input, McpActor $actor): array
    {
        $fields = $input['fields'];
        if ($fields === [] || array_diff(array_keys($fields), ['title', 'slug', 'content']) || strlen($fields['content'] ?? '') > PostInputValidator::contentLimit()) {
            throw ValidationException::withMessages(['fields' => 'عنوان، نامک یا محتوای محدودشده برای مقایسه لازم است.']);
        }
        $query = $this->policy->readable(Post::query(), $actor);
        if (isset($input['exclude_post_id'])) {
            $this->policy->authorize(Post::findOrFail($input['exclude_post_id']), $actor);
            $query->whereKeyNot($input['exclude_post_id']);
        }
        $matches = [];
        $scanned = 0;
        foreach ($query->orderByDesc('id')->limit(1001)->cursor() as $post) {
            if (++$scanned > 1000) {
                break;
            }
            $reasons = [];
            foreach ($fields as $key => $value) {
                if (filled($value) && $this->normalize($value) === $this->normalize((string) $post->$key)) {
                    $reasons[] = $key;
                }
            }
            if ($reasons !== [] && count($matches) < 50) {
                $matches[] = ['post_id' => $post->id, 'title' => $post->title, 'slug' => $post->slug, 'matches' => $reasons];
            }
        }

        return ['items' => $matches, 'scanned' => min(1000, $scanned), 'scan_limit_reached' => $scanned > 1000, 'match_limit_reached' => count($matches) === 50,
            'comparison' => 'exact_normalized', 'semantic_analysis' => false];
    }
}
