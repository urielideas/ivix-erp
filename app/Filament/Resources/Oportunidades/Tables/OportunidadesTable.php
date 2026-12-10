<?php

namespace App\Filament\Resources\Oportunidades\Tables;

use App\Dominio\Comercial\EstadoOportunidad;
use App\Dominio\Comercial\OrigenDeLaConsulta;
use App\Models\Comercial\Oportunidad;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OportunidadesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['tercero', 'asignadaA']))
            ->columns([
                TextColumn::make('recibida_el')
                    ->label('Entró')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                TextColumn::make('nombre')
                    ->label('Quién')
                    ->searchable()
                    ->description(fn (Oportunidad $o): ?string => $o->tercero->razon_social !== $o->nombre
                        ? $o->tercero->razon_social
                        : null)
                    ->weight('medium'),

                TextColumn::make('origen')
                    ->label('Por dónde')
                    ->badge()
                    ->formatStateUsing(fn (OrigenDeLaConsulta $state): string => $state->etiqueta())
                    ->color(fn (OrigenDeLaConsulta $state): string => $state->esDeAltaIntencion() ? 'success' : 'gray'),

                // El ahorro que el visitante ya vio: es con lo que conviene
                // abrir la conversación.
                TextColumn::make('ahorro_mensual')
                    ->label('Calculó ahorrar')
                    ->state(fn (Oportunidad $o): ?string => $o->ahorroMensual()?->conMoneda())
                    ->description(fn (Oportunidad $o): ?string => $o->meses_recupero === null
                        ? null
                        : 'recupero en '.$o->meses_recupero.' meses')
                    ->placeholder('—')
                    ->alignEnd()
                    ->fontFamily('mono'),

                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (EstadoOportunidad $state): string => $state->etiqueta())
                    ->color(fn (EstadoOportunidad $state): string => $state->color()),

                TextColumn::make('asignadaA.name')
                    ->label('La sigue')
                    ->placeholder('nadie')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(collect(EstadoOportunidad::cases())
                        ->mapWithKeys(fn (EstadoOportunidad $e): array => [$e->value => $e->etiqueta()])
                        ->all()),

                SelectFilter::make('origen')
                    ->label('Por dónde entró')
                    ->options(collect(OrigenDeLaConsulta::cases())
                        ->mapWithKeys(fn (OrigenDeLaConsulta $o): array => [$o->value => $o->etiqueta()])
                        ->all()),
            ])
            ->recordActions([ViewAction::make()->label('Abrir')])
            ->defaultSort('recibida_el', 'desc')
            ->emptyStateHeading('Todavía no entró ninguna consulta')
            ->emptyStateDescription('Las consultas del sitio aparecen acá apenas alguien completa un formulario.');
    }
}
