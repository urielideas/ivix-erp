<?php

namespace App\Filament\Resources\CertificadoArcas;

use App\Dominio\Acceso\Permiso;
use App\Filament\Resources\CertificadoArcas\Pages\CreateCertificadoArca;
use App\Filament\Resources\CertificadoArcas\Pages\ListCertificadoArcas;
use App\Filament\Resources\CertificadoArcas\Schemas\CertificadoArcaForm;
use App\Filament\Resources\CertificadoArcas\Tables\CertificadoArcasTable;
use App\Models\Fiscal\CertificadoArca;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class CertificadoArcaResource extends Resource
{
    protected static ?string $model = CertificadoArca::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'nombre_comun';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?string $navigationLabel = 'Certificados de ARCA';

    protected static ?string $modelLabel = 'certificado';

    protected static ?string $pluralModelLabel = 'certificados de ARCA';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(
            Permiso::FiscalCertificadoCargar,
        ) ?? false;
    }

    public static function form(Schema $schema): Schema
    {
        return CertificadoArcaForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CertificadoArcasTable::configure($table);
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
            'index' => ListCertificadoArcas::route('/'),
            'create' => CreateCertificadoArca::route('/create'),
        ];
    }
}
