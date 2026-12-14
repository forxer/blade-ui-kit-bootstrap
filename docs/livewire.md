---
title: Livewire
order: 12
---

Livewire
========

Introduction
------------

The form fields and the form component can be used inside a Livewire component with a single attribute: `wire:model` on a field, `wire:submit` on the form.

Livewire is optional (`^3.6 || ^4.0`, only suggested by the package). Nothing changes for an application that does not have it: a tag without a `wire:model*` or `wire:submit*` attribute renders exactly as before.

Fields
------

On `input`, `text`, `email`, `password`, `date`, `time`, `textarea`, `select`, `checkbox` and `radio`, the `name` attribute is optional when the tag carries a `wire:model*` attribute (`wire:model`, `wire:model.live`, `wire:model.blur`, `wire:model.live.debounce.300ms`...). It takes the value of the first one. The error key, the default `id` and the `aria-describedby` follow from the name as usual.

| Tag | Rendered `name` | Error key | Default `id` | `old()` |
|---|---|---|---|---|
| `<x-text name="title" />` | `title` | `title` | `title` | read |
| `<x-text wire:model="title" />` | `title` | `title` | `title` | ignored |
| `<x-text wire:model.live="form.email" />` | `form.email` | `form.email` | `form.email` | ignored |
| `<x-text name="title" wire:model="interventionTitle" />` | `title` | `title` | `title` | ignored |
| `<x-radio wire:model="plan" value="pro" label="Pro" />` | `plan` | `plan` | `plan-pro` | ignored |
| `<x-text />` | exception | | | |

The Livewire validation errors then show up without anything else to write:

```blade
<x-label for="form.email">Email</x-label>
<x-text wire:model.live="form.email" required />
<x-error field="form.email" />
```

Rules
-----

- An explicit `name` always wins over `wire:model*`. To follow the Livewire errors, remove it or give it the path of the property. Only an omitted `name` is inferred: `name=""` renders a nameless field, as it always did.
- The `id` is the model, dots included (`wire:model="form.email"` gives `id="form.email"`), so that it matches `<x-label for>`, `<x-error field>` and `wire:model`. An explicit `id` always wins, and only an omitted `id` is filled.
- The old input (`old()`) is not read on a field bound by `wire:model*`: Livewire sets the value in the browser.
- The `hidden` component is not concerned: it does not render extra attributes, so `name` stays required.
- Without `name` and without `wire:model*` (or with an empty `wire:model`), an `InvalidArgumentException` names the component.
- In the field classes, `name` is declared `public protected(set)`: it is readable, but not writable from outside the class. The constructor parameter is nullable (`null` means "attribute omitted"). For `checkbox` and `radio`, it has no default value, so a direct instantiation without a name must write `name: null`.

Forms
-----

The `action` attribute of `form` is optional when the tag carries a `wire:submit*` attribute.

| Tag | Rendering |
|---|---|
| `<x-form action="/x">` | Unchanged |
| `<x-form wire:submit="save">` | `<form novalidate wire:submit="save">`: no `method`, no `action`, no CSRF token, no `_method` field |
| `<x-form action="/x" wire:submit="save">` | Unchanged (the full markup, plus the attribute) |
| `<x-form>` | `InvalidArgumentException` |

`novalidate` and `enctype` follow their usual rules (the `all_forms_with_novalidate` configuration key, `has-files`). Without an `action`, the `method` value is still validated but not rendered. An `action=""` written on the tag is not a missing `action`: it keeps the full markup.

```blade
<x-form wire:submit="save">
    <div class="mb-3">
        <x-label for="title" />
        <x-text wire:model="title" />
        <x-error field="title" />
    </div>
    <x-btn-save />
</x-form>
```

Layout
------

Put the `@bladeUiKitBsScripts` directive in your layout (see [Installation](./installation.md#blade-stacks)) as soon as a component of the package can appear in a Livewire render. Livewire inserts HTML after the first render: a script pushed to a stack by a component that was not part of the initial page would never reach the browser. The directive always puts the script in the page, so the confirmation and the copy button work on those components.

Published views
---------------

An application that published the `forms/form` and `forms/inputs/textarea` views must publish them again to get this behavior.

Not covered yet
---------------

The buttons with `confirm`, `form-button` and the modals are not yet adapted to be rendered inside a Livewire component:

- `confirm` does not hold back a `wire:click`: the Livewire action runs on the first click, confirmed or not. The confirmation only cancels the browser's default action.
- Inside a Livewire component, the confirmation modal is not rendered after the first render. A `confirm` button rendered or re-rendered by a Livewire update points to a modal that is not in the page: its default action is cancelled and an error is logged.
