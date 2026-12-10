<?php

namespace App\Filament\Resources\PlanCuentas\Tables;

use App\Dominio\Contabilidad\TipoCuenta;
use App\Models\Contabilidad\PlanCuenta;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PlanCuentasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo')
                    ->label('Código')
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono')
                    ->weight(fn (PlanCuenta $cuenta): string => $cuenta->imputable ? 'normal' : 'bold'),

                TextColumn::make('nombre')
                    ->label('Nombre')
                    ->searchable()
                    ->description(fn (PlanCuenta $cuenta): ?string => $cuenta->regularizadora
                        ? 'Regularizadora: resta del rubro que corrige'
                        : null),

                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (TipoCuenta $state): string => $state->etiqueta())
                    ->color(fn (TipoCuenta $state): string => match ($state) {
                        TipoCuenta::Activo => 'info',
                        TipoCuenta::Pasivo => 'warning',
                        TipoCuenta::PatrimonioNeto => 'primary',
                        TipoCuenta::ResultadoPositivo => 'success',
                        TipoCuenta::ResultadoNegativo => 'danger',
                    }),

                TextColumn::make('saldo')
                    ->label('Saldo normal')
                    ->state(fn (PlanCuenta $cuenta): string => $cuenta->saldoEnDebe() ? 'Debe' : 'Haber')
                    ->badge()
                    ->color('gray'),

                IconColumn::make('imputable')
                    ->label('Imputable')
                    ->boolean()
                    ->tooltip(fn (PlanCuenta $cuenta): string => $cuenta->imputable
                        ? 'Acepta que se le carguen importes'
                        : 'Agrupa: su saldo es la suma de sus hijas'),

                IconColumn::make('activa')
                    ->label('Activa')
                    ->boolean()
                    ->toggleable(),
            ])
            ->defaultSort('codigo')
            ->filters([
                SelectFilter::make('tipo')
                    ->label('Tipo')
                    ->options(array_column(
                        array_map(
                            static fn (TipoCuenta $t): array => [$t->value, $t->etiqueta()],
                            TipoCuenta::cases(),
                        ),
                        1,
                        0,
                    )),

                TernaryFilter::make('imputable')
                    ->label('Imputables')
                    ->placeholder('Todas')
                    ->trueLabel('Solo imputables')
                    ->falseLabel('Solo de agrupación'),

                TernaryFilter::make('activa')
                    ->label('Activas')
                    ->placeholder('Todas')
                    ->default(true),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
