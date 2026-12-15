<?php

namespace App\CMS\Application\Pages;

use App\CMS\Application\DTOs\McpActor;
use App\CMS\Blocks\BlockEditorSaveManager;
use App\CMS\Blocks\BlockRegistry;
use App\CMS\Capabilities\BlockCapabilityCatalog;
use App\CMS\Capabilities\EditorBlockSchemaReader;
use App\CMS\Capabilities\EditorSchemaHost;
use App\Filament\Resources\PageResource;
use App\Models\Page;
use App\Support\AdminLoginPath;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class PageInputValidator
{
    public const FIELDS = ['title', 'slug', 'content', 'template', 'seo_title', 'seo_description', 'seo_image', 'seo_keywords', 'robots_index', 'robots_follow'];

    public function __construct(private readonly BlockCapabilityCatalog $catalog, private readonly BlockRegistry $registry, private readonly PageReferenceValidator $references) {}

    public static function merge(array $base, array $patch): array
    {
        foreach ($patch as $key => $value) {
            $base[$key] = is_array($value) && ! array_is_list($value) && is_array($base[$key] ?? null)
                ? self::merge($base[$key], $value) : $value;
        }

        return $base;
    }

    public function page(array $data, ?Page $record, McpActor $actor, array $changedKeys): void
    {
        $this->keys($data, self::FIELDS, 'fields');
        if (isset($data['slug']) && (! $record || $record->slug !== $data['slug'])) {
            if (! preg_match('/^[\pL\pN][\pL\pN_-]*$/uD', $data['slug'])) {
                $this->fail('fields.slug', 'نامک باید یک بخش معتبر URL و بدون فاصله باشد.');
            }
            $loginPath = app(AdminLoginPath::class)->current();
            foreach (app('router')->getRoutes() as $route) {
                if ((in_array('GET', $route->methods(), true) && trim($route->uri(), '/') === $data['slug']) || $data['slug'] === $loginPath) {
                    $this->fail('fields.slug', 'این مسیر توسط برنامه رزرو شده است.');
                }
            }
        }
        foreach (array_intersect_key($data, array_flip($changedKeys)) as $key => $value) {
            if ($value !== null && (in_array($key, ['robots_index', 'robots_follow'], true) ? ! is_bool($value) : ! is_string($value))) {
                $this->fail('fields.'.$key, 'نوع مقدار با قرارداد صفحه سازگار نیست.');
            }
            if ($key === 'content' && is_string($value)) {
                $this->html($value, 'fields.content', $actor);
            }
            if ($key === 'seo_image' && filled($value)) {
                $this->references->url($value, $actor, 'fields.seo_image');
            }
        }
        $host = new EditorSchemaHost;
        $source = PageResource::form(Form::make($host));
        $checked = array_unique([...$changedKeys, 'title', 'slug', 'template']);
        $fields = array_values(array_filter($source->getFlatComponents(withHidden: true), fn ($component) => $component instanceof Field && in_array($component->getName(), $checked, true)));
        $form = Form::make($host)->statePath('data')->model($record ?? Page::class)->schema(array_map(fn ($field) => $field->getClone(), $fields));
        $form->fill($data);
        try {
            $this->selectOptions($form);
            $form->getState();
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages($this->paths($exception->errors(), 'fields'));
        }
    }

    public function block(array $block, McpActor $actor, array $input, string $path): array
    {
        $type = $block['type'] ?? null;
        if (! is_string($type) || ! isset($this->catalog->all()[$type]) || $type === 'custom_html') {
            $this->fail($path.'.type', 'نوع بلوک برای نوشتن پشتیبانی نمی‌شود.');
        }
        $schema = $this->catalog->schema($type, 'page', null);
        if (! $schema['eligible'] || ! $schema['render_modules_available'] || $schema['completeness'] !== 'complete') {
            $this->fail($path.'.type', 'بلوک یا ماژول آن در Page فعلی قابل استفاده نیست.');
        }
        $data = $block['data'];
        if (! is_string($data['block_id'] ?? null) || ! Str::isUlid($data['block_id'])) {
            $this->fail($path.'.data.block_id', 'شناسه پایدار غایب یا نامعتبر است؛ ابتدا assign_block_ids را بررسی کنید.');
        }
        if ($schema['version'] !== null && (! is_int($data['schema_version'] ?? null) || $data['schema_version'] !== $schema['version'])) {
            $this->fail($path.'.data.schema_version', 'نسخه نصب‌شده بلوک را به‌صورت عدد صحیح ارسال کنید.');
        }
        if (isset($data['template']) && $schema['templates'] !== [] && ! in_array($data['template'], array_column($schema['templates'], 'key'), true)) {
            $this->fail($path.'.data.template', 'قالب باید از قالب‌های واقعی Registry همان بلوک انتخاب شود.');
        }
        $descriptors = [];
        foreach ($schema['fields'] as $field) {
            if (! $field['persisted']) {
                continue;
            }
            $descriptors[$field['path']] = $field;
            foreach ($field['children'] ?? [] as $child) {
                $descriptors[$child['path']] = $child;
            }
        }
        // Only supplied paths are allowlisted; opaque pre-existing data is retained, never silently dropped.
        $this->inputShape($input, $descriptors, '', $path.'.data');
        foreach ($schema['fields'] as $field) {
            if ($field['default_resolved'] && $field['has_editor_default'] && $field['default'] !== null) {
                $this->defaults($data, explode('.', $field['path']), $field['default']);
            }
        }
        foreach ($schema['fields'] as $field) {
            $identities = [];
            foreach ($this->values($data, $field['path']) as $fieldPath => $value) {
                if ($value === null || $value === '' || $value === []) {
                    continue;
                }
                $fullPath = $path.'.data.'.$fieldPath;
                if (str_ends_with($field['path'], '.*.id')) {
                    if (! is_string($value) || ! preg_match('/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/iD', $value) || isset($identities[strtoupper($value)])) {
                        $this->fail($fullPath, 'شناسه داخلی باید ULID معتبر و یکتا باشد؛ شناسه قبلی را حفظ کنید.');
                    }
                    $identities[strtoupper($value)] = true;
                }
                if ($field['reference'] === 'action' && is_array($value) && filled($value['type'] ?? null)) {
                    $this->references->action($value, $field, $actor, $fullPath);
                } elseif ($field['reference'] === 'media_id') {
                    if (filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
                        $this->fail($fullPath, 'شناسه رسانه باید عدد صحیح مثبت باشد.');
                    }
                    $this->references->media((int) $value, $actor, $fullPath);
                } elseif (in_array($field['reference'], ['image_url', 'video_url'], true)) {
                    $binding = $field['media_binding']['id_path'] ?? null;
                    if ($binding !== null && str_contains($field['path'], '.*.')) {
                        $indices = [];
                        foreach (explode('.', $fieldPath) as $index => $segment) {
                            if ((explode('.', $field['path'])[$index] ?? null) === '*') {
                                $indices[] = $segment;
                            }
                        }
                        foreach ($indices as $index) {
                            $binding = preg_replace('/\*/', $index, $binding, 1);
                        }
                    }
                    $this->references->url((string) $value, $actor, $fullPath, $field['reference'] === 'video_url' ? 'video' : 'image', $binding ? data_get($data, $binding) : null);
                } elseif ($field['reference'] === 'form') {
                    $this->references->action(['schema_version' => 1, 'type' => 'form', 'reference_id' => $value, 'display' => 'page'], ['required' => true, 'allowed_values' => ['form']], $actor, $fullPath);
                } elseif ($field['reference'] === 'video') {
                    app(PageSpecialReferences::class)->assert('video', (int) $value, $actor, $fullPath);
                }
                if ($field['format'] === 'html') {
                    $this->html((string) $value, $fullPath, $actor);
                }
            }
        }
        if ($type === 'content_tabs' && filled(data_get($data, 'settings.default_item_id'))
            && ! in_array(data_get($data, 'settings.default_item_id'), array_column(data_get($data, 'content.items', []), 'id'), true)) {
            $this->fail($path.'.data.settings.default_item_id', 'شناسه تب فعال باید متعلق به همین مجموعه تب‌ها باشد.');
        }
        // Dynamic sources remain the block's fixed public queries. Override IDs require their own grants.
        if ($type === 'feature_grid') {
            if (filled(data_get($data, 'content.video_category_id'))) {
                app(PageSpecialReferences::class)->assert('video_category', (int) data_get($data, 'content.video_category_id'), $actor, $path.'.data.content.video_category_id');
            }
            foreach (data_get($data, 'content.dynamic_button_overrides', []) as $index => $override) {
                app(PageSpecialReferences::class)->assert(data_get($data, 'content.dynamic_source') === 'projects' ? 'project' : 'post', (int) ($override['reference_id'] ?? 0), $actor, $path.'.data.content.dynamic_button_overrides.'.$index.'.reference_id');
            }
        }
        foreach (['featured_projects' => ['project_category', 'project_category_id'], 'featured_products' => ['product_category', 'product_category_id'], 'featured_galleries' => ['project', 'project_id']] as $key => [$kind, $field]) {
            if ($type === $key && filled($data[$field] ?? null)) {
                app(PageSpecialReferences::class)->assert($kind, (int) $data[$field], $actor, $path.'.data.'.$field);
            }
        }
        if (filled($data['button_url'] ?? null)) {
            $this->references->action(['schema_version' => 1, 'type' => 'custom_url', 'value' => $data['button_url']], ['required' => false, 'allowed_values' => ['custom_url']], $actor, $path.'.data.button_url');
        }
        $components = $this->registry->has($type) ? $this->registry->find($type)->filamentSchema('page') : app(EditorBlockSchemaReader::class)->pageBlocks()[$type]->getChildComponents();
        $form = Form::make(new EditorSchemaHost)->statePath('data')->schema(array_map(fn ($field) => $field->getClone(), $components));
        // Defaults come from the real form. Caller values always take precedence.
        $form->fill();
        $defaults = $form->getRawState();
        $form->fill(self::merge($defaults, $data));
        try {
            $this->selectOptions($form);
            $validated = $form->getState();
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages($this->paths($exception->errors(), $path.'.data', $form->getRawState()));
        }
        $validated['block_id'] = $data['block_id'];
        $prepared = app(BlockEditorSaveManager::class)->prepare([['type' => $type, 'data' => $validated]], true)[0]['data'];

        return $prepared;
    }

    /** Evaluate trusted editor option providers in their real Get/container context, not AST data. */
    private function selectOptions(Form $form): void
    {
        foreach ($form->getFlatComponents(withHidden: true) as $component) {
            if (! $component instanceof Select || ($state = $component->getState()) === null || $state === '' || $state === []) {
                continue;
            }
            $keys = [];
            foreach ($component->getOptions() as $key => $label) {
                $keys = [...$keys, ...(is_array($label) ? array_keys($label) : [$key])];
            }
            foreach ($component->isMultiple() ? $state : [$state] as $value) {
                if (! in_array((string) $value, array_map('strval', $keys), true)) {
                    throw ValidationException::withMessages([$component->getStatePath() => 'گزینه در وضعیت فعلی فرم مجاز نیست.']);
                }
            }
        }
    }

    private function inputShape(array $value, array $descriptors, string $prefix, string $errorPrefix): void
    {
        foreach ($value as $key => $item) {
            if (! is_string($key) || str_contains($key, '.') || str_starts_with($key, '__')) {
                $this->fail($errorPrefix, 'کلید ناشناخته یا مسیر غیرمجاز است.');
            }
            $path = $prefix.$key;
            $field = $descriptors[$path] ?? null;
            $children = array_filter(array_keys($descriptors), fn ($candidate) => str_starts_with($candidate, $path.'.'));
            if (! $field && $children === []) {
                $this->fail($errorPrefix.'.'.$key, 'فیلد در قرارداد قابل ویرایش این بلوک نیست.');
            }
            if ($field && ! in_array($field['field_type'], ['array', 'object'], true) && is_array($item)) {
                $this->fail($errorPrefix.'.'.$key, 'این فیلد مقدار scalar می‌پذیرد.');
            }
            if ($field && $item !== null && $item !== '' && match ($field['field_type']) {
                'boolean' => ! is_bool($item), 'integer' => filter_var($item, FILTER_VALIDATE_INT) === false,
                'number' => ! is_numeric($item), 'string' => ! is_string($item),
                'array', 'object' => ! is_array($item), default => false,
            }) {
                $this->fail($errorPrefix.'.'.$key, 'نوع مقدار با قرارداد فیلد سازگار نیست.');
            }
            if ($field && $field['field_type'] !== 'object' && $field['allowed_values'] !== null && $item !== null && $item !== '' && ! $field['multiple']
                && ! in_array($item, $field['allowed_values'], true) && ! in_array((string) $item, array_map('strval', $field['allowed_values']), true)) {
                $this->fail($errorPrefix.'.'.$key, 'مقدار خارج از گزینه‌های مجاز است.');
            }
            if ($field && $field['format'] === 'color' && $item !== null && $item !== '' && (! is_string($item) || ! preg_match('/^#[a-f0-9]{3}(?:[a-f0-9]{3})?(?:[a-f0-9]{2})?$/iD', $item))) {
                $this->fail($errorPrefix.'.'.$key, 'رنگ را به‌صورت Hex معتبر ارسال کنید.');
            }
            if (is_array($item)) {
                if ($field && $field['field_type'] === 'array') {
                    if (! array_is_list($item)) {
                        $this->fail($errorPrefix.'.'.$key, 'Repeater یا انتخاب چندتایی باید آرایه مرتب باشد.');
                    }
                    foreach ($item as $index => $row) {
                        if ($field['multiple']) {
                            if ($field['allowed_values'] !== null && ! in_array($row, $field['allowed_values'], true) && ! in_array((string) $row, array_map('strval', $field['allowed_values']), true)) {
                                $this->fail($errorPrefix.'.'.$key.'.'.$index, 'گزینه نامعتبر است.');
                            }
                        } elseif (! is_array($row)) {
                            $this->fail($errorPrefix.'.'.$key.'.'.$index, 'عضو repeater باید object باشد.');
                        } else {
                            $this->inputShape($row, $descriptors, $path.'.*.', $errorPrefix.'.'.$key.'.'.$index);
                        }
                    }
                } else {
                    $this->inputShape($item, $descriptors, $path.'.', $errorPrefix.'.'.$key);
                }
            } elseif (! $field) {
                $this->fail($errorPrefix.'.'.$key, 'ساختار object لازم است.');
            }
        }
    }

    public function values(array $data, string $path, string $prefix = ''): array
    {
        $parts = explode('.', $path);
        $key = array_shift($parts);
        $found = [];
        foreach ($key === '*' ? array_keys($data) : [$key] as $index) {
            if (! array_key_exists($index, $data)) {
                continue;
            }
            $concrete = $prefix.$index;
            if ($parts === []) {
                $found[$concrete] = $data[$index];
            } elseif (is_array($data[$index])) {
                $found += $this->values($data[$index], implode('.', $parts), $concrete.'.');
            }
        }

        return $found;
    }

    private function defaults(array &$data, array $parts, mixed $value): void
    {
        $key = array_shift($parts);
        foreach ($key === '*' ? array_keys($data) : [$key] as $index) {
            if ($parts === []) {
                if (! array_key_exists($index, $data)) {
                    $data[$index] = $value;
                }
            } elseif (is_array($data[$index] ?? null)) {
                $this->defaults($data[$index], $parts, $value);
            }
        }
    }

    public function html(string $html, string $path, ?McpActor $actor = null): void
    {
        if (Str::sanitizeHtml($html) !== $html && trim($html) !== strip_tags($html)) {
            $this->fail($path, 'HTML باید از پالایشگر فعلی King بدون تغییر عبور کند؛ کد فعال و markup نامعتبر پذیرفته نیست.');
        }
        if ($actor && str_contains(strtolower($html), '<img')) {
            $document = new \DOMDocument;
            $previous = libxml_use_internal_errors(true);
            try {
                $document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET);
                foreach ($document->getElementsByTagName('img') as $image) {
                    $this->references->url($image->getAttribute('src'), $actor, $path);
                }
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }
        }
    }

    public function keys(array $input, array $keys, string $path): void
    {
        if (array_diff(array_keys($input), $keys)) {
            $this->fail($path, 'فیلد ناشناخته یا خارج از محدوده است.');
        }
    }

    private function paths(array $errors, string $prefix, array $state = []): array
    {
        $mapped = [];
        foreach ($errors as $path => $messages) {
            $parts = explode('.', preg_replace('/^data\./', '', $path));
            $cursor = $state;
            $resolved = [];
            foreach ($parts as $part) {
                $resolved[] = Str::isUuid($part) && is_array($cursor) ? array_search($part, array_keys($cursor), true) : $part;
                $cursor = is_array($cursor) ? ($cursor[$part] ?? null) : null;
            }
            $mapped[$prefix.'.'.implode('.', $resolved)] = $messages;
        }

        return $mapped;
    }

    private function fail(string $path, string $message): never
    {
        throw ValidationException::withMessages([$path => $message]);
    }
}
