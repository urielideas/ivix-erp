<?php

namespace App\Filament\Resources\Pagos\Tables;

use App\Models\Tesoreria\Pago;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PagosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('tercero'))
            ->columns([
                TextColumn::make('numero')
                    ->label('Orden')
                    ->state(fn (Pago $p): string => $p->escrito())
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono')
                    ->weight('medium'),

                TextColumn::make('fecha')->label('Fecha')->date('d/m/Y')->sortable(),

                TextColumn::make('tercero.razon_social')
                    ->label('Proveedor')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('entregado')
                    ->label('Salió')
                    ->state(fn (Pago $p): string => $p->entregadoMonto()->escrito())
                    ->alignEnd()->fontFamily('mono')->weight('medium'),

                TextColumn::make('retenido')
                    ->label('Se retuvo')
                    ->state(fn (Pago $p): ?string => $p->retenido > 0
                        ? $p->retenidoMonto()->escrito()
                        : null)
                    ->placeholder('—')
                    ->alignEnd()->fontFamily('mono'),

                TextColumn::make('imputado')
                    ->label('Canceló')
                    ->state(fn (Pago $p): string => $p->imputadoMonto()->escrito())
                    ->alignEnd()->fontFamily('mono')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('tercero_id')
                    ->label('Proveedor')
                    ->relationship('tercero', 'razon_social')
                    ->searchable(),
            ])
            ->recordActions([ViewAction::make()->label('Abrir')])
            ->defaultSort('numero', 'desc')
            ->emptyStateHeading('Todavía no se pagó nada')
            ->emptyStateDescription('Las órdenes de pago se registran desde «Pagar».');
    }
}
