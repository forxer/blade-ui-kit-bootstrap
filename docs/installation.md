---
title: Installation
order: 1
---

Installation
============

Requirements
------------

- PHP 8.4 or higher
- Laravel 12 or 13
- [Bootstrap](https://getbootstrap.com/) 4 or 5

Install the package by using Composer:

```bash
composer require forxer/blade-ui-kit-bootstrap
```

Blade Stacks
------------

Some components require additional styles and/or additional HTML and/or additional Javascript. For this we have chosen to use a basic feature of Laravel: [Blade stacks](https://laravel.com/docs/blade#stacks).

So you must add 2 Blade stacks and 1 Blade directive in your templates/views, typically in a layout view :

- `@stack('blade-ui-kit-bs-styles')`
- `@stack('blade-ui-kit-bs-html')`
- `@bladeUiKitBsScripts`

Place the `@stack('blade-ui-kit-bs-styles')` stack call right before your closing </head> tag and after styles from libraries like Livewire.

Place the `@stack('blade-ui-kit-bs-html')` stack call right before your scripts tags and other libraries like Livewire.

Place the `@bladeUiKitBsScripts` directive right before your closing </body> tag and after scripts from libraries like Livewire. It replaces the `@stack('blade-ui-kit-bs-scripts')` stack call that earlier versions asked for.

For example like this:

```blade
<!DOCTYPE html>
<html>
<head>
    <!-- ... ->
    <link href="{{ mix('assets/css/app.css') }}" rel="preload" as="style" media='all'>
    @livewireStyles
    @stack('blade-ui-kit-bs-styles')
</head>
<body>
    <main>
        @yield ('content')
    </main>

    @stack('blade-ui-kit-bs-html')

    @livewireScripts
    <script src="{{ mix('assets/js/app.js') }}"></script>
    @bladeUiKitBsScripts
</body>
</html>
```

### Script loading

The confirmation modal and the copy button share one JavaScript file, hand-written and delivered as is: no compilation, no dependency, no translated text. It does not depend on any loading order, and it only looks for Bootstrap and jQuery when a button is clicked.

| Your layout | Result |
|---|---|
| The `@bladeUiKitBsScripts` directive (recommended) | The script tag is always in the page, so a component that appears later (Livewire, AJAX fragment) works |
| The `blade-ui-kit-bs-scripts` stack only | The first component that needs the script pushes it, inline, once. The script is in the page only if the first render contains such a component |
| The directive and the stack | The script reaches the page twice when a component pushed it (the tag and the inline script), and runs once |
| Neither | No script: a `confirm` button acts without confirmation, and the copy button does nothing |

The directive renders a `<script>` tag that points to a route of the package (`GET /blade-ui-kit-bs/script`, named `blade-ui-kit-bs.script`). The browser caches the response for a year: the URL carries a fingerprint (`?id=...`) that changes with the file, so a package update is fetched again. The route has no middleware, so it sets no cookie and works without a session.

The route cache must know this route. After updating the package, run `php artisan route:cache` (or `php artisan optimize`). While the router does not know the route, the directive writes the script inline: nothing breaks, but the page loses the browser cache.

### Views delivered as AJAX fragments

With the directive in your layout, a fragment has nothing to carry: the script is already in the page, whichever components the fragment contains.

Without the directive, the stack is rendered by your layout and only contains what the initial page render pushed. When a view using components is fetched through AJAX and injected into the page (a modal body loaded on demand, for example), its pushed script never reaches the layout stack: end the fragment view with the stack call so the script travels with the injected HTML.

```blade
{{-- resources/views/some/fragment.blade.php --}}
<div>
    <x-btn-copy :string="$value" />
</div>
@stack('blade-ui-kit-bs-scripts')
```

Most libraries used to inject HTML (jQuery's `html()`, for example) execute the embedded `<script>` tags. The package script is written to be idempotent, so loading it several times does not register duplicate listeners.

Locales
-------

Use the locales publisher of [Laravel Lang](https://laravel-lang.com/) to add/update/reset or remove translations:

- If you have never used [Laravel Lang](https://laravel-lang.com/): [add locales](https://laravel-lang.com/usage-add-locales.html)
- If you are already using [Laravel Lang](https://laravel-lang.com/): just [update the locales](https://laravel-lang.com/usage-update-locales.html)


Publish files
-------------

You don't have to, but you can publish: the configuration file, the views and the translation files.

Publish the configuration file with this command:

```bash
php artisan vendor:publish --tag="blade-ui-kit-bootstrap-config"
```

Publish views with this command:

```bash
php artisan vendor:publish --tag="blade-ui-kit-bootstrap-views"
```

Note that it is not necessary to publish all views in your application. It is even recommended that you only keep published views that you have modified in your application.

Publish translation files with this command:

```bash
php artisan vendor:publish --tag="blade-ui-kit-bootstrap-translations"
```
