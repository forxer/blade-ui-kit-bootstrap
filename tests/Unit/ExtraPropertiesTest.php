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
    ]);
});

it('hydrates the extra properties from camelCase and kebab-case attributes', function () {
    $probe = new HydrationProbe();

    $probe->withAttributes([
        'label' => 'Save',
        'max-count' => '3',
        'isActive' => 'false',
        'ratio' => '1.5',
        'class' => 'mt-2',
    ]);

    expect($probe->label)->toBe('Save')
        ->and($probe->maxCount)->toBe(3)
        ->and($probe->isActive)->toBeFalse()
        ->and($probe->ratio)->toBe(1.5)
        ->and($probe->attributes->getAttributes())->toBe(['class' => 'mt-2']);
});
