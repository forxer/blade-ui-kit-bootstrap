---
title: Time
order: 9
---

Time
====

The most basic usage of the component is to simply reference it with a `name` attribute:

```blade
<x-time name="created_at" />
```

This will output the following HTML:

```html
<input name="created_at" type="time" id="created_at" class="form-control">
```

*You can use this component in the same way as the "[Input](./docs/inputs/inputs.md#input)" component because it extends it.*

With Livewire
-------------

The `name` attribute is optional when the tag carries a `wire:model` attribute (or one of its modifiers, such as `wire:model.live`): it is taken from the model. The `id` and the validation error key follow.

```blade
<x-time wire:model="starts_at" />
```

This renders a field named `starts_at` with `id="starts_at"`. See [Livewire](../livewire.md) for the details.

[Reference on MDN, especially for attributes](https://developer.mozilla.org/en-US/docs/Web/HTML/Element/input/time)
