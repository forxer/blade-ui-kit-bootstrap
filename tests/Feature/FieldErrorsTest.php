<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Blade;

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
