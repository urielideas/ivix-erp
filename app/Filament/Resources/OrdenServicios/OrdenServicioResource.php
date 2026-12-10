<?php

namespace App\Filament\Resources\OrdenServicios;

use App\Dominio\Acceso\Permiso;
use App\Filament\Resources\OrdenServicios\Pages\ListOrdenServicios;
use App\Filament\Resources\OrdenServicios\Pages\VerOrdenServicio;
use App\Filament\Resources\OrdenServicios\Tables\OrdenesServicioTable;
use App\Models\Posventa\OrdenServicio;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Las órdenes de servicio.
 *
 * No se crean ni se editan con un formulario: una orden nace recibiendo un
 * equipo --lo que además lo mete al taller-- y avanza por su circuito. Un
 * formulario suelto dejaría cambiar el estado sin mover el equipo.
 */
class OrdenServicioResource extends Resource
{
    protected static ?string $model = OrdenServicio::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|UnitEnum|null $navigationGroup = 'Posventa';

    protected static ?string $navigationLabel = 'Órdenes de servicio';

    protected static ?string $modelLabel = 'orden de servicio';

    protected static ?string $pluralModelLabel = 'órdenes de servicio';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'numero';

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::PosventaVer) ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    /**
     * Las que están en el taller, para que se vea de una si hay trabajo
     * acumulado.
     */
    public static function getNavigationBadge(): ?string
    {
        $abiertas = OrdenServicio::query()->abiertas()->count();

        return $abiertas > 0 ? (string) $abiertas : null;
    }

    public static function table(Table $table): Table
    {
        return OrdenesServicioTable::configure($table);
    }

    /**
     * @return array<string, class-string>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListOrdenServicios::route('/'),
            'view' => VerOrdenServicio::route('/{record}'),
        ];
    }
}
