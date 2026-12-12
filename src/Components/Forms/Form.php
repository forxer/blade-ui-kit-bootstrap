<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Components\Forms;

use BladeUIKitBootstrap\Components\BladeComponent;
use BladeUIKitBootstrap\Concerns\FormMethod;
use InvalidArgumentException;

class Form extends BladeComponent
{
    use FormMethod;

    /** Target URL of the form (`action` attribute). Optional when the tag carries `wire:submit*`. */
    public protected(set) string $action = '';

    /** Whether an `action` attribute was given, even an empty one. */
    public private(set) bool $hasAction = false;

    /**
     * @param  string|null  $action  Target URL of the form (`action` attribute). Optional when the tag carries `wire:submit*`.
     * @param  'GET'|'POST'|'PUT'|'PATCH'|'DELETE'  $method  HTTP method. Defaults to `POST` (method spoofing for PUT/PATCH/DELETE).
     * @param  bool  $hasFiles  The form accepts file uploads (`enctype=multipart/form-data`).
     * @param  bool|null  $novalidate  Add `novalidate`. `null` falls back to the `all_forms_with_novalidate` config.
     */
    public function __construct(
        ?string $action = null,
        public string $method = 'POST',
        public bool $hasFiles = false,
        public ?bool $novalidate = null,
    ) {
        $this->action = $action ?? '';
        $this->hasAction = $action !== null;

        $this->validFormMethod();

        $this->novalidate ??= $this->config('all_forms_with_novalidate');
    }

    protected function initAttributes(): void
    {
        if (! $this->hasAction && $this->attributes->whereStartsWith('wire:submit')->isEmpty()) {
            throw new InvalidArgumentException(\sprintf(
                'The <x-%s> component needs an "action" attribute or a "wire:submit" attribute.',
                $this->componentName ?? class_basename($this)
            ));
        }
    }

    public function viewName(): ?string
    {
        return 'components.forms.form';
    }
}
