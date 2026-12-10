<?php

namespace App\Models\Contabilidad;

use App\Dominio\Contabilidad\EstadoEjercicio;
use Carbon\CarbonImmutable;
use Database\Factories\Contabilidad\EjercicioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un ejercicio contable.
 *
 * @property-read int $id
 * @property int $numero
 * @property CarbonImmutable $desde
 * @property CarbonImmutable $hasta
 * @property EstadoEjercicio $estado
 * @property int $ultimo_asiento
 */
class Ejercicio extends Model
{
    /** @use HasFactory<EjercicioFactory> */
    use HasFactory;

    protected $table = 'ejercicios';

    protected $fillable = [
        'numero',
        'desde',
        'hasta',
        'estado',
        'ultimo_asiento',
    ];

    protected $attributes = [
        'estado' => EstadoEjercicio::Abierto->value,
        'ultimo_asiento' => 0,
    ];

    /**
     * @return HasMany<Asiento, $this>
     */
    public function asientos(): HasMany
    {
        return $this->hasMany(Asiento::class);
    }

    /**
     * @return HasMany<Periodo, $this>
     */
    public function periodos(): HasMany
    {
        return $this->hasMany(Periodo::class);
    }

    public function estaAbierto(): bool
    {
        return $this->estado === EstadoEjercicio::Abierto;
    }

    public function contiene(CarbonImmutable $fecha): bool
    {
        return $fecha->betweenIncluded($this->desde, $this->hasta);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'desde' => 'immutable_date',
            'hasta' => 'immutable_date',
            'estado' => EstadoEjercicio::class,
            'ultimo_asiento' => 'integer',
            'cerrado_at' => 'immutable_datetime',
        ];
    }
}
