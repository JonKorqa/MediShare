<?php

use App\Domain\Inventari\Exceptions\InsufficientStockException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Shkeljet e rregullave të biznesit kthehen si 409/422 me mesazh të qartë.
        $exceptions->render(function (InsufficientStockException $e, Request $request) {
            return response()->json(['error' => $e->getMessage()], 409);
        });
        $exceptions->render(function (\DomainException $e, Request $request) {
            return response()->json(['error' => $e->getMessage()], 422);
        });
        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            return response()->json(['error' => 'Nuk u gjet.'], 404);
        });
    })->create();
