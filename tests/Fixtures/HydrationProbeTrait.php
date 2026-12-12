<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Tests\Fixtures;

/**
 * A public property brought by a trait must be settable from a tag.
 */
trait HydrationProbeTrait
{
    public ?string $fromTrait = null;
}
