<?php

namespace App\Dominio\Terceros;

use App\Dominio\Terceros\Excepciones\CuitInvalido;
use Stringable;

/**
 * Un CUIT, CUIL o CDI válido.
 *
 * Que exista una instancia de esta clase quiere decir que el número pasó el
 * dígito verificador. No hay forma de construir uno que no lo haya pasado, así
 * que el resto del sistema no necesita volver a chequearlo: un CUIT mal
 * tipeado se frena acá y no en la factura.
 */
final readonly class Cuit implements Stringable
{
    /**
     * Los prefijos que ARCA asigna.
     *
     * 20 y 27 son el varón y la mujer; 23, 24, 25 y 26 se usan cuando el
     * número de documento ya está tomado. 30, 33 y 34 son personas jurídicas.
     * 50, 51 y 55 son CDI y casos especiales.
     */
    private const PREFIJOS_PERSONA = ['20', '23', '24', '25', '26', '27'];

    private const PREFIJOS_EMPRESA = ['30', '33', '34'];

    private const PREFIJOS_OTROS = ['50', '51', '55'];

    /**
     * Los pesos del módulo 11, en el orden en que se aplican a los primeros
     * diez dígitos.
     */
    private const PESOS = [5, 4, 3, 2, 7, 6, 5, 4, 3, 2];

    private function __construct(private string $numero) {}

    /**
     * Acepta el número con o sin guiones, puntos o espacios.
     */
    public static function de(string $cuit): self
    {
        $limpio = preg_replace('/[\s.\-]/', '', $cuit) ?? '';

        if (preg_match('/^\d{11}$/', $limpio) !== 1) {
            throw CuitInvalido::formato($cuit);
        }

        $prefijo = substr($limpio, 0, 2);

        if (! in_array($prefijo, self::prefijos(), true)) {
            throw CuitInvalido::prefijo($cuit, $prefijo);
        }

        $esperado = self::verificadorDe(substr($limpio, 0, 10));

        if ($esperado === null) {
            throw CuitInvalido::inasignable($cuit);
        }

        if ($esperado !== (int) $limpio[10]) {
            throw CuitInvalido::verificador($cuit);
        }

        return new self($limpio);
    }

    /**
     * Si el número es un CUIT válido, sin que tirar una excepción.
     */
    public static function esValido(string $cuit): bool
    {
        try {
            self::de($cuit);

            return true;
        } catch (CuitInvalido) {
            return false;
        }
    }

    /**
     * Los once dígitos, sin separadores: así se guarda y así se compara.
     */
    public function numero(): string
    {
        return $this->numero;
    }

    /**
     * Como se escribe en un papel: `30-71234567-1`.
     */
    public function escrito(): string
    {
        return substr($this->numero, 0, 2)
            .'-'.substr($this->numero, 2, 8)
            .'-'.substr($this->numero, 10, 1);
    }

    public function esDePersona(): bool
    {
        return in_array(substr($this->numero, 0, 2), self::PREFIJOS_PERSONA, true);
    }

    public function esDeEmpresa(): bool
    {
        return in_array(substr($this->numero, 0, 2), self::PREFIJOS_EMPRESA, true);
    }

    public function igual(self $otro): bool
    {
        return $this->numero === $otro->numero;
    }

    public function __toString(): string
    {
        return $this->escrito();
    }

    /**
     * El dígito verificador de los primeros diez, o null si no hay ninguno
     * posible: cuando el resto da 10, ese número con ese prefijo no se asigna.
     */
    private static function verificadorDe(string $diezDigitos): ?int
    {
        $suma = 0;

        foreach (self::PESOS as $posicion => $peso) {
            $suma += ((int) $diezDigitos[$posicion]) * $peso;
        }

        $resto = 11 - ($suma % 11);

        return match ($resto) {
            11 => 0,
            10 => null,
            default => $resto,
        };
    }

    /**
     * @return list<string>
     */
    private static function prefijos(): array
    {
        return [...self::PREFIJOS_PERSONA, ...self::PREFIJOS_EMPRESA, ...self::PREFIJOS_OTROS];
    }
}
