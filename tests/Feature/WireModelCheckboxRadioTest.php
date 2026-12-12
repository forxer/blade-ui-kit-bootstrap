<?php

declare(strict_types=1);

use BladeUIKitBootstrap\Components\Forms\Inputs\Checkbox;
use BladeUIKitBootstrap\Components\Forms\Inputs\Radio;
use BladeUIKitBootstrap\Tests\Fixtures\LegacyCheckbox;
use Illuminate\Support\Facades\Blade;

it('infers the name of a checkbox', function () {
    $html = Blade::render('<x-checkbox wire:model="agree" label="Agree" />');
    $input = firstElementOf($html, 'input');

    expect($input->getAttribute('name'))->toBe('agree')
        ->and($input->getAttribute('id'))->toBe('agree')
        ->and(firstElementOf($html, 'label')->getAttribute('for'))->toBe('agree');
});

it('infers the name of a radio and suffixes its id with the value', function () {
    $html = Blade::render('<x-radio wire:model="plan" value="pro" label="Pro" />');
    $input = firstElementOf($html, 'input');

    expect($input->getAttribute('name'))->toBe('plan')
        ->and($input->getAttribute('id'))->toBe('plan-pro')
        ->and(firstElementOf($html, 'label')->getAttribute('for'))->toBe('plan-pro');
});

it('reads the old input of a checkbox only without wire:model', function (string $tag, bool $checked) {
    flashOldInput(['agree' => '1']);

    expect(firstElementOf(Blade::render($tag), 'input')->hasAttribute('checked'))->toBe($checked);
})->with([
    'without wire:model' => ['<x-checkbox name="agree" label="Agree" />', true],
    'inferred name' => ['<x-checkbox wire:model="agree" label="Agree" />', false],
    'explicit name' => ['<x-checkbox name="agree" wire:model="agree" label="Agree" />', false],
    'checked parameter kept' => ['<x-checkbox wire:model="agree" label="Agree" :checked="true" />', true],
]);

it('reads the old input of a radio only without wire:model', function (string $tag, bool $checked) {
    flashOldInput(['plan' => 'pro']);

    expect(firstElementOf(Blade::render($tag), 'input')->hasAttribute('checked'))->toBe($checked);
})->with([
    'without wire:model' => ['<x-radio name="plan" value="pro" label="Pro" />', true],
    'inferred name' => ['<x-radio wire:model="plan" value="pro" label="Pro" />', false],
    'explicit name' => ['<x-radio name="plan" wire:model="plan" value="pro" label="Pro" />', false],
    'checked parameter kept' => ['<x-radio wire:model="plan" value="pro" label="Pro" checked="pro" />', true],
]);

it('finds the errors of the inferred name', function (string $tag) {
    shareErrors(['form.agree' => ['Invalid.']]);

    $input = firstElementOf(Blade::render($tag), 'input');

    expect($input->classList->contains('is-invalid'))->toBeTrue()
        // The checkbox and radio views escape the whole attribute, so the value comes back quoted (existing behaviour).
        ->and(trim($input->getAttribute('aria-describedby'), '"'))->toBe('validation-form.agree-feedback');
})->with([
    'checkbox' => ['<x-checkbox wire:model="form.agree" label="Agree" />'],
    'radio' => ['<x-radio wire:model="form.agree" value="yes" label="Yes" />'],
]);

it('fails without a name nor wire:model', function (string $tag, string $component) {
    expect(renderFailure($tag))
        ->toBeInstanceOf(InvalidArgumentException::class)
        ->getMessage()->toBe("The <x-{$component}> component needs a \"name\" attribute or a \"wire:model\" attribute.");
})->with([
    'checkbox' => ['<x-checkbox label="Agree" />', 'checkbox'],
    'radio' => ['<x-radio value="pro" label="Pro" />', 'radio'],
]);

it('declares a nullable name without default, and keeps the property a string', function (string $class) {
    $parameter = new ReflectionMethod($class, '__construct')->getParameters()[0];
    $property = new ReflectionProperty($class, 'name');

    expect($parameter->getName())->toBe('name')
        ->and($parameter->allowsNull())->toBeTrue()
        ->and($parameter->isDefaultValueAvailable())->toBeFalse()
        ->and((string) $property->getType())->toBe('string')
        ->and($property->isProtectedSet())->toBeTrue();
})->with([Checkbox::class, Radio::class]);

it('is complete when built with a name and no tag', function () {
    $checkbox = new Checkbox('agree', 'Agree');
    $radio = new Radio('plan', 'Pro', 'pro');

    expect($checkbox->name)->toBe('agree')
        ->and($checkbox->id)->toBe('agree')
        ->and($checkbox->isChecked)->toBeFalse()
        ->and($radio->name)->toBe('plan')
        ->and($radio->id)->toBe('plan-pro');
});

it('still accepts an application subclass that redeclares the name', function () {
    Blade::component('legacy-checkbox', LegacyCheckbox::class);

    $input = firstElementOf(Blade::render('<x-legacy-checkbox name="agree" />'), 'input');

    expect($input->getAttribute('name'))->toBe('agree');
});

it('keeps an empty name or id as given', function (string $tag, string $attribute) {
    $input = firstElementOf(Blade::render($tag), 'input');

    expect($input->getAttribute($attribute))->toBe('');
})->with([
    'checkbox name' => ['<x-checkbox name="" label="L" />', 'name'],
    'checkbox id' => ['<x-checkbox name="x" label="L" id="" />', 'id'],
    'radio name' => ['<x-radio name="" label="L" value="a" />', 'name'],
    'radio id' => ['<x-radio name="x" label="L" value="a" id="" />', 'id'],
]);

it('raises no deprecation when rendering', function (string $tag) {
    $this->withoutDeprecationHandling();

    expect(Blade::render($tag))->toBeString();
})->with([
    'checkbox' => ['<x-checkbox wire:model="agree" label="Agree" />'],
    'radio' => ['<x-radio wire:model="plan" value="pro" label="Pro" />'],
    'checkbox with name' => ['<x-checkbox name="agree" label="Agree" />'],
    'radio with name' => ['<x-radio name="plan" value="pro" label="Pro" />'],
]);

it('lets an explicit id win over the inferred one on a checkbox and a radio', function (string $tag) {
    $input = firstElementOf(Blade::render($tag), 'input');

    expect($input->getAttribute('name'))->toBe('form.x')
        ->and($input->getAttribute('id'))->toBe('custom');
})->with([
    'checkbox' => ['<x-checkbox wire:model="form.x" id="custom" label="X" />'],
    'radio' => ['<x-radio wire:model="form.x" value="pro" id="custom" label="X" />'],
]);

it('keeps the error bag given with an inferred name on a checkbox and a radio', function (string $tag) {
    shareErrors(['form.x' => ['Required.']], 'login');

    $withBag = firstElementOf(Blade::render(str_replace('wire:model', 'error-bag="login" wire:model', $tag)), 'input');
    $withoutBag = firstElementOf(Blade::render($tag), 'input');

    expect($withBag->classList->contains('is-invalid'))->toBeTrue()
        ->and($withoutBag->classList->contains('is-invalid'))->toBeFalse();
})->with([
    'checkbox' => ['<x-checkbox wire:model="form.x" label="X" />'],
    'radio' => ['<x-radio wire:model="form.x" value="pro" label="X" />'],
]);
