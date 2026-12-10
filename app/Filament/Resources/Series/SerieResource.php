<?php

namespace App\Filament\Resources\Series;

use App\Dominio\Acceso\Permiso;
use App\Filament\Resources\Series\Pages\ListSeries;
use App\Filament\Resources\Series\Pages\VerSerie;
use App\Filament\Resources\Series\Tables\SeriesTable;
use App\Models\Inventario\Serie;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Las unidades físicas.
 *
 * No se crean ni se editan desde acá: una serie nace recibiéndola y cambia
 * moviéndola, y las dos cosas pasan por las acciones del dominio. Un
 * formulario de edición dejaría cambiar el estado sin dejar el movimiento
 * que lo explica.
 */
class SerieResource extends Resource
{
    protected static ?string $model = Serie::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|UnitEnum|null $navigationGroup = 'Inventario';

    protected static ?string $navigationLabel = 'Números de serie';

    protected static ?string $modelLabel = 'número de serie';

    protected static ?string $pluralModelLabel = 'números de serie';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'numero';

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::InventarioVer) ?? false;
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

    public static function table(Table $table): Table
    {
        return SeriesTable::configure($table);
    }

    /**
     * @return array<string, class-string>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListSeries::route('/'),
            'view' => VerSerie::route('/{record}'),
        ];
    }
}
