<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Tests\Fixtures;

use BladeUIKitBootstrap\Components\BladeComponent;

/**
 * Covers every kind of public property the attribute hydration must keep or skip.
 */
class HydrationProbe extends BladeComponent
{
    public ?string $label = null;

    public ?int $maxCount = null;

    public ?bool $isActive = null;

    public ?float $ratio = null;

    public string|int|null $mixed = null;

    public $untyped;

    public static ?string $shared = null;

    public private(set) ?string $privateSet = null;

    public protected(set) ?string $protectedSet = null;

    public function __construct(
        public ?string $promoted = null,
    ) {}

    public function viewName(): ?string
    {
        return null;
    }
}
