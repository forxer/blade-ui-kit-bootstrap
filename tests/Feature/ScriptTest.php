<?php

declare(strict_types=1);

use BladeUIKitBootstrap\Http\Controllers\ScriptController;
use BladeUIKitBootstrap\Scripts;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

const SCRIPT_FILE = __DIR__.'/../../resources/js/blade-ui-kit-bootstrap.js';

it('serves the script file, cacheable for a year, without cookie', function (): void {
    $response = $this->get('/blade-ui-kit-bs/script?id=anything');

    $response->assertOk();

    expect($response->getContent())->toBe(file_get_contents(SCRIPT_FILE))
        ->and($response->headers->get('Content-Type'))->toBe('text/javascript; charset=utf-8')
        ->and($response->headers->hasCacheControlDirective('public'))->toBeTrue()
        ->and($response->headers->hasCacheControlDirective('immutable'))->toBeTrue()
        ->and((int) $response->headers->getCacheControlDirective('max-age'))->toBe(31536000)
        ->and($response->headers->getCookies())->toBe([]);
});

it('registers a named, cacheable route without middleware', function (): void {
    $route = Route::getRoutes()->getByName(Scripts::ROUTE_NAME);

    expect($route)->not->toBeNull()
        ->and($route->uri())->toBe('blade-ui-kit-bs/script')
        ->and($route->getActionName())->toBe(ScriptController::class)
        ->and($route->gatherMiddleware())->toBe([]);
});

it('registers the route whatever enable_test_routes says', function (): void {
    expect(config('blade-ui-kit-bootstrap.enable_test_routes'))->toBeFalsy()
        ->and(Route::has(Scripts::ROUTE_NAME))->toBeTrue();
});

it('compiles the directive to a call, not to a tag', function (): void {
    expect(Blade::compileString('@bladeUiKitBsScripts'))
        ->toContain('<?php echo')
        ->toContain('->render()')
        ->not->toContain('blade-ui-kit-bs/script');
});

it('renders a tag carrying the fingerprint of the file', function (): void {
    $fingerprint = substr(md5_file(SCRIPT_FILE), 0, 8);

    expect(trim(Blade::render('@bladeUiKitBsScripts', [], true)))
        ->toBe('<script src="'.e(route(Scripts::ROUTE_NAME, ['id' => $fingerprint])).'"></script>');
});

it('writes the script inline when the router does not know the route', function (): void {
    Route::setRoutes(new RouteCollection());

    expect(trim(Blade::render('@bladeUiKitBsScripts', [], true)))
        ->toBe('<script>'.file_get_contents(SCRIPT_FILE).'</script>');
});

it('changes the fingerprint when the file changes', function (): void {
    $files = [];

    foreach (['a', 'b'] as $content) {
        $files[] = $file = tempnam(sys_get_temp_dir(), 'buk');
        file_put_contents($file, "console.log('{$content}');");
    }

    expect((new Scripts($files[0]))->fingerprint())
        ->toMatch('/^[0-9a-f]{8}$/')
        ->not->toBe((new Scripts($files[1]))->fingerprint());

    array_map(unlink(...), $files);
});
