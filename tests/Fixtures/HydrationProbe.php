<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Tests\Fixtures;

use ArrayObject;
use BladeUIKitBootstrap\Components\BladeComponent;
use Countable;
use IteratorAggregate;

/**
 * Covers every kind of public property the attribute hydration must keep or skip.
 */
class HydrationProbe extends BladeComponent
{
    use HydrationProbeTrait;

    public ?string $label = null;

    public ?int $maxCount = null;

    public ?bool $isActive = null;

    public ?float $ratio = null;

    public string|int|null $mixed = null;

    public $untyped;

    public Countable&IteratorAggregate $intersection;

    public static ?string $shared = null;

    public private(set) ?string $privateSet = null;

    public protected(set) ?string $protectedSet = null;

    /**
     * Excluded only because PHP 8.4 makes a readonly property implicitly protected(set).
     */
    public readonly string $readOnly;

    public function __construct(
        public ?string $promoted = null,
    ) {
        $this->intersection = new ArrayObject();
        $this->readOnly = 'initial';
    }

    public function viewName(): ?string
    {
        return null;
    }
}
