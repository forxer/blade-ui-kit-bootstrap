<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Tests\Fixtures;

use BladeUIKitBootstrap\Components\Forms\Inputs\Text;

class LegacyText extends Text
{
    public function __construct(public string $name, ?string $value = null)
    {
        parent::__construct(name: $name, value: $value);
    }
}
