<?php

namespace App\Filament\Resources\Asientos\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class AsientoInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('ejercicio.id')
                    ->label('Ejercicio'),
                TextEntry::make('numero')
                    ->numeric(),
                TextEntry::make('fecha')
                    ->date(),
                TextEntry::make('concepto'),
                TextEntry::make('moneda')
                    ->badge(),
                TextEntry::make('estado')
                    ->badge(),
                TextEntry::make('origen_type')
                    ->placeholder('-'),
                TextEntry::make('origen_id')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('revierteA.id')
                    ->label('Revierte a')
                    ->placeholder('-'),
                TextEntry::make('revertidoPor.id')
                    ->label('Revertido por')
                    ->placeholder('-'),
                TextEntry::make('registrado_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('registrado_por')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
