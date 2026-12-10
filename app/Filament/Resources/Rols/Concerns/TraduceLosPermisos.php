<?php

namespace App\Filament\Resources\Rols\Concerns;

use App\Dominio\Acceso\Permiso;

/**
 * Pasa los permisos del formulario al modelo y al revés.
 *
 * En pantalla hay una lista de tildes por módulo, porque cincuenta opciones
 * sueltas no se leen. En la base es una fila por permiso. Esto traduce entre
 * las dos formas y no decide nada: la regla de qué se guarda está en
 * Rol::sincronizarPermisos().
 */
trait TraduceLosPermisos
{
    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    protected function permisosDelFormulario(array $data): array
    {
        $permisos = [];

        foreach ($this->camposDePermisos() as $campo) {
            foreach ((array) ($data[$campo] ?? []) as $valor) {
                $permisos[] = (string) $valor;
            }
        }

        return $permisos;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function sinLosPermisos(array $data): array
    {
        foreach ($this->camposDePermisos() as $campo) {
            unset($data[$campo]);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $permisos
     * @return array<string, mixed>
     */
    protected function conLosPermisosRepartidos(array $data, array $permisos): array
    {
        foreach ($this->camposDePermisos() as $campo) {
            $data[$campo] = [];
        }

        foreach ($permisos as $valor) {
            $permiso = Permiso::tryFrom($valor);

            if ($permiso !== null) {
                $data[$this->campoDe($permiso)][] = $valor;
            }
        }

        return $data;
    }

    /**
     * @return list<string>
     */
    private function camposDePermisos(): array
    {
        return array_map(
            fn (string $modulo): string => 'permisos_'.strtolower($modulo),
            array_keys(Permiso::porModulo()),
        );
    }

    private function campoDe(Permiso $permiso): string
    {
        return 'permisos_'.strtolower($permiso->modulo());
    }
}
