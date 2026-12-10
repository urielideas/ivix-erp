<?php

namespace App\Filament\Resources\Asientos\Tables;

use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\EstadoAsiento;
use App\Models\Contabilidad\Asiento;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * El Libro Diario.
 */
class AsientosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->withSum('renglones as suma_debe', 'debe')
                ->withSum('renglones as suma_haber', 'haber'))
            ->columns([
                TextColumn::make('numero')
                    ->label('N°')
                    ->sortable()
                    ->fontFamily('mono'),

                TextColumn::make('fecha')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('concepto')
                    ->label('Concepto')
                    ->searchable()
                    ->wrap()
                    ->description(fn (Asiento $asiento): ?string => $asiento->origen_type !== null
                        ? 'Generado por '.class_basename($asiento->origen_type)
                        : null),

                TextColumn::make('suma_debe')
                    ->label('Debe')
                    ->alignEnd()
                    ->fontFamily('mono')
                    ->formatStateUsing(fn (Asiento $asiento): string => Monto::centavosDe(
                        (int) $asiento->suma_debe,
                        $asiento->moneda,
                    )->escrito()),

                TextColumn::make('suma_haber')
                    ->label('Haber')
                    ->alignEnd()
                    ->fontFamily('mono')
                    ->formatStateUsing(fn (Asiento $asiento): string => Monto::centavosDe(
                        (int) $asiento->suma_haber,
                        $asiento->moneda,
                    )->escrito()),

                TextColumn::make('moneda')
                    ->label('Moneda')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (EstadoAsiento $state): string => ucfirst($state->value))
                    ->color(fn (EstadoAsiento $state): string => match ($state) {
                        EstadoAsiento::Registrado => 'success',
                        EstadoAsiento::Borrador => 'warning',
                    }),
            ])
            // Por fecha y después por número: dos asientos del mismo día
            // tienen que salir siempre en el mismo orden.
            ->defaultSort('numero', 'desc')
            ->filters([
                SelectFilter::make('ejercicio')
                    ->label('Ejercicio')
                    ->relationship('ejercicio', 'numero'),

                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options([
                        EstadoAsiento::Registrado->value => 'Registrado',
                        EstadoAsiento::Borrador->value => 'Borrador',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
