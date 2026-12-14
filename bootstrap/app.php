<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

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
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /*
         * El endpoint del sitio no cuenta nada de cómo está hecho el sistema,
         * ni siquiera con el modo de depuración encendido.
         *
         * Es lo único que contesta sin sesión. Una traza de Laravel ahí dice
         * la versión del framework, las rutas del servidor y qué clases pasó
         * el pedido: es el mapa que busca el que está probando. Y el modo de
         * depuración queda encendido en toda instalación recién hecha, así
         * que confiar en que alguien se acuerde de apagarlo es confiar
         * demasiado.
         *
         * Los errores de validación no entran acá: esos los tiene que ver el
         * sitio para saber qué mandó mal.
         */
        $exceptions->render(function (Throwable $falla, Request $pedido) {
            if (! $pedido->is('api/sitio/*')) {
                return null;
            }

            if ($falla instanceof ValidationException || $falla instanceof HttpExceptionInterface) {
                return null;
            }

            report($falla);

            return response()->json([
                'error' => 'No se pudo procesar la consulta.',
            ], 500);
        });
    })->create();
