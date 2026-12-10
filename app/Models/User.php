<?php

namespace App\Models;

use App\Dominio\Acceso\Permiso;
use App\Models\Acceso\Rol;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'rol_id', 'activo'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * El valor por defecto va también en el modelo y no solo en la base.
     *
     * Un usuario recién creado todavía no leyó lo que la base le puso, así
     * que sin esto `$usuario->activo` es null y `puede()` devuelve falso para
     * todo, incluido el administrador.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'activo' => true,
    ];

    /**
     * @return BelongsTo<Rol, $this>
     */
    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    /**
     * Si este usuario puede hacer esto.
     *
     * Un usuario dado de baja no puede nada, por más rol que tenga: la baja
     * tiene que cortar el acceso sin borrar el registro de qué podía hacer.
     */
    public function puede(Permiso $permiso): bool
    {
        if (! $this->activo) {
            return false;
        }

        return $this->rol?->puede($permiso) ?? false;
    }

    public function esAdministrador(): bool
    {
        return $this->activo && ($this->rol?->es_administrador ?? false);
    }

    /**
     * Quién entra al panel: solo los usuarios activos y con un rol.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->activo && $this->rol !== null;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }
}
