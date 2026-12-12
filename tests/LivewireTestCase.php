<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Tests;

use Livewire\LivewireServiceProvider;

/**
 * Boots Livewire next to the package. The tests using it skip themselves when
 * Livewire is not installed, so the suite stays green without it.
 */
abstract class LivewireTestCase extends TestCase
{
    protected function getPackageProviders($app): array
    {
        $providers = parent::getPackageProviders($app);

        return class_exists(LivewireServiceProvider::class)
            ? [...$providers, LivewireServiceProvider::class]
            : $providers;
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
    }
}
