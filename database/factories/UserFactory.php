<?php

namespace Database\Factories;

use App\Dominio\Acceso\Permiso;
use App\Models\Acceso\Rol;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Un usuario con el rol de administración: puede todo.
     */
    public function administrador(): static
    {
        return $this->state(fn (): array => [
            'rol_id' => Rol::factory()->administrador(),
        ]);
    }

    /**
     * Un usuario con un rol propio y solo los permisos que se le pasan.
     */
    public function conPermisos(Permiso ...$permisos): static
    {
        return $this->state(fn (): array => [
            'rol_id' => Rol::factory()->con(...$permisos),
        ]);
    }

    /**
     * Un usuario con un rol sin ningún permiso.
     */
    public function conRol(string $nombre): static
    {
        return $this->state(fn (): array => [
            'rol_id' => Rol::factory()->state(['nombre' => $nombre]),
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
