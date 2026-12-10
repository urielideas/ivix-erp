<?php

namespace App\Filament\Pages;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Contabilidad\Informes\ArmarPosicionDeIva;
use App\Dominio\Contabilidad\Informes\PosicionDeIva as Posicion;
use App\Models\Contabilidad\Ejercicio;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * La posición de IVA de un mes.
 *
 * Se elige por mes y no por fechas sueltas, porque la declaración es
 * mensual: un rango arbitrario daría un número que no se puede presentar.
 */
class PosicionDeIva extends Page
{
    protected string $view = 'filament.pages.posicion-de-iva';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|UnitEnum|null $navigationGroup = 'Contabilidad';

    protected static ?string $navigationLabel = 'Posición de IVA';

    protected static ?int $navigationSort = 12;

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::ContabilidadInformesVer) ?? false;
    }

    public function getTitle(): string
    {
        return 'Posición de IVA';
    }

    public function mount(): void
    {
        $hoy = CarbonImmutable::today();

        $this->form->fill([
            'ejercicio_id' => $this->ejercicioPorDefecto()?->id,
            'mes' => $hoy->format('Y-m'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Qué mes')
                    ->columns(2)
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
                            ->live()
                            ->afterStateUpdated(fn () => $this->data['mes'] = $this->mesesDelEjercicio()[0]['valor'] ?? null),

                        Select::make('mes')
                            ->label('Mes')
                            ->options(fn (): array => collect($this->mesesDelEjercicio())
                                ->mapWithKeys(fn (array $m): array => [$m['valor'] => $m['etiqueta']])
                                ->all())
                            ->required()
                            ->live(),
                    ]),
            ]);
    }

    public function posicion(): ?Posicion
    {
        $ejercicio = $this->ejercicio();
        $mes = $this->data['mes'] ?? null;

        if ($ejercicio === null || $mes === null) {
            return null;
        }

        $primero = CarbonImmutable::parse($mes.'-01');

        return app(ArmarPosicionDeIva::class)->handle(
            $ejercicio,
            $primero,
            $primero->endOfMonth(),
        );
    }

    /**
     * Los meses que caen dentro del ejercicio.
     *
     * @return list<array{valor: string, etiqueta: string}>
     */
    private function mesesDelEjercicio(): array
    {
        $ejercicio = $this->ejercicio();

        if ($ejercicio === null) {
            return [];
        }

        $meses = [];
        $cursor = CarbonImmutable::parse($ejercicio->desde)->startOfMonth();
        $fin = CarbonImmutable::parse($ejercicio->hasta)->startOfMonth();

        while ($cursor->lessThanOrEqualTo($fin)) {
            $meses[] = [
                'valor' => $cursor->format('Y-m'),
                'etiqueta' => ucfirst($cursor->locale('es')->isoFormat('MMMM [de] YYYY')),
            ];

            $cursor = $cursor->addMonth();
        }

        return array_reverse($meses);
    }

    private function ejercicio(): ?Ejercicio
    {
        $id = $this->data['ejercicio_id'] ?? null;

        return $id === null ? null : Ejercicio::query()->find($id);
    }

    private function ejercicioPorDefecto(): ?Ejercicio
    {
        return Ejercicio::query()->where('estado', 'abierto')->orderBy('numero')->first()
            ?? Ejercicio::query()->orderByDesc('numero')->first();
    }
}
