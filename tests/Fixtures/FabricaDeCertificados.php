<?php

namespace Tests\Fixtures;

/**
 * Fabrica pares certificado/clave de mentira para las pruebas.
 *
 * Nunca se usa fuera de las pruebas y nada de lo que produce sirve contra
 * ARCA: son autofirmados.
 */
final class FabricaDeCertificados
{
    /**
     * @return array{certificado: string, clave: string}
     */
    public static function par(string $cn = 'ivixrobotics', int $diasDeVida = 365): array
    {
        $opciones = self::opciones();

        $clave = openssl_pkey_new($opciones);

        if ($clave === false) {
            throw new \RuntimeException('No se pudo generar la clave: '.openssl_error_string());
        }

        $csr = openssl_csr_new(
            ['commonName' => $cn, 'countryName' => 'AR', 'organizationName' => 'IVIX'],
            $clave,
            $opciones,
        );

        if ($csr === false) {
            throw new \RuntimeException('No se pudo generar el pedido: '.openssl_error_string());
        }

        $certificado = openssl_csr_sign($csr, null, $clave, $diasDeVida, $opciones);

        if ($certificado === false) {
            throw new \RuntimeException('No se pudo firmar: '.openssl_error_string());
        }

        openssl_x509_export($certificado, $pem);
        openssl_pkey_export($clave, $pemClave, null, $opciones);

        return ['certificado' => $pem, 'clave' => $pemClave];
    }

    /**
     * Una clave privada que no le corresponde a ningún certificado dado.
     */
    public static function claveSuelta(): string
    {
        $clave = openssl_pkey_new(self::opciones());
        openssl_pkey_export($clave, $pem, null, self::opciones());

        return $pem;
    }

    /**
     * @return array<string, mixed>
     */
    private static function opciones(): array
    {
        return [
            'config' => str_replace('\\', '/', __DIR__).'/openssl.cnf',
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
            'digest_alg' => 'sha256',
        ];
    }
}
