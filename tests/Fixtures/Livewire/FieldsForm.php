<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Tests\Fixtures\Livewire;

use Livewire\Component;

class FieldsForm extends Component
{
    public string $title = '';

    /** @var array{email: string} */
    public array $form = ['email' => ''];

    /** @var list<array{name: string}> */
    public array $items = [['name' => '']];

    public function save(): void
    {
        $this->validate([
            'title' => 'required',
            'form.email' => 'required|email',
            'items.0.name' => 'required',
        ]);
    }

    public function render(): string
    {
        return <<<'BLADE'
            <div>
                <x-form wire:submit="save">
                    <div data-field="title">
                        <x-text wire:model="title" />
                        <x-error field="title" />
                    </div>
                    <div data-field="form.email">
                        <x-email wire:model.live="form.email" />
                        <x-error field="form.email" />
                    </div>
                    <div data-field="items.0.name">
                        <x-text wire:model="items.0.name" />
                        <x-error field="items.0.name" />
                    </div>
                </x-form>
            </div>
            BLADE;
    }
}
