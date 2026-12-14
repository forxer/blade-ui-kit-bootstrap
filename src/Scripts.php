<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap;

use Illuminate\Support\Facades\Route;

class Scripts
{
    public const string ROUTE_NAME = 'blade-ui-kit-bs.script';

    private ?string $contents = null;

    public function __construct(private readonly string $path) {}

    /**
     * The script file, read once per instance.
     */
    public function contents(): string
    {
        return $this->contents ??= (string) file_get_contents($this->path);
    }

    /**
     * The first 8 characters of the md5 of the script.
     */
    public function fingerprint(): string
    {
        return substr(md5($this->contents()), 0, 8);
    }

    public function url(): string
    {
        return route(self::ROUTE_NAME, ['id' => $this->fingerprint()]);
    }

    public function tag(): string
    {
        return '<script src="'.e($this->url()).'"></script>';
    }

    public function inline(): string
    {
        return '<script>'.$this->contents().'</script>';
    }

    /**
     * A tag when the router knows the route, the inline script otherwise.
     */
    public function render(): string
    {
        return Route::has(self::ROUTE_NAME) ? $this->tag() : $this->inline();
    }
}
