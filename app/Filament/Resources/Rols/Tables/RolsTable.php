<?php

namespace App\Filament\Resources\Rols\Tables;

use App\Models\Acceso\Rol;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RolsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['permisos', 'usuarios']))
            ->columns([
                TextColumn::make('nombre')
                    ->label('Rol')
                    ->searchable()
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (Rol $rol): ?string => $rol->descripcion),

                TextColumn::make('permisos_count')
                    ->label('Permisos')
                    ->badge()
                    ->state(fn (Rol $rol): string => $rol->es_administrador
                        ? 'Todos'
                        : (string) $rol->permisos_count)
                    ->color(fn (Rol $rol): string => $rol->es_administrador ? 'danger' : 'gray'),

                TextColumn::make('usuarios_count')
                    ->label('Usuarios')
                    ->badge()
                    ->color('gray'),
            ])
            ->defaultSort('nombre')
            ->recordActions([EditAction::make()]);
    }
}
