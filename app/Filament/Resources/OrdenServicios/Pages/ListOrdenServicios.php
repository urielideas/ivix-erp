<?php

namespace App\Filament\Resources\OrdenServicios\Pages;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Inventario\EstadoSerie;
use App\Dominio\Posventa\Acciones\RecibirEnServicio;
use App\Dominio\Posventa\Excepciones\OrdenInvalida;
use App\Filament\Resources\OrdenServicios\OrdenServicioResource;
use App\Models\Inventario\Deposito;
use App\Models\Inventario\Serie;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListOrdenServicios extends ListRecords
{
    protected static string $resource = OrdenServicioResource::class;

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('recibir')
                ->label('Recibir un equipo')
                ->icon('heroicon-o-inbox-arrow-down')
                ->visible(fn (): bool => Auth::user()?->puede(Permiso::PosventaRecibir) ?? false)
                ->schema([
                    Select::make('serie_id')
                        ->label('Equipo')
                        // Solo los que están en poder de un cliente: un equipo
                        // que no salió no puede volver.
                        ->options(fn (): array => Serie::query()
                            ->where('estado', EstadoSerie::Entregada->value)
                            ->whereNotNull('tercero_id')
                            ->with(['producto', 'tercero'])
                            ->get()
                            ->mapWithKeys(fn (Serie $s): array => [
                                $s->id => "{$s->numero} — {$s->producto->nombre} — {$s->tercero?->razon_social}",
                            ])
                            ->all())
                        ->searchable()
                        ->live()
                        ->required()
                        ->helperText('Solo aparecen los que están en poder de un cliente.'),

                    // Que lo vea antes de recibirlo: la cobertura se congela
                    // en este momento y después no cambia.
                    Placeholder::make('garantia')
                        ->label('Garantía')
                        ->content(fn (callable $get): string => self::garantiaDe($get('serie_id')))
                        ->visible(fn (callable $get): bool => filled($get('serie_id'))),

                    Select::make('deposito_id')
                        ->label('A qué taller entra')
                        ->options(fn (): array => Deposito::query()
                            ->where('activo', true)
                            ->orderBy('nombre')
                            ->pluck('nombre', 'id')
                            ->all())
                        ->required(),

                    DatePicker::make('fecha')
                        ->label('Fecha de ingreso')
                        ->default(now())
                        ->required(),

                    Textarea::make('falla_declarada')
                        ->label('Qué dice el cliente que le pasa')
                        ->rows(3)
                        ->required()
                        ->helperText('Con las palabras del cliente. El diagnóstico va después.'),
                ])
                ->action(function (array $data): void {
                    $this->recibir($data);
                }),
        ];
    }

    private static function garantiaDe(mixed $serieId): string
    {
        $serie = filled($serieId) ? Serie::query()->find($serieId) : null;

        if ($serie === null) {
            return '—';
        }

        if ($serie->garantia_hasta === null) {
            return 'Sin garantía. La orden entra como no cubierta.';
        }

        return $serie->enGarantia()
            ? 'En garantía hasta el '.$serie->garantia_hasta->format('d/m/Y').
                '. La orden queda cubierta aunque la garantía se venza mientras está acá.'
            : 'Garantía vencida el '.$serie->garantia_hasta->format('d/m/Y').
                '. La orden entra como no cubierta.';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function recibir(array $data): void
    {
        $serie = Serie::query()->findOrFail($data['serie_id']);
        $deposito = Deposito::query()->findOrFail($data['deposito_id']);

        try {
            $orden = app(RecibirEnServicio::class)->handle(
                serie: $serie,
                deposito: $deposito,
                fallaDeclarada: (string) $data['falla_declarada'],
                fecha: CarbonImmutable::parse($data['fecha']),
                recibidaPor: Auth::id(),
            );
        } catch (OrdenInvalida $problema) {
            Notification::make()
                ->title('No se pudo recibir el equipo')
                ->body($problema->getMessage())
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        Notification::make()
            ->title("Orden {$orden->numero} abierta")
            ->body($orden->en_garantia
                ? 'El equipo entró en garantía: no se le cobra al cliente.'
                : 'El equipo entró fuera de garantía.')
            ->success()
            ->send();
    }
}
