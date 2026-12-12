<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Components\Forms\Inputs;

use BladeUIKitBootstrap\Components\BladeComponent;
use BladeUIKitBootstrap\Concerns\CanHaveErrors;
use BladeUIKitBootstrap\Concerns\WireModel;

class Textarea extends BladeComponent
{
    use CanHaveErrors;
    use WireModel;

    public protected(set) string $name = '';

    /** `id` attribute of the textarea. Defaults to the `name` value. */
    public string $id;

    /**
     * Constructor state kept for initAttributes(), which runs once the attribute bag is known.
     */
    private bool $nameGiven;

    private bool $idGiven;

    /**
     * @param  string|null  $name  Field `name` attribute (also the default `id`). When omitted, taken from `wire:model*`.
     * @param  string|null  $id  `id` attribute. Defaults to the `name` value.
     * @param  string|null  $errorBag  Name of the validation error bag to use.
     */
    public function __construct(
        ?string $name = null,
        ?string $id = null,
        ?string $errorBag = null
    ) {
        $this->name = $name ?? '';
        $this->nameGiven = $name !== null;
        $this->idGiven = $id !== null;

        $this->id = $id ?? $this->name;

        $this->bootCanHaveErrors($this->name, $errorBag);
    }

    protected function initAttributes(): void
    {
        $this->name = $this->resolveFieldName($this->nameGiven ? $this->name : null);

        if (! $this->idGiven && $this->id === '') {
            $this->id = $this->name;
        }

        $this->bootCanHaveErrors($this->name);
    }

    public function viewName(): ?string
    {
        return 'components.forms.inputs.textarea';
    }
}
