<?php

declare(strict_types=1);

use BladeUIKitBootstrap\Components\Forms\Inputs\Select;
use BladeUIKitBootstrap\Components\Forms\Inputs\Textarea;
use BladeUIKitBootstrap\Tests\Fixtures\Bootstrap4;
use Illuminate\Support\Facades\Blade;

beforeEach(function (): void {
    Blade::component('bs4-textarea', Bootstrap4\Textarea::class);
});

const COLOR_OPTIONS = ":options=\"['a' => 'A', 'b' => 'B']\"";

it('infers the name of a textarea and ignores the old input', function (string $prefix) {
    flashOldInput(['body' => 'old body']);

    $textarea = firstElementOf(Blade::render("<x-{$prefix}textarea wire:model=\"body\">given</x-{$prefix}textarea>"), 'textarea');

    expect($textarea->getAttribute('name'))->toBe('body')
        ->and($textarea->getAttribute('id'))->toBe('body')
        ->and($textarea->textContent)->toBe('given');
})->with(['bootstrap 5' => [''], 'bootstrap 4' => ['bs4-']]);

it('ignores the old input of a named textarea bound with wire:model', function (string $prefix) {
    flashOldInput(['body' => 'old body']);

    $textarea = firstElementOf(Blade::render("<x-{$prefix}textarea name=\"body\" wire:model=\"body\">given</x-{$prefix}textarea>"), 'textarea');

    expect($textarea->textContent)->toBe('given');
})->with(['bootstrap 5' => [''], 'bootstrap 4' => ['bs4-']]);

it('still reads the old input of a textarea without wire:model', function (string $prefix) {
    flashOldInput(['body' => 'old body']);

    $textarea = firstElementOf(Blade::render("<x-{$prefix}textarea name=\"body\">given</x-{$prefix}textarea>"), 'textarea');

    expect($textarea->textContent)->toBe('old body');
})->with(['bootstrap 5' => [''], 'bootstrap 4' => ['bs4-']]);

it('infers the name of a select and ignores the old input', function (string $tag) {
    flashOldInput(['color' => 'b']);

    $html = Blade::render($tag);
    $select = firstElementOf($html, 'select');

    expect($select->getAttribute('name'))->toBe('color')
        ->and($select->getAttribute('id'))->toBe('color')
        ->and(firstElementOf($html, 'option[selected]')->getAttribute('value'))->toBe('a');
})->with([
    'inferred name' => ['<x-select wire:model="color" '.COLOR_OPTIONS.' selected="a" />'],
    'explicit name' => ['<x-select name="color" wire:model="color" '.COLOR_OPTIONS.' selected="a" />'],
]);

it('still reads the old input of a select without wire:model', function () {
    flashOldInput(['color' => 'b']);

    $html = Blade::render('<x-select name="color" '.COLOR_OPTIONS.' selected="a" />');

    expect(firstElementOf($html, 'option[selected]')->getAttribute('value'))->toBe('b');
});

it('finds the errors of the inferred name', function (string $tag, string $selector) {
    shareErrors(['form.color' => ['Invalid.']]);

    $field = firstElementOf(Blade::render($tag), $selector);

    expect($field->classList->contains('is-invalid'))->toBeTrue()
        ->and($field->getAttribute('aria-describedby'))->toBe('validation-form.color-feedback');
})->with([
    'textarea' => ['<x-textarea wire:model="form.color"></x-textarea>', 'textarea'],
    'select' => ['<x-select wire:model="form.color" '.COLOR_OPTIONS.' />', 'select'],
]);

it('fails without a name nor wire:model', function (string $tag, string $component) {
    expect(renderFailure($tag))
        ->toBeInstanceOf(InvalidArgumentException::class)
        ->getMessage()->toBe("The <x-{$component}> component needs a \"name\" attribute or a \"wire:model\" attribute.");
})->with([
    'textarea' => ['<x-textarea></x-textarea>', 'textarea'],
    'select' => ['<x-select />', 'select'],
]);

it('is complete when built with a name and no tag', function () {
    $textarea = new Textarea('body');
    $select = new Select('color', ['a' => 'A']);

    expect($textarea->name)->toBe('body')
        ->and($textarea->id)->toBe('body')
        ->and($select->name)->toBe('color')
        ->and($select->id)->toBe('color')
        ->and($select->hasWireModel)->toBeFalse();
});

it('keeps an empty name given without wire:model', function (string $tag, string $selector) {
    $field = firstElementOf(Blade::render($tag), $selector);

    expect($field->getAttribute('name'))->toBe('');
})->with([
    'textarea' => ['<x-textarea name=""></x-textarea>', 'textarea'],
    'select' => ['<x-select name="" '.COLOR_OPTIONS.' />', 'select'],
]);

it('keeps an empty id given with a name', function (string $tag, string $selector) {
    $field = firstElementOf(Blade::render($tag), $selector);

    expect($field->getAttribute('id'))->toBe('');
})->with([
    'textarea' => ['<x-textarea name="x" id=""></x-textarea>', 'textarea'],
    'select' => ['<x-select name="x" id="" '.COLOR_OPTIONS.' />', 'select'],
]);

it('renders without deprecation', function (string $tag) {
    $this->withoutDeprecationHandling();

    expect(Blade::render($tag))->toBeString();
})->with([
    'textarea inferred' => ['<x-textarea wire:model="body"></x-textarea>'],
    'textarea named' => ['<x-textarea name="body"></x-textarea>'],
    'select inferred' => ['<x-select wire:model="color" '.COLOR_OPTIONS.' />'],
    'select named' => ['<x-select name="color" '.COLOR_OPTIONS.' />'],
]);

it('lets an explicit id win over the inferred one on a textarea and a select', function (string $tag, string $selector) {
    $field = firstElementOf(Blade::render($tag), $selector);

    expect($field->getAttribute('name'))->toBe('form.x')
        ->and($field->getAttribute('id'))->toBe('custom');
})->with([
    'textarea' => ['<x-textarea wire:model="form.x" id="custom" />', 'textarea'],
    'select' => ['<x-select wire:model="form.x" id="custom" '.COLOR_OPTIONS.' />', 'select'],
]);

it('keeps the error bag given with an inferred name on a textarea and a select', function (string $tag, string $selector) {
    shareErrors(['form.x' => ['Required.']], 'login');

    $withBag = firstElementOf(Blade::render(str_replace('wire:model', 'error-bag="login" wire:model', $tag)), $selector);
    $withoutBag = firstElementOf(Blade::render($tag), $selector);

    expect($withBag->classList->contains('is-invalid'))->toBeTrue()
        ->and($withoutBag->classList->contains('is-invalid'))->toBeFalse();
})->with([
    'textarea' => ['<x-textarea wire:model="form.x" />', 'textarea'],
    'select' => ['<x-select wire:model="form.x" '.COLOR_OPTIONS.' />', 'select'],
]);
