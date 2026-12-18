<?php

namespace App\CMS\Capabilities;

use App\CMS\Actions\Data\ActionDestination;
use App\CMS\Actions\Enums\CoreActionType;
use App\CMS\Actions\Filament\ActionPicker;
use App\CMS\Actions\Filament\ReferenceTargetPicker;
use App\CMS\Actions\Validation\ActionDestinationValidator;
use App\CMS\Blocks\BlockRegistry;
use App\CMS\Blocks\Contracts\BlockNormalizer;
use App\CMS\Blocks\CTA\CTADataNormalizer;
use App\CMS\Blocks\Hero\HeroDataNormalizer;
use App\CMS\Blocks\SiteFooter\SiteFooterCompositionEditor;
use App\CMS\Blocks\SiteFooter\SiteFooterCompositionNormalizer;
use App\CMS\Blocks\SiteFooter\SiteFooterEditorState;
use App\Filament\Resources\PageResource;
use App\Filament\Resources\TemplateResource;
use Closure;
use Filament\Forms\Components\Actions;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Get;
use ReflectionClass;
use ReflectionMethod;

/** Projects the instantiated editor declarations, without hydration, options queries or persistence. */
final class EditorBlockSchemaReader
{
    private ?array $pageBlocks = null;

    private array $cache = [];

    private array $issues = [];

    public function __construct(private readonly BlockRegistry $registry, private readonly SchemaExpressionReader $expressions) {}

    public function read(string $key, string $context, ?string $target): array
    {
        $cacheKey = $key.':'.$context.':'.$target;
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }
        $this->expressions->reset();
        $this->issues = [];
        $definition = $this->registry->has($key) ? $this->registry->find($key) : null;
        $components = $this->components($key, $context, $target);
        $fields = $this->fields($components);
        $normalizer = match ($key) {
            'hero' => app(HeroDataNormalizer::class), 'cta' => app(CTADataNormalizer::class),
            default => $definition instanceof BlockNormalizer ? $definition : null,
        };
        $defaults = null;
        if ($normalizer) {
            try {
                $defaults = $normalizer->normalize([]);
            } catch (\Throwable) {
                // Some existing normalizers require their editor defaults to be present.
                $this->issues[] = ['severity' => 'warning', 'code' => 'normalizer_requires_editor_defaults', 'path' => 'normalization_defaults', 'message' => 'Empty input is not supported by this normalizer. Use the complete editor_input example.'];
            }
        }
        foreach ($fields as &$field) {
            $missing = new \stdClass;
            // An empty collection's wildcard projection is [], not an item-level default.
            $value = $defaults === null || str_contains($field['path'], '.*.') ? $missing : data_get($defaults, $field['path'], $missing);
            $field['normalizer_default_available'] = $value !== $missing;
            $field['normalizer_default'] = $value !== $missing ? $value : null;
            if ($field['path'] === 'template' && $definition) {
                $field['allowed_values'] = array_keys($definition->templates());
                $field['options_source'] = 'BlockDefinition::templates';
            }
        }
        unset($field);
        foreach ($this->expressions->all() as $id => $expression) {
            if ($expression['status'] !== 'resolved') {
                $this->issues[] = ['severity' => 'warning', 'code' => 'unresolved_expression', 'path' => 'expressions.'.$id, 'message' => 'Callback declaration cannot be identified uniquely; do not treat this block as fully described.'];
            }
        }

        return $this->cache[$cacheKey] = [
            'fields' => $fields, 'normalization_defaults' => $defaults,
            'normalization' => $normalizer ? ['contract' => class_basename($normalizer), 'mode' => 'in_memory', 'is_validator' => false] : null,
            'expressions' => $this->expressions->all(),
            'expression_contract' => 'Data-only PHP-Parser vocabulary with Expr_/Stmt_ prefixes removed, Arg unwrapped, literals inlined and variables represented as {var:name}. FuncCall of parameter get reads relative editor state; captures bind lexical variables. Never execute these trees. Visibility is not authorization.',
            'completeness' => count(array_filter($this->issues, fn ($issue) => in_array($issue['code'], ['dynamic_editor_schema', 'unresolved_expression'], true))) === 0 ? 'complete' : 'partial',
            'completeness_scope' => 'All authorable editor fields and finite structural branches; not a write validator or proof that referenced installation records exist.',
            'required_contract' => 'required/required_when describe editor validation. Aggregate validators and the identity/save foundation may add requirements, including footer IDs and total element limits.',
            'variants' => array_values(array_filter($fields, fn ($field) => in_array($field['path'], ['variant', 'settings.variant'], true))),
            'diagnostics' => $this->issues,
            'example' => $this->example($key, $fields, $normalizer),
            'reference_contracts' => $this->references(),
            'aggregate_validation' => $key === 'site_footer' ? $this->expressions->contract(SiteFooterCompositionNormalizer::class) : null,
            'preserve_only' => $key === 'site_footer' ? ['element_types' => array_values(array_diff(SiteFooterCompositionNormalizer::MAIN_TYPES, array_keys(SiteFooterEditorState::MAIN_LABELS))), 'rule' => 'Preserved runtime data is not an authorable editor element. Do not introduce form elements or form actions through this contract.'] : [],
            'limitations' => [
                'This is editor input metadata, not a server-side write authorization or page validator.',
                'Record-backed options are predicates, not a static list. Resolve authorized records through existing read tools; never invent IDs.',
                'Normalizer defaults and editor defaults are reported separately; existing differences are preserved.',
            ],
        ];
    }

    public function components(string $key, string $context, ?string $target): array
    {
        $definition = $this->registry->has($key) ? $this->registry->find($key) : null;
        if ($definition) {
            // Read the composed editor schema, including shared Section Layout controls.
            $components = $definition->filamentBlock($context)->getChildComponents();
        } elseif ($context === 'page') {
            $components = $this->pageBlocks()[$key]->getChildComponents();
        } else {
            // Same factory used by Template Editor; retaining this key also exposes incompatible stored blocks honestly.
            $blocks = (new ReflectionMethod(TemplateResource::class, 'blockDefinitions'))->invoke(null, $target, [['type' => $key]]);
            $block = collect($blocks)->first(fn ($b) => $b->getName() === $key);
            $components = $block?->getChildComponents() ?? [];
        }
        return $components;
    }

    public function pageBlocks(): array
    {
        if ($this->pageBlocks !== null) {
            return $this->pageBlocks;
        }
        $form = PageResource::form(Form::make(new EditorSchemaHost));
        $find = function (array $components) use (&$find): ?Builder {
            foreach ($components as $component) {
                if ($component instanceof Builder) {
                    return $component;
                }
                if ($found = $find($this->raw($component, 'childComponents', []))) {
                    return $found;
                }
            }

            return null;
        };

        return $this->pageBlocks = collect($this->raw($find($form->getComponents(withHidden: true)), 'childComponents', []))->keyBy(fn ($block) => $block->getName())->all();
    }

    private function fields(array $components, string $prefix = '', array $ancestors = []): array
    {
        $fields = [];
        foreach ($components as $component) {
            if (! $component instanceof Component || $component instanceof Actions) {
                continue;
            }
            $relative = $this->raw($component, 'statePath');
            $path = $relative ? $prefix.$relative : rtrim($prefix, '.');
            $conditions = $ancestors;
            foreach (['isVisible' => true, 'isHidden' => false] as $property => $unconditional) {
                $condition = $this->raw($component, $property, $unconditional);
                if ($condition !== $unconditional) {
                    $conditions[] = ['scope' => rtrim($prefix, '.'), 'kind' => $property, 'predicate' => $this->expressions->describe($condition)];
                }
            }
            $action = $component instanceof ActionPicker;
            $isField = $component instanceof Field || $action;
            if ($isField && $relative && ! $component instanceof Placeholder) {
                $options = $action ? $component->getTypeOptions() : $this->raw($component, 'options');
                $required = $this->raw($component, $action ? 'actionIsRequired' : 'isRequired', false);
                $default = $this->raw($component, 'defaultState');
                $multiple = $this->raw($component, 'isMultiple', false) === true;
                $numeric = $this->raw($component, 'isNumeric', false) === true;
                $type = match (true) {
                    $action => 'object', $component instanceof Repeater || $multiple => 'array',
                    $component instanceof Toggle => 'boolean',
                    $component instanceof ReferenceTargetPicker => 'integer', $numeric => 'number',
                    is_array($options) && $options !== [] && count(array_filter(array_keys($options), 'is_int')) === count($options) => 'integer',
                    is_int($default) => 'integer', is_float($default) => 'number', is_bool($default) => 'boolean', is_array($default) => 'object',
                    default => 'string',
                };
                $view = $this->raw($component, 'view', '');
                $media = match ($view) {
                    'filament.forms.components.media-library-picker' => 'media_id',
                    'filament.forms.components.media-library-url-picker' => 'image_url',
                    'filament.forms.components.media-library-video-url-picker' => 'video_url',
                    default => null,
                };
                $mediaBinding = null;
                if (in_array($media, ['image_url', 'video_url'], true)) {
                    foreach ($this->raw($component, 'viewData', []) as $viewData) {
                        $sourceIdField = $viewData instanceof Closure ? $this->expressions->literalArrayValue($viewData, 'sourceIdField') : ($viewData['sourceIdField'] ?? null);
                        if (is_string($sourceIdField)) {
                            $parent = str_contains($path, '.') ? substr($path, 0, strrpos($path, '.') + 1) : '';
                            $mediaBinding = ['url_path' => $path, 'id_path' => $parent.$sourceIdField];
                        }
                    }
                }
                if ($media === 'media_id' || str_ends_with($path, 'source_id') || preg_match('/(^|\.)(media_id|logo_media_id|background_media_id|all_categories_media_id)$/', $path)) {
                    $type = 'integer';
                    $media = 'media_id';
                }
                $rules = $this->raw($component, 'rules', []);
                if (in_array(['integer', true], $rules, true)) {
                    $type = 'integer';
                }
                if (str_ends_with($path, '.elements.*.type')) {
                    $options = str_contains($path, '.bottom.') ? SiteFooterEditorState::BOTTOM_LABELS : SiteFooterEditorState::MAIN_LABELS;
                }
                $limits = [];
                foreach (['minValue' => 'min', 'maxValue' => 'max', 'minLength' => 'min_length', 'maxLength' => 'max_length', 'minItems' => 'min_items', 'maxItems' => 'max_items'] as $property => $label) {
                    if (($value = $this->raw($component, $property)) !== null) {
                        $limits[$label] = $this->expressions->describe($value);
                    }
                }
                $fields[] = [
                    'path' => $path, 'component' => class_basename($component), 'field_type' => $type,
                    'format' => match (true) {
                        $component instanceof RichEditor => 'html',
                        $view === 'filament.forms.components.iconsax-icon-picker' => 'iconsax_class',
                        $component instanceof ColorPicker => 'color',
                        default => null,
                    },
                    'label' => $this->expressions->describe($this->raw($component, 'label')),
                    'required' => $required instanceof Closure ? null : $required,
                    'nullable' => $required instanceof Closure ? null : ! $required,
                    'required_is_conditional' => $required instanceof Closure,
                    'required_when' => $required instanceof Closure ? $this->expressions->describe($required) : null,
                    'default' => $this->expressions->describe($default), 'default_resolved' => ! $default instanceof Closure,
                    'has_editor_default' => $this->raw($component, 'hasDefaultState', false),
                    'allowed_values' => is_array($options) ? array_keys($options) : null,
                    'options_source' => $options instanceof Closure ? $this->expressions->describe($options) : null,
                    'multiple' => $multiple, 'conditions' => $conditions, 'conditional' => $conditions !== [],
                    'limits' => $limits, 'rules' => $this->expressions->describe($rules),
                    'persisted' => $this->raw($component, 'isDehydrated', true) !== false,
                    'dehydrated_when_hidden' => $this->expressions->describe($this->raw($component, 'isDehydratedWhenHidden', false)),
                    'hidden' => $component instanceof Hidden,
                    'path_resolved' => true, 'path_scope' => 'block_data',
                    'reference' => $action ? 'action' : ($media ?? (str_ends_with($path, 'source_id') ? 'media_id' : ($component instanceof ReferenceTargetPicker ? $this->expressions->describe($this->raw($component, 'targetType')) : null))),
                    'media_binding' => $mediaBinding,
                    'help' => $this->expressions->describe($this->raw($component, 'helperText')),
                ];
            }
            if ($action) {
                $children = (new ReflectionMethod(ActionPicker::class, 'pickerSchema'))->invoke($component);
                $actionFields = $this->fields($children, $path.'.');
                foreach ($actionFields as &$actionField) {
                    if ($actionField['path'] === $path.'.type') {
                        $actionField['allowed_values'] = array_keys($component->getTypeOptions());
                        $actionField['options_source'] = 'ActionPicker::getTypeOptions';
                    }
                }
                unset($actionField);
                $fields[array_key_last($fields)]['children'] = $actionFields;
                $fields[array_key_last($fields)]['allow_new_tab'] = $this->expressions->describe($this->raw($component, 'newTabIsAllowed', true));

                continue;
            }
            $children = $this->raw($component, 'childComponents', []);
            if ($children instanceof Closure && (new \ReflectionFunction($children))->getFileName() === (new ReflectionClass(SiteFooterCompositionEditor::class))->getFileName()) {
                $fields = [...$fields, ...$this->footerBranches($children, $prefix, $conditions)];

                continue;
            }
            if ($children instanceof Closure) {
                $this->issues[] = ['severity' => 'warning', 'code' => 'dynamic_editor_schema', 'path' => $path, 'message' => 'State-dependent structural factory; additional branches require an explicit adapter.', 'factory' => $this->expressions->describe($children)];

                continue;
            }
            $childPrefix = $component instanceof Repeater ? $path.'.*.' : ($relative ? $path.'.' : $prefix);
            $fields = [...$fields, ...$this->fields($children, $childPrefix, $conditions)];
        }

        return $fields;
    }

    /** Enumerate the finite editor-owned footer factories, never action/hydration callbacks. */
    private function footerBranches(Closure $factory, string $prefix, array $conditions): array
    {
        $reflection = new \ReflectionFunction($factory);
        $captures = $reflection->getStaticVariables();
        if ($reflection->getParameters() === []) {
            return []; // Action buttons do not contribute persisted block fields.
        }
        if (isset($captures['legacy'])) {
            $legacy = $this->fields($captures['legacy'], $prefix, [...$conditions, ['scope' => '', 'kind' => 'equals', 'field' => 'content.composition', 'value' => null]]);
            $composition = (new ReflectionMethod(SiteFooterCompositionEditor::class, 'compositionFields'))->invoke(null);

            return [...$legacy, ...$this->fields($composition, $prefix, [...$conditions, ['scope' => '', 'kind' => 'not_equals', 'field' => 'content.composition', 'value' => null]])];
        }
        if (isset($captures['path'])) {
            // The form-preservation branch only mounts a Hidden field. Authorable destinations use the actual factory.
            return $this->fields($factory(new class extends Get
            {
                public function __construct() {}

                public function __invoke(string|Component $path = '', bool $isAbsolute = false): mixed
                {
                    return null;
                }
            }), $prefix, $conditions);
        }
        $types = str_contains($prefix, 'bottom.elements.') ? SiteFooterEditorState::BOTTOM_LABELS : SiteFooterEditorState::MAIN_LABELS;
        $fields = [];
        foreach (array_keys($types) as $type) {
            $children = (new ReflectionMethod(SiteFooterCompositionEditor::class, 'elementFields'))->invoke(null, $type);
            $fields = [...$fields, ...$this->fields($children, $prefix, [...$conditions, ['scope' => rtrim($prefix, '.'), 'kind' => 'equals', 'field' => 'type', 'value' => $type]])];
        }

        return $fields;
    }

    private function example(string $key, array $fields, mixed $normalizer): array
    {
        $data = [];
        $bindings = [];
        foreach ($fields as $field) {
            if (! $field['persisted'] || str_contains($field['path'], '.*.') || $field['hidden'] && $field['default'] === null) {
                continue;
            }
            $value = $field['default_resolved'] ? $field['default'] : null;
            if ($field['conditional'] && $value === null) {
                continue;
            }
            if ($field['field_type'] === 'array') {
                $value = [];
            }
            if ($field['required'] && ($value === null || $value === '')) {
                $value = $field['allowed_values'][0] ?? match ($field['field_type']) {
                    'integer', 'number' => max(1, $field['limits']['min'] ?? 1), 'array' => [],
                    default => 'نمونه',
                };
                if ($field['reference']) {
                    $bindings[] = ['path' => $field['path'], 'reference' => $field['reference'], 'instruction' => 'Replace this illustrative ID/URL with an authorized existing record before use.'];
                }
            }
            if ($value !== null) {
                data_set($data, $field['path'], $value);
            }
        }
        // Illustrative items use their actual declarations; references needing real records stay empty.
        foreach ($fields as $field) {
            if ($field['component'] !== 'Repeater' || str_contains($field['path'], '.*.') || $field['conditional']) {
                continue;
            }
            $item = [];
            foreach ($fields as $child) {
                $prefix = $field['path'].'.*.';
                if (! str_starts_with($child['path'], $prefix) || str_contains(substr($child['path'], strlen($prefix)), '.*.') || ! $child['persisted']) {
                    continue;
                }
                $value = $child['default_resolved'] ? $child['default'] : null;
                if ($child['reference'] && $child['required']) {
                    // Optional media/reference collections need real installation records; do not fabricate them.
                    $item = [];
                    break;
                }
                if ($child['required'] && $value === null) {
                    $value = $child['allowed_values'][0] ?? 'نمونه';
                }
                if ($child['hidden'] && str_ends_with($child['path'], '.*.id') && ! $child['default_resolved']) {
                    $value = '01ARZ3NDEKTSV4RRFFQ69G5FAV';
                }
                if ($value !== null) {
                    data_set($item, substr($child['path'], strlen($prefix)), $value);
                }
            }
            if ($item !== []) {
                data_set($data, $field['path'], array_fill(0, max(1, $field['limits']['min_items'] ?? 1), $item));
            }
        }
        $normalized = $normalizer?->normalize($data) ?? $data;

        return ['payload' => ['type' => $key, 'data' => $normalized], 'editor_input' => $data, 'bindings' => $bindings,
            'identity' => 'block_id is assigned by the existing identity/save foundation; null is valid before save.',
            'record_validation_required' => $bindings !== []];
    }

    private function references(): array
    {
        return [
            'media' => ['discovery' => ['search_media', 'get_media'], 'media_id' => 'Positive shared public media ID, not an uploaded file path.', 'image_url' => 'Public image URL from the media picker; paired source_id when the editor declares one.', 'video_url' => 'Public video URL selected by the existing media picker.', 'alt' => 'Use the exact sibling alt field declared by the block.'],
            'action' => ['schema_version' => ActionDestination::SCHEMA_VERSION,
                'fields' => ['schema_version' => 'integer', 'type' => 'string', 'reference_id' => 'positive integer for reference types', 'value' => 'string for value types', 'display' => 'modal|page for form', 'open_in_new_tab' => 'boolean; only supported types'],
                'types' => array_map(fn ($type) => ['type' => $type->value, 'uses_reference' => $type->usesReference(), 'uses_value' => $type->usesValue(), 'allows_new_tab' => $type->allowsNewTab()], CoreActionType::cases()),
                'discovery' => 'list_action_targets', 'validation' => 'ActionDestinationValidator + ActionPickerService; published/module-visible references, allowed types per field; unsafe URL schemes, protocol-relative URLs, backslashes/control characters rejected.',
                'rules' => $this->expressions->contract(ActionDestinationValidator::class),
                'example' => (new ActionDestination(type: CoreActionType::CustomUrl->value, value: '/contact'))->toArray()],
        ];
    }

    private function raw(object $object, string $property, mixed $default = null): mixed
    {
        $reflection = new ReflectionClass($object);

        return $reflection->hasProperty($property) && $reflection->getProperty($property)->isInitialized($object)
            ? $reflection->getProperty($property)->getValue($object) : $default;
    }
}
