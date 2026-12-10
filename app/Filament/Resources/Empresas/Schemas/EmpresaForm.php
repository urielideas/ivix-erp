<?php

namespace App\Filament\Resources\Empresas\Schemas;

use App\Dominio\Fiscal\EntornoArca;
use App\Dominio\Terceros\CondicionIibb;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Terceros\Provincia;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EmpresaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('razon_social')
                    ->required(),
                TextInput::make('nombre_fantasia'),
                TextInput::make('cuit')
                    ->required(),
                Select::make('condicion_iva')
                    ->options(CondicionIva::class)
                    ->required(),
                Select::make('condicion_iibb')
                    ->options(CondicionIibb::class),
                TextInput::make('numero_iibb'),
                DatePicker::make('inicio_actividades'),
                TextInput::make('calle'),
                TextInput::make('numero'),
                TextInput::make('piso'),
                TextInput::make('localidad'),
                Select::make('provincia')
                    ->options(Provincia::class),
                TextInput::make('codigo_postal'),
                TextInput::make('email')
                    ->label('Email address')
                    ->email(),
                TextInput::make('telefono')
                    ->tel(),
                TextInput::make('web'),
                Select::make('entorno_arca')
                    ->options(EntornoArca::class)
                    ->default('homologacion')
                    ->required(),
            ]);
    }
}
