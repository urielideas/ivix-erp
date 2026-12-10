<?php

namespace App\Dominio\Comercial;

use Carbon\CarbonImmutable;

/**
 * Lo que manda el sitio cuando alguien consulta.
 */
final readonly class ConsultaDelSitio
{
    private function __construct(
        public OrigenDeLaConsulta $origen,
        public int $idEnElSitio,
        public string $nombre,
        public string $empresa,
        public string $email,
        public string $telefono,
        public ?string $mensaje,
        public CarbonImmutable $recibidaEl,
        public ?RoiDelSitio $roi,
        public string $idioma,
        public ?string $productoDeInteres,
    ) {}

    public static function de(
        OrigenDeLaConsulta $origen,
        int $idEnElSitio,
        string $nombre = '',
        string $empresa = '',
        string $email = '',
        string $telefono = '',
        ?string $mensaje = null,
        ?CarbonImmutable $recibidaEl = null,
        ?RoiDelSitio $roi = null,
        string $idioma = 'es',
        ?string $productoDeInteres = null,
    ): self {
        return new self(
            origen: $origen,
            idEnElSitio: $idEnElSitio,
            nombre: trim($nombre),
            empresa: trim($empresa),
            email: trim($email),
            telefono: trim($telefono),
            mensaje: $mensaje,
            recibidaEl: $recibidaEl ?? CarbonImmutable::now(),
            roi: $roi,
            idioma: $idioma,
            productoDeInteres: $productoDeInteres,
        );
    }

    /**
     * A nombre de quién va la ficha: la empresa si la hay, si no la persona.
     */
    public function aNombreDe(): string
    {
        return $this->empresa !== '' ? $this->empresa : $this->nombre;
    }

    public function sePuedeContactar(): bool
    {
        return $this->email !== '' || $this->telefono !== '';
    }
}
