<?php

namespace App\Filament\Resources\PuntoVentas;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Fiscal\ModalidadPuntoVenta;
use App\Filament\Resources\PuntoVentas\Pages\ManagePuntoVentas;
use App\Models\Fiscal\PuntoVenta;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class PuntoVentaResource extends Resource
{
    protected static ?string $model = PuntoVenta::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'descripcion';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?string $navigationLabel = 'Puntos de venta';

    protected static ?string $modelLabel = 'punto de venta';

    protected static ?string $pluralModelLabel = 'puntos de venta';

    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(
            Permiso::FiscalPuntosVentaAdministrar,
        ) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('empresa_id')
                    ->relationship('empresa', 'id')
                    ->required(),
                TextInput::make('numero')
                    ->required()
                    ->numeric(),
                TextInput::make('descripcion')
                    ->required(),
                Select::make('modalidad')
                    ->options(ModalidadPuntoVenta::class)
                    ->default('electronico')
                    ->required(),
                Toggle::make('activo')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('descripcion')
            ->columns([
                TextColumn::make('empresa.id')
                    ->searchable(),
                TextColumn::make('numero')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('descripcion')
                    ->searchable(),
                TextColumn::make('modalidad')
                    ->badge()
                    ->searchable(),
                IconColumn::make('activo')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePuntoVentas::route('/'),
        ];
    }
}
