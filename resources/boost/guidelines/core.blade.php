# blade-ui-kit-bootstrap

- Blade components styled with Bootstrap 4/5 (forms, inputs, buttons, modals, alerts, badges); auto-handles CSRF, method spoofing, validation state and old values.
- SECURITY: content attributes (`title`, `text`, `confirm`, `startContent`, `endContent`, `content`) are rendered raw to allow HTML: escape untrusted data yourself, once, with `e()`, never `e(e())`. A hand-written `data-buk-confirm` is plain text: escape it with `@{{ }}`.
- LIVEWIRE (optional): fields (all but `hidden`) need no `name` when the tag carries `wire:model*`, and the form component needs no `action` when it carries `wire:submit*`.
- LAYOUT: `@@bladeUiKitBsScripts` replaces the scripts stack and is required for components that appear after the first render (Livewire, AJAX).
- IMPORTANT: Activate `blade-ui-kit-bootstrap` skill for the component list, extension patterns and config keys.
