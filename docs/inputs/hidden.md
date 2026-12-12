---
title: Hidden
order: 10
---

Hidden
======

The most basic usage of the component is to simply reference it with a `name` and value attribute:

```blade
    <x-hidden name="foo" value="bar" />
```

Unlike the other fields, `name` stays required here: the component does not render extra attributes, so a `wire:model` could not be written on the field. See [Livewire](../livewire.md).

[Reference on MDN, especially for attributes](https://developer.mozilla.org/en-US/docs/Web/HTML/Element/input/hidden)