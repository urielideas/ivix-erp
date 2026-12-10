<?php

namespace App\Models\Contabilidad;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Contabilidad\EstadoAsiento;
use App\Dominio\Contabilidad\TipoAsiento;
use Carbon\CarbonImmutable;
use Database\Factories\Contabilidad\AsientoFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Un asiento del Libro Diario.
 *
 * @property-read int $id
 * @property int $numero
 * @property CarbonImmutable $fecha
 * @property string $concepto
 * @property Moneda $moneda
 * @property EstadoAsiento $estado
 */
class Asiento extends Model
{
    /** @use HasFactory<AsientoFactory> */
    use HasFactory;

    protected $table = 'asientos';

    protected $fillable = [
        'ejercicio_id',
        'numero',
        'fecha',
        'concepto',
        'moneda',
        'tipo',
        'estado',
        'origen_type',
        'origen_id',
        'revierte_a_id',
        'registrado_at',
        'registrado_por',
    ];

    protected $attributes = [
        'estado' => EstadoAsiento::Borrador->value,
    ];

    /**
     * @return BelongsTo<Ejercicio, $this>
     */
    public function ejercicio(): BelongsTo
    {
        return $this->belongsTo(Ejercicio::class);
    }

    /**
     * @return HasMany<AsientoRenglon, $this>
     */
    public function renglones(): HasMany
    {
        return $this->hasMany(AsientoRenglon::class)->orderBy('orden');
    }

    /**
     * El comprobante que generó el asiento, si no se cargó a mano.
     *
     * @return MorphTo<Model, $this>
     */
    public function origen(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function revierteA(): BelongsTo
    {
        return $this->belongsTo(self::class, 'revierte_a_id');
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function revertidoPor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'revertido_por_id');
    }

    #[Scope]
    protected function registrados(Builder $query): Builder
    {
        return $query->where('estado', EstadoAsiento::Registrado);
    }

    public function estaRegistrado(): bool
    {
        return $this->estado === EstadoAsiento::Registrado;
    }

    public function totalDebe(): Monto
    {
        return Monto::centavosDe((int) $this->renglones->sum('debe'), $this->moneda);
    }

    public function totalHaber(): Monto
    {
        return Monto::centavosDe((int) $this->renglones->sum('haber'), $this->moneda);
    }

    public function estaBalanceado(): bool
    {
        return $this->totalDebe()->igual($this->totalHaber());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'immutable_date',
            'moneda' => Moneda::class,
            'tipo' => TipoAsiento::class,
            'estado' => EstadoAsiento::class,
            'numero' => 'integer',
            'registrado_at' => 'immutable_datetime',
        ];
    }
}
