<?php

declare(strict_types=1);

use BladeUIKitBootstrap\Tests\LivewireTestCase;
use BladeUIKitBootstrap\Tests\TestCase;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ViewException;

uses(TestCase::class)->in('Feature', 'Unit');
uses(LivewireTestCase::class)->in('Livewire');

/**
 * First element matching the selector, as a browser would parse the markup.
 */
function firstElementOf(string $html, string $selector): Element
{
    $document = HTMLDocument::createFromString(
        '<!doctype html><html><body>'.$html.'</body></html>',
        LIBXML_NOERROR,
    );

    $element = $document->querySelector($selector);

    expect($element)->not->toBeNull("No element matches {$selector}");

    return $element;
}

/**
 * The exception a Blade snippet fails with, unwrapped from the ViewException.
 */
function renderFailure(string $blade): Throwable
{
    try {
        Blade::render($blade);
    } catch (ViewException $exception) {
        return $exception->getPrevious() ?? $exception;
    }

    throw new RuntimeException('The snippet rendered without failing.');
}

/**
 * Share validation errors with the views, as the ShareErrorsFromSession middleware does.
 */
function shareErrors(array $messages, string $bag = 'default'): void
{
    view()->share('errors', (new ViewErrorBag())->put($bag, new MessageBag($messages)));
}

/**
 * Flash old input and give the current request a session, so that old() finds it.
 */
function flashOldInput(array $input): void
{
    $session = app('session')->driver();
    $session->flashInput($input);
    request()->setLaravelSession($session);
}
