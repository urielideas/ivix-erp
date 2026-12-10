<?php

namespace App\Filament\Resources\Asientos\Schemas;

use App\Dominio\Comun\Moneda;
use App\Dominio\Contabilidad\EstadoAsiento;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AsientoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('ejercicio_id')
                    ->relationship('ejercicio', 'id')
                    ->required(),
                TextInput::make('numero')
                    ->required()
                    ->numeric(),
                DatePicker::make('fecha')
                    ->required(),
                TextInput::make('concepto')
                    ->required(),
                Select::make('moneda')
                    ->options(Moneda::class)
                    ->required(),
                Select::make('estado')
                    ->options(EstadoAsiento::class)
                    ->default('borrador')
                    ->required(),
                TextInput::make('origen_type'),
                TextInput::make('origen_id')
                    ->numeric(),
                Select::make('revierte_a_id')
                    ->relationship('revierteA', 'id'),
                Select::make('revertido_por_id')
                    ->relationship('revertidoPor', 'id'),
                DateTimePicker::make('registrado_at'),
                TextInput::make('registrado_por')
                    ->numeric(),
            ]);
    }
}
