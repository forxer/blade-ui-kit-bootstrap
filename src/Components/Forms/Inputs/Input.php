<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Components\Forms\Inputs;

use BladeUIKitBootstrap\Components\BladeComponent;
use BladeUIKitBootstrap\Concerns\CanHaveErrors;
use BladeUIKitBootstrap\Concerns\WireModel;

class Input extends BladeComponent
{
    use CanHaveErrors;
    use WireModel;

    public protected(set) string $name = '';

    public private(set) string $id;

    public private(set) ?string $value;

    /**
     * Constructor state kept for initAttributes(), which runs once the attribute bag is known.
     */
    private ?string $givenValue;

    private bool $nameGiven;

    private bool $idGiven;

    /**
     * @param  string|null  $name  Field `name` attribute (also the default `id`). When omitted, taken from `wire:model*`.
     * @param  string  $type  HTML input type. Defaults to `text`.
     * @param  string|null  $value  Initial value (overridden by `old($name)` if present; the old input is not read when the tag carries `wire:model*`).
     * @param  string|null  $id  `id` attribute. Defaults to the `name` value.
     * @param  string|null  $errorBag  Name of the validation error bag to use.
     */
    public function __construct(
        ?string $name = null,
        public string $type = 'text',
        ?string $value = null,
        ?string $id = null,
        ?string $errorBag = null
    ) {
        $this->name = $name ?? '';
        $this->nameGiven = $name !== null;
        $this->idGiven = $id !== null;
        $this->givenValue = $value ?? '';

        $this->id = $id ?? $this->name;
        $this->value = $this->nameGiven ? old($this->name, $this->givenValue) : $this->givenValue;

        $this->bootCanHaveErrors($this->name, $errorBag);
    }

    protected function initAttributes(): void
    {
        $this->name = $this->resolveFieldName($this->nameGiven ? $this->name : null);

        if (! $this->idGiven) {
            $this->id = $this->name;
        }

        $this->value = $this->hasWireModel
            ? $this->givenValue
            : old($this->name, $this->givenValue);

        $this->bootCanHaveErrors($this->name);
    }

    public function viewName(): ?string
    {
        return 'components.forms.inputs.input';
    }
}
