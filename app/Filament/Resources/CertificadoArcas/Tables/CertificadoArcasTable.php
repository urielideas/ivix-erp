<?php

namespace App\Filament\Resources\CertificadoArcas\Tables;

use App\Dominio\Fiscal\EntornoArca;
use App\Models\Fiscal\CertificadoArca;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CertificadoArcasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('entorno')
                    ->label('Entorno')
                    ->badge()
                    ->formatStateUsing(fn (EntornoArca $state): string => $state->etiqueta())
                    ->color(fn (EntornoArca $state): string => $state->esFiscal() ? 'success' : 'warning'),

                TextColumn::make('nombre_comun')
                    ->label('Nombre')
                    ->description(fn (CertificadoArca $c): string => 'Huella '.$c->huellaCorta())
                    ->fontFamily('mono'),

                TextColumn::make('hasta')
                    ->label('Vence')
                    ->date('d/m/Y')
                    ->description(fn (CertificadoArca $c): string => match (true) {
                        ! $c->estaVigente() => 'Vencido',
                        $c->estaPorVencer() => "Faltan {$c->diasParaVencer()} días",
                        default => "Faltan {$c->diasParaVencer()} días",
                    })
                    ->color(fn (CertificadoArca $c): string => match (true) {
                        ! $c->estaVigente() => 'danger',
                        $c->estaPorVencer() => 'warning',
                        default => 'success',
                    }),

                TextColumn::make('activo')
                    ->label('Estado')
                    ->badge()
                    ->state(fn (CertificadoArca $c): string => match (true) {
                        ! $c->estaVigente() => 'Vencido',
                        $c->activo => 'En uso',
                        default => 'Reemplazado',
                    })
                    ->color(fn (CertificadoArca $c): string => match (true) {
                        ! $c->estaVigente() => 'danger',
                        $c->activo => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('created_at')
                    ->label('Cargado')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            // No hay editar: un certificado no se modifica, se reemplaza
            // cargando el nuevo, y el anterior queda como registro.
            ->recordActions([]);
    }
}
