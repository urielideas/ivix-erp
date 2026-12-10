<?php

namespace App\Dominio\Fiscal\Acciones;

use App\Dominio\Fiscal\EntornoArca;
use App\Dominio\Fiscal\Excepciones\CertificadoInvalido;
use App\Models\Fiscal\CertificadoArca;
use App\Models\Fiscal\Empresa;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Carga el certificado de ARCA y su clave privada.
 *
 * Es la función que hace falta el día que ARCA entregue el certificado: se
 * sube el `.crt` y la clave con la que se generó el pedido, y el sistema
 * verifica que sean el par correcto antes de guardarlos. Sin esta
 * verificación, una clave equivocada recién se descubre cuando ARCA rechaza
 * el primer comprobante.
 */
class CargarCertificadoArca
{
    public function handle(
        Empresa $empresa,
        string $certificado,
        string $clavePrivada,
        EntornoArca $entorno = EntornoArca::Homologacion,
    ): CertificadoArca {
        $datos = $this->leerCertificado($certificado);
        $this->exigirQueLaClaveCorresponda($certificado, $clavePrivada);
        $this->exigirQueNoEsteVencido($datos);

        return DB::transaction(function () use (
            $empresa, $certificado, $clavePrivada, $entorno, $datos
        ): CertificadoArca {
            // Uno solo activo por entorno: con dos no se sabría con cuál firma.
            $empresa->certificados()
                ->where('entorno', $entorno->value)
                ->where('activo', true)
                ->update(['activo' => false]);

            return $empresa->certificados()->create([
                'entorno' => $entorno,
                'certificado' => $certificado,
                'clave_privada' => $clavePrivada,
                'nombre_comun' => $datos['subject']['CN'] ?? null,
                'huella' => $this->huellaDe($certificado),
                'desde' => CarbonImmutable::createFromTimestamp($datos['validFrom_time_t']),
                'hasta' => CarbonImmutable::createFromTimestamp($datos['validTo_time_t']),
                'activo' => true,
            ]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function leerCertificado(string $certificado): array
    {
        $datos = @openssl_x509_parse($certificado);

        if ($datos === false || ! isset($datos['validTo_time_t'], $datos['validFrom_time_t'])) {
            throw CertificadoInvalido::noSePudoLeer();
        }

        return $datos;
    }

    private function exigirQueLaClaveCorresponda(string $certificado, string $clave): void
    {
        if (@openssl_pkey_get_private($clave) === false) {
            throw CertificadoInvalido::claveNoSePudoLeer();
        }

        if (! @openssl_x509_check_private_key($certificado, $clave)) {
            throw CertificadoInvalido::claveNoCorresponde();
        }
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function exigirQueNoEsteVencido(array $datos): void
    {
        $hasta = CarbonImmutable::createFromTimestamp($datos['validTo_time_t']);

        if ($hasta->isPast()) {
            throw CertificadoInvalido::vencido($hasta->format('d/m/Y'));
        }
    }

    /**
     * La huella SHA-256 del certificado, para poder nombrarlo sin mostrarlo.
     */
    private function huellaDe(string $certificado): string
    {
        $binario = '';
        openssl_x509_export($certificado, $binario);

        return hash('sha256', $binario);
    }
}
