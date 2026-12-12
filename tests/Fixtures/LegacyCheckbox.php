<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Tests\Fixtures;

use BladeUIKitBootstrap\Components\Forms\Inputs\Checkbox;

/**
 * What an application may already have written: a subclass with its own constructor
 * that redeclares the name. It must keep loading whatever the parent does.
 */
class LegacyCheckbox extends Checkbox
{
    public function __construct(public string $name, public string $label = 'Legacy')
    {
        parent::__construct($name, $label);
    }
}
