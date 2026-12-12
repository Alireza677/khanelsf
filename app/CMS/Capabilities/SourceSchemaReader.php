<?php

namespace App\CMS\Capabilities;

use App\CMS\Blocks\Support\HeadingLevel;
use App\CMS\Blocks\Support\TemplateTargets;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;

/** Inspects trusted local declarations. Never evaluates a closure or exports PHP. */
final class SourceSchemaReader
{
    private array $trees = [];

    public function tree(string $file): array
    {
        return $this->trees[$file] ??= (new ParserFactory)->createForNewestSupportedVersion()->parse(file_get_contents($file));
    }

    public function literal(?Node $node): mixed
    {
        if ($node instanceof Node\Scalar\String_ || $node instanceof Node\Scalar\Int_ || $node instanceof Node\Scalar\Float_) {
            return $node->value;
        }
        if ($node instanceof Expr\ConstFetch) {
            return match (strtolower($node->name->toString())) {
                'true' => true, 'false' => false, default => null
            };
        }
        if ($node instanceof Expr\Array_) {
            $values = [];
            foreach ($node->items as $item) {
                if ($item === null || $item->unpack) {
                    return null;
                }
                $key = $this->literal($item->key);
                if ($item->key !== null && ! is_int($key) && ! is_string($key)) {
                    return null;
                }
                if ($item->key === null) {
                    $values[] = $this->literal($item->value);
                } else {
                    $values[$key] = $this->literal($item->value);
                }
            }

            return $values;
        }
        // Translation is described, not executed.
        if ($node instanceof Expr\FuncCall && $node->name instanceof Node\Name && $node->name->toString() === '__') {
            return $this->literal($node->args[0]->value ?? null);
        }

        return null;
    }

    public function chain(Node $node): array
    {
        $calls = [];
        while ($node instanceof Expr\MethodCall) {
            $calls[] = $node;
            $node = $node->var;
        }

        return [$node, array_reverse($calls)];
    }

    public function inline(string $file): array
    {
        $result = [];
        $this->visit($this->tree($file), function (Node $node) use (&$result): bool {
            [$root, $calls] = $this->chain($node);
            if (! $root instanceof Expr\StaticCall || ! $root->class instanceof Node\Name || (string) $root->name !== 'make'
                || ! in_array($root->class->getLast(), ['Block', 'TemplateBlock'], true)) {
                return true;
            }
            $key = $this->literal($root->args[0]->value ?? null);
            if (! is_string($key)) {
                return false;
            }
            $label = $key;
            $targets = null;
            foreach ($calls as $call) {
                if ((string) $call->name === 'label') {
                    $label = $this->literal($call->args[0]->value ?? null) ?? $key;
                }
                if ((string) $call->name === 'forTemplateTargets') {
                    $arg = $call->args[0]->value;
                    $targets = $this->literal($arg);
                    if ($arg instanceof Expr\ClassConstFetch && $arg->class instanceof Node\Name && $arg->class->getLast() === 'TemplateTargets') {
                        $constant = TemplateTargets::class.'::'.(string) $arg->name;
                        $targets = defined($constant) ? constant($constant) : [];
                    }
                }
            }
            $result[$key] = ['key' => $key, 'label' => $label, 'targets' => $targets, 'fields' => $this->fields($node)];

            return false;
        });

        return $result;
    }

    /** The Page picker references are read from its actual form method. */
    public function pageReferences(string $file): array
    {
        $found = [];
        $this->visit($this->tree($file), function (Node $node) use (&$found): bool {
            if ($node instanceof Expr\MethodCall && (string) $node->name === 'find') {
                $key = $this->literal($node->args[0]->value ?? null);
                if (is_string($key)) {
                    $found[] = $key;
                }
            }

            return true;
        });

        return array_values(array_unique($found));
    }

    public function classFields(string $file): array
    {
        $fields = [];
        foreach ((new NodeFinder)->findInstanceOf($this->tree($file), Node\Stmt\ClassMethod::class) as $method) {
            $part = $this->fields($method->stmts ?? []);
            foreach ($part as &$field) {
                $field['helper'] = ! in_array((string) $method->name, ['schema', 'filamentSchema'], true);
                $field['helper_name'] = $field['helper'] ? (string) $method->name : null;
            }
            $fields = [...$fields, ...$part];
        }

        return $fields;
    }

    public function fields(Node|array $nodes, string $prefix = '', bool $conditional = false): array
    {
        $fields = [];
        $this->visit($nodes, function (Node $node) use (&$fields, $prefix, $conditional): bool {
            [$root, $calls] = $this->chain($node);
            if ($root instanceof Expr\StaticCall && $root->class instanceof Node\Name && $root->class->getLast() === 'HeadingLevel' && (string) $root->name === 'field') {
                $fields[] = ['path' => $prefix.($this->literal($root->args[0]->value ?? null) ?? 'settings.heading_tag'), 'component' => 'Select', 'field_type' => 'string',
                    'required' => false, 'required_is_conditional' => false, 'default' => null, 'default_resolved' => false,
                    'allowed_values' => HeadingLevel::LEVELS, 'conditional' => $conditional, 'path_resolved' => true, 'limits' => [], 'persisted' => true];

                return false;
            }
            if (! $root instanceof Expr\StaticCall || ! $root->class instanceof Node\Name || (string) $root->name !== 'make') {
                return true;
            }
            $component = $root->class->getLast();
            $name = $this->literal($root->args[0]->value ?? null);
            $path = is_string($name) ? $prefix.$name : null;
            $props = [];
            $schemaNodes = [];
            foreach ($calls as $call) {
                $property = (string) $call->name;
                if ($property === 'schema') {
                    $schemaNodes[] = $call->args[0]->value;
                } else {
                    $props[$property] = $call->args[0]->value ?? null;
                }
            }
            $condition = $conditional || isset($props['visible']) || isset($props['hidden']);
            $containers = ['Block', 'TemplateBlock', 'Section', 'Fieldset', 'Grid', 'Group', 'Tabs', 'Tab', 'Actions', 'Action', 'Notification'];
            if (! in_array($component, $containers, true)) {
                $options = isset($props['options']) ? $this->literal($props['options']) : null;
                $required = array_key_exists('required', $props) ? ($props['required'] === null ? true : $this->literal($props['required'])) : false;
                $fields[] = ['path' => $path, 'component' => $component,
                    'label' => $this->literal($props['label'] ?? null),
                    'field_type' => match (true) {
                        $component === 'Repeater' => 'array', $component === 'Toggle' => 'boolean', array_key_exists('numeric', $props) => 'number', $component === 'ActionPicker' => 'action_destination', in_array($component, ['ReferenceTargetPicker', 'FeatureGridVideoPicker']) => 'entity_reference', $component === 'RichEditor' => 'rich_text', in_array($component, ['Hidden', 'ViewField']) => 'source_defined', default => 'string'
                    },
                    'required' => $required, 'required_is_conditional' => isset($props['required']) && $required === null,
                    'default' => $this->literal($props['default'] ?? null), 'default_resolved' => array_key_exists('default', $props) && ($props['default'] === null || $this->literal($props['default']) !== null),
                    'allowed_values' => is_array($options) ? array_keys($options) : null,
                    'conditional' => $condition, 'path_resolved' => $path !== null,
                    'path_scope' => 'declaration_relative_to_enclosing_schema',
                    'limits' => array_filter(array_combine(['min', 'max', 'max_length', 'min_items', 'max_items'], array_map(fn ($k) => $this->literal($props[$k] ?? null), ['minValue', 'maxValue', 'maxLength', 'minItems', 'maxItems'])), fn ($v) => $v !== null),
                    'persisted' => ! in_array($component, ['Placeholder'], true) && (! isset($props['dehydrated']) || $this->literal($props['dehydrated']) !== false),
                ];
            }
            foreach ($schemaNodes as $schemaNode) {
                $fields = [...$fields, ...$this->fields($schemaNode, $component === 'Repeater' && $path ? $path.'.*.' : $prefix, $condition)];
            }

            return false;
        });

        return $fields;
    }

    private function visit(Node|array $nodes, callable $visitor): void
    {
        if (is_array($nodes)) {
            foreach ($nodes as $node) {
                if ($node instanceof Node || is_array($node)) {
                    $this->visit($node, $visitor);
                }
            }

            return;
        }
        if (! $visitor($nodes)) {
            return;
        }
        foreach ($nodes->getSubNodeNames() as $name) {
            $child = $nodes->$name;
            if ($child instanceof Node || is_array($child)) {
                $this->visit($child, $visitor);
            }
        }
    }
}
