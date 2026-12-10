<?php

namespace App\Filament\Resources\FacturasCompra\Tables;

use App\Models\Compras\FacturaCompra;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class FacturasCompraTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['tercero', 'imputaciones']))
            ->columns([
                TextColumn::make('numero')
                    ->label('Comprobante')
                    ->state(fn (FacturaCompra $f): string => $f->escrito())
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono')
                    ->weight('medium'),

                TextColumn::make('fecha')->label('Fecha')->date('d/m/Y')->sortable(),

                TextColumn::make('tercero.razon_social')
                    ->label('Proveedor')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('neto')
                    ->label('Neto')
                    ->state(fn (FacturaCompra $f): string => $f->netoMonto()->escrito())
                    ->alignEnd()->fontFamily('mono')->toggleable(),

                TextColumn::make('iva')
                    ->label('IVA crédito')
                    ->state(fn (FacturaCompra $f): string => $f->ivaMonto()->escrito())
                    ->alignEnd()->fontFamily('mono'),

                TextColumn::make('percepciones')
                    ->label('Percepciones')
                    ->state(fn (FacturaCompra $f): ?string => $f->percepciones > 0
                        ? $f->percepcionesMonto()->escrito()
                        : null)
                    ->placeholder('—')
                    ->alignEnd()->fontFamily('mono')->toggleable(),

                TextColumn::make('total')
                    ->label('Total')
                    ->state(fn (FacturaCompra $f): string => $f->totalMonto()->escrito())
                    ->alignEnd()->fontFamily('mono')->weight('medium'),

                // Lo que falta pagar es lo que se mira todos los días; el
                // total ya pasó.
                TextColumn::make('saldo')
                    ->label('Se le debe')
                    ->state(fn (FacturaCompra $f): string => $f->estaCancelada()
                        ? 'pagada'
                        : $f->saldo()->escrito())
                    ->badge()
                    ->color(fn (FacturaCompra $f): string => $f->estaCancelada() ? 'success' : 'warning')
                    ->alignEnd(),
            ])
            ->filters([
                SelectFilter::make('tercero_id')
                    ->label('Proveedor')
                    ->relationship('tercero', 'razon_social')
                    ->searchable(),
            ])
            ->recordActions([ViewAction::make()->label('Abrir')])
            ->defaultSort('fecha', 'desc')
            ->emptyStateHeading('Todavía no se cargó ninguna factura de compra')
            ->emptyStateDescription('Se cargan desde «Cargar una factura».');
    }
}
