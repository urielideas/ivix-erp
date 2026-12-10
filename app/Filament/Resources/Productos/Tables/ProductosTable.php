<?php

namespace App\Filament\Resources\Productos\Tables;

use App\Dominio\Inventario\TipoProducto;
use App\Models\Inventario\Producto;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo')
                    ->label('Código')
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono'),

                TextColumn::make('nombre')
                    ->label('Nombre')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (TipoProducto $state): string => $state->etiqueta()),

                IconColumn::make('lleva_serie')
                    ->label('Por serie')
                    ->boolean(),

                // Un producto sin precio no se puede facturar sin tipearlo:
                // conviene que se vea cuáles están así.
                TextColumn::make('precio_lista')
                    ->label('Precio')
                    ->state(fn (Producto $producto): string => $producto->precio()?->escrito() ?? 'sin precio')
                    ->color(fn (Producto $producto): ?string => $producto->precio() === null ? 'warning' : null)
                    ->alignEnd()
                    ->fontFamily('mono')
                    ->sortable(),

                // En los productos con serie el stock son las series: no hay
                // contador aparte que pueda discrepar.
                TextColumn::make('disponible')
                    ->label('Disponibles')
                    ->state(fn (Producto $producto): string => $producto->lleva_serie
                        ? (string) $producto->disponible()
                        : '—')
                    ->alignEnd()
                    ->fontFamily('mono'),

                TextColumn::make('en_casa')
                    ->label('En casa')
                    ->state(fn (Producto $producto): string => $producto->lleva_serie
                        ? (string) $producto->enCasa()
                        : '—')
                    ->alignEnd()
                    ->fontFamily('mono')
                    ->toggleable(),

                TextColumn::make('garantia_meses')
                    ->label('Garantía')
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? "{$state} meses" : '—')
                    ->toggleable(),

                IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('tipo')
                    ->label('Tipo')
                    ->options(collect(TipoProducto::cases())
                        ->mapWithKeys(fn (TipoProducto $t): array => [$t->value => $t->etiqueta()])
                        ->all()),

                Filter::make('lleva_serie')
                    ->label('Solo los que llevan serie')
                    ->query(fn (Builder $query): Builder => $query->where('lleva_serie', true)),

                Filter::make('activos')
                    ->label('Solo activos')
                    ->default()
                    ->query(fn (Builder $query): Builder => $query->where('activo', true)),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('codigo')
            ->emptyStateHeading('Todavía no hay productos')
            ->emptyStateDescription('Cargá los robots, repuestos y servicios que vende IVIX.');
    }
}
