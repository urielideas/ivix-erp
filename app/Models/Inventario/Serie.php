<?php

namespace App\Models\Inventario;

use App\Dominio\Inventario\EstadoSerie;
use App\Models\Terceros\Tercero;
use Carbon\CarbonImmutable;
use Database\Factories\Inventario\SerieFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una unidad física, seguida por su número de serie.
 *
 * El estado que se ve acá es siempre el del último movimiento. No es una
 * copia que se actualiza cuando alguien se acuerda: la única acción que la
 * mueve escribe las dos cosas en la misma transacción.
 *
 * @property-read int $id
 * @property string $numero
 * @property EstadoSerie $estado
 * @property ?int $deposito_id
 * @property ?int $tercero_id
 * @property ?CarbonImmutable $garantia_hasta
 */
class Serie extends Model
{
    /** @use HasFactory<SerieFactory> */
    use HasFactory;

    protected $table = 'series';

    protected $fillable = [
        'producto_id',
        'numero',
        'estado',
        'deposito_id',
        'tercero_id',
        'entregada_el',
        'garantia_hasta',
        'notas',
    ];

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /**
     * @return BelongsTo<Deposito, $this>
     */
    public function deposito(): BelongsTo
    {
        return $this->belongsTo(Deposito::class);
    }

    /**
     * De quién es, si ya salió.
     *
     * @return BelongsTo<Tercero, $this>
     */
    public function tercero(): BelongsTo
    {
        return $this->belongsTo(Tercero::class);
    }

    /**
     * @return HasMany<MovimientoStock, $this>
     */
    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoStock::class);
    }

    public function ultimoMovimiento(): ?MovimientoStock
    {
        return $this->movimientos()->orderByDesc('id')->first();
    }

    /**
     * Si la garantía todavía corre. Sin fecha no hay garantía: no se asume
     * una por las dudas.
     */
    public function enGarantia(?CarbonImmutable $al = null): bool
    {
        if ($this->garantia_hasta === null) {
            return false;
        }

        return $this->garantia_hasta->endOfDay()->greaterThanOrEqualTo($al ?? CarbonImmutable::now());
    }

    public function diasDeGarantia(?CarbonImmutable $al = null): ?int
    {
        if ($this->garantia_hasta === null) {
            return null;
        }

        return (int) ($al ?? CarbonImmutable::now())->startOfDay()
            ->diffInDays($this->garantia_hasta->startOfDay(), false);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function disponibles(Builder $query): void
    {
        $query->where('estado', EstadoSerie::EnStock->value);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function enCasa(Builder $query): void
    {
        $query->whereIn('estado', array_values(array_map(
            fn (EstadoSerie $estado): string => $estado->value,
            array_filter(EstadoSerie::cases(), fn (EstadoSerie $estado): bool => $estado->estaEnCasa()),
        )));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoSerie::class,
            'entregada_el' => 'immutable_date',
            'garantia_hasta' => 'immutable_date',
        ];
    }
}
