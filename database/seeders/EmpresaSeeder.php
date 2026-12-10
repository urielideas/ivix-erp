<?php

namespace Database\Seeders;

use App\Dominio\Fiscal\EntornoArca;
use App\Dominio\Terceros\CondicionIibb;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Terceros\Provincia;
use App\Models\Fiscal\Empresa;
use Illuminate\Database\Seeder;

/**
 * Los datos fiscales de IVIX.
 *
 * El CUIT y el domicilio reales todavía no están cargados: van cuando se
 * tramite el certificado de ARCA, porque son los mismos datos que hay que
 * declarar ahí. Hasta entonces el sistema trabaja contra homologación y todo
 * comprobante que salga queda marcado como de prueba.
 */
class EmpresaSeeder extends Seeder
{
    public function run(): void
    {
        if (Empresa::query()->exists()) {
            return;
        }

        $empresa = Empresa::query()->create([
            'razon_social' => 'IVIX Robotics S.A.',
            'nombre_fantasia' => 'IVIX Robotics',
            // Provisorio: se reemplaza por el CUIT real al cargar el
            // certificado. Pasa el dígito verificador para no trabar el alta.
            'cuit' => '30712345671',
            'condicion_iva' => CondicionIva::ResponsableInscripto,
            'condicion_iibb' => CondicionIibb::ConvenioMultilateral,
            'provincia' => Provincia::Caba,
            'web' => 'https://www.ivixrobotics.com',
            'entorno_arca' => EntornoArca::Homologacion,
        ]);

        // Sin punto de venta no se puede emitir nada: es el primer dato que
        // pide ARCA y el que numera los comprobantes. El 1 se usa hasta que
        // se den de alta los definitivos junto con el certificado.
        $empresa->puntosVenta()->create([
            'numero' => 1,
            'descripcion' => 'Casa central',
            'modalidad' => 'electronico',
            'activo' => true,
        ]);
    }
}
