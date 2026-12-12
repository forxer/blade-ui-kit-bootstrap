<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Tests\Fixtures;

use BladeUIKitBootstrap\Components\Forms\Inputs\Text;

class TelInput extends Text
{
    protected function onAttributesSet(): void
    {
        $this->type = 'tel';
        $this->attributes = $this->attributes->merge(['placeholder' => '+1 (555) 123-4567']);
    }
}
