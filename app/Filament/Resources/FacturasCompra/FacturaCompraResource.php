<?php

namespace App\Filament\Resources\FacturasCompra;

use App\Dominio\Acceso\Permiso;
use App\Filament\Resources\FacturasCompra\Pages\ListFacturasCompra;
use App\Filament\Resources\FacturasCompra\Pages\VerFacturaCompra;
use App\Filament\Resources\FacturasCompra\Tables\FacturasCompraTable;
use App\Models\Compras\FacturaCompra;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class FacturaCompraResource extends Resource
{
    protected static ?string $model = FacturaCompra::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static string|UnitEnum|null $navigationGroup = 'Compras';

    protected static ?string $navigationLabel = 'Facturas de proveedores';

    protected static ?string $modelLabel = 'factura de compra';

    protected static ?string $pluralModelLabel = 'facturas de compra';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'numero';

    protected static ?string $slug = 'facturas-compra';

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::ComprasVer) ?? false;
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
        return FacturasCompraTable::configure($table);
    }

    /**
     * @return array<string, class-string>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListFacturasCompra::route('/'),
            'view' => VerFacturaCompra::route('/{record}'),
        ];
    }
}
