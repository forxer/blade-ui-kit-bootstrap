<?php

declare(strict_types=1);

/*
 * Livewire is optional: an application without it must keep working. These guards
 * fail as soon as the package source or its views start depending on Livewire.
 */

arch('the package source never references Livewire')
    ->expect('BladeUIKitBootstrap')
    ->not->toUse('Livewire')
    ->ignoring('BladeUIKitBootstrap\Tests');

it('ships no Livewire directive or macro call in its views', function () {
    $pattern = '/@(teleport|endteleport|livewire\w*|script|endscript|assets|endassets|persist|endpersist)\b|->wire\(/';
    $offenders = [];

    $views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
        dirname(__DIR__, 2).'/resources/views',
        FilesystemIterator::SKIP_DOTS,
    ));

    foreach ($views as $view) {
        if (preg_match($pattern, file_get_contents($view->getPathname())) === 1) {
            $offenders[] = $view->getPathname();
        }
    }

    expect($offenders)->toBe([]);
});

it('runs the default test case without Livewire booted', function () {
    expect(app()->getProviders('Livewire\LivewireServiceProvider'))->toBeEmpty()
        ->and(app()->bound('livewire'))->toBeFalse();
});
