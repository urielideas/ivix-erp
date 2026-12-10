<?php

namespace App\Filament\Resources\Asientos\Pages;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Contabilidad\Acciones\RevertirAsiento;
use App\Dominio\Contabilidad\Excepciones\ReversionInvalida;
use App\Filament\Resources\Asientos\AsientoResource;
use App\Models\Contabilidad\Asiento;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ViewAsiento extends ViewRecord
{
    protected static string $resource = AsientoResource::class;

    protected string $view = 'filament.resources.asientos.ver';

    public function getTitle(): string
    {
        /** @var Asiento $asiento */
        $asiento = $this->record;

        return 'Asiento '.$asiento->numero;
    }

    public function getSubheading(): string
    {
        /** @var Asiento $asiento */
        $asiento = $this->record;

        return $asiento->concepto.' — '.$asiento->fecha->format('d/m/Y');
    }

    protected function getHeaderActions(): array
    {
        return [$this->revertirAction()];
    }

    /**
     * La única corrección posible de un asiento registrado.
     *
     * No se edita ni se borra: lo que pasó queda, y al lado queda su
     * corrección. Pide la fecha porque un error de mayo descubierto en
     * agosto se corrige en agosto, no reescribiendo mayo.
     */
    public function revertirAction(): Action
    {
        return Action::make('revertir')
            ->label('Revertir')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('danger')
            ->visible(fn (): bool => $this->sePuedeRevertir())
            ->schema([
                DatePicker::make('fecha')
                    ->label('Fecha de la reversión')
                    ->default(CarbonImmutable::today())
                    ->displayFormat('d/m/Y')
                    ->required()
                    ->helperText('La del día en que se corrige, no la del asiento original.'),

                Textarea::make('motivo')
                    ->label('Por qué se revierte')
                    ->rows(2)
                    ->helperText('Queda en el concepto del asiento nuevo.'),
            ])
            ->modalHeading('Revertir el asiento')
            ->modalDescription('Se registra un asiento nuevo con el debe y el haber dados vuelta. El original no se toca.')
            ->modalSubmitActionLabel('Revertir')
            ->action(function (array $data): void {
                $this->revertir($data);
            });
    }

    public function sePuedeRevertir(): bool
    {
        /** @var Asiento $asiento */
        $asiento = $this->record;

        return $asiento->estaRegistrado()
            && $asiento->revierte_a_id === null
            && $asiento->revertido_por_id === null
            && (Auth::user()?->puede(Permiso::ContabilidadAsientosAnular) ?? false);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function revertir(array $datos): void
    {
        /** @var Asiento $asiento */
        $asiento = $this->record;

        try {
            $reversion = app(RevertirAsiento::class)->handle(
                asiento: $asiento,
                fecha: CarbonImmutable::parse($datos['fecha']),
                motivo: $datos['motivo'] ?? null,
                registradoPor: Auth::id(),
            );
        } catch (ReversionInvalida $e) {
            Notification::make()
                ->danger()
                ->title('No se revirtió')
                ->body($e->getMessage())
                ->persistent()
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title('Revertido con el asiento '.$reversion->numero)
            ->send();

        $this->redirect(
            route('filament.admin.resources.asientos.view', $reversion),
            navigate: true,
        );
    }
}
