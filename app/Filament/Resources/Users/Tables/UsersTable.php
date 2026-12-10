<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('rol'))
            ->columns([
                TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label('Correo')
                    ->searchable()
                    ->fontFamily('mono'),

                TextColumn::make('rol.nombre')
                    ->label('Rol')
                    ->badge()
                    ->default('Sin rol')
                    ->color(fn (User $u): string => match (true) {
                        $u->rol === null => 'danger',
                        $u->rol->es_administrador => 'warning',
                        default => 'gray',
                    })
                    ->description(fn (User $u): ?string => $u->rol?->es_administrador
                        ? 'Puede todo'
                        : null),

                TextColumn::make('activo')
                    ->label('Estado')
                    ->badge()
                    ->state(fn (User $u): string => $u->activo ? 'Activo' : 'Dado de baja')
                    ->color(fn (User $u): string => $u->activo ? 'success' : 'danger'),
            ])
            ->defaultSort('name')
            ->filters([
                TernaryFilter::make('activo')
                    ->label('Activos')
                    ->placeholder('Todos')
                    ->default(true),
            ])
            ->recordActions([EditAction::make()]);
    }
}
