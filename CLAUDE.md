# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a Laravel package that provides Blade components styled with Bootstrap (4 and/or 5). It offers pre-built UI components like forms, inputs, buttons, and modals with Bootstrap styling. The package was originally inspired by Blade UI Kit but has been decoupled to simplify the codebase.

**Package name:** `forxer/blade-ui-kit-bootstrap`
**PHP version:** ^8.4
**Laravel version:** ^12.0 || ^13.0
**Main namespace:** `BladeUIKitBootstrap`

## Development Commands

### Code Quality

```bash
# Format code using Laravel Pint
vendor/bin/pint

# Run Rector for automated refactoring
vendor/bin/rector process
```

### Component Generation

```bash
# Generate a custom component that extends a default component
php artisan make:blade-ui-kit-bs-component ComponentName --extends=component-alias

# Examples:
php artisan make:blade-ui-kit-bs-component CustomSaveButton --extends=btn-save
php artisan make:blade-ui-kit-bs-component DangerModal --extends=modal
php artisan make:blade-ui-kit-bs-component PhoneInput --extends=text

# Force overwrite existing component
php artisan make:blade-ui-kit-bs-component ComponentName --extends=component-alias --force

# The command will:
# 1. Create app/View/Components/[ParentStructure]/ComponentName.php
#    (respects parent component directory structure)
# 2. Optionally create resources/views/components/[parent-structure]/component-name.blade.php (asks user, defaults to no)
# 3. Show instructions for registering the component in config/blade-ui-kit-bootstrap.php
#    with both merge() and replace() options

# Directory Structure Examples:
# - Extending btn-save creates: app/View/Components/Buttons/Actions/ComponentName.php
# - Extending modal creates: app/View/Components/Modals/ComponentName.php
# - Extending text creates: app/View/Components/Forms/Inputs/ComponentName.php

# Registration is done in config/blade-ui-kit-bootstrap.php using:
# - merge() to add as a new component alongside the default
# - replace() to override the default component completely
```

### Publishing Assets (for testing)

```bash
# Publish configuration
php artisan vendor:publish --tag="blade-ui-kit-bootstrap-config"

# Publish views
php artisan vendor:publish --tag="blade-ui-kit-bootstrap-views"

# Publish translations
php artisan vendor:publish --tag="blade-ui-kit-bootstrap-translations"
```

## Architecture

### Component System

The package uses a dual-view approach to support both Bootstrap 4 and 5:

- **View directories:** `resources/views/bootstrap-4/` and `resources/views/bootstrap-5/`
- **Test views directory:** `resources/views-tests/` (separate namespace to avoid view optimization caching)
- **Version selection:** Configured via `config/blade-ui-kit-bootstrap.php` using `BootstrapVersion` enum
- **Base component:** All components extend `BladeUIKitBootstrap\Components\BladeComponent`

The `BladeComponent` base class automatically resolves the correct view path based on the configured Bootstrap version. The `viewPath()` method prepends the Bootstrap version directory to all component views.

Test views are loaded with the `blade-ui-kit-bootstrap-tests` namespace and stored in `resources/views-tests/` to prevent them from being scanned by `php artisan view:cache`.

### Component Registration

Components are registered through the `DefaultComponents` class (src/DefaultComponents.php) which provides a fluent API for:
- Disabling components with `except()`
- Replacing component classes with `replace()`
- Replacing component aliases with `replaceAlias()`
- Merging custom components with `merge()`

The `ServiceProvider` loads components from the configuration array during boot.

**Custom component registration**: Instead of registering components in a ServiceProvider using `Blade::component()`, use the package configuration file (`config/blade-ui-kit-bootstrap.php`) with the fluent API:

```php
'components' => ServiceProvider::defaultComponents()
    ->merge([
        'custom-alias' => \App\View\Components\CustomComponent::class,
    ])
    ->replace([
        'btn-save' => \App\View\Components\Buttons\Actions\CustomSave::class,
    ])
    ->components(),
```

### Key Traits

Located in `src/Concerns/`:

- **AlertIcons:** Manages icon formatting for alerts
- **AlertVariant:** Handles Bootstrap alert color variants
- **BadgeVariant:** Handles Bootstrap badge color variants
- **BtnType:** Validates button types (button, submit, reset)
- **BtnVariant:** Handles Bootstrap button color variants (primary, secondary, success, etc.)
- **BtnSize:** Manages button sizes (sm, lg)
- **BtnIcons:** Manages icon formatting for buttons (start/end icons)
- **CanHaveErrors:** Integrates with Laravel's validation error bags
- **FormMethod:** Handles HTTP method spoofing for forms (PUT, PATCH, DELETE)
- **WireModel:** Infers the field name from the first `wire:model*` attribute when `name` is omitted (`resolveFieldName()`), and exposes `$hasWireModel`

### Extra Properties Hydration

All public class properties not in the constructor are automatically hydrated from the Blade attribute bag with type coercion. This is the core mechanism for slim constructors — most component properties are class properties, not constructor parameters.

- **Mechanism:** `BladeComponent::withAttributes()` override scans for extra public properties, hydrates them from attributes, calls `onAttributesSet()`, then `initAttributes()`, then `refreshComponentData()` to fix Blade's lifecycle timing
- **Hook:** `onAttributesSet()` — the application extension hook. Set defaults with `??=`. No `parent::onAttributesSet()` call needed — the package's `initAttributes()` runs automatically after.
- **Performance:** Reflection results cached per class via `resolveExtraProperties()` and `$extraPropertiesCache`
- **Filter:** Properties with `private(set)` or `protected(set)` visibility are skipped (not settable from outside)
- **Documentation:** See the "Adding Custom Properties" section in `docs/extending-components.md`
- **Hooks scope:** `onAttributesSet()` and `initAttributes()` run for every component, including those without any settable property (`form`, `label`, `error`, the fields)

### Livewire

Livewire is optional (`suggest` in `composer.json`, `require-dev` for the tests). Invariant: an application without Livewire works as before, and a tag without `wire:model*` or `wire:submit*` renders the same HTML.

- No Livewire class, directive or macro in `src/` nor in `resources/views/`: attributes are read with `$this->attributes->whereStartsWith('wire:model')`, never with `$attributes->wire()`
- Guards in `tests/Unit/NoLivewireDependencyTest.php`
- Livewire tests live in `tests/Livewire` and extend `LivewireTestCase`; they are skipped when Livewire is not installed
- User documentation: `docs/livewire.md`

### Artisan Commands

The package provides Artisan commands registered in `src/Commands/`:

- **MakeComponent** (`make:blade-ui-kit-bs-component`): Generates custom component classes that extend default components
  - Uses Laravel Prompts for modern, interactive CLI experience
  - Uses stubs from `stubs/component.stub`, `stubs/component-with-view.stub`, and `stubs/component.view.stub`
  - Registered in `ServiceProvider::configureCommands()`
  - Displays available components in a formatted table when no parent is specified
  - Generates both PHP class and optional Blade view file
  - **Automatically preserves parent component directory structure**: extracts the path after `BladeUIKitBootstrap\Components\` from parent class and recreates it in `App\View\Components\`
  - Example: extending `BladeUIKitBootstrap\Components\Buttons\Actions\Save` creates `App\View\Components\Buttons\Actions\CustomSaveButton.php`

### Component Categories

1. **Alerts** (`src/Components/Alerts/`)
   - Alert with dismissible, title, and icon support

2. **Badges** (`src/Components/Badges/`)
   - Badge with pill style support

3. **Buttons** (`src/Components/Buttons/`)
   - Simple, form, and link buttons
   - Pre-configured action buttons (Save, Delete, Edit, Create, Cancel, etc.)
   - Help/info buttons

4. **Forms** (`src/Components/Forms/`)
   - Form wrapper with CSRF protection and method spoofing
   - Label with automatic translation support
   - Error display with validation integration

5. **Inputs** (`src/Components/Forms/Inputs/`)
   - Text, email, password, date, time, textarea, select, hidden, checkbox, radio
   - Automatic validation state (`is-invalid` class)
   - Old value persistence

6. **Modals** (`src/Components/Modals/`)
   - Classic modal
   - Form modal (with CSRF and method spoofing)
   - Confirm modal (yes/no actions)

### Configuration

The config file (`config/blade-ui-kit-bootstrap.php`) supports:

- Component registration customization
- Bootstrap version selection (V4 or V5)
- Component prefix (to avoid naming conflicts)
- Global form behavior (`all_forms_with_novalidate`)
- Global button styling (`all_buttons_outline`)
- Button icon formats (for Bootstrap Icons, FontAwesome, etc.)
- Alert icon format (`alert_icon_format`)
- Test routes toggle (`enable_test_routes`, defaults to `APP_DEBUG`)

### Bootstrap Version Switching

- **Default:** Bootstrap 5 (set in config)
- **Per-route switching:** Use the `BladeUiKitBootstrap4` middleware to switch to Bootstrap 4 for specific routes
- **Implementation:** The middleware sets the config value dynamically per request

### Blade Stacks

Components use Laravel's Blade stacks for additional assets:
- `blade-ui-kit-bs-styles` - Additional CSS
- `blade-ui-kit-bs-html` - Additional HTML (e.g., modal markup)

JavaScript is loaded by the `@bladeUiKitBsScripts` layout directive (see "Script" below). The
`blade-ui-kit-bs-scripts` stack remains as the fallback for an application whose layout does not use the
directive: the components push the script to it, inline.

### Script

- **Location:** `resources/js/blade-ui-kit-bootstrap.js`, the only JavaScript of the package (confirm modal and copy
  button). A plain hand-written script, delivered as is: no compilation, no minification, no translated
  text (the copy messages travel in `data-buk-copy-success` and `data-buk-copy-error`).
- **Output:** `BladeUIKitBootstrap\Scripts` is the single source of the HTML written for the script:
  `tag()`, `inline()`, and `render()` (the tag when the router knows the `blade-ui-kit-bs.script` route,
  the inline script otherwise). The directive compiles to a call to it, never to a frozen URL.
- **Route:** `routes/script.php`, served by `ScriptController`, no middleware (no session, no cookie).
- **Stack:** the views push the script **inline** (`Scripts::inline()`) with `@pushOnce`, never the tag:
  an application without the directive must not depend on a request.
- **Tests:** `npm test` (`node --test` and jsdom, in `tests/js`) proves the behaviour; it is not part of
  `composer test`. The guards kept in the PHP suite are in `tests/Unit/ScriptFileTest.php`.

### Laravel Boost Assets

The package provides Laravel Boost integration assets in `resources/boost/`:
- **Guidelines** (`guidelines/core.blade.php`): Package overview for AI assistants
- **Skill** (`skills/blade-ui-kit-bootstrap/SKILL.md`): Detailed usage patterns, extension hooks, config keys, and layout stacks

**Important:** These files must be kept up to date when components, configuration keys, or usage patterns change. When adding, renaming, or removing components or config options, update the corresponding Boost assets accordingly.

### Attribute Reflection

`BladeComponent::settableProperties()` finds the public properties a tag can set: static and
promoted properties, `private(set)`/`protected(set)` setters and the properties of
`Illuminate\View\Component` are excluded. `resolveExtraProperties()` caches the result per class,
and `tests/Unit/ExtraPropertiesTest.php` pins the list.

This code used to come from the `forxer/blade-components-reflection` dependency, removed in 3.3.1:
do not reintroduce it.

The IDE metadata generator (`blade-ui-kit-bs:ide`, built on `forxer/blade-components-ide-helper`)
was removed in 3.3.0, together with that dev dependency: do not reintroduce it.

## Code Style

### Rector Configuration

The project uses Rector (rector.php), following the shared AXN template (Redmine #27537), with:
- PHP sets matching the `php` constraint of `composer.json` (`withPhpSets()` without arguments)
- Laravel-specific refactoring rules
- Prepared sets: dead code, code quality, coding style, type declarations (the others disabled)
- Paths: `routes/` and `src/`

### Pint Configuration

Uses Laravel preset (pint.json) with custom rules:
- Native function invocation for compiler optimized functions
- Blank lines before control structures
- `new_with_parentheses`: parentheses required for named classes (`new Foo()`), not for anonymous classes

## Localization

- Translation files in `lang/en/` and `lang/fr/`
- Translations provided for: `alert`, `clipboard`, `modal`
- Integrates with `forxer/generic-term-translations-for-laravel` for generic terms

## Important Patterns

### Adding New Components

1. Create PHP class in appropriate `src/Components/` subdirectory
2. Extend `BladeComponent` and implement `viewName()` method
3. Create matching views in both `resources/views/bootstrap-4/` and `resources/views/bootstrap-5/`
4. Register component alias in `DefaultComponents::__construct()`
5. Add documentation in `docs/` directory

### Component View Resolution

Components should implement `viewName()` to return just the component name (e.g., `'components.buttons.simple-button'`). The base class automatically prepends the Bootstrap version prefix via `viewPath()`.

### Error Handling

Components that display form inputs should use the `CanHaveErrors` trait to integrate with Laravel's validation. This trait:
- Accesses the shared ViewErrorBag
- Supports custom error bags
- Provides `hasErrors()` and `messages()` methods
- Automatically applies Bootstrap's `is-invalid` class

### Button Icon Configuration

To support different icon libraries (Bootstrap Icons, FontAwesome), use sprintf-compatible format strings in config:
- `btn_start_icon_format`: Icon before button text
- `btn_end_icon_format`: Icon after button text

Example: `'<i class="bi bi-%s"></i>'` for Bootstrap Icons

## Known Issues and Corrections

### Configuration Key Name (CORRECTED)

**Important:** The configuration key for Bootstrap version is `bootstrap_version` (with two 'o's), not `boostrap_version`.

This typo was present throughout the codebase and has been corrected in:
- `config/blade-ui-kit-bootstrap.php` - Configuration file
- `src/Http/Middleware/BladeUiKitBootstrap4.php` - Middleware for version switching
- `src/Components/BladeComponent.php` - Base component view resolution
- `src/Concerns/BtnVariant.php` - Button variant validation

When accessing this configuration, always use:
```php
$this->config('bootstrap_version')  // CORRECT
```

Not:
```php
$this->config('boostrap_version')   // INCORRECT (typo)
```

### Test Views Architecture

**Important:** Test views are stored in a separate `resources/views-tests/` directory with a dedicated namespace `blade-ui-kit-bootstrap-tests`.

**Why:** This prevents test views from being scanned by Laravel's view optimization (`php artisan optimize` / `php artisan view:cache`), which would cause errors because components aren't registered yet during optimization.

**Implementation:**
- Test views are **NOT** loaded via `loadViewsFrom()` in the ServiceProvider (to avoid being scanned during optimization)
- The `TestController` dynamically registers the namespace using `view()->addNamespace()` in its constructor
- The namespace is only registered when test routes are actually accessed
- Test views use the `blade-ui-kit-bootstrap-tests::` namespace prefix for all view calls
- Test views are completely separate from the main `blade-ui-kit-bootstrap::` namespace

**When adding new test pages:**
1. Create views in `resources/views-tests/`
2. Use `blade-ui-kit-bootstrap-tests::` namespace for all view references (includes, extends, components)
3. Never reference test views from main package views
4. Test views are only loaded when the TestController is instantiated

### Common Pitfalls to Avoid

1. **Typos in "Bootstrap":** The word "Bootstrap" has two 'o's and two 't's. Watch for common typos like "boostrap" or "botstrap".

2. **Unused Imports:** The package is decoupled from `blade-ui-kit/blade-ui-kit` and should not import classes from the `BladeUIKit` namespace. All component classes should extend `BladeUIKitBootstrap\Components\BladeComponent`.

3. **Documentation Typos:** Common words like "middleware" should be spelled correctly in documentation files.

4. **Bootstrap Version Configuration:** When adding features that differ between Bootstrap 4 and 5, always check the version using `$this->config('bootstrap_version')` and ensure both versions are supported.

5. **Test Views Location:** Never place test views in `resources/views/`. They must be in `resources/views-tests/` with the separate namespace.

6. **Attributes read back by a script:** content properties are HTML that the caller escapes once.
   When a view writes one into an attribute that a script reads (`data-buk-confirm`, the help-info
   popover attributes), encode it whole with `{{ }}` (cast a slot to string first: `e()` does not
   encode an `Htmlable`), otherwise the browser decoding turns the caller's escaping back into HTML.
   A `title` read as tooltip text is written with `e($title, false)`. Tests read attributes through
   `Dom\HTMLDocument` (`tests/Feature/AttributeEncodingTest.php`).

## Future Improvements

### Documentation Enhancement (TODO)

The current documentation is functional but doesn't fully showcase the package's value proposition. A future revision should better highlight:

- **Automatic validation integration**: `is-invalid` class, `aria-describedby` for accessibility
- **Old value persistence**: Automatic `old()` value handling for form repopulation
- **Dual Bootstrap support**: Seamless switching between Bootstrap 4 and 5 via configuration
- **Pre-configured action buttons**: Ready-to-use Save, Delete, Edit, Create, Cancel buttons
- **Component extension system**: Artisan command for creating custom components
- **Interactive test pages**: Live component demonstrations with copy-to-clipboard

The documentation should convey that this is a productivity tool for Laravel forms, not just a Bootstrap wrapper.

## Git workflow

Two long-lived branches: `main` (default, latest published) and `develop` (next version). Base work
on `develop`, PR `develop → main`, tag the release on `main`.

**Tag style:** this is a Packagist library, tagged **without a `v` prefix** (e.g. `2.3.0`). The
sibling VS Code extension repo uses `v2.3.0`; match each repo's existing convention.

## Working constraints

- **Never tag/release or `git push` without an explicit request.** The user tests manually first and
  drives all GitHub/Packagist actions himself.
- **Never commit without proposing the message first** (Conventional Commits) and getting approval.
- **No reference to Claude/AI** in commit messages.
- Do **not** commit `docs/superpowers/**` (specs/plans are working documents).
- English for code, comments, identifiers and docs; `lang/fr/` holds the French translations.
