<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Components\Forms\Inputs;

use BladeUIKitBootstrap\Components\BladeComponent;
use BladeUIKitBootstrap\Concerns\CanHaveErrors;
use BladeUIKitBootstrap\Concerns\WireModel;
use Illuminate\Support\Collection;

class Select extends BladeComponent
{
    use CanHaveErrors;
    use WireModel;

    public protected(set) string $name = '';

    public private(set) string $id;

    public private(set) array $options;

    /**
     * Constructor state kept for initAttributes(), which runs once the attribute bag is known.
     */
    private bool $nameGiven;

    private bool $idGiven;

    /**
     * @param  string|null  $name  Field `name` attribute (also the default `id`). When omitted, taken from `wire:model*`.
     * @param  array<array-key, mixed>|Collection|null  $options  Options to render; nested arrays/collections become optgroups.
     * @param  string|array|null  $selected  Currently selected value(s) (overridden by `old($name)` when present; the old input is not read when the tag carries `wire:model*`).
     * @param  string|null  $placeholder  Optional placeholder option shown first.
     * @param  string  $labelAttribute  Attribute used as the option label. Defaults to `name`.
     * @param  string  $valueAttribute  Attribute used as the option value. Defaults to `id`.
     * @param  string|null  $id  `id` attribute. Defaults to the `name` value.
     * @param  string|null  $errorBag  Name of the validation error bag to use.
     */
    public function __construct(
        ?string $name = null,
        array|Collection|null $options = null,
        public string|array|null $selected = null,
        public ?string $placeholder = null,
        string $labelAttribute = 'name',
        string $valueAttribute = 'id',
        ?string $id = null,
        ?string $errorBag = null
    ) {
        $this->name = $name ?? '';
        $this->nameGiven = $name !== null;
        $this->idGiven = $id !== null;

        $this->id = $id ?? $this->name;
        $this->options = $this->normalizeOptions($options, $labelAttribute, $valueAttribute);
        $this->bootCanHaveErrors($this->name, $errorBag);
    }

    protected function initAttributes(): void
    {
        $this->name = $this->resolveFieldName($this->nameGiven ? $this->name : null);

        if (! $this->idGiven) {
            $this->id = $this->name;
        }

        $this->bootCanHaveErrors($this->name);
    }

    /**
     * Normalize options to array format, handling Collections and optgroups.
     */
    private function normalizeOptions(array|Collection|null $options, string $labelAttribute, string $valueAttribute): array
    {
        if ($options === null) {
            return [];
        }

        if (\is_array($options)) {
            return $this->normalizeArrayOptions($options, $labelAttribute, $valueAttribute);
        }

        return $this->normalizeCollectionOptions($options, $labelAttribute, $valueAttribute);
    }

    /**
     * Normalize array options (may contain nested arrays for optgroups).
     */
    private function normalizeArrayOptions(array $options, string $labelAttribute, string $valueAttribute): array
    {
        $normalized = [];

        foreach ($options as $key => $value) {
            if ($value instanceof Collection) {
                // Handle Collection inside array (for optgroups)
                $normalized[$key] = $value->pluck($labelAttribute, $valueAttribute)->toArray();
            } else {
                $normalized[$key] = $value;
            }
        }

        return $normalized;
    }

    /**
     * Normalize Collection options (may be nested for optgroups).
     */
    private function normalizeCollectionOptions(Collection $options, string $labelAttribute, string $valueAttribute): array
    {
        // Check if this is a Collection of Collections (optgroups)
        $firstValue = $options->first();

        if ($firstValue instanceof Collection) {
            // Nested Collections: optgroups
            return $options->map(fn ($group) => $group->pluck($labelAttribute, $valueAttribute)->toArray()
            )->toArray();
        }

        // Flat Collection: simple options
        return $options->pluck($labelAttribute, $valueAttribute)->toArray();
    }

    public function isSelected(string|array|null $value): bool
    {
        $selected = $this->hasWireModel ? $this->selected : old($this->name, $this->selected);

        if (\is_array($selected)) {
            return \in_array($value, $selected, true);
        }

        return $value === $selected;
    }

    public function viewName(): ?string
    {
        return 'components.forms.inputs.select';
    }
}
