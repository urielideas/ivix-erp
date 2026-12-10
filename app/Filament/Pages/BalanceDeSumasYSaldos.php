<?php

namespace App\Filament\Pages;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Contabilidad\Informes\ArmarBalance;
use App\Dominio\Contabilidad\Informes\Balance;
use App\Models\Contabilidad\Ejercicio;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * El balance de sumas y saldos.
 *
 * Tiene que cuadrar dos veces: las sumas entre sí y los saldos entre sí.
 * Si no cuadra, la pantalla lo dice arriba de todo y no al final de una
 * columna de cien números.
 */
class BalanceDeSumasYSaldos extends Page
{
    protected string $view = 'filament.pages.balance-de-sumas-y-saldos';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|UnitEnum|null $navigationGroup = 'Contabilidad';

    protected static ?string $navigationLabel = 'Balance de sumas y saldos';

    protected static ?int $navigationSort = 10;

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::ContabilidadInformesVer) ?? false;
    }

    public function getTitle(): string
    {
        return 'Balance de sumas y saldos';
    }

    public function mount(): void
    {
        $ejercicio = $this->ejercicioPorDefecto();

        $this->form->fill([
            'ejercicio_id' => $ejercicio?->id,
            'desde' => $ejercicio?->desde?->toDateString(),
            'hasta' => CarbonImmutable::today()->toDateString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Qué período')
                    ->columns(3)
                    ->schema([
                        Select::make('ejercicio_id')
                            ->label('Ejercicio')
                            ->options(fn (): array => Ejercicio::query()
                                ->orderByDesc('numero')
                                ->get()
                                ->mapWithKeys(fn (Ejercicio $e): array => [
                                    $e->id => $e->desde->format('d/m/Y').' al '.$e->hasta->format('d/m/Y'),
                                ])
                                ->all())
                            ->required()
                            ->live(),

                        DatePicker::make('desde')
                            ->label('Desde')
                            ->displayFormat('d/m/Y')
                            ->required()
                            ->live(onBlur: true),

                        DatePicker::make('hasta')
                            ->label('Hasta')
                            ->displayFormat('d/m/Y')
                            ->required()
                            ->live(onBlur: true),
                    ]),
            ]);
    }

    public function balance(): ?Balance
    {
        $ejercicio = $this->ejercicio();

        if ($ejercicio === null) {
            return null;
        }

        return app(ArmarBalance::class)->handle(
            $ejercicio,
            $this->fecha('desde') ?? CarbonImmutable::parse($ejercicio->desde),
            $this->fecha('hasta') ?? CarbonImmutable::parse($ejercicio->hasta),
        );
    }

    private function ejercicio(): ?Ejercicio
    {
        $id = $this->data['ejercicio_id'] ?? null;

        return $id === null ? null : Ejercicio::query()->find($id);
    }

    private function fecha(string $campo): ?CarbonImmutable
    {
        $valor = $this->data[$campo] ?? null;

        return $valor === null || $valor === '' ? null : CarbonImmutable::parse($valor);
    }

    private function ejercicioPorDefecto(): ?Ejercicio
    {
        return Ejercicio::query()->where('estado', 'abierto')->orderBy('numero')->first()
            ?? Ejercicio::query()->orderByDesc('numero')->first();
    }
}
