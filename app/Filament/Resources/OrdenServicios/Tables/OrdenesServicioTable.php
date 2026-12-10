<?php

namespace App\Filament\Resources\OrdenServicios\Tables;

use App\Dominio\Posventa\EstadoOrden;
use App\Models\Posventa\OrdenServicio;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdenesServicioTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'serie', 'producto', 'tercero', 'deposito',
            ]))
            ->columns([
                TextColumn::make('numero')
                    ->label('N°')
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono')
                    ->weight('medium'),

                TextColumn::make('serie.numero')
                    ->label('Equipo')
                    ->description(fn (OrdenServicio $orden): ?string => $orden->producto?->nombre)
                    ->searchable()
                    ->fontFamily('mono'),

                TextColumn::make('tercero.razon_social')
                    ->label('Cliente')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (EstadoOrden $state): string => $state->etiqueta())
                    ->color(fn (EstadoOrden $state): string => $state->color()),

                IconColumn::make('en_garantia')
                    ->label('Garantía')
                    ->boolean()
                    ->tooltip(fn (OrdenServicio $orden): string => $orden->en_garantia
                        ? 'Entró en garantía: no se le cobra al cliente.'
                        : 'Entró fuera de garantía.'),

                // Es la pregunta que hace el cliente cuando llama.
                TextColumn::make('dias')
                    ->label('Días en el taller')
                    ->state(fn (OrdenServicio $orden): string => $orden->estado->estaAbierta()
                        ? (string) $orden->diasEnTaller()
                        : $orden->diasEnTaller().' (cerrada)')
                    ->alignEnd()
                    ->fontFamily('mono'),

                TextColumn::make('recibida_el')
                    ->label('Recibida')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(collect(EstadoOrden::cases())
                        ->mapWithKeys(fn (EstadoOrden $e): array => [$e->value => $e->etiqueta()])
                        ->all()),

                Filter::make('abiertas')
                    ->label('Solo las que están en el taller')
                    ->default()
                    ->query(fn (Builder $query): Builder => $query
                        ->where('estado', '!=', EstadoOrden::Entregada->value)),

                Filter::make('en_garantia')
                    ->label('Solo las que entraron en garantía')
                    ->query(fn (Builder $query): Builder => $query->where('en_garantia', true)),
            ])
            ->recordActions([ViewAction::make()->label('Abrir')])
            ->defaultSort('numero', 'desc')
            ->emptyStateHeading('No hay órdenes de servicio')
            ->emptyStateDescription('Se abren recibiendo un equipo que volvió.');
    }
}
