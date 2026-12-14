<?php

namespace App\Http\Controllers\Sitio;

use App\Dominio\Comercial\Acciones\RecibirConsultaDelSitio;
use App\Dominio\Comercial\ConsultaDelSitio;
use App\Dominio\Comercial\Excepciones\ConsultaInvalida;
use App\Dominio\Comercial\OrigenDeLaConsulta;
use App\Dominio\Comercial\RoiDelSitio;
use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Models\Comercial\Oportunidad;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Por acá entran las consultas de www.ivixrobotics.com.
 */
class ConsultasController
{
    public function __invoke(Request $request, RecibirConsultaDelSitio $recibir): JsonResponse
    {
        $datos = $request->validate([
            'origen' => ['required', Rule::enum(OrigenDeLaConsulta::class)],
            'id_en_el_sitio' => ['required', 'integer', 'min:1'],
            'nombre' => ['nullable', 'string', 'max:160'],
            'empresa' => ['nullable', 'string', 'max:190'],
            'email' => ['nullable', 'string', 'max:190'],
            'telefono' => ['nullable', 'string', 'max:60'],
            // Con techo, como todos los demás. Sin él, lo que entre por
            // acá queda guardado entero, y el único límite sería el de la
            // base de datos.
            'mensaje' => ['nullable', 'string', 'max:20000'],
            'producto' => ['nullable', 'string', 'max:190'],
            'idioma' => ['nullable', 'string', 'size:2'],
            'recibida_el' => ['required', 'date'],

            'roi' => ['nullable', 'array'],
            'roi.modelo' => ['required_with:roi', 'string', 'max:60'],
            'roi.equipos' => ['nullable', 'integer', 'min:1'],
            'roi.moneda' => ['nullable', 'string', 'in:ars,usd,ARS,USD'],
            'roi.ahorro_mensual' => ['required_with:roi', 'numeric'],
            'roi.ahorro_anual' => ['required_with:roi', 'numeric'],
            'roi.meses_recupero' => ['nullable', 'string', 'max:20'],
            'roi.horas_liberadas' => ['nullable', 'string', 'max:20'],
        ]);

        $origen = OrigenDeLaConsulta::from($datos['origen']);
        $id = (int) $datos['id_en_el_sitio'];

        $yaEstaba = Oportunidad::query()
            ->where('origen', $origen->value)
            ->where('id_en_el_sitio', $id)
            ->exists();

        try {
            $oportunidad = $recibir->handle(ConsultaDelSitio::de(
                origen: $origen,
                idEnElSitio: $id,
                nombre: $datos['nombre'] ?? '',
                empresa: $datos['empresa'] ?? '',
                email: $datos['email'] ?? '',
                telefono: $datos['telefono'] ?? '',
                mensaje: $datos['mensaje'] ?? null,
                recibidaEl: CarbonImmutable::parse($datos['recibida_el']),
                roi: $this->roiDe($datos['roi'] ?? null),
                idioma: $datos['idioma'] ?? 'es',
                productoDeInteres: $datos['producto'] ?? null,
            ));
        } catch (ConsultaInvalida $e) {
            // 422 y no 500: el sitio mandó algo que no sirve, no se rompió
            // nada. Reintentarlo no va a cambiar el resultado.
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json([
            'id' => $oportunidad->id,
            'creada' => ! $yaEstaba,
        ], $yaEstaba ? 200 : 201);
    }

    /**
     * @param  array<string, mixed>|null  $roi
     */
    private function roiDe(?array $roi): ?RoiDelSitio
    {
        if ($roi === null) {
            return null;
        }

        // La del calculador, no la nuestra: el visitante pudo calcular en
        // dólares, y mostrarlo como pesos es un número mil veces equivocado.
        $moneda = Moneda::from(mb_strtoupper((string) ($roi['moneda'] ?? 'ARS')));

        return RoiDelSitio::de(
            modelo: (string) $roi['modelo'],
            equipos: (int) ($roi['equipos'] ?? 1),
            ahorroMensual: Monto::de(number_format((float) $roi['ahorro_mensual'], 2, '.', ''), $moneda),
            ahorroAnual: Monto::de(number_format((float) $roi['ahorro_anual'], 2, '.', ''), $moneda),
            mesesDeRecupero: $roi['meses_recupero'] ?? null,
            horasLiberadasPorMes: $roi['horas_liberadas'] ?? null,
        );
    }
}
