<?php

namespace App\Filament\Resources\Depositos;

use App\Dominio\Acceso\Permiso;
use App\Filament\Resources\Depositos\Pages\CreateDeposito;
use App\Filament\Resources\Depositos\Pages\EditDeposito;
use App\Filament\Resources\Depositos\Pages\ListDepositos;
use App\Models\Inventario\Deposito;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class DepositoResource extends Resource
{
    protected static ?string $model = Deposito::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|UnitEnum|null $navigationGroup = 'Inventario';

    protected static ?string $navigationLabel = 'Depósitos';

    protected static ?string $modelLabel = 'depósito';

    protected static ?string $pluralModelLabel = 'depósitos';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'nombre';

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::InventarioVer) ?? false;
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->puede(Permiso::InventarioDepositosEditar) ?? false;
    }

    public static function canEdit($record): bool
    {
        return Auth::user()?->puede(Permiso::InventarioDepositosEditar) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('codigo')
                ->label('Código')
                ->required()
                ->maxLength(20)
                ->unique(ignoreRecord: true)
                ->alphaDash(),

            TextInput::make('nombre')
                ->label('Nombre')
                ->required()
                ->maxLength(255),

            TextInput::make('direccion')
                ->label('Dirección')
                ->maxLength(255)
                ->columnSpanFull(),

            Toggle::make('activo')
                ->label('Activo')
                ->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo')->label('Código')->searchable()->fontFamily('mono'),
                TextColumn::make('nombre')->label('Nombre')->searchable(),
                TextColumn::make('direccion')->label('Dirección')->toggleable(),
                TextColumn::make('series_count')
                    ->label('Unidades')
                    ->counts('series')
                    ->alignEnd()
                    ->fontFamily('mono'),
                IconColumn::make('activo')->label('Activo')->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('codigo')
            ->emptyStateHeading('Todavía no hay depósitos')
            ->emptyStateDescription('Hace falta al menos uno para poder recibir mercadería.');
    }

    /**
     * @return array<string, class-string>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListDepositos::route('/'),
            'create' => CreateDeposito::route('/create'),
            'edit' => EditDeposito::route('/{record}/edit'),
        ];
    }
}
