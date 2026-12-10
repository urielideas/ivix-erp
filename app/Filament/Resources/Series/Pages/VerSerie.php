<?php

namespace App\Filament\Resources\Series\Pages;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Inventario\Acciones\MoverSerie;
use App\Dominio\Inventario\EstadoSerie;
use App\Dominio\Inventario\Excepciones\MovimientoInvalido;
use App\Dominio\Inventario\MotivoMovimiento;
use App\Filament\Resources\Series\SerieResource;
use App\Models\Inventario\Deposito;
use App\Models\Inventario\Serie;
use App\Models\Terceros\Tercero;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

/**
 * La ficha de una unidad: dónde está, hasta cuándo tiene garantía y todo lo
 * que le pasó.
 *
 * Es lo primero que mira service cuando entra un equipo al taller.
 */
class VerSerie extends ViewRecord
{
    protected static string $resource = SerieResource::class;

    protected string $view = 'filament.resources.series.ver';

    public function getTitle(): string
    {
        /** @var Serie $serie */
        $serie = $this->record;

        return $serie->numero;
    }

    public function getSubheading(): string
    {
        /** @var Serie $serie */
        $serie = $this->record;

        return $serie->producto->codigo.' — '.$serie->producto->nombre;
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [$this->moverAction()];
    }

    public function moverAction(): Action
    {
        /** @var Serie $serie */
        $serie = $this->record;

        return Action::make('mover')
            ->label('Mover esta unidad')
            ->icon('heroicon-o-arrows-right-left')
            ->visible(fn (): bool => ($this->puedeMover())
                && $serie->estado->siguientes() !== [])
            ->schema([
                Select::make('estado')
                    ->label('Pasa a')
                    ->options(fn (): array => $this->destinosPosibles())
                    ->live()
                    ->required(),

                Select::make('motivo')
                    ->label('Por qué')
                    ->options(collect(MotivoMovimiento::cases())
                        ->mapWithKeys(fn (MotivoMovimiento $m): array => [$m->value => $m->etiqueta()])
                        ->all())
                    ->required(),

                Select::make('deposito_id')
                    ->label('A qué depósito')
                    ->options(fn (): array => Deposito::query()
                        ->where('activo', true)
                        ->orderBy('nombre')
                        ->pluck('nombre', 'id')
                        ->all())
                    // Solo cuando queda en casa: una entregada no ocupa
                    // depósito nuestro.
                    ->visible(fn (callable $get): bool => $this->quedaEnCasa($get('estado')))
                    ->helperText('Si se deja vacío, se queda donde está.'),

                Select::make('tercero_id')
                    ->label('Cliente')
                    ->options(fn (): array => Tercero::query()
                        ->orderBy('razon_social')
                        ->limit(200)
                        ->pluck('razon_social', 'id')
                        ->all())
                    ->searchable()
                    ->visible(fn (callable $get): bool => $get('estado') === EstadoSerie::Entregada->value)
                    ->required(fn (callable $get): bool => $get('estado') === EstadoSerie::Entregada->value
                        && $serie->tercero_id === null),

                DatePicker::make('fecha')
                    ->label('Fecha')
                    ->default(now())
                    ->required(),

                Textarea::make('notas')
                    ->label('Observaciones')
                    ->rows(2),
            ])
            ->action(function (array $data): void {
                $this->mover($data);
            });
    }

    /**
     * Solo los pasos que el ciclo de vida permite desde donde está.
     *
     * La pantalla no ofrece lo imposible: es más claro que dejar elegir y
     * después rechazar.
     *
     * @return array<string, string>
     */
    private function destinosPosibles(): array
    {
        /** @var Serie $serie */
        $serie = $this->record;

        $destinos = collect($serie->estado->siguientes())
            ->mapWithKeys(fn (EstadoSerie $e): array => [$e->value => $e->etiqueta()]);

        // Un traslado no cambia el estado, así que no está entre los
        // siguientes, pero es el movimiento más común de todos.
        if ($serie->estado->estaEnCasa()) {
            $destinos->put(
                $serie->estado->value,
                $serie->estado->etiqueta().' (traslado a otro depósito)',
            );
        }

        return $destinos->all();
    }

    private function quedaEnCasa(?string $estado): bool
    {
        $destino = $estado !== null ? EstadoSerie::tryFrom($estado) : null;

        return $destino?->estaEnCasa() ?? false;
    }

    private function puedeMover(): bool
    {
        return auth()->user()?->puede(Permiso::InventarioSeriesMover) ?? false;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function mover(array $data): void
    {
        /** @var Serie $serie */
        $serie = $this->record;

        try {
            app(MoverSerie::class)->handle(
                serie: $serie,
                nuevo: EstadoSerie::from((string) $data['estado']),
                motivo: MotivoMovimiento::from((string) $data['motivo']),
                deposito: filled($data['deposito_id'] ?? null)
                    ? Deposito::query()->find($data['deposito_id'])
                    : null,
                tercero: filled($data['tercero_id'] ?? null)
                    ? Tercero::query()->find($data['tercero_id'])
                    : null,
                fecha: CarbonImmutable::parse($data['fecha']),
                registradoPor: auth()->id(),
                notas: $data['notas'] ?? null,
            );
        } catch (MovimientoInvalido $problema) {
            Notification::make()
                ->title('No se pudo mover la unidad')
                ->body($problema->getMessage())
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        $this->refreshFormData([]);
        $this->record = $serie->fresh();

        Notification::make()
            ->title('Unidad movida')
            ->body('Quedó «'.$this->record->estado->etiqueta().'».')
            ->success()
            ->send();
    }
}
