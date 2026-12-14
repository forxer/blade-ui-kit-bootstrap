<?php

declare(strict_types=1);

namespace BladeUIKitBootstrap\Http\Controllers;

use BladeUIKitBootstrap\Scripts;
use Illuminate\Http\Response;

class ScriptController
{
    public function __invoke(Scripts $scripts): Response
    {
        return new Response($scripts->contents(), 200, [
            'Content-Type' => 'text/javascript; charset=utf-8',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
