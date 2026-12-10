<?php

namespace App\Filament\Resources\Empresas\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmpresasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('razon_social')
                    ->searchable(),
                TextColumn::make('nombre_fantasia')
                    ->searchable(),
                TextColumn::make('cuit')
                    ->searchable(),
                TextColumn::make('condicion_iva')
                    ->badge()
                    ->numeric()
                    ->sortable(),
                TextColumn::make('condicion_iibb')
                    ->badge()
                    ->searchable(),
                TextColumn::make('numero_iibb')
                    ->searchable(),
                TextColumn::make('inicio_actividades')
                    ->date()
                    ->sortable(),
                TextColumn::make('calle')
                    ->searchable(),
                TextColumn::make('numero')
                    ->searchable(),
                TextColumn::make('piso')
                    ->searchable(),
                TextColumn::make('localidad')
                    ->searchable(),
                TextColumn::make('provincia')
                    ->badge()
                    ->searchable(),
                TextColumn::make('codigo_postal')
                    ->searchable(),
                TextColumn::make('email')
                    ->label('Email address')
                    ->searchable(),
                TextColumn::make('telefono')
                    ->searchable(),
                TextColumn::make('web')
                    ->searchable(),
                TextColumn::make('entorno_arca')
                    ->badge()
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
