<?php

namespace App\CMS\Capabilities;

use Closure;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\NodeFinder;
use ReflectionFunction;

/** Data-only expression trees from trusted editor callbacks; never PHP evaluation. */
final class SchemaExpressionReader
{
    private array $expressions = [];

    public function __construct(private readonly SourceSchemaReader $source) {}

    public function reset(): void
    {
        $this->expressions = [];
    }

    public function all(): array
    {
        return $this->expressions;
    }

    /** Read picker configuration literals without evaluating its media query callback. */
    public function literalArrayValue(Closure $closure, string $key): mixed
    {
        $reflection = new ReflectionFunction($closure);
        $parameters = array_map(fn ($parameter) => $parameter->getName(), $reflection->getParameters());
        $nodes = (new NodeFinder)->find($this->source->tree($reflection->getFileName()), fn (Node $node) => ($node instanceof Expr\ArrowFunction || $node instanceof Expr\Closure)
            && $node->getStartLine() === $reflection->getStartLine() && $node->getEndLine() === $reflection->getEndLine()
            && array_map(fn ($parameter) => $parameter->var->name, $node->params) === $parameters);
        if (count($nodes) !== 1) {
            return null;
        }
        foreach ((new NodeFinder)->findInstanceOf(array_values($nodes)[0], Node\ArrayItem::class) as $item) {
            if ($this->source->literal($item->key) === $key) {
                return $this->source->literal($item->value);
            }
        }

        return null;
    }

    /** Strict validators have rules beyond individual Filament fields (for example aggregate limits). */
    public function contract(string $class): array
    {
        $reflection = new \ReflectionClass($class);
        $methods = [];
        foreach ((new NodeFinder)->findInstanceOf($this->source->tree($reflection->getFileName()), Node\Stmt\ClassMethod::class) as $method) {
            if ($method->name->toString() !== '__construct') {
                $methods[$method->name->toString()] = ['parameters' => array_map(fn ($p) => $p->var->name, $method->params), 'body' => $this->encode($method->stmts)];
            }
        }

        return ['contract' => $reflection->getShortName(), 'constants' => $reflection->getConstants(), 'methods' => $methods];
    }

    public function describe(mixed $value): mixed
    {
        if ($value instanceof Closure) {
            $reflection = new ReflectionFunction($value);
            $captures = $reflection->getStaticVariables();
            $id = 'e'.substr(hash('sha256', serialize($this->fingerprint($value))), 0, 16);
            if (! isset($this->expressions[$id])) {
                $this->expressions[$id] = ['status' => 'reading'];
                $parameters = array_map(fn ($p) => $p->getName(), $reflection->getParameters());
                $candidates = (new NodeFinder)->find($this->source->tree($reflection->getFileName()), function (Node $node) use ($reflection, $parameters): bool {
                    return ($node instanceof Expr\Closure || $node instanceof Expr\ArrowFunction)
                        && $node->getStartLine() === $reflection->getStartLine() && $node->getEndLine() === $reflection->getEndLine()
                        && array_map(fn ($p) => $p->var->name, $node->params) === $parameters;
                });
                $this->expressions[$id] = [
                    'status' => count($candidates) === 1 ? 'resolved' : 'ambiguous',
                    'parameters' => $parameters,
                    'captures' => $this->describe($captures),
                    'alternatives' => array_values(array_map(fn ($node) => $this->encode($node instanceof Expr\ArrowFunction ? $node->expr : $node->stmts), $candidates)),
                ];
                $scope = $reflection->getClosureScopeClass();
                $helpers = [];
                foreach ($candidates as $candidate) {
                    foreach ((new NodeFinder)->findInstanceOf($candidate, Expr\MethodCall::class) as $call) {
                        if ($call->var instanceof Expr\Variable && $call->var->name === 'this' && $call->name instanceof Node\Identifier && $scope?->hasMethod($call->name->toString())) {
                            $method = $scope->getMethod($call->name->toString());
                            // Only the pure appearance helper is needed by visibility expressions.
                            if ($method->getName() === 'appearance' && str_starts_with($scope->getName(), 'App\\CMS\\Blocks\\')) {
                                $nodes = (new NodeFinder)->find($this->source->tree($method->getFileName()), fn (Node $n) => $n instanceof Node\Stmt\ClassMethod && $n->getStartLine() === $method->getStartLine());
                                $helpers[$method->getName()] = $this->encode(array_values($nodes)[0]->stmts);
                            }
                        }
                    }
                }
                $this->expressions[$id]['helpers'] = $helpers;
                $this->expressions[$id]['constants'] = $scope ? $this->describe(array_filter($scope->getConstants(), fn ($v) => is_scalar($v) || is_array($v))) : [];
            }

            return ['expression' => $id];
        }
        if (is_array($value)) {
            return array_map(fn ($item) => $this->describe($item), $value);
        }
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }
        if (is_object($value)) {
            return ['contract' => class_basename($value)];
        }

        return $value;
    }

    private function encode(mixed $node): mixed
    {
        if (is_array($node)) {
            return array_map(fn ($item) => $this->encode($item), $node);
        }
        if (! $node instanceof Node) {
            return $node;
        }
        if ($node instanceof Node\Scalar\String_ || $node instanceof Node\Scalar\Int_ || $node instanceof Node\Scalar\Float_) {
            return $node->value;
        }
        if ($node instanceof Node\Identifier || $node instanceof Node\Name) {
            return $node->toString();
        }
        if ($node instanceof Node\Arg) {
            return $this->encode($node->value);
        }
        if ($node instanceof Expr\ConstFetch && in_array(strtolower($node->name->toString()), ['true', 'false', 'null'], true)) {
            return match (strtolower($node->name->toString())) {
                'true' => true, 'false' => false, default => null,
            };
        }
        if ($node instanceof Expr\Variable) {
            return ['var' => $node->name];
        }
        $result = ['op' => preg_replace('/^(Expr|Stmt)_/', '', $node->getType())];
        foreach ($node->getSubNodeNames() as $name) {
            if (! in_array($name, ['attrGroups', 'returnType'], true)) {
                $result[$name] = $this->encode($node->$name);
            }
        }

        return $result;
    }

    private function fingerprint(mixed $value, int $depth = 0): mixed
    {
        if ($depth > 12) {
            return get_debug_type($value);
        }
        if ($value instanceof Closure) {
            $reflection = new ReflectionFunction($value);

            return [$reflection->getFileName(), $reflection->getStartLine(), $reflection->getEndLine(), $this->fingerprint($reflection->getStaticVariables(), $depth + 1)];
        }
        if (is_array($value)) {
            return array_map(fn ($item) => $this->fingerprint($item, $depth + 1), $value);
        }

        return is_object($value) ? get_class($value) : $value;
    }
}
