<?php

declare(strict_types=1);

/*
 * The JavaScript tests (npm test) prove the behaviour of the script; they are
 * not part of `composer test`. These guards keep in the PHP suite the two rules
 * whose breach would be a security or a rendering defect.
 */

beforeEach(function (): void {
    $this->source = file_get_contents(__DIR__.'/../../resources/js/blade-ui-kit-bootstrap.js');
});

it('can be written inline', function (): void {
    expect(stripos($this->source, '</script'))->toBeFalse();
});

it('injects a confirm message as text unless it is flagged as HTML', function (): void {
    expect(substr_count($this->source, 'innerHTML'))->toBe(1)
        ->and($this->source)->toMatch(
            "/if \(trigger\.hasAttribute\('data-buk-confirm-html'\)\) \{\s+body\.innerHTML = '<p>' \+ message \+ '<\/p>';/"
        )
        ->and($this->source)->toContain('paragraph.textContent = message;');
});

it('carries no translated text', function (): void {
    expect($this->source)->not->toContain('Copié')->not->toContain('Copied')->not->toContain('trans(');
});
