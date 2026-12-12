<?php

declare(strict_types=1);

use BladeUIKitBootstrap\Tests\Fixtures\HookProbe;
use BladeUIKitBootstrap\Tests\Fixtures\TelInput;
use Illuminate\Support\Facades\Blade;

beforeEach(function (): void {
    Blade::component('hook-probe', HookProbe::class);
    Blade::component('tel-input', TelInput::class);
});

it('runs both hooks on a component without any settable property', function () {
    $probe = new HookProbe();

    $probe->withAttributes(['class' => 'mt-2']);

    expect($probe->calls)->toBe(['onAttributesSet', 'initAttributes']);
});

it('shows the view what a hook changed on such a component', function () {
    $paragraph = firstElementOf(Blade::render('<x-hook-probe />'), 'p');

    expect($paragraph->getAttribute('data-state'))->toBe('hooked');
});

it('runs the application hook of a field subclass', function () {
    $input = firstElementOf(Blade::render('<x-tel-input name="phone" />'), 'input');

    expect($input->getAttribute('type'))->toBe('tel')
        ->and($input->getAttribute('placeholder'))->toBe('+1 (555) 123-4567');
});

it('lets the tag override a default set by the hook', function () {
    $input = firstElementOf(Blade::render('<x-tel-input name="phone" placeholder="06 00 00 00 00" />'), 'input');

    expect($input->getAttribute('placeholder'))->toBe('06 00 00 00 00');
});
