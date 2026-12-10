<?php

namespace App\Filament\Resources\Series\Tables;

use App\Dominio\Inventario\EstadoSerie;
use App\Models\Inventario\Deposito;
use App\Models\Inventario\Producto;
use App\Models\Inventario\Serie;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SeriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'producto', 'deposito', 'tercero',
            ]))
            ->columns([
                TextColumn::make('numero')
                    ->label('N° de serie')
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono')
                    ->weight('medium'),

                TextColumn::make('producto.nombre')
                    ->label('Producto')
                    ->description(fn (Serie $serie): string => $serie->producto->codigo)
                    ->searchable()
                    ->wrap(),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (EstadoSerie $state): string => $state->etiqueta())
                    ->color(fn (EstadoSerie $state): string => $state->color()),

                TextColumn::make('deposito.nombre')
                    ->label('Dónde está')
                    ->placeholder('Fuera de casa'),

                TextColumn::make('tercero.razon_social')
                    ->label('Cliente')
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),

                // La garantía es lo primero que se mira cuando entra un
                // equipo al taller, así que dice los días y no solo la fecha.
                TextColumn::make('garantia_hasta')
                    ->label('Garantía')
                    ->state(fn (Serie $serie): string => self::garantiaEscrita($serie))
                    ->color(fn (Serie $serie): string => match (true) {
                        $serie->garantia_hasta === null => 'gray',
                        $serie->enGarantia() => 'success',
                        default => 'danger',
                    })
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(collect(EstadoSerie::cases())
                        ->mapWithKeys(fn (EstadoSerie $e): array => [$e->value => $e->etiqueta()])
                        ->all()),

                SelectFilter::make('producto_id')
                    ->label('Producto')
                    ->options(fn (): array => Producto::query()
                        ->where('lleva_serie', true)
                        ->orderBy('nombre')
                        ->pluck('nombre', 'id')
                        ->all())
                    ->searchable(),

                SelectFilter::make('deposito_id')
                    ->label('Depósito')
                    ->options(fn (): array => Deposito::query()
                        ->orderBy('nombre')
                        ->pluck('nombre', 'id')
                        ->all()),

                Filter::make('en_garantia')
                    ->label('Solo las que están en garantía')
                    ->query(fn (Builder $query): Builder => $query
                        ->whereNotNull('garantia_hasta')
                        ->whereDate('garantia_hasta', '>=', now()->toDateString())),
            ])
            ->recordActions([ViewAction::make()->label('Ver la historia')])
            ->defaultSort('numero')
            ->emptyStateHeading('Todavía no hay unidades cargadas')
            ->emptyStateDescription('Se cargan recibiéndolas desde la ficha del producto.');
    }

    private static function garantiaEscrita(Serie $serie): string
    {
        if ($serie->garantia_hasta === null) {
            return 'Sin garantía';
        }

        $dias = $serie->diasDeGarantia();

        if ($dias === null) {
            return 'Sin garantía';
        }

        if ($dias < 0) {
            return 'Vencida el '.$serie->garantia_hasta->format('d/m/Y');
        }

        return $dias === 0
            ? 'Vence hoy'
            : "Hasta el {$serie->garantia_hasta->format('d/m/Y')} ({$dias} días)";
    }
}
