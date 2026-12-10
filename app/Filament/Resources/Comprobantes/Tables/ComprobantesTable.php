<?php

namespace App\Filament\Resources\Comprobantes\Tables;

use App\Dominio\Fiscal\LetraComprobante;
use App\Dominio\Ventas\TipoComprobante;
use App\Models\Ventas\Comprobante;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ComprobantesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['tercero', 'puntoVenta', 'imputaciones']))
            ->columns([
                TextColumn::make('numero')
                    ->label('Comprobante')
                    ->state(fn (Comprobante $c): string => $c->escrito())
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono')
                    ->weight('medium'),

                TextColumn::make('fecha')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('tercero.razon_social')
                    ->label('Cliente')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('neto')
                    ->label('Neto')
                    ->state(fn (Comprobante $c): string => $c->netoMonto()->escrito())
                    ->alignEnd()
                    ->fontFamily('mono')
                    ->toggleable(),

                TextColumn::make('iva')
                    ->label('IVA')
                    ->state(fn (Comprobante $c): string => $c->ivaMonto()->escrito())
                    ->alignEnd()
                    ->fontFamily('mono')
                    ->toggleable(),

                TextColumn::make('total')
                    ->label('Total')
                    ->state(fn (Comprobante $c): string => $c->totalMonto()->escrito())
                    ->alignEnd()
                    ->fontFamily('mono')
                    ->weight('medium'),

                // La pregunta que se le hace a esta lista: qué falta
                // cobrar.
                TextColumn::make('saldo')
                    ->label('Debe')
                    ->state(fn (Comprobante $c): string => $c->estaCancelado()
                        ? 'cobrado'
                        : $c->saldo()->escrito())
                    ->color(fn (Comprobante $c): string => $c->estaCancelado() ? 'success' : 'warning')
                    ->alignEnd()
                    ->fontFamily('mono'),

                // Lo primero que hay que poder ver de un vistazo: cuáles
                // valen y cuáles son de prueba.
                IconColumn::make('es_fiscal')
                    ->label('Fiscal')
                    ->boolean()
                    ->tooltip(fn (Comprobante $c): string => $c->es_fiscal
                        ? 'Emitido con validez fiscal.'
                        : 'De prueba: todavía no está el certificado de ARCA.'),
            ])
            ->filters([
                SelectFilter::make('tipo')
                    ->label('Tipo')
                    ->options(collect(TipoComprobante::cases())
                        ->mapWithKeys(fn (TipoComprobante $t): array => [$t->value => $t->etiqueta()])
                        ->all()),

                SelectFilter::make('letra')
                    ->label('Letra')
                    ->options(collect(LetraComprobante::cases())
                        ->mapWithKeys(fn (LetraComprobante $l): array => [$l->value => $l->value])
                        ->all()),

                Filter::make('impagos')
                    ->label('Solo los que todavía deben')
                    ->query(fn (Builder $query): Builder => $query->whereRaw(
                        'total > coalesce((select sum(importe) from cobro_imputaciones where comprobante_id = comprobantes.id), 0)',
                    )),

                Filter::make('de_prueba')
                    ->label('Solo los de prueba')
                    ->query(fn (Builder $query): Builder => $query->where('es_fiscal', false)),
            ])
            ->recordActions([ViewAction::make()->label('Abrir')])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('Todavía no se emitió ningún comprobante')
            ->emptyStateDescription('Se emiten desde «Facturar».');
    }
}
