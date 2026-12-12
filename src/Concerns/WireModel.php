<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Concerns;

use InvalidArgumentException;

trait WireModel
{
    /**
     * Whether the tag carries a `wire:model*` attribute with a non-empty value.
     */
    public private(set) bool $hasWireModel = false;

    /**
     * Field name once the attribute bag is known. Sets $hasWireModel.
     *
     * A name given by the tag wins over the `wire:model*` value, even when empty:
     * only an omitted name (`null`) is inferred from the model.
     *
     * @throws InvalidArgumentException
     */
    protected function resolveFieldName(?string $name): string
    {
        $model = $this->attributes->whereStartsWith('wire:model')->first();

        $model = \is_string($model) && $model !== '' ? $model : null;

        $this->hasWireModel = $model !== null;

        return ($name ?? $model) ?? throw new InvalidArgumentException(\sprintf(
            'The <x-%s> component needs a "name" attribute or a "wire:model" attribute.',
            $this->componentName ?? class_basename(static::class),
        ));
    }
}
