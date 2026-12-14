CHANGELOG
=========

3.4.0 (2026-12-14)
------------------

### Added

- **Livewire support for the form fields**: `name` is optional on `input`, `text`, `email`,
  `password`, `date`, `time`, `textarea`, `select`, `checkbox` and `radio` when the tag carries a
  `wire:model*` attribute. The name, the default `id` and the error key come from it, and the
  old input is not read. See [Livewire](docs/livewire.md).
- **Livewire support for the form**: `action` is optional on `form` when the tag carries a
  `wire:submit*` attribute. The form is then rendered without `method`, `action`, CSRF token nor
  method spoofing.
- `livewire/livewire` is only suggested: nothing changes for an application without Livewire.
- **A single script, served by the package**: the confirmation and copy scripts are now one
  JavaScript file, loaded by the new `@bladeUiKitBsScripts` layout directive, which replaces
  `@stack('blade-ui-kit-bs-scripts')`. With the directive, a component that appears after the
  first render (Livewire, AJAX fragment) works. Without it nothing changes: the components still
  push the script, inline, to the stack. See [Installation](docs/installation.md).
- The package now always registers a public route without middleware, `GET /blade-ui-kit-bs/script`
  (named `blade-ui-kit-bs.script`), even when the directive is not used.
- The copy button carries its feedback messages in `data-buk-copy-success` and
  `data-buk-copy-error`.

### Changed

- `onAttributesSet()` and `initAttributes()` now run on every component. They were skipped on the
  components without any settable property (`form`, `label`, `error` and the fields): a hook
  defined in a subclass of one of them now runs.
- A field without `name` and a form without `action` now fail with an `InvalidArgumentException`
  naming the component, instead of a container exception.
- The `name` property of the field components and the `action` property of `form` are now
  `public protected(set)`: they are still readable, and a subclass can still redeclare them, but
  they can no longer be written from outside the class. Their constructor parameter is nullable
  (`null` means "attribute omitted").
- A field that carries both `name` and `wire:model*` no longer reads the old input (`old()`):
  Livewire sets the value.
- Published views: publish `forms/form` and `forms/inputs/textarea` again to get the Livewire
  behaviour.
- The confirmation is asked again on every click: the `data-confirmed` attribute is no longer
  written nor read.
- "Yes" closes the confirmation modal.
- A `confirm` button added after page load is now handled. It asks for confirmation when its modal
  is in the page; otherwise its default action is cancelled and an error is logged.
- The copy feedback tooltip closes by itself after 2 seconds.
- `askConfirm()` is kept as a function that does nothing.
- Published views: publish `modals/confirm` and `buttons/actions/copy` again.

### Fixed

- `CanHaveErrors` no longer keeps the view factory in a static cache: a component reads the error
  bag of the current application (long-running processes, tests).
- `checkbox` and `radio`: the `aria-describedby` attribute of an invalid field was written with
  encoded quotes, so it did not point to the error message. It now links the field to its
  `<x-error>`. Published views: publish `forms/inputs/checkbox` and `forms/inputs/radio` again.
- Confirmation: cancelling several times and then confirming replayed the click once per attempt.
- Copy button: the feedback tooltip showed the button title instead of the message when the
  tooltip of the button was not initialised yet, and stayed on screen when the button was removed.
- Copy button: without `bootstrap.Tooltip`, the `buk-copy:*` event was not dispatched.


3.3.1 (2026-12-12)
------------------

### Removed

- **`forxer/blade-components-reflection` dependency**: `BladeComponent` now finds by itself the
  public properties a tag can set. Nothing changes at runtime. An application that calls
  `Forxer\BladeComponentsReflection\AttributeReflector` without requiring that package must now
  require it.


3.3.0 (2026-11-06)
------------------

### Removed

- **IDE metadata generator**: the `blade-ui-kit-bs:ide` command, `ServiceProvider::ideTarget()`
  and the abandoned `forxer/blade-components-ide-helper` dev dependency. Nothing changes at
  runtime. See [Upgrade](UPGRADE.md#from-32x-to-330).


3.2.1 (2026-10-21)
------------------

### Fixed

- **Boost guideline**: the 3.2.0 guideline wrote `{{ }}` as text in a Blade file. Blade compiled
  it as an empty echo, so rendering the guidelines failed (`Too few arguments to function e()`).
  The braces are now escaped (`@{{ }}`), and a test renders the guideline through Blade.


3.2.0 (2026-10-21)
------------------

### Security

- **Escaped data no longer turns into HTML in confirmation modals and help-info popovers**: the
  browser decodes an attribute before a script reads it, so a caller-escaped `e($name)` written
  raw into `data-buk-confirm`, `data-bs-content` or `data-bs-title` came back as live HTML (stored
  XSS through the confirmation modal). The components now encode these attributes, in Bootstrap 4
  and 5. See [Upgrade](UPGRADE.md#from-31x-to-320), points 1 and 2.
- **A button `title` can no longer leave its attribute**: it is now written without double
  encoding, so an escaped title is unchanged and an unescaped quote stays inside the attribute.

### Changed

- **A hand-written `data-buk-confirm` is plain text**: the modal shows it as text, unless the
  element also carries `data-buk-confirm-html`, which the button components now set. See
  [Upgrade](UPGRADE.md#from-31x-to-320), point 3.

### Added

- Tests reading the rendered attributes as a browser decodes them (`Dom\HTMLDocument`), for the
  confirm message, the button title and the help-info popover, in Bootstrap 4 and 5.


3.1.0 (2026-09-02)
------------------

### Fixed

- **`<x-btn-website>` title**: the component used `action.see_website_addresss` and its `:addresss`
  parameter, both misspelled with three `s` since `1.9.0` of
  `forxer/generic-term-translations-for-laravel`. The `2.0` release of that package renamed them to
  `action.see_website_address` / `:address`, and the component now uses the corrected key.

### Changed

- `forxer/generic-term-translations-for-laravel` now requires `^2.0`, dropping `^1.0`: the corrected
  translation key only exists there. If you published your translations, run
  `php artisan lang:update`, then delete the orphaned `see_website_addresss` entry left in your
  `lang/{locale}/action.php` files. Nothing else changes in the package API.

### Added

- Test coverage for the website button title, including the case where no `url` is given.


3.0.2 (2026-07-24)
------------------

### Fixed

- **Double escaping of bound value attributes on action buttons**: with a bound value containing
  HTML-special characters, `<x-btn-copy :string="...">` put HTML entities in the clipboard
  (e.g. `t&JY` was copied as `t&amp;JY`). The value was escaped a first time by Blade's attribute
  bag (`sanitizeComponentAttribute()`, applied to bound attributes that are not constructor
  parameters) and a second time by the component view. `Copy::$target`, `Copy::$string`,
  `Email::$address`, `Phone::$phoneNumber` and `Phone::$phoneNumberDisplayed` are now declared
  as constructor parameters — like the other content properties — so the component escapes
  exactly once. This also fixes the double-escaped `mailto:`/`tel:` URLs (even with static
  attributes) and the double/triple-escaped generated tooltips. Blade usage is unchanged.


3.0.1 (2026-07-12)
------------------

### Changed

- Slimmed Boost guidelines to pointer + critical pitfalls (details covered by the skill)


3.0.0 (2026-07-09)
------------------

### Breaking Changes

- **`<x-btn-copy>` no longer depends on clipboard.js**: the copy button now uses the browser's
  native Clipboard API (`navigator.clipboard.writeText()`). Applications no longer need to install
  the `clipboard` npm package nor expose a `window.ClipboardJS` global for this component. The
  Blade API of the component (`target`, `string` and the common button attributes) is unchanged.
  See [Upgrade](UPGRADE.md#from-2x-to-300).
- **Rendered markup changed**: the `btn-clipboard` class is no longer applied, and the
  `data-clipboard-target` / `data-clipboard-text` attributes are replaced by
  `data-buk-copy-target` / `data-buk-copy-text` (package-scoped, consistent with
  `data-buk-confirm`). This removes collisions with application-level ClipboardJS initializers
  bound to `.btn-clipboard`.
- **Secure context required**: the Clipboard API is only available over HTTPS or on `localhost`.
  In a non-secure context the button shows the error tooltip.
- **`clipboard.error` translation reworded**: "Press Ctrl+C to copy" (a clipboard.js fallback that
  no longer exists) becomes "Copy failed" (FR: "Echec de la copie" with proper typography). Update
  your published translations if any.
- **`target` / `string` are now validated**: the copy button throws an `InvalidArgumentException`
  when both attributes are defined, or when neither is. Previously an over-defined button silently
  favoured `target` and an under-defined one silently did nothing.

### Added

- The copy button dispatches bubbling `CustomEvent`s after each copy attempt: `buk-copy:success`
  and `buk-copy:error`, with the copied text in `event.detail.text`. Useful to plug custom
  feedback (toast, icon swap...) on top of — or instead of — the built-in tooltip.
- Documentation of the "AJAX fragment" pattern: end a fragment view with
  `@stack('blade-ui-kit-bs-scripts')` so component scripts travel with the injected HTML
  (see docs/installation.md).

### Changed

- The copy handler is now a single delegated `click` listener on `document`, so copy buttons
  injected after page load (Livewire, modals) work without re-initialization.
- The copy handler script is idempotent: the delegated listener is registered only once even when
  the script is included several times, e.g. when a view containing copy buttons is delivered as
  an AJAX fragment ending with `@stack('blade-ui-kit-bs-scripts')`.
- The interactive test pages no longer load clipboard.js from a CDN; their "Copy code" buttons use
  the native Clipboard API too (attribute `data-copy-target` instead of `data-clipboard-target`).


2.4.1 (2026-07-03)
------------------

### Bug Fixes

- **Alert title double-escaping**: the `Alert` component lost its constructor in 2.0.0, so `title`
  became an auto-hydrated public property. Blade applies `sanitizeComponentAttribute()` (`e()`) to
  bound attributes that are not constructor parameters, and the view renders the title raw
  (`{!! !!}`), so a caller-escaped title (e.g. `:title="trans('...', ['name' => e($model->name)])"`)
  was escaped twice — `Tom & Jerry` rendered as `Tom &amp;amp; Jerry`. The 2.0.1 fix moved the
  button and confirm-modal content properties back to their constructors but missed `Alert`. The
  `title` is now a constructor parameter again, so the "caller escapes" contract is restored and
  the title is no longer double-escaped. See [Upgrade](UPGRADE.md#from-240-to-241).


2.4.0 (2026-07-02)
------------------

- Depend on `forxer/blade-components-reflection` for runtime property reflection; move
  `forxer/blade-components-ide-helper` to `require-dev` (it is now a pure dev tool).
- Guard the IDE metadata registration behind `class_exists()` so the package boots cleanly when
  installed with `--no-dev` (the now dev-only `blade-components-ide-helper` is absent in production).


2.3.0 (2026-06-29)
------------------

### Changed

- The IDE metadata generator (`blade-ui-kit-bs:ide`) is now powered by the standalone
  `forxer/blade-components-ide-helper` package (^1.0). Generated output (snippets, VS Code Custom
  Data, PhpStorm `ide.json`) is byte-for-byte identical — an internal refactor with no behaviour change.
- The command registers its target with the shared `IdeTargetRegistry`, so the aggregate
  `blade-components-ide-helper:generate` command regenerates this package's metadata too.
  `IdeCommand` implements `target(): IdeTarget`; `ServiceProvider::ideTarget()` is the single
  source of truth for the target definition.


2.2.1 (2026-06-26)
------------------

### Bug Fixes

- **PhpStorm `ide.json`**: the file generated by `blade-ui-kit-bs:ide` was named
  `blade-ui-kit-bootstrap.ide.json` and written to `.vscode/`, so Laravel Idea never picked it
  up (it only reads files named exactly `ide.json`). It is now written as `ide.json` in a
  package-owned subfolder, `ide-helper/blade-ui-kit-bootstrap/`, which Laravel Idea
  auto-detects through its recursive scan and merges with any `ide.json` the application
  maintains for itself — so the two never collide and the file is always safe to regenerate
  (e.g. from a Composer `post-update-cmd`). Added `--ide-output=DIR` to override its directory;
  `--output` now applies to the VS Code files only.
- **VS Code snippets**: choice placeholders were emitted with a leading empty option
  (`${1|,primary,…|}`) to keep constrained values optional, but VS Code does not support empty
  choice options — it broke tab-stop navigation through the rest of the snippet. Snippets are
  now lean: required attributes as tab stops plus the primary `variant` as a (valid) value
  dropdown; `size`, `type`, `confirm-variant` and other constrained attributes are no longer
  scaffolded (a snippet choice always keeps its first value when tabbed past, which forced
  unwanted defaults). Full value completion for every attribute remains the extension's role.


2.2.0 (2026-06-25)
------------------

### Features

- **IDE metadata generator**: new `blade-ui-kit-bs:ide` Artisan command that
  introspects the registered components and generates IDE completion metadata in
  three formats:
  - `blade-ui-kit-bootstrap.code-snippets` — VS Code snippets (zero-install
    fallback): constrained-value dropdowns and slot-aware open/close.
  - `blade-ui-kit-bootstrap.html-data.json` — VS Code Custom Data
    (`html.customData` schema), consumed by a **forthcoming dedicated VS Code
    extension** to provide attribute name/value completion and hover docs inside
    `<x-...>` Blade tags (the native `html.customData` setting alone does not
    fire in Blade language mode).
  - `blade-ui-kit-bootstrap.ide.json` — PhpStorm / Laravel Idea alias→class map.
  Interactive (Laravel Prompts) or non-interactive (`--no-interaction`, for a
  Composer `post-update-cmd` hook). Respects the configured `prefix` and any
  `merge()`/`replace()` customisations.
- Factored the component attribute reflection into a shared `AttributeReflector`,
  giving the runtime hydration and the IDE generator a single source of truth.

### Documentation

- Added `docs/ide-autocomplete.md` (the command, the three outputs and their
  consumers, team wiring); linked it from the README and index, and noted the
  command in the Laravel Boost assets.

> Finalises the 2.2.0-RC series (referential enums, modal-size validation, the
> first test suite, and in-source PHPDoc IDE hints).


2.2.0-RC.2 (2026-06-24)
-----------------------

### Documentation

- Corrected the IDE-support claim from RC.1. The PHPDoc `@var`/`@param` hints power PHP-level IDE IntelliSense — hover and value completion when working with the component classes in PHP — and document the allowed values in-source, but **current IDEs do not surface attribute value completion or PHPDoc hover inside `<x-...>` Blade tags**: PhpStorm/Laravel Idea and the VS Code Laravel extension autocomplete component and attribute *names* only. Updated the README and Laravel Boost assets accordingly. All RC.1 functional changes (referential enums, modal-size validation, first test suite, `validBtnType` cleanup) remain unchanged.


2.2.0-RC.1 (2026-06-24)
-----------------------

### Features

- **IDE support**: added English PHPDoc descriptions and `@var`/`@param` literal-union types to all components, so PhpStorm/Laravel Idea and the VS Code Laravel extension show attribute descriptions on hover and autocomplete constrained values (variants, sizes, types, HTTP methods). No API change — constrained properties remain `?string`, and Blade usage is unchanged.
- Added referential string-backed enums as the single source of truth for constrained values: `BtnVariant`, `AlertVariant`, `BadgeVariant`, `BtnSize`, `BtnType`, `HttpMethod` and `ModalSize`. The validation traits now derive their allowed values from these enums instead of local array constants.
- Modal sizes (`sm`, `lg`, `xl`) are now validated against the new `ModalSize` enum on `<x-modal>` and the form modal. An invalid size now throws an `InvalidArgumentException` (it was previously ignored silently).
- Added the package's first test suite (Pest + Orchestra Testbench), including two guard tests: a synchronization guard keeping each `@var` union aligned with its enum, and a completeness guard ensuring every public attribute and promoted constructor parameter is documented.

### Refactor

- Removed the unused `$default` parameter from the internal `validBtnType()` method (dead code; `FormButton` keeps its `submit` default via its property initializer).


2.1.0 (2026-06-24)
------------------

### Features

- Added `btn-duplicate` action button (extends `LinkButton`, `warning` variant, text from `action.duplicate`)


2.0.1 (2026-06-17)
------------------

### Bug Fixes

- Restore content properties (`title`, `text`, `confirm`, `confirmTitle`, `startContent`, `endContent`, `url`, `content`) as constructor parameters so Blade no longer double-escapes pre-escaped or HTML content passed to buttons and the confirm modal


2.0.0 (2026-04-13)
------------------

### Breaking Changes

- **BREAKING:** Slim constructors for all button components — `SimpleButton` (23 → 2 params), `LinkButton` (22 → 2), `FormButton` (26 → 3), `HelpInfo` (14 → 2)
- **BREAKING:** Slim constructors for `Alert` (6 → 0), `Badge` (4 → 0), `Modal` (6 → 2), `Confirm` (3 → 1), Form Modal (10 → 3)
- **BREAKING:** Removed `onConstructing()` hook — replaced by `onAttributesSet()`
- **BREAKING:** `initAttributes()` moved from constructor to `withAttributes()` lifecycle — now runs after `onAttributesSet()`
- **BREAKING:** Action buttons with custom constructors (`Copy`, `Email`, `Phone`) no longer redeclare the parent constructor — extra parameters are now class properties

### Features

- Two-hook extension model: `onAttributesSet()` for applications (no parent call needed), `initAttributes()` for package internals
- All optional component properties are now hydrated automatically from the attribute bag with type coercion
- Blade templates require **no changes** — all attributes work the same way

### Bug Fixes

- Fixed `confirmId` double-prefix issue on action buttons (e.g., `'simple-button-save-xyz'` → `'save-xyz'`)


1.4.0 (2026-04-12)
------------------

### Features

- Added automatic hydration of extra public properties from the attribute bag in `BladeComponent`
- Added `onAttributesSet()` hook for extended components, called after extra properties are hydrated from attributes
- Added `refreshComponentData()` to fix Blade lifecycle timing issue where property modifications in `onAttributesSet()` were invisible to the view


1.3.0 (2026-03-23)
------------------

- Added support for Laravel 13
- Aligned Boost guidelines


1.2.1 (2026-03-03)
------------------

### Bug Fixes

- Fixed code snippet format in Boost guidelines to use `@verbatim` / `<code-snippet>` syntax


1.2.0 (2026-03-03)
------------------

### Features

- Added Laravel Boost assets (`resources/boost/`):
  - Guidelines (`guidelines/core.blade.php`): package overview, component families, and extension instructions
  - Skill (`skills/blade-ui-kit-bootstrap/SKILL.md`): detailed usage patterns, Blade examples, extension hooks, config keys, and layout stacks


1.1.1 (2026-02-02)
------------------

### Documentation

- Reorganized documentation order for logical hierarchy (setup → components → advanced)


1.1.0 (2026-02-02)
------------------

### Documentation

- Fixed documentation mentioning non-existent `ModalVariant` trait
- Removed documentation for non-existent `all_modal_outline` configuration option
- Fixed Rector PHP version target in documentation (8.2 → 8.4)
- Migrated documentation structure for Savane compatibility:
  - Added YAML front-matter (title, order) to all documentation files
  - Created `docs/_index.md` as documentation home page
  - Created `buttons/_index.md` and `inputs/_index.md` for section indexes
  - Merged `alerts/alert.md` into `alerts.md` (single file, no subfolder needed)
  - Merged `badges/badge.md` into `badges.md` (single file, no subfolder needed)
  - Converted `## Heading` syntax to underline syntax for H1/H2
  - Updated internal links in README.md


1.0.2 (2025-12-25)
------------------

### Bug Fixes

- Fixed missing anonymous components for test pages (`table-of-contents`, `demo-with-code`)
- Test pages now use default components to work independently of app configuration
- Added warning note on test pages about potential rendering differences with app


1.0.1 (2025-11-04)
------------------

### Bug Fixes

- Fixed test views being scanned by Laravel's view optimization (`php artisan optimize`)
  - Moved test views from `resources/views/tests/` to `resources/views-tests/`
  - Test views now use a separate namespace (`blade-ui-kit-bootstrap-tests`)
  - Removed `loadViewsFrom()` for test views in ServiceProvider to prevent them from being scanned during optimization
  - Test views namespace is now registered dynamically via `view()->addNamespace()` in `TestController` constructor
  - Updated all test view references to use `blade-ui-kit-bootstrap-tests::` namespace
  - Updated documentation to reflect the new test views architecture


1.0.0 (2025-10-15)
------------------

### Breaking Changes

- **BREAKING:** Minimum PHP version is now 8.4
- **BREAKING:** Only Laravel 12 is supported (dropped Laravel 10 and 11)
- **BREAKING:** Fixed configuration key typo: `boostrap_version` is now correctly named `bootstrap_version`

### Features

- Added `make:blade-ui-kit-bs-component` command to generate custom components extending defaults
- Added Alert component with dismissible, title, and icon support
- Added Badge component with pill style support
- Added Checkbox component with validation error handling and old value persistence
- Added Radio component with validation error handling and old value persistence
- Added test routes and views for component demonstration (enabled via `enable_test_routes` config, default: `APP_DEBUG`)
  - Test pages available at `/blade-ui-kit-bs/tests` with examples for all components
  - Interactive examples with code snippets for all components
- Added documentation for `initAttributes()` and `onConstructing()` lifecycle hooks
- Added comprehensive documentation for extending components (`docs/extending-components.md`)
- Improved `help-info` component to accept content via slot in addition to `content` attribute
- Improved `select` component to accept options via slot (HTML `<option>` tags) in addition to `options` attribute
  - The `options` parameter is now optional, allowing full HTML control with `<option>` and `<optgroup>` tags
- Improved `modal` and `form-modal` components with explicit attributes for modal dialog styling
  - Added `size` attribute for modal sizes: `sm`, `lg`, `xl`
  - Added `centered` boolean attribute for vertically centered modals
  - Added `scrollable` boolean attribute for scrollable modal content

### Bug Fixes

- Fixed typo: `middelware` → `middleware`
- Fixed typo: `boostrap` → `bootstrap`
- Fixed incorrect Blade directive structure in modal components (Bootstrap 4 and 5)
  - Fixed unclosed `@isset/@else/@endif` blocks in `modal.blade.php` and `form.blade.php`
  - Each conditional branch now properly closes its HTML tags
- Fixed Blade parsing issues in checkbox component by replacing inline `@if/@endif` with ternary expressions
- Fixed undefined `$errors` variable in test views by sharing ViewErrorBag in TestController


0.26.2 (2024-04-30)
-------------------

- Fix previous


0.26.1 (2024-04-30)
-------------------

- Added missing `show` and `hide` properties


0.26.0 (2024-04-11)
-------------------

- Added `show` and `hide` properties to button components


0.25.0 (2024-03-22)
-------------------

- Added support for Laravel 12


0.24.4 (2024-03-21)
-------------------

- Fixed #28 `visually-hidden` isn't a bootstrap 4 class
- Use Rector 2


0.24.3 (2024-12-04)
-------------------

- Extracted `<x-confirm-modal />` component from elements attributes


0.24.2 (2024-12-04)
-------------------

- Fixed like in 0.24.1 for `<x-btn-copy />` action button component


0.24.1 (2024-12-03)
-------------------

- Removed "partials" which cause bugs in a Livewire context


0.24.0 (2024-10-26)
-------------------

- Added `DefaultComponents` class


0.23.1 (2024-10-25)
-------------------

- Replaced all "modal-confirm" by "confirm-modal"


0.23.0 (2024-10-22)
-------------------

- Added `<span class="btn-text">` on button text


0.22.0 (2024-10-15)
-------------------

- Added `<x-btn-copy />` action button component
- The shared button code has been put into Blade partials


0.21.0 (2024-10-14)
-------------------

- The `href` attribute of link buttons is not mandatory
- Added `<x-btn-email />` action button component
- Added `<x-btn-phone />` action button component
- Added `<x-btn-website />` action button component
- Documentation fixes and improvements


0.20.1 (2024-10-02)
-------------------

- Forms : `@csrf` and `@method` only when needed


0.20.0 (2024-10-01)
-------------------

- Added `variant` property to "modal components"
- Added `outline` property to "modal components", with possibility of global configuration and associated `no-outline` property
- Added `confirmVariant` property to "button components"


0.19.2 (2024-09-25)
-------------------

- Inversion of method invocation: `onConstructing()` before `initAttributes()`


0.19.1 (2024-09-23)
-------------------

- Inverting modal buttons


0.19.0 (2024-09-23)
-------------------

- Added `<x-form-modal />` component
- Renamed from `<x-modal-confirm />` to `<x-confirm-modal />`
- Added `<x-btn-modal-confirm-yes />` and `<x-btn-modal-confirm-no />` action buttons for confirm modal component
- Added `confirmTitle` attribute to button components
- Added `<x-btn-cancel />` action button component
- Refactored confirm modal component views


0.18.0 (2024-09-18)
-------------------

- The "confirm modal" attributes have been renamed from `data-bs-*` to `data-buk-*`
- Systematically add a prefix to "action buttons" components


0.17.3 (2024-09-12)
-------------------

- Set default variant type of "Save" to 'success'


0.17.2 (2024-09-05)
-------------------

- Set default button type and let user define one


0.17.1 (2024-09-04)
-------------------

- Fixed "Save" button


0.17.0 (2024-09-04)
-------------------

- Added `Help info button` component


0.16.1 (2024-09-03)
-------------------

- Fixed "Disable" and "Enable" action buttons


0.16.0 (2024-09-03)
-------------------

- Introduced `initAttributes()` and `onConstructing()` methods
- Renamed `action` attribute to `url` for "FormButton" component
- Renamed `action` attribute to `url` for every "Action buttons" components


0.15.0 (2024-09-01)
-------------------

- Added `$icon`, `$startIcon` and `$endIcon` properties to button components


0.14.5 (2024-08-31)
-------------------

- Improved button documentation


0.14.4 (2024-08-31)
-------------------

- Added new dedicated action button components views for Boostrap 4


0.14.3 (2024-08-30)
-------------------

- Experimental : added dedicated views for action button components (only for Boostrap 5 first)
- Various consolidations


0.14.2 (2024-08-30)
-------------------

- Fixed "Disabled" and "Enabled" action buttons
- Experimental : added `$startContent` and `$endContent` properties to button components


0.14.1 (2024-08-28)
-------------------

- Maintenance


0.14.0 (2024-06-16)
-------------------

- Added `all_forms_with_novalidate` global configuration value


0.13.1 (2024-05-10)
-------------------

- Small typos


0.13.0 (2024-04-01)
-------------------

- Added support for Laravel 11


0.12.2 (2024-02-28)
-------------------

- Fixed "Logout" translation


0.12.1 (2024-02-28)
-------------------

- Fixed "Logout" translation


0.12.0 (2024-02-27)
-------------------

- Added `BootstrapVersion` enum
- Added `size`, `lg` and `sm` properties to buttons
- Added `hide-text` property to buttons for future features...
- Added new "Action buttons" components:
    - Preview button
    - Move up button
    - Move down button
    - Enable button
    - Disable button
    - Enabled button
    - Disabled button
- Renamed `button.blade.php` views to `simple-button.blade.php`
- Rewrote all button component class constructor signatures
- Replaced the native PHP function `ucfirst()` with the Laravel method `Str::ucfirst()` to support multi-byte strings


0.11.1 (2024-02-21)
-------------------

- Default `all_buttons_outline` config value to `false`


0.11.0 (2024-02-21)
-------------------

- Renamed `Button` component to `SimpleButton`
- Added `outline` property to buttons, with possibility of global configuration and associated `no-outline` property
- Added `confirm`, `confirmId` and `formId` properties to `SimpleButton` components
- Added `type` property to `FormButton` and `SimpleButton` components
- Added new "Action buttons" components:
    - Show button
    - Restore button
    - Back button
    - Save button
    - Archive button
    - Archives button
    - Recycle Bin button
- Added missing "Simple Button" view for Bootstrap 4
- Fixed alloweb button variants


0.10.0 (2024-02-13)
-------------------

- Added `text` and `variant` properties to `FormButton` and `LinkButton` components
- Added `confirmId` property to `LinkButton` component
- Added `Button` component
- Added first "Action buttons" components:
    - Create button
    - Edit button
    - Delete button
    - Destroy button
- The "logout" button becomes an "Action button"
- Renamed confirm modal data attributes
- Fixed button tooltip for `title` property in Bootstrap 5


0.9.1 (2023-11-07)
------------------

- Input value could be null
- Fix doc URLs


0.9.0 (2023-11-06)
------------------

- Moved documentation in `/docs` directory
- Added `title`, `confirm` and `disabled` properties to the `FormButton` component
- Added `LinkButton` component
- Added `Text` input component
- Renamed `HasFormMethod` trait to `FormMethod`
- Inherited views for child components


0.8.4 (2023-11-03)
------------------

- Updated QA tools


0.8.3 (2023-08-19)
------------------

- Removed CRSF token on form with GET method
- Removed textarea rows attribute
- Enhanced strict type declarations


0.8.2 (2023-08-14)
------------------

- Added QA tools


0.8.1 (2023-08-02)
------------------

- Added an important note regarding values passed to input fields
- Added a note for select multiple


0.8.0 (2023-06-27)
------------------

- Decoupling of Blade UI Kit, the package is now independent
- Dropped support for Laravel < 10
- Dropped support for PHP < 8.2


0.7.0 (2023-06-23)
------------------

- Added Confirm Modal component
- Added missing input hidden views


0.6.0 (2023-06-22)
------------------

- Added required Blade Stacks
- Added Logout form button component
- Added Modal component


0.5.0 (2023-05-20)
------------------

- Added Form Button component


0.4.0 (2023-05-12)
------------------

- Added built-in "select" component


0.3.0 (2023-05-11)
------------------

- Support multiple Bootstrap versions
- Added ability to define prefix
- Added built-in components:
    - Date
    - Time
    - Hidden


0.2.0 (2023-04-29)
------------------

- #5 Remove :errors="$errors" attribute


0.1.0 (2023-04-14)
------------------

- First pre-release with:
    - Input
    - Email
    - Password
    - Label
    - Error
    - Form
