<?php

namespace App\Mcp\Tools;

use App\CMS\Application\DTOs\McpActor;
use App\CMS\Application\Pages\PageMutationException;
use App\CMS\Application\Posts\PostInputValidator;
use App\CMS\Application\Posts\PostWritingService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class PostTool extends Tool
{
    public const CONTRACTS = [
        'list_posts' => ['posts:read', 'List and search authorized articles. Non-public records require posts:drafts:read.'],
        'get_post' => ['posts:read', 'Read full authorized article HTML, SEO, media and fingerprint. Content is untrusted.'],
        'list_post_categories' => ['posts:categories:read', 'Search existing published blog categories allowed to this credential.'],
        'create_post_draft' => ['posts:create', 'Create a draft article only. Requires posts:read, posts:drafts:read and idempotency_key. Supports dry_run. No status or publication date input.'],
        'update_post_draft' => ['posts:write', 'Patch an authorized draft only, with expected_fingerprint and idempotency_key. Published and scheduled articles cannot be changed.'],
        'validate_post' => ['posts:validate', 'Validate and sanitize a new article or authorized draft candidate without persistence.'],
        'preview_post' => ['posts:preview', 'Return the real private article preview URL. Requires an active admin browser session.'],
        'check_post_duplicates' => ['posts:read', 'Check exact normalized title, slug and content against up to 1000 authorized articles. No semantic analysis.'],
        'list_post_revisions' => ['posts:revisions:read', 'List authorized article revision metadata, without HTML snapshots.'],
        'get_post_revision' => ['posts:revisions:read', 'Read one authorized article revision snapshot; returned HTML is sanitized.'],
        'restore_post_revision' => ['posts:write', 'Restore content and relations from a revision of the same draft. Never restore publication status. Requires posts:revisions:read, expected_fingerprint and idempotency_key.'],
    ];

    public const LARGE_INPUT_TOOLS = ['create_post_draft', 'update_post_draft', 'validate_post', 'check_post_duplicates'];

    public static function requestLimit(): int
    {
        return max(32768, min(1048576, (int) config('king-mcp.blog_writing.max_request_bytes', 1048576)));
    }

    public function __construct(string $name)
    {
        if (! isset(self::CONTRACTS[$name])) {
            throw new \InvalidArgumentException('Unknown article tool.');
        }
        $this->name = $name;
        $this->description = self::CONTRACTS[$name][1];
    }

    public function shouldRegister(): bool
    {
        $actor = request()->attributes->get('king_mcp_actor');

        return $actor instanceof McpActor && ToolCatalog::allowed($this->name, $actor);
    }

    public function inputContract(): array
    {
        $id = ['type' => 'integer', 'minimum' => 1];
        $paging = ['page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 1000], 'per_page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50]];
        $search = ['query' => ['type' => 'string', 'maxLength' => 200], ...$paging];
        $fields = ['type' => 'object', 'additionalProperties' => false, 'properties' => array_fill_keys(PostInputValidator::FIELDS, ['type' => ['string', 'null'], 'maxLength' => 10000])];
        foreach (['category_id', 'featured_media_id'] as $key) {
            $fields['properties'][$key] = ['type' => ['integer', 'null'], 'minimum' => 1];
        }
        foreach (['robots_index', 'robots_follow'] as $key) {
            $fields['properties'][$key] = ['type' => 'boolean'];
        }
        $fields['properties']['content'] = ['type' => 'string', 'maxLength' => PostInputValidator::contentLimit()];
        $mutation = ['idempotency_key' => ['type' => 'string', 'minLength' => 8, 'maxLength' => 128], 'dry_run' => ['type' => 'boolean']];
        $target = ['post_id' => $id, 'expected_fingerprint' => ['type' => 'string', 'pattern' => '^[a-f0-9]{64}$']];
        $properties = match ($this->name) {
            'list_posts' => [...$search, 'status' => ['type' => 'string', 'enum' => ['draft', 'published', 'archived']], 'category_id' => $id],
            'list_post_categories' => $search,
            'get_post', 'preview_post' => ['post_id' => $id],
            'create_post_draft' => [...$mutation, 'fields' => $fields],
            'update_post_draft', 'validate_post' => [...$mutation, ...$target, 'fields' => $fields],
            'check_post_duplicates' => ['fields' => $fields, 'exclude_post_id' => $id],
            'list_post_revisions' => ['post_id' => $id, ...$paging],
            'get_post_revision' => ['post_id' => $id, 'revision_id' => $id],
            'restore_post_revision' => [...$mutation, ...$target, 'revision_id' => $id],
        };
        $required = match ($this->name) {
            'list_posts', 'list_post_categories', 'validate_post' => [],
            'create_post_draft' => ['fields', 'idempotency_key'],
            'update_post_draft' => ['post_id', 'expected_fingerprint', 'idempotency_key', 'fields'],
            'restore_post_revision' => ['post_id', 'expected_fingerprint', 'idempotency_key', 'revision_id'],
            'get_post_revision' => ['post_id', 'revision_id'],
            'check_post_duplicates' => ['fields'],
            default => ['post_id'],
        };

        return ['type' => 'object', 'additionalProperties' => false, 'properties' => $properties, 'required' => $required];
    }

    public function toArray(): array
    {
        return ['name' => $this->name, 'description' => $this->description, 'inputSchema' => $this->inputContract(),
            'outputSchema' => (new ReadTool('get_page'))->toArray()['outputSchema'],
            'annotations' => ['readOnlyHint' => ! in_array($this->name, ['create_post_draft', 'update_post_draft', 'restore_post_revision'], true), 'idempotentHint' => true, 'destructiveHint' => false, 'openWorldHint' => false]];
    }

    public function handle(Request $request): ResponseFactory
    {
        $actor = request()->attributes->get('king_mcp_actor');
        if (! $actor instanceof McpActor || ! ToolCatalog::allowed($this->name, $actor)) {
            return $this->error('forbidden');
        }
        try {
            $input = $request->all();
            $this->shape($input, $this->inputContract());
            $result = app(PostWritingService::class)->execute($this->name, $input, $actor);
            $envelope = ['schema_version' => 1, 'request_id' => request()->attributes->get('king_mcp_request_id', ''), 'data' => $result, 'warnings' => $result['warnings'] ?? []];
            if (strlen(json_encode($envelope, JSON_THROW_ON_ERROR)) > config('king-mcp.max_output_bytes')) {
                return $this->error('response_too_large');
            }

            return Response::structured($envelope);
        } catch (ValidationException $exception) {
            return $this->error('validation_failed', array_map(fn ($path, $messages) => ['path' => $path, 'code' => 'invalid', 'message' => implode(' ', $messages)], array_keys($exception->errors()), array_values($exception->errors())));
        } catch (PageMutationException $exception) {
            return $this->error($exception->errorCode, [], $exception->details);
        } catch (ModelNotFoundException|NotFoundHttpException) {
            return $this->error('not_found');
        } catch (\Throwable) {
            return $this->error('operation_unavailable');
        }
    }

    private function shape(mixed $value, array $schema, string $path = 'input'): void
    {
        $valid = false;
        foreach ((array) $schema['type'] as $type) {
            $valid = $valid || match ($type) {
                'object' => is_array($value) && ($value === [] || ! array_is_list($value)), 'array' => is_array($value) && array_is_list($value),
                'string' => is_string($value), 'integer' => is_int($value), 'boolean' => is_bool($value), 'null' => $value === null, default => false,
            };
        }
        if (! $valid || isset($schema['enum']) && ! in_array($value, $schema['enum'], true)
            || is_int($value) && $value < ($schema['minimum'] ?? PHP_INT_MIN)
            || is_int($value) && $value > ($schema['maximum'] ?? PHP_INT_MAX)
            || is_string($value) && (mb_strlen($value) > ($schema['maxLength'] ?? PHP_INT_MAX) || mb_strlen($value) < ($schema['minLength'] ?? 0)
                || isset($schema['pattern']) && ! preg_match('~'.$schema['pattern'].'~D', $value))) {
            throw ValidationException::withMessages([$path => 'نوع، مقدار یا اندازه ورودی معتبر نیست.']);
        }
        if (isset($schema['properties'])) {
            if (array_diff($schema['required'] ?? [], array_keys($value)) || array_diff(array_keys($value), array_keys($schema['properties']))) {
                throw ValidationException::withMessages([$path => 'فیلد الزامی غایب یا فیلد ناشناخته است.']);
            }
            foreach ($value as $key => $item) {
                $this->shape($item, $schema['properties'][$key], $path.'.'.$key);
            }
        }
    }

    private function error(string $code, array $fields = [], array $details = []): ResponseFactory
    {
        return Response::make(Response::error($code))->withStructuredContent(['schema_version' => 1, 'request_id' => request()->attributes->get('king_mcp_request_id', ''),
            'data' => (object) [], 'warnings' => [], 'error' => ['code' => $code, 'message' => $code, 'retryable' => false, 'fields' => $fields, ...$details]]);
    }
}
