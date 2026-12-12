---
title: Textarea
order: 2
---

Textarea
========

The most basic usage of the component is to simply reference it with a `name` attribute:

```blade
<x-textarea name="about" />
```

With Livewire
-------------

The `name` attribute is optional when the tag carries a `wire:model` attribute (or one of its modifiers, such as `wire:model.live`): it is taken from the model. The `id` and the validation error key follow.

```blade
<x-textarea wire:model="body" />
```

This renders a field named `body` with `id="body"`. See [Livewire](../livewire.md) for the details.

[Reference on MDN, especially for attributes](https://developer.mozilla.org/en-US/docs/Web/HTML/Element/textarea)