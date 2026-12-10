<?php

namespace App\Filament\Pages;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Contabilidad\Informes\ArmarMayor;
use App\Dominio\Contabilidad\Informes\Mayor;
use App\Models\Contabilidad\Ejercicio;
use App\Models\Contabilidad\PlanCuenta;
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
 * El libro mayor de una cuenta.
 *
 * Arranca con el saldo anterior al período. Sin eso, el mayor de junio
 * mostraría la cuenta como si hubiera nacido el 1 de junio.
 */
class LibroMayor extends Page
{
    protected string $view = 'filament.pages.libro-mayor';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static string|UnitEnum|null $navigationGroup = 'Contabilidad';

    protected static ?string $navigationLabel = 'Libro mayor';

    protected static ?int $navigationSort = 11;

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::ContabilidadInformesVer) ?? false;
    }

    public function getTitle(): string
    {
        return 'Libro mayor';
    }

    public function mount(): void
    {
        $ejercicio = $this->ejercicioPorDefecto();

        $this->form->fill([
            'ejercicio_id' => $ejercicio?->id,
            // Permite entrar desde el balance con la cuenta ya elegida.
            'cuenta_id' => request()->query('cuenta'),
            'desde' => $ejercicio?->desde?->toDateString(),
            'hasta' => CarbonImmutable::today()->toDateString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Qué cuenta y qué período')
                    ->columns(4)
                    ->schema([
                        Select::make('cuenta_id')
                            ->label('Cuenta')
                            ->options(fn (): array => PlanCuenta::query()
                                ->where('imputable', true)
                                ->orderBy('codigo')
                                ->get()
                                ->mapWithKeys(fn (PlanCuenta $c): array => [
                                    $c->id => $c->codigo.' — '.$c->nombre,
                                ])
                                ->all())
                            ->searchable()
                            ->required()
                            ->live(),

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

    public function mayor(): ?Mayor
    {
        $ejercicio = $this->ejercicio();
        $cuenta = $this->cuenta();

        if ($ejercicio === null || $cuenta === null) {
            return null;
        }

        return app(ArmarMayor::class)->handle(
            $cuenta,
            $ejercicio,
            $this->fecha('desde') ?? CarbonImmutable::parse($ejercicio->desde),
            $this->fecha('hasta') ?? CarbonImmutable::parse($ejercicio->hasta),
        );
    }

    private function cuenta(): ?PlanCuenta
    {
        $id = $this->data['cuenta_id'] ?? null;

        return $id === null ? null : PlanCuenta::query()->find($id);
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
