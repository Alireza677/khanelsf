<?php

namespace App\Mcp\Tools;

use App\CMS\Application\DTOs\McpActor;
use App\CMS\Application\Pages\PageInputValidator;
use App\CMS\Application\Pages\PageMutationException;
use App\CMS\Application\Pages\PageSpecialReferences;
use App\CMS\Application\Pages\PageWritingService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class PageTool extends Tool
{
    public const CONTRACTS = [
        'get_template' => ['templates:read', 'Read an authorized service_index Template, including persisted blocks and fingerprint. Omit template_id to resolve the actual active archive Template.'],
        'update_template' => ['templates:write', 'Apply stable-ID block operations to a service archive draft. Published Templates fork into a non-default draft; no publication or activation. Same operations, idempotency and conflict contract as update_page.'],
        'validate_template' => ['templates:validate', 'Validate a service archive Template candidate without saving.'],
        'preview_template' => ['templates:preview', 'Return the real authenticated admin Template preview URL; no public capability.'],
        'create_page' => ['pages:create', 'Create an unpublished Page with validated blocks. Requires idempotency_key; dry_run returns changes without persistence.'],
        'update_page' => ['pages:write', 'Atomically patch metadata and block operations by stable IDs. Requires expected_fingerprint and idempotency_key. Published Pages are copied to a distinct draft, never published. restore_revision_id restores a draft revision.'],
        'add_block' => ['pages:write', 'Add a validated block to a draft. after_block_id omitted appends; null prepends.'],
        'update_block' => ['pages:write', 'Patch block data by stable block_id. Repeater arrays replace their collection. Legacy conversion requires explicit upgrade_legacy.'],
        'remove_block' => ['pages:write', 'Remove exactly one stable block_id from a draft. Revision history retains the previous document.'],
        'reorder_blocks' => ['pages:write', 'Reorder a draft using a complete unique permutation of stable block_ids.'],
        'validate_page' => ['pages:validate', 'Validate a supplied Page candidate or an authorized existing Page without saving. Descriptive expression trees are never executed.'],
        'preview_page' => ['pages:preview', 'Return the real King admin preview URL. Requires an active administrator browser session; no public preview capability is issued.'],
        'list_page_references' => ['references:read', 'Discover fixed public record choices missing from media/action tools, subject to record grants.'],
    ];

    public function __construct(string $toolName)
    {
        if (! isset(self::CONTRACTS[$toolName])) {
            throw new \InvalidArgumentException('Unknown page tool.');
        }
        $this->name = $toolName;
        $this->description = self::CONTRACTS[$toolName][1];
    }

    public function shouldRegister(): bool
    {
        $actor = request()->attributes->get('king_mcp_actor');

        return $actor instanceof McpActor && ToolCatalog::allowed($this->name, $actor);
    }

    public function toArray(): array
    {
        return ['name' => $this->name, 'description' => $this->description, 'inputSchema' => $this->inputContract(),
            'outputSchema' => (new ReadTool('get_page'))->toArray()['outputSchema'],
            'annotations' => ['readOnlyHint' => in_array($this->name, ['validate_page', 'preview_page', 'list_page_references', 'get_template', 'validate_template', 'preview_template'], true),
                'destructiveHint' => $this->name === 'remove_block', 'idempotentHint' => true, 'openWorldHint' => false]];
    }

    public function inputContract(): array
    {
        $id = ['type' => 'integer', 'minimum' => 1];
        $ulid = ['type' => 'string', 'pattern' => '^[0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25}$'];
        $block = ['type' => 'object', 'required' => ['type', 'data'], 'additionalProperties' => false, 'properties' => ['type' => ['type' => 'string', 'maxLength' => 100], 'data' => ['type' => 'object']]];
        $fields = ['type' => 'object', 'additionalProperties' => false, 'properties' => array_fill_keys(PageInputValidator::FIELDS, ['type' => ['string', 'null']])];
        foreach (['robots_index', 'robots_follow'] as $key) {
            $fields['properties'][$key] = ['type' => 'boolean'];
        }
        $mutation = ['idempotency_key' => ['type' => 'string', 'minLength' => 8, 'maxLength' => 128], 'dry_run' => ['type' => 'boolean', 'default' => false]];
        $target = ['page_id' => $id, 'expected_fingerprint' => ['type' => 'string', 'pattern' => '^[a-f0-9]{64}$']];
        $operations = ['type' => 'array', 'maxItems' => 50, 'items' => ['type' => 'object', 'required' => ['op'], 'additionalProperties' => false,
            'properties' => ['op' => ['type' => 'string', 'enum' => ['add', 'update', 'remove', 'reorder', 'assign_block_ids']], 'block' => $block,
                'block_id' => $ulid, 'data' => ['type' => 'object'], 'after_block_id' => ['type' => ['string', 'null']], 'block_ids' => ['type' => 'array', 'maxItems' => 100, 'items' => $ulid], 'upgrade_legacy' => ['type' => 'boolean']]]];
        $templateTarget = ['template_id' => $id, 'expected_fingerprint' => ['type' => 'string', 'pattern' => '^[a-f0-9]{64}$']];
        $properties = match ($this->name) {
            'get_template' => ['template_id' => $id, 'target' => ['type' => 'string', 'enum' => ['service_index']]],
            'update_template' => [...$mutation, ...$templateTarget, 'operations' => $operations, 'restore_revision_id' => $id],
            'validate_template' => [...$templateTarget, 'operations' => $operations],
            'preview_template' => ['template_id' => $id],
            'create_page' => [...$mutation, 'fields' => $fields, 'blocks' => ['type' => 'array', 'maxItems' => 100, 'items' => $block]],
            'update_page' => [...$mutation, ...$target, 'fields' => $fields, 'operations' => $operations, 'restore_revision_id' => $id],
            'add_block' => [...$mutation, ...$target, 'block' => $block, 'after_block_id' => ['type' => ['string', 'null']]],
            'update_block' => [...$mutation, ...$target, 'block_id' => $ulid, 'data' => ['type' => 'object'], 'upgrade_legacy' => ['type' => 'boolean']],
            'remove_block' => [...$mutation, ...$target, 'block_id' => $ulid],
            'reorder_blocks' => [...$mutation, ...$target, 'block_ids' => ['type' => 'array', 'maxItems' => 100, 'items' => $ulid]],
            'validate_page' => [...$target, 'fields' => $fields, 'blocks' => ['type' => 'array', 'maxItems' => 100, 'items' => $block], 'operations' => $operations],
            'preview_page' => ['page_id' => $id],
            'list_page_references' => ['kind' => ['type' => 'string', 'enum' => PageSpecialReferences::KINDS], 'query' => ['type' => 'string', 'maxLength' => 200], 'page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 1000], 'per_page' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50]],
        };
        $required = match ($this->name) {
            'get_template' => [], 'update_template' => ['template_id', 'expected_fingerprint'], 'validate_template', 'preview_template' => ['template_id'],
            'create_page' => ['fields'], 'validate_page' => [], 'preview_page' => ['page_id'], 'list_page_references' => ['kind'],
            'add_block' => ['page_id', 'expected_fingerprint', 'block'], 'update_block' => ['page_id', 'expected_fingerprint', 'block_id', 'data'],
            'remove_block' => ['page_id', 'expected_fingerprint', 'block_id'], 'reorder_blocks' => ['page_id', 'expected_fingerprint', 'block_ids'],
            default => ['page_id', 'expected_fingerprint'],
        };

        return ['type' => 'object', 'additionalProperties' => false, 'properties' => $properties, 'required' => $required];
    }

    public function handle(Request $request): ResponseFactory
    {
        $actor = request()->attributes->get('king_mcp_actor');
        if (! $actor instanceof McpActor || ! ToolCatalog::allowed($this->name, $actor)) {
            return $this->error('forbidden');
        }
        try {
            $input = $request->all();
            $this->shape($input, $this->inputContract(), '');
            $result = str_ends_with($this->name, '_template')
                ? app(\App\CMS\Application\Pages\TemplateWritingService::class)->execute($this->name, $input, $actor)
                : app(PageWritingService::class)->execute($this->name, $input, $actor);
            $envelope = ['schema_version' => 1, 'request_id' => request()->attributes->get('king_mcp_request_id', ''), 'data' => $result, 'warnings' => []];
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

    /** JSON shape checks only. Block validation uses the existing editor, never schema expressions. */
    private function shape(mixed $value, array $schema, string $path): void
    {
        $valid = false;
        foreach ((array) ($schema['type'] ?? []) as $type) {
            $valid = $valid || match ($type) {
                'object' => is_array($value) && ($value === [] || ! array_is_list($value)), 'array' => is_array($value) && array_is_list($value),
                'integer' => is_int($value), 'boolean' => is_bool($value), 'string' => is_string($value), 'null' => $value === null, default => false,
            };
        }
        if (! $valid || isset($schema['enum']) && ! in_array($value, $schema['enum'], true)
            || is_int($value) && ($value < ($schema['minimum'] ?? PHP_INT_MIN) || $value > ($schema['maximum'] ?? PHP_INT_MAX))
            || is_string($value) && (mb_strlen($value) < ($schema['minLength'] ?? 0) || mb_strlen($value) > ($schema['maxLength'] ?? PHP_INT_MAX)
                || isset($schema['pattern']) && ! preg_match('~'.$schema['pattern'].'~D', $value))
            || is_array($value) && isset($schema['maxItems']) && count($value) > $schema['maxItems']) {
            throw ValidationException::withMessages([$path ?: 'input' => 'نوع، مقدار یا اندازه ورودی معتبر نیست.']);
        }
        if (! is_array($value)) {
            return;
        }
        if (isset($schema['properties'])) {
            if (array_diff($schema['required'] ?? [], array_keys($value)) || ($schema['additionalProperties'] ?? true) === false && array_diff(array_keys($value), array_keys($schema['properties']))) {
                throw ValidationException::withMessages([$path ?: 'input' => 'فیلد الزامی غایب یا فیلد ناشناخته وجود دارد.']);
            }
            foreach ($value as $key => $item) {
                if (isset($schema['properties'][$key])) {
                    $this->shape($item, $schema['properties'][$key], ltrim($path.'.'.$key, '.'));
                }
            }
        } elseif (isset($schema['items'])) {
            foreach ($value as $index => $item) {
                $this->shape($item, $schema['items'], $path.'.'.$index);
            }
        }
    }

    private function error(string $code, array $fields = [], array $details = []): ResponseFactory
    {
        return Response::make(Response::error($code))->withStructuredContent(['schema_version' => 1, 'request_id' => request()->attributes->get('king_mcp_request_id', ''),
            'data' => (object) [], 'warnings' => [], 'error' => ['code' => $code, 'message' => $code, 'retryable' => false, 'fields' => $fields, ...$details]]);
    }
}
