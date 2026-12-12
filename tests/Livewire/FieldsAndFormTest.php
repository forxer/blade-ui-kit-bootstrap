<?php

declare(strict_types=1);

use BladeUIKitBootstrap\Tests\Fixtures\Livewire\FieldsForm;
use Livewire\Livewire;

beforeEach(function (): void {
    if (! class_exists(Livewire::class)) {
        $this->markTestSkipped('Livewire is not installed.');
    }
});

it('renders a wire:submit form and its fields inside a Livewire component', function () {
    $html = Livewire::test(FieldsForm::class)->html();
    $form = firstElementOf($html, 'form');
    $email = firstElementOf($html, '[data-field="form.email"] input');

    expect($form->getAttribute('wire:submit'))->toBe('save')
        ->and($form->hasAttribute('action'))->toBeFalse()
        ->and($form->querySelector('input[name="_token"]'))->toBeNull()
        ->and($email->getAttribute('name'))->toBe('form.email')
        ->and($email->getAttribute('wire:model.live'))->toBe('form.email')
        ->and($email->classList->contains('is-invalid'))->toBeFalse();
});

it('shows the Livewire validation errors on the fields', function (string $field) {
    $html = Livewire::test(FieldsForm::class)
        ->call('save')
        ->assertHasErrors([$field])
        ->html();

    $input = firstElementOf($html, "[data-field=\"{$field}\"] input");
    $feedback = firstElementOf($html, "[data-field=\"{$field}\"] .invalid-feedback");

    expect($input->classList->contains('is-invalid'))->toBeTrue()
        ->and($input->getAttribute('aria-describedby'))->toBe("validation-{$field}-feedback")
        ->and(trim($feedback->textContent))->not->toBe('');
})->with(['title', 'form.email', 'items.0.name']);

it('clears the error state once the validation passes for a field', function () {
    $html = Livewire::test(FieldsForm::class)
        ->call('save')
        ->set('title', 'A title')
        ->call('save')
        ->html();

    $title = firstElementOf($html, '[data-field="title"] input');
    $email = firstElementOf($html, '[data-field="form.email"] input');

    expect($title->classList->contains('is-invalid'))->toBeFalse()
        ->and($email->classList->contains('is-invalid'))->toBeTrue();
});
