<?php

namespace App\Models\Acceso;

use App\Dominio\Acceso\Excepciones\AccesoInvalido;
use App\Dominio\Acceso\Permiso;
use App\Models\User;
use Database\Factories\Acceso\RolFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un rol: qué puede hacer quien lo tiene.
 */
class Rol extends Model
{
    /** @use HasFactory<RolFactory> */
    use HasFactory;

    protected $table = 'roles';

    protected $fillable = ['nombre', 'descripcion', 'es_administrador'];

    protected $attributes = ['es_administrador' => false];

    /**
     * @return HasMany<RolPermiso, $this>
     */
    public function permisos(): HasMany
    {
        return $this->hasMany(RolPermiso::class, 'rol_id');
    }

    /**
     * @return HasMany<User, $this>
     */
    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'rol_id');
    }

    public function puede(Permiso $permiso): bool
    {
        if ($this->es_administrador) {
            return true;
        }

        return $this->permisos->contains(
            fn (RolPermiso $suyo): bool => $suyo->permiso === $permiso,
        );
    }

    public function dar(Permiso ...$permisos): void
    {
        foreach ($permisos as $permiso) {
            $this->permisos()->firstOrCreate(['permiso' => $permiso->value]);
        }

        $this->load('permisos');
    }

    public function quitar(Permiso ...$permisos): void
    {
        $this->permisos()
            ->whereIn('permiso', array_map(fn (Permiso $p): string => $p->value, $permisos))
            ->delete();

        $this->load('permisos');
    }

    /**
     * Deja al rol con exactamente estos permisos y ningún otro.
     *
     * Recibe los valores crudos del formulario y descarta lo que no sea un
     * permiso conocido: un valor viejo o retocado a mano dejaría una fila
     * apuntando a una pantalla que no existe y que después nadie sabe leer.
     *
     * @param  list<string>  $valores
     */
    public function sincronizarPermisos(array $valores): void
    {
        $validos = [];

        foreach ($valores as $valor) {
            $permiso = Permiso::tryFrom($valor);

            if ($permiso !== null) {
                $validos[] = $permiso->value;
            }
        }

        $this->permisos()->whereNotIn('permiso', $validos)->delete();

        foreach ($validos as $valor) {
            $this->permisos()->firstOrCreate(['permiso' => $valor]);
        }

        $this->load('permisos');
    }

    /**
     * Los permisos que tiene, como valores sueltos para un formulario.
     *
     * @return list<string>
     */
    public function valoresDePermisos(): array
    {
        return $this->permisos
            ->map(fn (RolPermiso $p): string => $p->permiso->value)
            ->values()
            ->all();
    }

    /**
     * Deja de ser rol de administración.
     *
     * Se niega si es el último: sin administradores nadie puede volver a dar
     * permisos y el sistema solo se arregla tocando la base a mano.
     */
    public function quitarLaAdministracion(): void
    {
        if (! $this->es_administrador) {
            return;
        }

        $otros = self::query()
            ->where('es_administrador', true)
            ->whereKeyNot($this->getKey())
            ->exists();

        if (! $otros) {
            throw AccesoInvalido::ultimoAdministrador();
        }

        $this->update(['es_administrador' => false]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['es_administrador' => 'boolean'];
    }
}
