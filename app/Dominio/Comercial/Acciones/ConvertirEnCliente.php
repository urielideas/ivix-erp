<?php

namespace App\Dominio\Comercial\Acciones;

use App\Dominio\Terceros\RolTercero;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Terceros\Tercero;
use Illuminate\Support\Facades\DB;

/**
 * El prospecto compró: ahora es cliente.
 *
 * No alcanza con agregarle el rol. Hay que abrirle la cuenta corriente, o el
 * primer comprobante no tiene dónde acumular el saldo, y hay que sacarle el
 * rol de prospecto, que quiere decir lo contrario.
 */
class ConvertirEnCliente
{
    public function handle(Tercero $tercero): Tercero
    {
        return DB::transaction(function () use ($tercero): Tercero {
            $yaEsCliente = $tercero->roles()
                ->where('rol', RolTercero::Cliente->value)
                ->exists();

            if (! $yaEsCliente) {
                $cuenta = PlanCuenta::query()
                    ->where('codigo', RolTercero::Cliente->cuentaPorDefecto())
                    ->first();

                $tercero->roles()->create([
                    'rol' => RolTercero::Cliente->value,
                    'cuenta_id' => $cuenta?->id,
                ]);
            }

            // Los demás roles no se tocan: el mismo taller puede comprarnos
            // equipos y vendernos repuestos.
            $tercero->roles()
                ->where('rol', RolTercero::Prospecto->value)
                ->delete();

            return $tercero->refresh();
        });
    }
}
