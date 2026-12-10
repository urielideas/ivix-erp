<?php

namespace App\Models\Contabilidad;

use App\Dominio\Contabilidad\EstadoPeriodo;
use Carbon\CarbonImmutable;
use Database\Factories\Contabilidad\PeriodoFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un período dentro del ejercicio, normalmente un mes.
 *
 * @property-read int $id
 * @property CarbonImmutable $desde
 * @property CarbonImmutable $hasta
 * @property EstadoPeriodo $estado
 */
class Periodo extends Model
{
    /** @use HasFactory<PeriodoFactory> */
    use HasFactory;

    protected $table = 'periodos';

    protected $fillable = [
        'ejercicio_id',
        'desde',
        'hasta',
        'estado',
    ];

    protected $attributes = [
        'estado' => EstadoPeriodo::Abierto->value,
    ];

    /**
     * @return BelongsTo<Ejercicio, $this>
     */
    public function ejercicio(): BelongsTo
    {
        return $this->belongsTo(Ejercicio::class);
    }

    #[Scope]
    protected function queContiene(Builder $query, CarbonImmutable $fecha): Builder
    {
        return $query->where('desde', '<=', $fecha)->where('hasta', '>=', $fecha);
    }

    public function estaCerrado(): bool
    {
        return $this->estado === EstadoPeriodo::Cerrado;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'desde' => 'immutable_date',
            'hasta' => 'immutable_date',
            'estado' => EstadoPeriodo::class,
            'cerrado_at' => 'immutable_datetime',
        ];
    }
}
