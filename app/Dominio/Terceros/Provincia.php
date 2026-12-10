<?php

namespace App\Dominio\Terceros;

/**
 * Las veinticuatro jurisdicciones del país.
 *
 * El valor es el código que usa ARCA, que es el que viaja en el comprobante
 * electrónico y el que identifica la jurisdicción en Ingresos Brutos.
 */
enum Provincia: string
{
    case Caba = 'C';
    case BuenosAires = 'B';
    case Catamarca = 'K';
    case Chaco = 'H';
    case Chubut = 'U';
    case Cordoba = 'X';
    case Corrientes = 'W';
    case EntreRios = 'E';
    case Formosa = 'P';
    case Jujuy = 'Y';
    case LaPampa = 'L';
    case LaRioja = 'F';
    case Mendoza = 'M';
    case Misiones = 'N';
    case Neuquen = 'Q';
    case RioNegro = 'R';
    case Salta = 'A';
    case SanJuan = 'J';
    case SanLuis = 'D';
    case SantaCruz = 'Z';
    case SantaFe = 'S';
    case SantiagoDelEstero = 'G';
    case TierraDelFuego = 'V';
    case Tucuman = 'T';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Caba => 'Ciudad Autónoma de Buenos Aires',
            self::BuenosAires => 'Buenos Aires',
            self::Catamarca => 'Catamarca',
            self::Chaco => 'Chaco',
            self::Chubut => 'Chubut',
            self::Cordoba => 'Córdoba',
            self::Corrientes => 'Corrientes',
            self::EntreRios => 'Entre Ríos',
            self::Formosa => 'Formosa',
            self::Jujuy => 'Jujuy',
            self::LaPampa => 'La Pampa',
            self::LaRioja => 'La Rioja',
            self::Mendoza => 'Mendoza',
            self::Misiones => 'Misiones',
            self::Neuquen => 'Neuquén',
            self::RioNegro => 'Río Negro',
            self::Salta => 'Salta',
            self::SanJuan => 'San Juan',
            self::SanLuis => 'San Luis',
            self::SantaCruz => 'Santa Cruz',
            self::SantaFe => 'Santa Fe',
            self::SantiagoDelEstero => 'Santiago del Estero',
            self::TierraDelFuego => 'Tierra del Fuego',
            self::Tucuman => 'Tucumán',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function opciones(): array
    {
        $opciones = [];

        foreach (self::cases() as $provincia) {
            $opciones[$provincia->value] = $provincia->etiqueta();
        }

        asort($opciones);

        return $opciones;
    }
}
