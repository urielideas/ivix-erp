<?php

namespace App\Filament\Resources\Rols\Pages;

use App\Filament\Resources\Rols\Concerns\TraduceLosPermisos;
use App\Filament\Resources\Rols\RolResource;
use App\Models\Acceso\Rol;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateRol extends CreateRecord
{
    use TraduceLosPermisos;

    protected static string $resource = RolResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $permisos = $this->permisosDelFormulario($data);

        $rol = Rol::query()->create($this->sinLosPermisos($data));
        $rol->sincronizarPermisos($permisos);

        return $rol;
    }
}
