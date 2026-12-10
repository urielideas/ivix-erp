<?php

namespace App\Filament\Resources\CuentasTesoreria;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Comun\Moneda;
use App\Dominio\Tesoreria\TipoCuenta;
use App\Filament\Resources\CuentasTesoreria\Pages\ListCuentasTesoreria;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Tesoreria\CuentaTesoreria;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Dónde está la plata: cajas, cuentas bancarias, billeteras.
 */
class CuentaTesoreriaResource extends Resource
{
    protected static ?string $model = CuentaTesoreria::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Tesorería';

    protected static ?string $navigationLabel = 'Cajas y bancos';

    protected static ?string $modelLabel = 'cuenta';

    protected static ?string $pluralModelLabel = 'cuentas';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'nombre';

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::TesoreriaVer) ?? false;
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->puede(Permiso::TesoreriaCuentasAdministrar) ?? false;
    }

    public static function canEdit($record): bool
    {
        return Auth::user()?->puede(Permiso::TesoreriaCuentasAdministrar) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Qué es')
                ->schema([
                    TextInput::make('codigo')
                        ->label('Código')
                        ->required()
                        ->maxLength(20)
                        ->unique(ignoreRecord: true),

                    TextInput::make('nombre')
                        ->label('Nombre')
                        ->required()
                        ->maxLength(120),

                    Select::make('tipo')
                        ->label('Tipo')
                        ->options(collect(TipoCuenta::cases())
                            ->mapWithKeys(fn (TipoCuenta $t): array => [$t->value => $t->etiqueta()])
                            ->all())
                        ->default(TipoCuenta::Caja->value)
                        ->required()
                        ->live(),

                    Select::make('moneda')
                        ->label('Moneda')
                        ->options(collect(Moneda::cases())
                            ->mapWithKeys(fn (Moneda $m): array => [$m->value => $m->value])
                            ->all())
                        ->default(Moneda::Ars->value)
                        ->required(),
                ])
                ->columns(2),

            Section::make('Dónde impacta')
                ->description('Sin cuenta contable, la plata que entre acá no se puede registrar en el libro.')
                ->schema([
                    Select::make('cuenta_contable_id')
                        ->label('Cuenta del plan')
                        ->options(fn (): array => PlanCuenta::query()
                            ->where('imputable', true)
                            ->where('codigo', 'like', '1.1.01%')
                            ->orderBy('codigo')
                            ->get()
                            ->mapWithKeys(fn (PlanCuenta $c): array => [
                                $c->id => $c->codigo.' — '.$c->nombre,
                            ])
                            ->all())
                        ->searchable()
                        ->required(),
                ]),

            Section::make('Datos del banco')
                ->visible(fn (Get $get): bool => $get('tipo') === TipoCuenta::Banco->value)
                ->schema([
                    TextInput::make('banco')->label('Banco')->maxLength(80),
                    TextInput::make('numero_cuenta')->label('N° de cuenta')->maxLength(40),
                    TextInput::make('cbu')->label('CBU')->maxLength(22),
                ])
                ->columns(3),

            Toggle::make('activa')->label('Activa')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo')->label('Código')->searchable()->sortable()->fontFamily('mono'),
                TextColumn::make('nombre')->label('Nombre')->searchable()->wrap(),
                TextColumn::make('tipo')
                    ->label('Tipo')
                    ->badge()
                    ->formatStateUsing(fn (TipoCuenta $state): string => $state->etiqueta()),
                TextColumn::make('moneda')->label('Moneda'),
                TextColumn::make('cuentaContable.codigo')
                    ->label('Cuenta del plan')
                    ->fontFamily('mono')
                    ->placeholder('sin asignar')
                    ->color(fn (CuentaTesoreria $c): ?string => $c->cuenta_contable_id === null ? 'warning' : null),
                IconColumn::make('activa')->label('Activa')->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->defaultSort('codigo')
            ->emptyStateHeading('Todavía no hay ninguna caja ni cuenta bancaria');
    }

    /**
     * @return array<string, class-string>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListCuentasTesoreria::route('/'),
        ];
    }
}
