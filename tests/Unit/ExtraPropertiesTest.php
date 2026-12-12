<?php

declare(strict_types=1);

use BladeUIKitBootstrap\Tests\Fixtures\HydrationProbe;

it('lists only the public properties a tag can set', function () {
    $probe = new HydrationProbe();

    $method = new ReflectionMethod($probe, 'resolveExtraProperties');

    expect($method->invoke($probe))->toBe([
        ['name' => 'label', 'kebab' => 'label', 'type' => 'string'],
        ['name' => 'maxCount', 'kebab' => 'max-count', 'type' => 'int'],
        ['name' => 'isActive', 'kebab' => 'is-active', 'type' => 'bool'],
        ['name' => 'ratio', 'kebab' => 'ratio', 'type' => 'float'],
        ['name' => 'mixed', 'kebab' => 'mixed', 'type' => null],
        ['name' => 'untyped', 'kebab' => 'untyped', 'type' => null],
        ['name' => 'intersection', 'kebab' => 'intersection', 'type' => null],
        ['name' => 'fromTrait', 'kebab' => 'from-trait', 'type' => 'string'],
    ]);
});

it('hydrates the extra properties from camelCase and kebab-case attributes', function () {
    $probe = new HydrationProbe();

    $probe->withAttributes([
        'label' => 'Save',
        'max-count' => '3',
        'isActive' => 'false',
        'ratio' => '1.5',
        'from-trait' => 'Trait',
        'class' => 'mt-2',
    ]);

    expect($probe->label)->toBe('Save')
        ->and($probe->maxCount)->toBe(3)
        ->and($probe->isActive)->toBeFalse()
        ->and($probe->ratio)->toBe(1.5)
        ->and($probe->fromTrait)->toBe('Trait')
        ->and($probe->attributes->getAttributes())->toBe(['class' => 'mt-2']);
});

it('leaves the attribute of a readonly property in the bag', function () {
    $probe = new HydrationProbe();

    $probe->withAttributes([
        'read-only' => 'changed',
        'class' => 'mt-2',
    ]);

    expect($probe->readOnly)->toBe('initial')
        ->and($probe->attributes->getAttributes())->toBe(['read-only' => 'changed', 'class' => 'mt-2']);
});
