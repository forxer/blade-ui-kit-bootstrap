<?php

declare(strict_types=1);

use BladeUIKitBootstrap\Tests\Fixtures\Bootstrap4;
use Illuminate\Support\Facades\Blade;

beforeEach(function (): void {
    Blade::component('bs4-checkbox', Bootstrap4\Checkbox::class);
    Blade::component('bs4-radio', Bootstrap4\Radio::class);
});

it('marks a field invalid from the shared error bag', function () {
    shareErrors(['title' => ['The title field is required.']]);

    $html = Blade::render('<x-text name="title" /><x-error field="title" />');
    $input = firstElementOf($html, 'input');

    expect($input->classList->contains('is-invalid'))->toBeTrue()
        ->and($input->getAttribute('aria-describedby'))->toBe('validation-title-feedback')
        ->and(firstElementOf($html, '#validation-title-feedback')->textContent)->toContain('The title field is required.');
});

it('reads the error bag of the current application, not of the first one built', function () {
    shareErrors(['email' => ['The email field is required.']]);

    $input = firstElementOf(Blade::render('<x-text name="email" />'), 'input');

    expect($input->classList->contains('is-invalid'))->toBeTrue();
});

it('reads a named error bag', function () {
    shareErrors(['title' => ['Required.']], 'login');

    $inBag = firstElementOf(Blade::render('<x-text name="title" error-bag="login" />'), 'input');
    $inDefault = firstElementOf(Blade::render('<x-text name="title" />'), 'input');

    expect($inBag->classList->contains('is-invalid'))->toBeTrue()
        ->and($inDefault->classList->contains('is-invalid'))->toBeFalse();
});

dataset('checkbox and radio tags', [
    'checkbox, bootstrap 5' => ['<x-checkbox :name="$name" label="Agree" />'],
    'radio, bootstrap 5' => ['<x-radio :name="$name" value="yes" label="Yes" />'],
    'checkbox, bootstrap 4' => ['<x-bs4-checkbox :name="$name" label="Agree" />'],
    'radio, bootstrap 4' => ['<x-bs4-radio :name="$name" value="yes" label="Yes" />'],
]);

it('links an invalid checkbox or radio to its error message', function (string $tag) {
    shareErrors(['agree' => ['You must agree.']]);

    $html = Blade::render($tag.'<x-error field="agree" />', ['name' => 'agree']);
    $input = firstElementOf($html, 'input');

    expect($input->getAttribute('aria-describedby'))->toBe('validation-agree-feedback')
        ->and(firstElementOf($html, '#validation-agree-feedback')->textContent)->toContain('You must agree.');
})->with('checkbox and radio tags');

it('keeps a quote of the field name inside the aria-describedby attribute of a checkbox or radio', function (string $tag) {
    $name = 'agree" onclick="alert(1)';
    shareErrors([$name => ['You must agree.']]);

    $input = firstElementOf(Blade::render($tag, ['name' => $name]), 'input');

    expect($input->hasAttribute('onclick'))->toBeFalse()
        ->and($input->getAttribute('aria-describedby'))->toBe('validation-'.$name.'-feedback');
})->with('checkbox and radio tags');
