<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deja pasar solo al sitio.
 *
 * Sin clave configurada no atiende a nadie: un endpoint abierto por olvido
 * de configuración es peor que uno que no anda, porque nadie se entera.
 */
class ClaveDelSitio
{
    public function handle(Request $request, Closure $next): Response
    {
        $esperada = config('services.sitio.clave');

        if (! is_string($esperada) || $esperada === '') {
            return response()->json([
                'error' => 'El puente con el sitio no está configurado.',
            ], 401);
        }

        $recibida = (string) $request->header('X-IVIX-Clave', '');

        // Comparación en tiempo constante: con == se puede adivinar la clave
        // midiendo cuánto tarda en contestar.
        if (! hash_equals($esperada, $recibida)) {
            return response()->json(['error' => 'Clave inválida.'], 401);
        }

        return $next($request);
    }
}
