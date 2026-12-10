<?php

namespace App\Models\Acceso;

use App\Dominio\Acceso\Permiso;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RolPermiso extends Model
{
    protected $table = 'rol_permisos';

    protected $fillable = ['rol_id', 'permiso'];

    /**
     * @return BelongsTo<Rol, $this>
     */
    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['permiso' => Permiso::class];
    }
}
