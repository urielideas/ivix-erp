<?php

namespace App\Filament\Resources\Cobros;

use App\Dominio\Acceso\Permiso;
use App\Filament\Resources\Cobros\Pages\ListCobros;
use App\Filament\Resources\Cobros\Pages\VerCobro;
use App\Filament\Resources\Cobros\Tables\CobrosTable;
use App\Models\Tesoreria\Cobro;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Los recibos emitidos.
 *
 * No se editan ni se borran: un recibo mal hecho se corrige revirtiendo su
 * asiento y haciendo el correcto, igual que cualquier otra cosa que ya
 * tocó la contabilidad.
 */
class CobroResource extends Resource
{
    protected static ?string $model = Cobro::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = 'Tesorería';

    protected static ?string $navigationLabel = 'Recibos';

    protected static ?string $modelLabel = 'recibo';

    protected static ?string $pluralModelLabel = 'recibos';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'numero';

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::TesoreriaVer) ?? false;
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
        return CobrosTable::configure($table);
    }

    /**
     * @return array<string, class-string>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListCobros::route('/'),
            'view' => VerCobro::route('/{record}'),
        ];
    }
}
