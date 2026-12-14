<?php

declare(strict_types=1);

use BladeUIKitBootstrap\Tests\Fixtures\Bootstrap4;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\ViewException;

/**
 * The copy button relies on the native Clipboard API (`navigator.clipboard`)
 * and package-scoped `data-buk-copy-*` attributes. It must not reference the
 * legacy clipboard.js hooks (`.btn-clipboard` class, `data-clipboard-*`
 * attributes) that collided with application-level ClipboardJS initializers.
 */
it('renders a literal string as a data-buk-copy-text attribute', function () {
    $html = Blade::render('<x-btn-copy string="string to copy" />');

    expect($html)
        ->toContain('data-buk-copy-text="string to copy"')
        ->not->toContain('btn-clipboard')
        ->not->toContain('data-clipboard');
});

it('renders a CSS selector as a data-buk-copy-target attribute', function () {
    $html = Blade::render('<x-btn-copy target="#element" />');

    expect($html)
        ->toContain('data-buk-copy-target="#element"')
        ->not->toContain('data-buk-copy-text')
        ->not->toContain('btn-clipboard')
        ->not->toContain('data-clipboard');
});

// The InvalidArgumentException is thrown while Blade renders the component,
// so it reaches the test wrapped in a ViewException.
it('rejects a copy button defining both target and string', function () {
    Blade::render('<x-btn-copy target="#element" string="foo" />');
})->throws(ViewException::class, 'not both');

it('rejects a copy button defining neither target nor string', function () {
    Blade::render('<x-btn-copy />');
})->throws(ViewException::class, 'requires either');

it('carries its feedback messages in the current locale', function (string $tag, string $locale, string $success, string $error): void {
    Blade::component('bs4-btn-copy', Bootstrap4\Copy::class);
    app()->setLocale($locale);

    $button = firstElementOf(Blade::render("<x-{$tag} string=\"x\" />"), 'button');

    expect($button->getAttribute('data-buk-copy-success'))->toBe($success)
        ->and($button->getAttribute('data-buk-copy-error'))->toBe($error);
})->with([
    ['btn-copy', 'en', 'Copied', 'Copy failed'],
    ['btn-copy', 'fr', 'Copié', 'Échec de la copie'],
    ['bs4-btn-copy', 'fr', 'Copié', 'Échec de la copie'],
]);
