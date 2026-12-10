<?php

namespace App\Filament\Resources\Rols\Pages;

use App\Filament\Resources\Rols\Concerns\TraduceLosPermisos;
use App\Filament\Resources\Rols\RolResource;
use App\Models\Acceso\Rol;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditRol extends EditRecord
{
    use TraduceLosPermisos;

    protected static string $resource = RolResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Rol $rol */
        $rol = $this->getRecord();

        return $this->conLosPermisosRepartidos($data, $rol->valoresDePermisos());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Rol $record */
        $permisos = $this->permisosDelFormulario($data);

        $record->update($this->sinLosPermisos($data));
        $record->sincronizarPermisos($permisos);

        return $record;
    }
}
