<?php

namespace Database\Factories\Fiscal;

use App\Dominio\Fiscal\EntornoArca;
use App\Models\Fiscal\CertificadoArca;
use App\Models\Fiscal\Empresa;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CertificadoArca>
 */
class CertificadoArcaFactory extends Factory
{
    protected $model = CertificadoArca::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'empresa_id' => Empresa::factory(),
            'entorno' => EntornoArca::Homologacion,
            'certificado' => '-----BEGIN CERTIFICATE-----de mentira-----END CERTIFICATE-----',
            'clave_privada' => '-----BEGIN PRIVATE KEY-----de mentira-----END PRIVATE KEY-----',
            'nombre_comun' => 'ivixrobotics',
            'huella' => hash('sha256', (string) fake()->uuid()),
            'desde' => CarbonImmutable::now()->subMonth(),
            'hasta' => CarbonImmutable::now()->addYear(),
            'activo' => true,
        ];
    }

    public function deProduccion(): static
    {
        return $this->state(['entorno' => EntornoArca::Produccion]);
    }

    public function vencido(): static
    {
        return $this->state([
            'desde' => CarbonImmutable::now()->subYears(2),
            'hasta' => CarbonImmutable::now()->subDay(),
        ]);
    }

    public function porVencer(): static
    {
        return $this->state(['hasta' => CarbonImmutable::now()->addDays(10)]);
    }
}
