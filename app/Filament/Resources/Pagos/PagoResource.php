<?php

namespace App\Filament\Resources\Pagos;

use App\Dominio\Acceso\Permiso;
use App\Filament\Resources\Pagos\Pages\ListPagos;
use App\Filament\Resources\Pagos\Pages\VerPago;
use App\Filament\Resources\Pagos\Tables\PagosTable;
use App\Models\Tesoreria\Pago;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class PagoResource extends Resource
{
    protected static ?string $model = Pago::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptRefund;

    protected static string|UnitEnum|null $navigationGroup = 'Tesorería';

    protected static ?string $navigationLabel = 'Órdenes de pago';

    protected static ?string $modelLabel = 'orden de pago';

    protected static ?string $pluralModelLabel = 'órdenes de pago';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'numero';

    protected static ?string $slug = 'pagos';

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
        return PagosTable::configure($table);
    }

    /**
     * @return array<string, class-string>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListPagos::route('/'),
            'view' => VerPago::route('/{record}'),
        ];
    }
}
