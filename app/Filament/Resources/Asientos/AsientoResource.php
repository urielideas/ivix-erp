<?php

namespace App\Filament\Resources\Asientos;

use App\Filament\Resources\Asientos\Pages\ListAsientos;
use App\Filament\Resources\Asientos\Pages\ViewAsiento;
use App\Filament\Resources\Asientos\Tables\AsientosTable;
use App\Models\Contabilidad\Asiento;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AsientoResource extends Resource
{
    protected static ?string $model = Asiento::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'concepto';

    protected static string|\UnitEnum|null $navigationGroup = 'Contabilidad';

    protected static ?string $navigationLabel = 'Libro Diario';

    protected static ?string $modelLabel = 'asiento';

    protected static ?string $pluralModelLabel = 'asientos';

    protected static ?int $navigationSort = 2;

    public static function table(Table $table): Table
    {
        return AsientosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    /**
     * Un asiento registrado no se crea ni se edita desde una pantalla.
     *
     * La única puerta de escritura es la acción de dominio, que es la que
     * garantiza que cuadre; y un error registrado no se borra, se revierte.
     * Un botón de «editar» rompería el append-only en silencio, que es lo
     * único que hace auditable al libro.
     */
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

    public static function getPages(): array
    {
        return [
            'index' => ListAsientos::route('/'),
            'view' => ViewAsiento::route('/{record}'),
        ];
    }
}
