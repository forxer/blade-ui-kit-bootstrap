<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Components\Forms\Inputs;

use BladeUIKitBootstrap\Components\BladeComponent;
use BladeUIKitBootstrap\Concerns\CanHaveErrors;
use BladeUIKitBootstrap\Concerns\WireModel;

class Radio extends BladeComponent
{
    use CanHaveErrors;
    use WireModel;

    public protected(set) string $name = '';

    public private(set) string $id;

    public private(set) bool $isChecked;

    /**
     * Constructor state kept for initAttributes(), which runs once the attribute bag is known.
     */
    private bool $nameGiven;

    private bool $idGiven;

    private bool $defaultChecked;

    /**
     * @param  string|null  $name  Field `name` attribute. Optional when the tag carries `wire:model*`, which then
     *                             provides it. When instantiating the component directly without a name, write
     *                             `name: null`.
     * @param  string  $label  Label text displayed next to the radio.
     * @param  string  $value  Value submitted when this radio is selected.
     * @param  mixed  $checked  Initial selected value or boolean (overridden by `old($name)` when present; the old input is not read when the tag carries `wire:model*`).
     * @param  string|null  $id  `id` attribute. Defaults to `{name}-{value}`.
     * @param  string|null  $errorBag  Name of the validation error bag to use.
     */
    public function __construct(
        ?string $name,
        public string $label,
        public string $value,
        mixed $checked = null,
        ?string $id = null,
        ?string $errorBag = null
    ) {
        $this->name = $name ?? '';
        $this->nameGiven = $name !== null;
        $this->idGiven = $id !== null;
        $this->defaultChecked = $this->isValueChecked($checked);

        // For radio buttons, ID should be unique. If not provided, use name-value
        $this->id = $id ?? ($this->nameGiven ? $this->name.'-'.$this->value : '');

        // Determine checked state: old() takes precedence, then explicit checked param
        $oldValue = $this->nameGiven ? old($this->name) : null;

        $this->isChecked = $oldValue !== null ? (string) $oldValue === $this->value : $this->defaultChecked;

        $this->bootCanHaveErrors($this->name, $errorBag);
    }

    protected function initAttributes(): void
    {
        $this->name = $this->resolveFieldName($this->nameGiven ? $this->name : null);

        if (! $this->idGiven) {
            $this->id = $this->name.'-'.$this->value;
        }

        if ($this->hasWireModel) {
            $this->isChecked = $this->defaultChecked;
        }

        $this->bootCanHaveErrors($this->name);
    }

    public function viewName(): ?string
    {
        return 'components.forms.inputs.radio';
    }

    /**
     * Determine if the given value matches and should be checked.
     */
    protected function isValueChecked(mixed $checked): bool
    {
        if ($checked === null) {
            return false;
        }

        if (\is_bool($checked)) {
            return $checked;
        }

        return (string) $checked === $this->value;
    }
}
