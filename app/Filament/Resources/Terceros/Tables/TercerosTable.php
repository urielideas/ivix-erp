<?php

namespace App\Filament\Resources\Terceros\Tables;

use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Terceros\RolTercero;
use App\Models\Terceros\Tercero;
use App\Models\Terceros\TerceroRol;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TercerosTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('roles'))
            ->columns([
                TextColumn::make('codigo')
                    ->label('Código')
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono'),

                TextColumn::make('razon_social')
                    ->label('Razón social')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Tercero $t): ?string => $t->nombre_fantasia),

                // Lo que debe, que es la pregunta que se le hace a esta
                // lista cuando alguien llama.
                TextColumn::make('deuda')
                    ->label('Debe')
                    ->state(fn (Tercero $t): ?string => $t->deuda()->esPositivo()
                        ? $t->deuda()->escrito()
                        : null)
                    ->placeholder('al día')
                    ->color(fn (Tercero $t): string => $t->deuda()->esPositivo() ? 'warning' : 'gray')
                    ->alignEnd()
                    ->fontFamily('mono'),

                // Y lo que se le debe, que es la otra mitad: un tercero
                // puede ser cliente y proveedor a la vez.
                TextColumn::make('loQueSeLeDebe')
                    ->label('Se le debe')
                    ->state(fn (Tercero $t): ?string => $t->loQueSeLeDebe()->esPositivo()
                        ? $t->loQueSeLeDebe()->escrito()
                        : null)
                    ->placeholder('—')
                    ->color(fn (Tercero $t): string => $t->loQueSeLeDebe()->esPositivo() ? 'danger' : 'gray')
                    ->alignEnd()
                    ->fontFamily('mono')
                    ->toggleable(),

                TextColumn::make('numero_documento')
                    ->label('Documento')
                    ->searchable()
                    ->fontFamily('mono')
                    ->formatStateUsing(fn (Tercero $t): string => $t->documentoEscrito() ?? '—')
                    ->description(fn (Tercero $t): string => $t->tipoDocumento()->etiqueta()),

                TextColumn::make('condicion_iva')
                    ->label('IVA')
                    ->badge()
                    ->formatStateUsing(fn (CondicionIva $state): string => $state->etiqueta())
                    ->color(fn (CondicionIva $state): string => $state->discriminaIva() ? 'success' : 'gray'),

                TextColumn::make('roles')
                    ->label('Es')
                    ->badge()
                    ->state(fn (Tercero $t): array => $t->roles
                        ->where('activo', true)
                        ->map(fn (TerceroRol $r): string => $r->rol->etiqueta())
                        ->values()
                        ->all())
                    ->color(fn (string $state): string => match ($state) {
                        'Cliente' => 'info',
                        'Proveedor' => 'warning',
                        'Empleado' => 'primary',
                        default => 'gray',
                    }),

                TextColumn::make('activo')
                    ->label('Estado')
                    ->badge()
                    ->state(fn (Tercero $t): string => $t->activo ? 'Activo' : 'Inactivo')
                    ->color(fn (Tercero $t): string => $t->activo ? 'success' : 'danger')
                    ->toggleable(),
            ])
            ->defaultSort('codigo')
            ->filters([
                SelectFilter::make('rol')
                    ->label('Rol')
                    ->options(array_combine(
                        array_column(RolTercero::cases(), 'value'),
                        array_map(fn (RolTercero $r): string => $r->etiqueta(), RolTercero::cases()),
                    ))
                    ->query(fn (Builder $query, array $data): Builder => $data['value'] === null
                        ? $query
                        : $query->whereHas(
                            'roles',
                            fn (Builder $roles) => $roles
                                ->where('rol', $data['value'])
                                ->where('activo', true),
                        )),

                SelectFilter::make('condicion_iva')
                    ->label('Condición de IVA')
                    ->options(array_combine(
                        array_map(fn (CondicionIva $c): int => $c->value, CondicionIva::cases()),
                        array_map(fn (CondicionIva $c): string => $c->etiqueta(), CondicionIva::cases()),
                    )),

                TernaryFilter::make('activo')
                    ->label('Activos')
                    ->placeholder('Todos')
                    ->default(true),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
