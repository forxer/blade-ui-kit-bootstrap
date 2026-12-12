<?php

declare(strict_types=1);

use BladeUIKitBootstrap\Components\Forms\Form;
use BladeUIKitBootstrap\Tests\Fixtures\Bootstrap4;
use Illuminate\Support\Facades\Blade;

beforeEach(function (): void {
    Blade::component('bs4-form', Bootstrap4\Form::class);
});

dataset('form tags', ['bootstrap 5' => ['form'], 'bootstrap 4' => ['bs4-form']]);

it('keeps the markup of a form with an action', function (string $tag) {
    $html = Blade::render("<x-{$tag} action=\"/x\" method=\"PUT\">F</x-{$tag}>");
    $form = firstElementOf($html, 'form');

    expect($form->getAttribute('method'))->toBe('POST')
        ->and($form->getAttribute('action'))->toBe('/x')
        ->and($form->hasAttribute('novalidate'))->toBeTrue()
        ->and($form->querySelector('input[name="_token"]'))->not->toBeNull()
        ->and(firstElementOf($html, 'input[name="_method"]')->getAttribute('value'))->toBe('PUT');
})->with('form tags');

it('renders a bare form when wire:submit replaces the action', function (string $tag, string $attribute) {
    $form = firstElementOf(Blade::render("<x-{$tag} {$attribute}=\"save\">F</x-{$tag}>"), 'form');

    expect($form->getAttribute($attribute))->toBe('save')
        ->and($form->hasAttribute('method'))->toBeFalse()
        ->and($form->hasAttribute('action'))->toBeFalse()
        ->and($form->hasAttribute('novalidate'))->toBeTrue()
        ->and($form->querySelector('input'))->toBeNull()
        ->and(trim($form->textContent))->toBe('F');
})->with('form tags')->with(['wire:submit', 'wire:submit.prevent']);

it('keeps the full markup when an action comes with wire:submit', function (string $tag, string $action) {
    $form = firstElementOf(Blade::render("<x-{$tag} action=\"{$action}\" wire:submit=\"save\">F</x-{$tag}>"), 'form');

    expect($form->getAttribute('method'))->toBe('POST')
        ->and($form->getAttribute('action'))->toBe($action)
        ->and($form->getAttribute('wire:submit'))->toBe('save')
        ->and($form->querySelector('input[name="_token"]'))->not->toBeNull();
})->with('form tags')->with(['a url' => ['/x'], 'an empty action' => ['']]);

it('keeps the enctype and the novalidate rules of a wire:submit form', function () {
    $withFiles = firstElementOf(Blade::render('<x-form wire:submit="save" has-files>F</x-form>'), 'form');
    $validated = firstElementOf(Blade::render('<x-form wire:submit="save" :novalidate="false">F</x-form>'), 'form');

    expect($withFiles->getAttribute('enctype'))->toBe('multipart/form-data')
        ->and($validated->hasAttribute('novalidate'))->toBeFalse();
});

it('still validates the method of a wire:submit form', function () {
    expect(renderFailure('<x-form wire:submit="save" method="FOO">F</x-form>'))
        ->toBeInstanceOf(InvalidArgumentException::class)
        ->getMessage()->toContain('The HTTP method "FOO" is not allowed.');
});

it('fails without an action nor wire:submit', function () {
    expect(renderFailure('<x-form>F</x-form>'))
        ->toBeInstanceOf(InvalidArgumentException::class)
        ->getMessage()->toBe('The <x-form> component needs an "action" attribute or a "wire:submit" attribute.');
});

it('keeps the action a string that a tag attribute cannot set', function () {
    $property = new ReflectionProperty(Form::class, 'action');

    expect((string) $property->getType())->toBe('string')
        ->and($property->isProtectedSet())->toBeTrue();
});

it('leaves the form modal untouched', function () {
    $html = Blade::render('<x-form-modal id="edit" title="Edit" action="/x" method="PUT">B</x-form-modal>@stack(\'blade-ui-kit-bs-html\')');
    $form = firstElementOf($html, 'form');

    expect($form->getAttribute('action'))->toBe('/x')
        ->and(firstElementOf($html, 'input[name="_method"]')->getAttribute('value'))->toBe('PUT');
});

it('raises no deprecation when rendering a form', function () {
    $this->withoutDeprecationHandling();

    expect(Blade::render('<x-form action="/x">B</x-form>'))->toContain('action="/x"')
        ->and(Blade::render('<x-form wire:submit="save">B</x-form>'))->toContain('wire:submit="save"');
});

it('renders the opening tag of a form with an action byte for byte as release 3.3.1', function (string $tag, string $source, string $expected) {
    $html = Blade::render(str_replace('<x-form', "<x-{$tag}", str_replace('</x-form>', "</x-{$tag}>", $source)));

    expect(preg_replace('/(name="_token" value=")[^"]*"/', '$1"', $html))->toBe($expected);
})->with('form tags')->with([
    'plain' => [
        '<x-form action="/x">B</x-form>',
        "<form method=\"POST\" action=\"/x\"\n         novalidate     \n>\n            <input type=\"hidden\" name=\"_token\" value=\"\" autocomplete=\"off\">                B\n</form>",
    ],
    'put with files' => [
        '<x-form action="/x" method="PUT" :has-files="true">B</x-form>',
        "<form method=\"POST\" action=\"/x\"\n     enctype=\"multipart/form-data\"      novalidate     \n>\n            <input type=\"hidden\" name=\"_token\" value=\"\" autocomplete=\"off\">                    <input type=\"hidden\" name=\"_method\" value=\"PUT\">                B\n</form>",
    ],
    'get with attributes' => [
        '<x-form action="/x" method="GET" :novalidate="false" class="c" id="f">B</x-form>',
        "<form method=\"GET\" action=\"/x\"\n            class=\"c\" id=\"f\"\n>\n        B\n</form>",
    ],
    'empty action' => [
        '<x-form action="">B</x-form>',
        "<form method=\"POST\" action=\"\"\n         novalidate     \n>\n            <input type=\"hidden\" name=\"_token\" value=\"\" autocomplete=\"off\">                B\n</form>",
    ],
]);
