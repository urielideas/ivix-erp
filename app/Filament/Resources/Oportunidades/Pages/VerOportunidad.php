<?php

namespace App\Filament\Resources\Oportunidades\Pages;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Comercial\Acciones\ConvertirEnCliente;
use App\Dominio\Comercial\EstadoOportunidad;
use App\Dominio\Terceros\RolTercero;
use App\Filament\Resources\Oportunidades\OportunidadResource;
use App\Models\Comercial\Oportunidad;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class VerOportunidad extends ViewRecord
{
    protected static string $resource = OportunidadResource::class;

    protected string $view = 'filament.resources.oportunidades.ver';

    public function getTitle(): string|Htmlable
    {
        return $this->consulta()->nombre;
    }

    public function getSubheading(): string|Htmlable|null
    {
        $o = $this->consulta();

        return $o->origen->etiqueta().' · entró el '.$o->recibida_el->format('d/m/Y H:i');
    }

    public function consulta(): Oportunidad
    {
        /** @var Oportunidad $o */
        $o = $this->record;

        return $o;
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('asignar')
                ->label('Asignar')
                ->icon('heroicon-o-user-plus')
                ->visible(fn (): bool => Auth::user()?->puede(Permiso::ComercialTrabajar) ?? false)
                ->schema([
                    Select::make('usuario')
                        ->label('Quién la sigue')
                        ->options(User::query()->orderBy('name')->pluck('name', 'id'))
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $this->consulta()->update(['asignada_a' => $data['usuario']]);
                    $this->consulta()->refresh();

                    Notification::make()
                        ->success()
                        ->title('Asignada')
                        ->send();
                }),

            Action::make('mover')
                ->label('Cambiar estado')
                ->icon('heroicon-o-arrow-right-circle')
                ->visible(fn (): bool => Auth::user()?->puede(Permiso::ComercialTrabajar) ?? false)
                ->schema([
                    Select::make('estado')
                        ->label('Estado')
                        ->options(collect(EstadoOportunidad::cases())
                            ->mapWithKeys(fn (EstadoOportunidad $e): array => [$e->value => $e->etiqueta()])
                            ->all())
                        ->default(fn (): string => $this->consulta()->estado->value)
                        ->required(),

                    Textarea::make('notas')
                        ->label('Qué pasó')
                        ->rows(3),
                ])
                ->action(function (array $data): void {
                    $estado = EstadoOportunidad::from($data['estado']);

                    $notas = trim((string) ($data['notas'] ?? ''));

                    $this->consulta()->update([
                        'estado' => $estado,
                        // Lo anotado se suma, no reemplaza: el historial de la
                        // conversación es lo que sirve cuando la retoma otro.
                        'notas' => $notas === ''
                            ? $this->consulta()->notas
                            : trim($this->consulta()->notas.PHP_EOL.now()->format('d/m/Y H:i').' — '.$notas),

                        // Ganada o perdida, la fecha de cierre es lo que
                        // permite medir cuánto tarda el embudo.
                        'cerrada_el' => $estado->estaAbierta() ? null : now(),
                    ]);

                    $this->consulta()->refresh();

                    Notification::make()
                        ->success()
                        ->title('Pasó a '.$estado->etiqueta())
                        ->send();
                }),

            Action::make('cliente')
                ->label('Marcar como cliente')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Marcar al tercero como cliente')
                ->modalDescription('Le abre cuenta corriente y lo deja disponible para facturar.')
                ->visible(fn (): bool => (Auth::user()?->puede(Permiso::ComercialTrabajar) ?? false)
                    && ! $this->consulta()->tercero->roles
                        ->contains(fn ($r): bool => $r->rol === RolTercero::Cliente))
                ->action(function (ConvertirEnCliente $convertir): void {
                    $convertir->handle($this->consulta()->tercero);

                    $this->consulta()->refresh();

                    Notification::make()
                        ->success()
                        ->title('Ya es cliente')
                        ->body('Le quedó abierta la cuenta corriente.')
                        ->send();
                }),

            Action::make('ficha')
                ->label('Ver la ficha')
                ->icon('heroicon-o-identification')
                ->color('gray')
                ->url(fn (): string => route('filament.admin.resources.terceros.view', $this->consulta()->tercero)),
        ];
    }
}
