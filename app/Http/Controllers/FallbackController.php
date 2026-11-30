<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

/**
 * Unknown addresses (I2). Runs inside the web middleware, so the 404 page knows who is signed in and can use
 * the app layout. A path that exists for another verb (for example GET /logout) still answers 405.
 */
class FallbackController extends Controller
{
    public function __invoke(Request $request, Router $router): never
    {
        $allowed = collect(Router::$verbs)
            ->reject(fn (string $verb) => in_array($verb, [$request->method(), 'HEAD'], true))
            ->filter(fn (string $verb) => collect($router->getRoutes()->get($verb))
                ->contains(fn (Route $route) => ! $route->isFallback && $route->matches($request, false)))
            ->values()
            ->all();

        if ($allowed !== []) {
            throw new MethodNotAllowedHttpException($allowed);
        }

        abort(404);
    }
}
