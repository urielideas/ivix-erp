<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Deja pasar solo al sitio.
 *
 * Sin clave configurada no atiende a nadie: un endpoint abierto por olvido
 * de configuración es peor que uno que no anda, porque nadie se entera.
 */
class ClaveDelSitio
{
    /**
     * Cuántas consultas por minuto acepta el puente de quien ya tiene la
     * clave. El sitio manda de a una por visitante; el reenvío de las
     * pendientes es lo único que llega en tanda, y entra holgado.
     */
    private const POR_MINUTO = 60;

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

        /*
         * Recién acá se cuenta, y por eso se cuenta acá adentro y no con un
         * segundo «throttle» en la lista de la ruta: Laravel reordena los
         * middleware por prioridad y los pone a los dos adelante de este.
         * Con el freno de escritura afuera, cualquiera sin clave le gastaba
         * el cupo al sitio y las consultas de verdad se perdían.
         */
        $cupo = 'sitio-escribe|'.$request->ip();

        if (RateLimiter::tooManyAttempts($cupo, self::POR_MINUTO)) {
            return response()->json([
                'error' => 'Demasiadas consultas seguidas.',
            ], 429, ['Retry-After' => RateLimiter::availableIn($cupo)]);
        }

        RateLimiter::hit($cupo);

        return $next($request);
    }
}
