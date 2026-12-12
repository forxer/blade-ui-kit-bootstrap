---
title: Date
order: 8
---

Date
====

The most basic usage of the component is to simply reference it with a `name` attribute:

```blade
<x-date name="someday" />
```

This will output the following HTML:

```html
<input name="someday" type="date" id="someday" class="form-control">
```

*You can use this component in the same way as the "[Input](./docs/inputs/inputs.md#input)" component because it extends it.*

With Livewire
-------------

The `name` attribute is optional when the tag carries a `wire:model` attribute (or one of its modifiers, such as `wire:model.live`): it is taken from the model. The `id` and the validation error key follow.

```blade
<x-date wire:model="birthday" />
```

This renders a field named `birthday` with `id="birthday"`. See [Livewire](../livewire.md) for the details.

[Reference on MDN, especially for attributes](https://developer.mozilla.org/en-US/docs/Web/HTML/Element/input/date)
