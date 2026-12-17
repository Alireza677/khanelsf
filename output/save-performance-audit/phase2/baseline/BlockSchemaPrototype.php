<?php

namespace App\Filament\Forms\Components;

use Closure;
use Filament\Actions\StaticAction;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Component;
use ReflectionFunction;
use ReflectionObject;
use ReflectionProperty;
use SplObjectStorage;

/** Request-local copy plan for an unbound block definition, not a form container. */
final class BlockSchemaPrototype
{
    private array $properties = [];

    public function blockName(): ?string
    {
        return $this->prototype instanceof Block ? $this->prototype->getName() : null;
    }

    public function __construct(private readonly Component|StaticAction $prototype, ?SplObjectStorage $plans = null)
    {
        $plans ??= new SplObjectStorage;
        $plans[$prototype] = $this;
        foreach ((new ReflectionObject($prototype))->getProperties() as $property) {
            if ($property->isStatic() || ! $property->isInitialized($prototype)) {
                continue;
            }

            $plan = $this->plan($property->getValue($prototype), $plans);

            if ($plan !== null) {
                $this->properties[] = [$property, $plan];
            }
        }
    }

    public function getClone(): Component|StaticAction
    {
        return $this->copy(new SplObjectStorage);
    }

    private function copy(SplObjectStorage $copies, Component|StaticAction|null $copy = null): Component|StaticAction
    {
        // ActionContainer and its Action have a legitimate back-reference.
        if ($copies->contains($this->prototype)) {
            return $copies[$this->prototype];
        }

        // Keep Filament's recursive component clone and state-path reset.
        $copy ??= $this->prototype instanceof Component
            ? $this->prototype->getClone()
            : clone $this->prototype;
        $copies[$this->prototype] = $copy;
        /** @var ReflectionProperty $property */
        foreach ($this->properties as [$property, $plan]) {
            $property->setValue($copy, $this->copyValue($plan, $property->getValue($copy), $copy, $copies));
        }

        return $copy;
    }

    private function plan(mixed $value, SplObjectStorage $plans): ?array
    {
        if ($value instanceof Closure) {
            // Native getClone() leaves $this-bound callbacks bound to the old
            // component. Rebind these too, including callbacks nested in rules.
            return (new ReflectionFunction($value))->getClosureThis() === $this->prototype
                ? ['closure', $value]
                : null;
        }

        if ($value instanceof Component || $value instanceof StaticAction) {
            return ['object', $plans->contains($value) ? $plans[$value] : new self($value, $plans)];
        }

        if (is_array($value)) {
            $children = [];
            foreach ($value as $key => $child) {
                if (($plan = $this->plan($child, $plans)) !== null) {
                    $children[$key] = $plan;
                }
            }

            return $children === [] ? null : ['array', $children];
        }

        return null;
    }

    private function copyValue(array $plan, mixed $value, Component|StaticAction $owner, SplObjectStorage $copies): mixed
    {
        if ($plan[0] === 'closure') {
            return $plan[1]->bindTo($owner);
        }

        if ($plan[0] === 'object') {
            $child = $plan[1];

            return $child->copy($copies, $value === $child->prototype ? null : $value);
        }

        foreach ($plan[1] as $key => $childPlan) {
            $value[$key] = $this->copyValue($childPlan, $value[$key], $owner, $copies);
        }

        return $value;
    }
}
