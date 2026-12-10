<?php

namespace App\Dominio\Fiscal\Excepciones;

use DomainException;

class CertificadoInvalido extends DomainException
{
    public static function noSePudoLeer(): self
    {
        return new self(
            'El certificado no se pudo leer. Tiene que ser el archivo que '.
            'devuelve ARCA, en formato PEM, empezando con «-----BEGIN CERTIFICATE-----».',
        );
    }

    public static function claveNoSePudoLeer(): self
    {
        return new self(
            'La clave privada no se pudo leer. Tiene que ser la misma con la que '.
            'se generó el pedido de certificado, en formato PEM.',
        );
    }

    public static function claveNoCorresponde(): self
    {
        return new self(
            'Esa clave privada no es la del certificado. Son el par con el que se '.
            'firma: si no coinciden, ARCA rechaza el primer comprobante y recién '.
            'ahí se descubriría.',
        );
    }

    public static function vencido(string $cuando): self
    {
        return new self(
            "El certificado está vencido desde el {$cuando}. Hay que pedirle uno ".
            'nuevo a ARCA antes de poder facturar.',
        );
    }
}
