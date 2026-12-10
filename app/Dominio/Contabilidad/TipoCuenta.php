<?php

namespace App\Dominio\Contabilidad;

/**
 * A qué grupo del plan pertenece una cuenta.
 *
 * De acá sale su naturaleza: si su saldo normal está en el debe o en el
 * haber. Es lo que decide el signo con el que la cuenta suma al balance.
 */
enum TipoCuenta: string
{
    case Activo = 'activo';
    case Pasivo = 'pasivo';
    case PatrimonioNeto = 'patrimonio_neto';
    case ResultadoPositivo = 'resultado_positivo';
    case ResultadoNegativo = 'resultado_negativo';

    /**
     * Si el saldo normal de la cuenta está en el debe.
     */
    public function saldoEnDebe(): bool
    {
        return match ($this) {
            self::Activo, self::ResultadoNegativo => true,
            self::Pasivo, self::PatrimonioNeto, self::ResultadoPositivo => false,
        };
    }

    /**
     * Si la cuenta cierra contra el resultado del ejercicio.
     */
    public function esDeResultado(): bool
    {
        return match ($this) {
            self::ResultadoPositivo, self::ResultadoNegativo => true,
            default => false,
        };
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Activo => 'Activo',
            self::Pasivo => 'Pasivo',
            self::PatrimonioNeto => 'Patrimonio neto',
            self::ResultadoPositivo => 'Resultado positivo',
            self::ResultadoNegativo => 'Resultado negativo',
        };
    }
}
