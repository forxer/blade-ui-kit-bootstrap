<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Components\Forms\Inputs;

class Hidden extends Input
{
    public function __construct(
        string $name,
        ?string $value = null,
        ?string $id = null,
    ) {
        parent::__construct(
            name: $name,
            type: 'hidden',
            value: $value,
            id: $id,
        );
    }

    /**
     * The view does not write the attribute bag: a `wire:model` would not be rendered,
     * so the field name is never inferred from it.
     */
    protected function initAttributes(): void {}

    public function viewName(): ?string
    {
        return 'components.forms.inputs.hidden';
    }
}
