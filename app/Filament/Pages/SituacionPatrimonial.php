<?php

namespace App\Filament\Pages;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Contabilidad\Informes\ArmarSituacionPatrimonial;
use App\Dominio\Contabilidad\Informes\SituacionPatrimonial as Situacion;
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
 * Qué tiene y qué debe la empresa a una fecha.
 *
 * A una fecha y no de un período: un activo no «pasa» como pasa una venta.
 * Por eso pide un día y no dos.
 */
class SituacionPatrimonial extends Page
{
    protected string $view = 'filament.pages.situacion-patrimonial';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static string|UnitEnum|null $navigationGroup = 'Contabilidad';

    protected static ?string $navigationLabel = 'Situación patrimonial';

    protected static ?int $navigationSort = 14;

    /** @var array<string, mixed> */
    public array $data = [];

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::ContabilidadInformesVer) ?? false;
    }

    public function getTitle(): string
    {
        return 'Estado de situación patrimonial';
    }

    public function mount(): void
    {
        $ejercicio = $this->ejercicioPorDefecto();

        $this->form->fill([
            'ejercicio_id' => $ejercicio?->id,
            'al_dia' => CarbonImmutable::today()->toDateString(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('A qué fecha')
                    ->description('Lo que la empresa tiene y debe ese día, acumulado desde el inicio del ejercicio.')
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
                            ->live(),

                        DatePicker::make('al_dia')
                            ->label('Al día')
                            ->displayFormat('d/m/Y')
                            ->required()
                            ->live(onBlur: true),
                    ]),
            ]);
    }

    public function situacion(): ?Situacion
    {
        $ejercicio = $this->ejercicio();

        if ($ejercicio === null) {
            return null;
        }

        return app(ArmarSituacionPatrimonial::class)->handle(
            $ejercicio,
            $this->fecha('al_dia') ?? CarbonImmutable::parse($ejercicio->hasta),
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
