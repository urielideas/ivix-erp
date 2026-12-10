<?php

namespace App\Filament\Resources\Comprobantes;

use App\Dominio\Acceso\Permiso;
use App\Filament\Resources\Comprobantes\Pages\ListComprobantes;
use App\Filament\Resources\Comprobantes\Pages\VerComprobante;
use App\Filament\Resources\Comprobantes\Tables\ComprobantesTable;
use App\Models\Ventas\Comprobante;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Los comprobantes emitidos.
 *
 * No se editan ni se borran: un comprobante emitido se corrige con una nota
 * de crédito. Por eso acá no hay formulario de edición.
 */
class ComprobanteResource extends Resource
{
    protected static ?string $model = Comprobante::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Ventas';

    protected static ?string $navigationLabel = 'Comprobantes';

    protected static ?string $modelLabel = 'comprobante';

    protected static ?string $pluralModelLabel = 'comprobantes';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'numero';

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::VentasVer) ?? false;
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
        return ComprobantesTable::configure($table);
    }

    /**
     * @return array<string, class-string>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListComprobantes::route('/'),
            'view' => VerComprobante::route('/{record}'),
        ];
    }
}
