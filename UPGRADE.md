Upgrade
=======

From 3.3.x to 3.4.0
-------------------

### Nothing to do in most applications

If your application does not use Livewire, does not extend a form component and did not publish
the package views, there is nothing to do.

### If you use Livewire in a form

Fields can carry `wire:model*` without a `name`, and `form` can carry `wire:submit*` without an
`action`. See [Livewire](docs/livewire.md).

### Scripts

Nothing is required: without any change, the components push one inline script to the
`blade-ui-kit-bs-scripts` stack, as before. Recommended:

1. In your layout, replace `@stack('blade-ui-kit-bs-scripts')` with `@bladeUiKitBsScripts`. The
   script is then always in the page, so a component that appears after the first render
   (Livewire, AJAX fragment) works.
2. Rebuild the route cache (`php artisan route:cache`, or `php artisan optimize`): the directive
   points to a route of the package. While the router does not know it, the directive writes the
   script inline.
3. Once the directive is in the layout, remove `@stack('blade-ui-kit-bs-scripts')` from your
   AJAX fragments.

After updating the package, clear the compiled views (`php artisan view:clear`). Composer gives the
package files the date of the release commit and Blade only recompiles a view whose source is
newer than its compiled version, so a package view compiled before the update can keep pushing the
old inline script next to the new one: both would handle the same click.

See [Installation](docs/installation.md#script-loading).

### Published views

Publish `forms/form` and `forms/inputs/textarea` again (or port the change) to get the Livewire
behaviour. With the old published views nothing breaks: the form keeps its full markup under
`wire:submit`, and the textarea keeps reading the old input.

Publish `forms/inputs/checkbox` and `forms/inputs/radio` again too: their `aria-describedby`
attribute was written with encoded quotes and did not point to the error message. With the old
published views the attribute stays broken, as it was.

Publish `modals/confirm` and `buttons/actions/copy` again too (or port the change): they now push
the script file instead of their own script. The old published views keep their inline script. It
works alone, but next to the new one (the directive, or an unpublished view) both handle the same
click.

### If you extend a field, `form`, `label` or `error`

- `onAttributesSet()` and `initAttributes()` now run in a subclass of a field, of `form`, of
  `label` or of `error`: a hook written there was ignored and now runs.
- The `name` property of the fields and the `action` property of `form` can no longer be written
  from outside the class (`public protected(set)`). Reading them and redeclaring them in a
  subclass still work. Their constructor parameter is nullable.

### Behaviour changes

- A field without `name` and a form without `action` now throw an `InvalidArgumentException`
  naming the component, where the container used to throw.
- A field that already carried both `name` and `wire:model*` no longer reads the old input
  (`old()`): Livewire sets the value.
- The confirmation is asked again on every click. It used to be asked once for a button that stays
  in the page, because the script left a `data-confirmed` attribute on it. That attribute is no
  longer written nor read.
- "Yes" closes the confirmation modal, and a click on "Yes" is honoured once.
- A `confirm` button added after the page load is now handled. When its modal is in the page it
  asks for confirmation; otherwise its default action (link, form submission) is cancelled and an
  error is logged to the console. It used to act without confirmation.
- The tooltip of the copy button closes by itself after 2 seconds. It used to stay as long as the
  button had the focus or the pointer.
- `askConfirm()` is kept, but does nothing.


From 3.2.x to 3.3.0
-------------------

### The IDE metadata generator is removed

`forxer/blade-components-ide-helper` is abandoned, and the `blade-ui-kit-bs:ide` command is gone
with it. In your application:

1. Remove `blade-ui-kit-bs:ide` or `blade-components-ide-helper:generate` from your Composer
   scripts, and `forxer/blade-components-ide-helper` from your `require-dev`.
2. Delete the generated files you committed: `.vscode/blade-ui-kit-bootstrap.code-snippets`,
   `.vscode/blade-ui-kit-bootstrap.html-data.json` and `ide-helper/blade-ui-kit-bootstrap/ide.json`.


From 3.1.x to 3.2.0
-------------------

### Attributes read by a script are now encoded by the components

The confirmation message (`confirm`) and the help-info popover (`content`, slot, `title`) are
written into HTML attributes that a script reads back: the confirmation modal, Bootstrap's popover.
The browser decodes an attribute before handing it to the script, so a value escaped once by the
caller, as documented (`e($name)`), came back as live HTML. With a name such as
`<img src=x onerror=alert(1)>`, clicking a delete button ran the script.

The components now encode these attributes themselves. The contract does not change: these
properties are still HTML, and you still escape untrusted data, **once**, with `e()`.

1. **You escape untrusted data once with `e()`**: nothing to do. The modal and the popover display
   the same text as before, and the data can no longer inject HTML.

2. **You escaped twice to work around the defect** (`e(e($name))`): remove one `e()`. Otherwise
   the modal now shows the entities (`&lt;`, `&amp;`) instead of the characters.

   ```blade
   {{-- before --}}
   <x-btn-destroy :url="$url" :confirm="'Delete « '.e(e($item->name)).' »?'" />

   {{-- now --}}
   <x-btn-destroy :url="$url" :confirm="'Delete « '.e($item->name).' »?'" />
   ```

3. **You write `data-buk-confirm` by hand** (low-level confirm modal): the attribute is now plain
   text, injected with `textContent`.
   - With data escaped by Blade (`data-buk-confirm="Delete {{ $item->name }}?"`): nothing to do, it
     is now safe.
   - With HTML on purpose (`<br>`, `<strong>`): use the `confirm` attribute of a button component,
     which flags its message as HTML. Or add `data-buk-confirm-html` to the element, and encode
     your HTML for the attribute: `data-buk-confirm="{{ $html }}"`, where `$html` is a plain
     string (see the [confirm modal documentation](docs/modals.md#confirm-modal)).

4. **You published the package views**: report the changes into your copies, for each Bootstrap
   version you use.
   - `components/buttons/{simple-button,form-button,link-button,actions/copy}.blade.php`:
     `title="{!! e($title, false) !!}"`, `data-buk-confirm="{{ $confirm }}"` and the
     `data-buk-confirm-html` attribute.
   - `components/buttons/help-info.blade.php`: `{{ $title }}` and
     `{{ (string) ($content ?? $slot) }}` in the popover attributes. The `(string)` cast matters:
     `{{ }}` does not encode a slot (an `Htmlable`).
   - `components/modals/confirm.blade.php`: the script that fills the modal body.

A button `title` is now written without double encoding: an escaped title is unchanged, and an
unescaped quote can no longer leave the attribute. A `confirm` passed without `e()` remains
injectable, as before: escaping untrusted data is still the caller's job.


From 2.x to 3.0.0
-----------------

### `<x-btn-copy>` now uses the native Clipboard API

The copy button no longer relies on [clipboard.js](https://clipboardjs.com/): it now uses the
browser's native Clipboard API (`navigator.clipboard.writeText()`) through a single delegated
`click` listener, so buttons injected after page load (Livewire, modals) work out of the box.

The Blade API of the component is unchanged (`target`, `string` and all common button attributes),
but the rendered markup changed:

- the `btn-clipboard` class is no longer applied;
- `data-clipboard-target` / `data-clipboard-text` are replaced by `data-buk-copy-target` /
  `data-buk-copy-text` (package-scoped, consistent with the `data-buk-confirm` attributes).

What you need to do:

- **Nothing** if you only used the component as documented: no markup of yours changes.
- **Remove the ClipboardJS bootstrap** your application declared for this component, typically:

  ```js
  import ClipboardJS from 'clipboard'
  window.ClipboardJS = new ClipboardJS('.btn-clipboard')
  ```

  It is no longer needed by the package. If your application uses clipboard.js for its own
  buttons, you can keep it: the package buttons no longer match the `.btn-clipboard` selector,
  so both mechanisms coexist without double-initialization.
- **Update your selectors** if you styled or targeted `.btn-clipboard` or `data-clipboard-*`
  on the package buttons.

**Requirement:** the Clipboard API is only available in a secure context (HTTPS or `localhost`).
In a non-secure context the button displays the error tooltip.

Finally, the `clipboard.error` translation has been reworded from "Press Ctrl+C to copy" (a
clipboard.js fallback that no longer exists) to "Copy failed" (FR: "Echec de la copie" with proper
typography). If you published the package translations, update them accordingly.


From 2.4.0 to 2.4.1
-------------------

### Alert title is now rendered raw (caller escapes)

The `Alert` `title` was the last content property still auto-escaped by the package: because
`Alert` had no constructor, `title` was an auto-hydrated public property, so Blade applied
`sanitizeComponentAttribute()` (`e()`) to it while the view rendered it raw. This caused a
caller-escaped title to be **double-escaped** (`Tom & Jerry` → `Tom &amp;amp; Jerry`), and it made
`Alert` inconsistent with every other component, where content properties are constructor
parameters and escaping is the caller's responsibility.

`title` is now a constructor parameter, so `Alert` follows the same "it's up to YOU to escape"
contract as the buttons and modals.

**If you pass a pre-escaped or translated title** (the common case), this fixes a bug — no change
needed:

```blade
<x-alert variant="danger" :title="trans('error', ['name' => e($model->name)])">…</x-alert>
```

**If you passed raw, untrusted data to an alert title and relied on the package auto-escaping it,
add `e()` yourself** — the package no longer escapes it:

```blade
{{-- before: auto-escaped by the package --}}
<x-alert :title="$model->name">…</x-alert>

{{-- now: escape it yourself, like every other component --}}
<x-alert :title="e($model->name)">…</x-alert>
```

Static string titles (`title="Well done!"`) are unaffected.


From 2.0.0 to 2.0.1
-------------------

### Content properties are constructor parameters again

Version 2.0.0 moved every optional property to an auto-hydrated class property. As a side effect, Blade applied `sanitizeComponentAttribute()` (i.e. `e()`) to the content properties that the views render raw (`{!! !!}`). Content that was already escaped — or meant to be HTML — was therefore **double-escaped** (`Tom & Jerry` rendered as `Tom &amp;amp; Jerry`), and HTML could no longer be passed.

These content properties are now declared as constructor parameters again, so Blade leaves their value untouched and the documented "it's up to YOU to escape" contract is restored:

| Component | Content properties moved back to the constructor |
|-----------|--------------------------------------------------|
| LinkButton | `url`, `text`, `title`, `confirm`, `confirmTitle`, `startContent`, `endContent` |
| SimpleButton | `text`, `title`, `confirm`, `confirmTitle`, `formId`, `startContent`, `endContent` |
| FormButton | `text`, `title`, `confirm`, `confirmTitle`, `startContent`, `endContent` |
| HelpInfo | `content`, `text`, `title` |
| Confirm modal | `title` |

Configuration properties (`variant`, `size`, `icon`, booleans, …) remain auto-hydrated class properties.

**No change is required in your Blade templates** — keep escaping untrusted data yourself, exactly as the documentation already shows:

```blade
<x-btn-edit :url="$url" :title="trans('edit_tooltip', ['name' => e($model->name)])" />
```

**If you removed `e()` calls to work around the 2.0.0 double-escaping, restore them** — escaping untrusted content is your responsibility again.

**If you extended a button or the confirm modal**, the `onAttributesSet()` + `??=` pattern keeps working unchanged; you may also pass these content values to `parent::__construct()` again.


From 1.x to 2.0.0
------------------

### Slim constructors

All button base classes now have slim constructors. Constructor parameters have been drastically reduced:

| Component | v1 params | v2 params |
|-----------|-----------|-----------|
| SimpleButton | 23 | 2 (`$show`, `$hide`) |
| LinkButton | 22 | 2 (`$show`, `$hide`) |
| FormButton | 26 | 3 (`$url`, `$show`, `$hide`) |
| HelpInfo | 14 | 2 (`$show`, `$hide`) |
| Alert | 6 | 0 |
| Badge | 4 | 0 |
| Modal | 6 | 2 (`$id`, `$title`) |
| Confirm | 3 | 1 (`$id`) |
| Form Modal | 10 | 3 (`$id`, `$title`, `$action`) |

All optional properties are now class properties, automatically hydrated from the Blade attribute bag.

**Blade templates require no changes** — all attributes work the same way as before.

> **Note:** in 2.0.0 this caused content properties rendered raw (`title`, `text`, `confirm`, `startContent`, `endContent`, …) to be double-escaped. This is fixed in 2.0.1 — see [From 2.0.0 to 2.0.1](#from-200-to-201).

**If you extended a component and called `parent::__construct()` with named parameters**, you must migrate:

```php
// v1 — BREAKS in v2
parent::__construct(variant: 'primary', text: 'Save');

// v2 — use onAttributesSet() instead
protected function onAttributesSet(): void
{
    $this->variant ??= 'primary';
    $this->text ??= 'Save';
}
```

### `initAttributes()` removed

Replace with `onAttributesSet()`. No `parent::onAttributesSet()` call needed.

```php
// v1
protected function initAttributes(): void
{
    $this->variant ??= 'success';
}

// v2
protected function onAttributesSet(): void
{
    $this->variant ??= 'success';
}
```

### `onConstructing()` removed

Replace with `onAttributesSet()`. The timing is different (runs after attribute hydration instead of during construction), but the `??=` pattern ensures user-passed values take precedence.

```php
// v1
protected function onConstructing(): void
{
    $this->variant ??= 'danger';
}

// v2
protected function onAttributesSet(): void
{
    $this->variant ??= 'danger';
}
```

### Extra constructor parameters no longer needed

Components that redeclared the parent constructor to add custom parameters can now use class properties instead. The `onAttributesSet()` hook handles post-hydration logic.

```php
// v1 — 25 parameters just to add $target and $string
public function __construct(
    public ?string $target = null,
    public ?string $string = null,
    public ?string $text = null,
    // ... 22 more parameters ...
) {
    parent::__construct($text, ...);
}

// v2 — just class properties + hook
public ?string $target = null;
public ?string $string = null;

protected function onAttributesSet(): void
{
    // Use $this->target, $this->string here
}
```

### Modal optional parameters

Modal, Confirm, and Form Modal constructors now only accept required parameters. Optional parameters (`dismissable`, `size`, `centered`, `scrollable`) are class properties hydrated from attributes.

If you extend Modal and call `parent::__construct()`:

```php
// v1
parent::__construct($id, $title, $dismissable, $size, $centered, $scrollable);

// v2
parent::__construct($id, $title);
// Other properties are set via attributes or in onAttributesSet()
```

### Alert and Badge constructors removed

Alert and Badge no longer have constructors. All parameters are class properties.

### Quick migration checklist

- Replace `initAttributes()` → `onAttributesSet()` (no parent call needed)
- Replace `onConstructing()` → `onAttributesSet()` (no parent call needed)
- Remove custom constructors that only existed to add extra parameters
- Update `parent::__construct()` calls to only pass required parameters
- Blade templates: **no changes needed**


From 0.26.x to 1.0.0
--------------------

### Requirements updated

**PHP 8.4 is now required**

The minimum PHP version has been upgraded from 8.2 to 8.4. You must upgrade your PHP installation before updating to version 1.0.0.

**Laravel 12 is now required**

Only Laravel 12 is now supported. Laravel 10 and 11 are no longer supported. You must upgrade to Laravel 12 before updating to version 1.0.0.

### Configuration key renamed

The configuration key `boostrap_version` has been corrected to `bootstrap_version`

**If you have NOT published the configuration file:** No action required. The package will automatically use the corrected key.

**If you HAVE published the configuration file** (`config/blade-ui-kit-bootstrap.php`):

You need to rename the configuration key in your published file:

```php
// OLD (incorrect)
'boostrap_version' => BootstrapVersion::V5,

// NEW (correct)
'bootstrap_version' => BootstrapVersion::V5,
```

**If you are accessing this configuration programmatically in your code:**

Update any references from `config('blade-ui-kit-bootstrap.boostrap_version')` to `config('blade-ui-kit-bootstrap.bootstrap_version')`.

### New features

**Component generation command**

A new Artisan command `make:blade-ui-kit-bs-component` is available to generate custom components that extend default components. See the [Extending Components](./docs/extending-components.md) documentation for details.

**Component registration via configuration**

Custom components should now be registered in the configuration file (`config/blade-ui-kit-bootstrap.php`) using the `merge()` or `replace()` methods instead of registering them in a ServiceProvider. See the [Configuration](./docs/configuration.md#extending-components) documentation for details.


From 0.19.x to 0.24.x
---------------------

With the addition of the `DefaultComponents` class, if you have published the configuration file and want to use it, you need to adjust this file.


From 0.18.x to 0.19.x
---------------------

### Confirm modal

The component tag has been renamed from `<x-confirm-modal />` to `<x-confirm-modal />`. You need to find and replace it.

With the addition of `confirmTitle` property on the button components, the class constructor signature of these components has changed. If you have extended these classes you must modify them accordingly.


From 0.17.x to 0.18.x
---------------------

### Confirm modal

The "confirm modal" attributes have been renamed:

- from `data-bs-confirm` to `data-buk-confirm`
- from `data-bs-confirm-modal` to `data-buk-confirm-modal`
- from `data-confirm-trigger` to `data-buk-confirm-trigger`


From 0.16.x to 0.17.x
---------------------

With the addition of the `Help info button` component, if you have published the configuration file and want to use it, you need to add it to this file.

```php
    'components' => [
        // Buttons ...
        'help-info' => Buttons\HelpInfo::class,
    ]
```


From 0.15.x to 0.16.x
---------------------

The `action` FormButton attribute have been renamed to `url`.

So you need to replace `:action="` with `:url="` for :

- `<x-form-button />`
- `<x-btn-create />`
- `<x-btn-edit />`
- `<x-btn-archive />`
- `<x-btn-delete />`
- `<x-btn-restore />`
- `<x-btn-destroy />`
- `<x-btn-show />`
- `<x-btn-preview />`
- `<x-btn-move-up />`
- `<x-btn-move-down />`
- `<x-btn-enable />`
- `<x-btn-disable />`
- `<x-btn-enabled />`
- `<x-btn-disabled />`
- `<x-btn-back />`
- `<x-btn-back-list />`
- `<x-btn-back-home />`
- `<x-btn-logout />`
- `<x-btn-archives />`
- `<x-btn-recycle-bin />`


From 0.14.x to 0.15.x
---------------------

With the addition of `icon`, `startIcon` and `endIcon` properties on the button components, the class constructor signature of these components has changed. If you have extended these classes you must modify them accordingly.


From 0.13.x to 0.14.x
---------------------

With the addition of `startContent` and `endContent` properties on the button components, the class constructor signature of these components has changed. If you have extended these classes you must modify them accordingly.


From 0.11.x to 0.12.x
---------------------

### New `BootstrapVersion` enum

With the addition of the `BootstrapVersion` enum you should use it.

You will probably only need to modify the configuration file by replacing:
- `'bootstrap-4'` by `BootstrapVersion::V4`
- `'bootstrap-5'` by `BootstrapVersion::V5`

If you used character strings outside the configuration file you must replace:
- `'bootstrap-4'` by `BootstrapVersion::V4->value`
- `'bootstrap-5'` by `BootstrapVersion::V5->value`

### Renamed "button" views

If you published the views, you need to rename the file `button.blade.php` with `simple-button.blade.php`.

### Constructor signature of buttons

**All** the class constructor signature of buttons components has changed. If you have extended these classes you must modify them accordingly.


From 0.10.x to 0.11.x
---------------------

With the addition of different properties: `outline`, `no-outline`, `type`, `confirm`, `confirmId` and `formId` on the different components of the button, the class constructor signature of these components has changed. If you have extended these classes you must modify them accordingly.


From 0.9.x to 0.10.x
--------------------

### New `text` and `variant` properties

With the addition of the `text` and `variant` properties to the `FormButton` and `LinkButton` components, the class constructor signature of these two components has changed. If you have extended these classes you must modify them accordingly.

### Logout

The "logout" button becomes an "Action button", this changes its name in blade templates.

So you need to replace `<x-logout />` with `<x-btn-logout />`.

### Confirm modal

The "confirm modal" attributes have been renamed:

- from `data-confirm` to `data-bs-confirm`
- from `data-confirm-modal` to `data-bs-confirm-modal`


From 0.8.x to 0.9.x
-------------------

Confirm modals now require an id and this id should be referenced by the actionable element with the `data-confirm-modal` attribute.
