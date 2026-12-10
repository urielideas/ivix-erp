<?php

namespace App\Filament\Resources\OrdenServicios\Pages;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Posventa\Acciones\CerrarOrdenServicio;
use App\Dominio\Posventa\EstadoOrden;
use App\Dominio\Posventa\Excepciones\OrdenInvalida;
use App\Filament\Resources\OrdenServicios\OrdenServicioResource;
use App\Models\Posventa\OrdenServicio;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Auth;

class VerOrdenServicio extends ViewRecord
{
    protected static string $resource = OrdenServicioResource::class;

    protected string $view = 'filament.resources.ordenes-servicio.ver';

    public function getTitle(): string
    {
        /** @var OrdenServicio $orden */
        $orden = $this->record;

        return $orden->numero;
    }

    public function getSubheading(): string
    {
        /** @var OrdenServicio $orden */
        $orden = $this->record;

        return ($orden->serie?->numero ?? 'Sin número de serie').
            ' — '.($orden->producto?->nombre ?? '');
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [$this->avanzarAction(), $this->cerrarAction()];
    }

    public function avanzarAction(): Action
    {
        return Action::make('avanzar')
            ->label('Mover la orden')
            ->icon('heroicon-o-arrow-right-circle')
            ->visible(fn (): bool => (Auth::user()?->puede(Permiso::PosventaTrabajar) ?? false)
                && $this->destinosPosibles() !== [])
            ->schema([
                Select::make('estado')
                    ->label('Pasa a')
                    ->options(fn (): array => $this->destinosPosibles())
                    ->required(),

                Textarea::make('diagnostico')
                    ->label('Diagnóstico')
                    ->rows(3)
                    ->helperText('Lo que realmente tiene, con las palabras del taller.'),
            ])
            ->action(function (array $data): void {
                $this->avanzar($data);
            });
    }

    public function cerrarAction(): Action
    {
        /** @var OrdenServicio $orden */
        $orden = $this->record;

        return Action::make('cerrar')
            ->label('Entregar el equipo')
            ->icon('heroicon-o-truck')
            ->color('success')
            ->visible(fn (): bool => (Auth::user()?->puede(Permiso::PosventaCerrar) ?? false)
                && $orden->estado->sePuedeCerrar())
            ->schema([
                DatePicker::make('fecha')
                    ->label('Fecha de entrega')
                    ->default(now())
                    ->required(),

                Textarea::make('trabajo_realizado')
                    ->label('Qué se hizo')
                    ->rows(3)
                    ->required(),
            ])
            ->requiresConfirmation()
            ->modalHeading('Entregar el equipo y cerrar la orden')
            ->modalDescription(
                'La unidad vuelve a quedar en poder del cliente y la orden se cierra. '.
                'Las dos cosas pasan juntas.',
            )
            ->action(function (array $data): void {
                $this->cerrar($data);
            });
    }

    /**
     * Solo los pasos que el circuito permite desde donde está. La entrega no
     * está acá: tiene su propia acción, porque además devuelve el equipo.
     *
     * @return array<string, string>
     */
    private function destinosPosibles(): array
    {
        /** @var OrdenServicio $orden */
        $orden = $this->record;

        return collect($orden->estado->siguientes())
            ->reject(fn (EstadoOrden $e): bool => $e === EstadoOrden::Entregada)
            ->mapWithKeys(fn (EstadoOrden $e): array => [$e->value => $e->etiqueta()])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function avanzar(array $data): void
    {
        /** @var OrdenServicio $orden */
        $orden = $this->record;

        try {
            if (filled($data['diagnostico'] ?? null)) {
                $orden->diagnostico = (string) $data['diagnostico'];
            }

            $orden->pasarA(EstadoOrden::from((string) $data['estado']));
        } catch (OrdenInvalida $problema) {
            Notification::make()
                ->title('No se pudo mover la orden')
                ->body($problema->getMessage())
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        $this->record = $orden->fresh();

        Notification::make()
            ->title('Orden movida')
            ->body('Quedó «'.$this->record->estado->etiqueta().'».')
            ->success()
            ->send();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function cerrar(array $data): void
    {
        /** @var OrdenServicio $orden */
        $orden = $this->record;

        try {
            $orden = app(CerrarOrdenServicio::class)->handle(
                orden: $orden,
                fecha: CarbonImmutable::parse($data['fecha']),
                trabajoRealizado: (string) $data['trabajo_realizado'],
                registradoPor: Auth::id(),
            );
        } catch (OrdenInvalida $problema) {
            Notification::make()
                ->title('No se pudo cerrar la orden')
                ->body($problema->getMessage())
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        $this->record = $orden;

        Notification::make()
            ->title('Equipo entregado')
            ->body("La orden {$orden->numero} quedó cerrada y la unidad volvió al cliente.")
            ->success()
            ->send();
    }
}
