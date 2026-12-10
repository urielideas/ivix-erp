<?php

namespace Database\Factories\Fiscal;

use App\Dominio\Fiscal\EntornoArca;
use App\Dominio\Terceros\CondicionIibb;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Terceros\Provincia;
use App\Models\Fiscal\Empresa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Empresa>
 */
class EmpresaFactory extends Factory
{
    protected $model = Empresa::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'razon_social' => 'IVIX Robotics S.A.',
            'cuit' => '30712345671',
            'condicion_iva' => CondicionIva::ResponsableInscripto,
            'condicion_iibb' => CondicionIibb::ConvenioMultilateral,
            'numero_iibb' => '901-000000-0',
            'provincia' => Provincia::Caba,
            'entorno_arca' => EntornoArca::Homologacion,
        ];
    }

    public function enProduccion(): static
    {
        return $this->state(['entorno_arca' => EntornoArca::Produccion]);
    }
}
