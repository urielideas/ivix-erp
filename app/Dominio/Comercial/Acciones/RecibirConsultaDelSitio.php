<?php

namespace App\Dominio\Comercial\Acciones;

use App\Dominio\Comercial\ConsultaDelSitio;
use App\Dominio\Comercial\EstadoOportunidad;
use App\Dominio\Comercial\Excepciones\ConsultaInvalida;
use App\Dominio\Comun\Moneda;
use App\Dominio\Terceros\Acciones\RegistrarTercero;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Terceros\RolTercero;
use App\Dominio\Terceros\TerceroPedido;
use App\Models\Comercial\Oportunidad;
use App\Models\Terceros\Contacto;
use App\Models\Terceros\Tercero;
use Illuminate\Support\Facades\DB;

/**
 * Convierte una consulta del sitio en algo que el vendedor puede trabajar.
 *
 * El sitio es la boca del embudo y el ERP es donde se trabaja. Lo que no
 * cruza se pierde: una consulta que queda solo en el sitio es una venta
 * que nadie sigue.
 */
class RecibirConsultaDelSitio
{
    public function __construct(
        private readonly RegistrarTercero $registrarTercero,
    ) {}

    public function handle(ConsultaDelSitio $consulta): Oportunidad
    {
        $this->validar($consulta);

        // El sitio puede reintentar: un timeout no puede duplicar el trabajo
        // del vendedor ni la ficha del prospecto.
        $yaEsta = Oportunidad::query()
            ->where('origen', $consulta->origen->value)
            ->where('id_en_el_sitio', $consulta->idEnElSitio)
            ->first();

        if ($yaEsta !== null) {
            return $yaEsta;
        }

        return DB::transaction(function () use ($consulta): Oportunidad {
            $tercero = $this->terceroDe($consulta);

            return Oportunidad::query()->create([
                'tercero_id' => $tercero->id,
                'origen' => $consulta->origen,
                'id_en_el_sitio' => $consulta->idEnElSitio,
                'estado' => EstadoOportunidad::Nueva,
                'nombre' => $consulta->nombre !== '' ? $consulta->nombre : $consulta->empresa,
                'email' => $consulta->email !== '' ? $consulta->email : null,
                'telefono' => $consulta->telefono !== '' ? $consulta->telefono : null,
                'mensaje' => $consulta->mensaje,
                'producto_interes' => $consulta->productoDeInteres,
                'idioma' => $consulta->idioma,
                'recibida_el' => $consulta->recibidaEl,

                // Tal como lo vio el visitante.
                'modelo' => $consulta->roi?->modelo,
                'equipos' => $consulta->roi?->equipos,
                'moneda' => ($consulta->roi?->moneda() ?? Moneda::Ars)->value,
                'ahorro_mensual' => $consulta->roi?->ahorroMensual->centavos(),
                'ahorro_anual' => $consulta->roi?->ahorroAnual->centavos(),
                'meses_recupero' => $consulta->roi?->mesesDeRecupero,
                'horas_liberadas' => $consulta->roi?->horasLiberadasPorMes,
            ]);
        });
    }

    private function validar(ConsultaDelSitio $consulta): void
    {
        if (! $consulta->sePuedeContactar()) {
            throw ConsultaInvalida::sinFormaDeContacto();
        }

        if ($consulta->aNombreDe() === '') {
            throw ConsultaInvalida::sinNombre();
        }
    }

    /**
     * La ficha del prospecto: la que ya existe o una nueva.
     */
    private function terceroDe(ConsultaDelSitio $consulta): Tercero
    {
        $existente = $this->buscarPorCorreo($consulta->email);

        if ($existente !== null) {
            // A quien ya compró no se le saca el rol de cliente por volver a
            // preguntar, ni se le agrega prospecto encima.
            $this->asegurarProspecto($existente);

            return $existente;
        }

        $tercero = $this->registrarTercero->handle(new TerceroPedido(
            razonSocial: $consulta->aNombreDe(),
            // Todavía no se sabe: quien consulta por el sitio no declara su
            // condición fiscal. Se completa cuando se le factura.
            condicionIva: CondicionIva::NoCategorizado,
            roles: [RolTercero::Prospecto],
            notas: 'Entró por el sitio: '.$consulta->origen->etiqueta().'.',
        ));

        if ($consulta->nombre !== '') {
            $tercero->contactos()->create([
                'nombre' => $consulta->nombre,
                'email' => $consulta->email !== '' ? $consulta->email : null,
                'telefono' => $consulta->telefono !== '' ? $consulta->telefono : null,
                'es_principal' => true,
            ]);
        }

        return $tercero->refresh();
    }

    private function buscarPorCorreo(string $email): ?Tercero
    {
        if ($email === '') {
            return null;
        }

        $contacto = Contacto::query()
            ->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])
            ->first();

        return $contacto?->tercero;
    }

    private function asegurarProspecto(Tercero $tercero): void
    {
        $tiene = $tercero->roles()->where('rol', RolTercero::Prospecto->value)->exists();

        // Si ya es cliente o proveedor, marcarlo además como prospecto no
        // agrega nada y ensucia la ficha.
        $yaEsAlgo = $tercero->roles()->exists();

        if (! $tiene && ! $yaEsAlgo) {
            $tercero->roles()->create([
                'rol' => RolTercero::Prospecto->value,
                'cuenta_id' => null,
            ]);
        }
    }
}
