<?php

namespace App\Filament\Resources\PlanCuentas;

use App\Filament\Resources\PlanCuentas\Pages\CreatePlanCuenta;
use App\Filament\Resources\PlanCuentas\Pages\EditPlanCuenta;
use App\Filament\Resources\PlanCuentas\Pages\ListPlanCuentas;
use App\Filament\Resources\PlanCuentas\Schemas\PlanCuentaForm;
use App\Filament\Resources\PlanCuentas\Tables\PlanCuentasTable;
use App\Models\Contabilidad\PlanCuenta;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PlanCuentaResource extends Resource
{
    protected static ?string $model = PlanCuenta::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'nombre';

    protected static string|\UnitEnum|null $navigationGroup = 'Contabilidad';

    protected static ?string $navigationLabel = 'Plan de cuentas';

    protected static ?string $modelLabel = 'cuenta';

    protected static ?string $pluralModelLabel = 'plan de cuentas';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return PlanCuentaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PlanCuentasTable::configure($table);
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
            'index' => ListPlanCuentas::route('/'),
            'create' => CreatePlanCuenta::route('/create'),
            'edit' => EditPlanCuenta::route('/{record}/edit'),
        ];
    }
}
