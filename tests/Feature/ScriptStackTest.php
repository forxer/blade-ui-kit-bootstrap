<?php

declare(strict_types=1);

use BladeUIKitBootstrap\Scripts;
use BladeUIKitBootstrap\Tests\Fixtures\Bootstrap4;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;

beforeEach(function (): void {
    Blade::component('bs4-btn-copy', Bootstrap4\Copy::class);
    Blade::component('bs4-confirm-modal', Bootstrap4\Confirm::class);
});

it('pushes the script inline, once, whatever the components', function (string $prefix): void {
    $html = Blade::render(<<<BLADE
        <x-{$prefix}btn-copy string="a" />
        <x-{$prefix}btn-copy string="b" />
        <x-{$prefix}confirm-modal id="m1" />
        <x-{$prefix}confirm-modal id="m2" />
        <!-- stack -->
        @stack('blade-ui-kit-bs-scripts')
        BLADE);

    expect(Str::before($html, '<!-- stack -->'))->not->toContain('<script')
        ->and(trim(Str::after($html, '<!-- stack -->')))->toBe(app(Scripts::class)->inline());
})->with([
    'bootstrap 5' => [''],
    'bootstrap 4' => ['bs4-'],
]);

it('pushes nothing when no component needs the script', function (): void {
    expect(Blade::render("<x-btn text=\"Save\" />\n@stack('blade-ui-kit-bs-scripts')"))->not->toContain('<script');
});

it('leaves no hand-written script in the views', function (string $view): void {
    expect(file_get_contents(__DIR__.'/../../resources/views/'.$view))->not->toContain('<script');
})->with([
    'bootstrap-5/components/modals/confirm.blade.php',
    'bootstrap-4/components/modals/confirm.blade.php',
    'bootstrap-5/components/buttons/actions/copy.blade.php',
    'bootstrap-4/components/buttons/actions/copy.blade.php',
]);
