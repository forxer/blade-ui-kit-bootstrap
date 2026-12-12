<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Tests\Fixtures;

use BladeUIKitBootstrap\Components\BladeComponent;
use Illuminate\Contracts\View\View;

class HookProbe extends BladeComponent
{
    /** @var list<string> */
    public private(set) array $calls = [];

    public private(set) string $state = 'constructed';

    public function viewName(): ?string
    {
        return null;
    }

    public function render(): View|string
    {
        return '<p data-state="{{ $state }}"></p>';
    }

    protected function onAttributesSet(): void
    {
        $this->calls[] = 'onAttributesSet';
        $this->state = 'hooked';
    }

    protected function initAttributes(): void
    {
        $this->calls[] = 'initAttributes';
    }
}
