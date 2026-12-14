<?php

declare(strict_types=1);

use BladeUIKitBootstrap\Http\Controllers\ScriptController;
use BladeUIKitBootstrap\Scripts;
use Illuminate\Support\Facades\Route;

Route::name(Scripts::ROUTE_NAME)->get('blade-ui-kit-bs/script', ScriptController::class);
