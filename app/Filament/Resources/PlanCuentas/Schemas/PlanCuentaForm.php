<?php

namespace App\Filament\Resources\PlanCuentas\Schemas;

use App\Dominio\Contabilidad\TipoCuenta;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PlanCuentaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('codigo')
                    ->required(),
                TextInput::make('nombre')
                    ->required(),
                Select::make('tipo')
                    ->options(TipoCuenta::class)
                    ->required(),
                Select::make('padre_id')
                    ->relationship('padre', 'id'),
                Toggle::make('imputable')
                    ->required(),
                Toggle::make('activa')
                    ->required(),
                Toggle::make('regularizadora')
                    ->required(),
                TextInput::make('moneda_origen'),
                TextInput::make('notas'),
            ]);
    }
}
