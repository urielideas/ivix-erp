<?php

namespace App\Filament\Pages;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Contabilidad\Informes\ArmarEstadoDeResultados;
use App\Dominio\Contabilidad\Informes\EstadoDeResultados as Estado;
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
 * Cómo le fue a la empresa en un período.
 *
 * El balance de sumas y saldos sirve para controlar que la contabilidad
 * cierre. Este responde la pregunta que de verdad se hace el dueño.
 */
class EstadoDeResultados extends Page
{
    protected string $view = 'filament.pages.estado-de-resultados';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'Contabilidad';

    protected static ?string $navigationLabel = 'Estado de resultados';

    protected static ?int $navigationSort = 13;

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::ContabilidadInformesVer) ?? false;
    }

    public function getTitle(): string
    {
        return 'Estado de resultados';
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
                    ->description('El resultado es de un período: lo que pasó entre dos fechas.')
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

    public function estado(): ?Estado
    {
        $ejercicio = $this->ejercicio();

        if ($ejercicio === null) {
            return null;
        }

        return app(ArmarEstadoDeResultados::class)->handle(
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
