<?php

namespace App\Filament\Resources\Cobros\Tables;

use App\Models\Tesoreria\Cobro;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CobrosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['tercero', 'puntoVenta']))
            ->columns([
                TextColumn::make('numero')
                    ->label('Recibo')
                    ->state(fn (Cobro $c): string => $c->escrito())
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono')
                    ->weight('medium'),

                TextColumn::make('fecha')->label('Fecha')->date('d/m/Y')->sortable(),

                TextColumn::make('tercero.razon_social')
                    ->label('Cliente')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('recibido')
                    ->label('Entró')
                    ->state(fn (Cobro $c): string => $c->recibidoMonto()->escrito())
                    ->alignEnd()
                    ->fontFamily('mono')
                    ->weight('medium'),

                TextColumn::make('imputado')
                    ->label('Cancela')
                    ->state(fn (Cobro $c): string => $c->imputadoMonto()->escrito())
                    ->alignEnd()
                    ->fontFamily('mono')
                    ->toggleable(),

                // Solo cuando hay: un anticipo es algo que hay que recordar
                // facturar, no un dato de rutina.
                TextColumn::make('anticipo')
                    ->label('Anticipo')
                    ->state(fn (Cobro $c): ?string => $c->anticipo()->esPositivo()
                        ? $c->anticipo()->escrito()
                        : null)
                    ->placeholder('—')
                    ->color('warning')
                    ->alignEnd()
                    ->fontFamily('mono'),
            ])
            ->filters([
                Filter::make('con_anticipo')
                    ->label('Solo los que dejaron anticipo')
                    ->query(fn (Builder $query): Builder => $query->whereColumn('recibido', '>', 'imputado')),
            ])
            ->recordActions([ViewAction::make()->label('Abrir')])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('Todavía no se registró ningún cobro')
            ->emptyStateDescription('Se registran desde «Cobrar».');
    }
}
