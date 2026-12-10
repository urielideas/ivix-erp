<?php

namespace App\Filament\Resources\Oportunidades;

use App\Dominio\Acceso\Permiso;
use App\Dominio\Comercial\EstadoOportunidad;
use App\Filament\Resources\Oportunidades\Pages\ListOportunidades;
use App\Filament\Resources\Oportunidades\Pages\VerOportunidad;
use App\Filament\Resources\Oportunidades\Tables\OportunidadesTable;
use App\Models\Comercial\Oportunidad;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class OportunidadResource extends Resource
{
    protected static ?string $model = Oportunidad::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    protected static string|UnitEnum|null $navigationGroup = 'Comercial';

    protected static ?string $navigationLabel = 'Consultas del sitio';

    protected static ?string $modelLabel = 'consulta';

    protected static ?string $pluralModelLabel = 'consultas';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'nombre';

    protected static ?string $slug = 'consultas';

    public static function canAccess(): bool
    {
        return Auth::user()?->puede(Permiso::ComercialVer) ?? false;
    }

    public static function canCreate(): bool
    {
        // Las consultas entran por el sitio, no se cargan a mano.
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

    /**
     * Las que esperan atención, para que se vean desde cualquier pantalla.
     */
    public static function getNavigationBadge(): ?string
    {
        $sinAtender = Oportunidad::query()
            ->where('estado', EstadoOportunidad::Nueva->value)
            ->count();

        return $sinAtender > 0 ? (string) $sinAtender : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function table(Table $table): Table
    {
        return OportunidadesTable::configure($table);
    }

    /**
     * @return array<string, class-string>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListOportunidades::route('/'),
            'view' => VerOportunidad::route('/{record}'),
        ];
    }
}
