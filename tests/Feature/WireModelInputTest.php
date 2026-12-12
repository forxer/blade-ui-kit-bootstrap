<?php

declare(strict_types=1);

use BladeUIKitBootstrap\Components\Forms\Inputs\Text;
use BladeUIKitBootstrap\Tests\Fixtures\LegacyText;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Support\Facades\Blade;

dataset('input components', ['input', 'text', 'email', 'password', 'date', 'time']);

it('keeps the markup of a named field', function (string $component) {
    $input = firstElementOf(Blade::render("<x-{$component} name=\"title\" />"), 'input');

    expect($input->getAttribute('name'))->toBe('title')
        ->and($input->getAttribute('id'))->toBe('title');
})->with('input components');

it('infers the name and the id from wire:model', function (string $component, string $attribute, string $model) {
    $input = firstElementOf(Blade::render("<x-{$component} {$attribute}=\"{$model}\" />"), 'input');

    expect($input->getAttribute('name'))->toBe($model)
        ->and($input->getAttribute('id'))->toBe($model)
        ->and($input->getAttribute($attribute))->toBe($model);
})->with('input components')->with([
    'wire:model' => ['wire:model', 'title'],
    'wire:model.live' => ['wire:model.live', 'form.email'],
    'wire:model.blur' => ['wire:model.blur', 'title'],
    'wire:model.live.debounce.300ms' => ['wire:model.live.debounce.300ms', 'items.0.name'],
]);

it('lets an explicit name win over wire:model', function () {
    $input = firstElementOf(Blade::render('<x-text name="titre" wire:model="titreIntervention" />'), 'input');

    expect($input->getAttribute('name'))->toBe('titre')
        ->and($input->getAttribute('id'))->toBe('titre');
});

it('lets an explicit id win over the inferred one', function () {
    $input = firstElementOf(Blade::render('<x-text wire:model="form.email" id="email" />'), 'input');

    expect($input->getAttribute('name'))->toBe('form.email')
        ->and($input->getAttribute('id'))->toBe('email');
});

it('finds the errors of the inferred name', function (string $model) {
    shareErrors([$model => ['Invalid.']]);

    $input = firstElementOf(Blade::render("<x-text wire:model.live=\"{$model}\" />"), 'input');

    expect($input->classList->contains('is-invalid'))->toBeTrue()
        ->and($input->getAttribute('aria-describedby'))->toBe("validation-{$model}-feedback");
})->with(['title', 'form.email', 'items.0.name']);

it('keeps the error bag given with an inferred name', function () {
    shareErrors(['title' => ['Required.']], 'login');

    $input = firstElementOf(Blade::render('<x-text wire:model="title" error-bag="login" />'), 'input');

    expect($input->classList->contains('is-invalid'))->toBeTrue();
});

it('reads the old input of a field without wire:model', function () {
    flashOldInput(['title' => 'old title']);

    $input = firstElementOf(Blade::render('<x-text name="title" value="given" />'), 'input');

    expect($input->getAttribute('value'))->toBe('old title');
});

it('ignores the old input as soon as wire:model is there', function (string $tag) {
    flashOldInput(['title' => 'old title']);

    expect(firstElementOf(Blade::render($tag), 'input')->getAttribute('value'))->toBe('given');
})->with([
    'inferred name' => ['<x-text wire:model="title" value="given" />'],
    'explicit name' => ['<x-text name="title" wire:model="title" value="given" />'],
]);

it('fails without a name nor a usable wire:model', function (string $tag) {
    expect(renderFailure($tag))
        ->toBeInstanceOf(InvalidArgumentException::class)
        ->getMessage()->toBe('The <x-text> component needs a "name" attribute or a "wire:model" attribute.');
})->with([
    'nothing' => ['<x-text />'],
    'empty wire:model' => ['<x-text wire:model="" />'],
    'valueless wire:model' => ['<x-text wire:model />'],
]);

it('is complete when built with a name and no tag', function () {
    $text = new Text('title', 'given');

    expect($text->name)->toBe('title')
        ->and($text->id)->toBe('title')
        ->and($text->value)->toBe('given')
        ->and($text->hasErrors)->toBeFalse()
        ->and($text->hasWireModel)->toBeFalse();
});

it('leaves the hidden field as it is', function () {
    flashOldInput(['token' => 'old']);

    $input = firstElementOf(Blade::render('<x-hidden name="token" value="given" wire:model="token" />'), 'input');

    expect($input->getAttribute('value'))->toBe('old')
        ->and($input->hasAttribute('wire:model'))->toBeFalse()
        ->and(renderFailure('<x-hidden wire:model="token" />'))->toBeInstanceOf(BindingResolutionException::class);
});

it('renders an input without raising a deprecation', function () {
    $this->withoutDeprecationHandling();

    $input = firstElementOf(Blade::render('<x-text name="title" value="x" />'), 'input');

    expect($input->getAttribute('value'))->toBe('x');
});

it('keeps a name given empty', function () {
    $input = firstElementOf(Blade::render('<x-text name="" />'), 'input');

    expect($input->getAttribute('name'))->toBe('')
        ->and($input->getAttribute('id'))->toBe('');
});

it('keeps an id given empty', function () {
    $input = firstElementOf(Blade::render('<x-text name="title" id="" />'), 'input');

    expect($input->getAttribute('id'))->toBe('');
});

it('lets an empty explicit name win over wire:model', function () {
    $input = firstElementOf(Blade::render('<x-text name="" wire:model="title" />'), 'input');

    expect($input->getAttribute('name'))->toBe('');
});

it('can be built without arguments', function () {
    $text = new Text();

    expect($text->name)->toBe('')
        ->and($text->id)->toBe('')
        ->and($text->value)->toBe('');
});

it('still loads a subclass that redeclares the name', function () {
    $component = new LegacyText('title');

    expect($component->name)->toBe('title');
});
