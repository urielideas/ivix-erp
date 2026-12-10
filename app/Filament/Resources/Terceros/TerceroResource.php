<?php

namespace App\Filament\Resources\Terceros;

use App\Filament\Resources\Terceros\Pages\CreateTercero;
use App\Filament\Resources\Terceros\Pages\EditTercero;
use App\Filament\Resources\Terceros\Pages\ListTerceros;
use App\Filament\Resources\Terceros\Pages\ViewTercero;
use App\Filament\Resources\Terceros\Schemas\TerceroForm;
use App\Filament\Resources\Terceros\Schemas\TerceroInfolist;
use App\Filament\Resources\Terceros\Tables\TercerosTable;
use App\Models\Terceros\Tercero;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TerceroResource extends Resource
{
    protected static ?string $model = Tercero::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'razon_social';

    protected static string|\UnitEnum|null $navigationGroup = 'Comercial';

    protected static ?string $navigationLabel = 'Terceros';

    protected static ?string $modelLabel = 'tercero';

    protected static ?string $pluralModelLabel = 'terceros';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return TerceroForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return TerceroInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TercerosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTerceros::route('/'),
            'create' => CreateTercero::route('/create'),
            'view' => ViewTercero::route('/{record}'),
            'edit' => EditTercero::route('/{record}/edit'),
        ];
    }
}
