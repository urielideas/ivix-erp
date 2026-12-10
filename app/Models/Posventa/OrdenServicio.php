<?php

namespace App\Models\Posventa;

use App\Dominio\Posventa\EstadoOrden;
use App\Dominio\Posventa\Excepciones\OrdenInvalida;
use App\Models\Inventario\Deposito;
use App\Models\Inventario\Producto;
use App\Models\Inventario\Serie;
use App\Models\Terceros\Tercero;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una orden de servicio: un equipo que volvió.
 *
 * @property-read int $id
 * @property string $numero
 * @property EstadoOrden $estado
 * @property bool $en_garantia
 * @property bool $se_cobra
 * @property CarbonImmutable $recibida_el
 * @property ?CarbonImmutable $entregada_el
 */
class OrdenServicio extends Model
{
    protected $table = 'ordenes_servicio';

    protected $fillable = [
        'numero',
        'serie_id',
        'producto_id',
        'tercero_id',
        'deposito_id',
        'estado',
        'en_garantia',
        'garantia_al_recibir',
        'se_cobra',
        'recibida_el',
        'entregada_el',
        'falla_declarada',
        'diagnostico',
        'trabajo_realizado',
        'notas',
        'recibida_por',
    ];

    protected $attributes = [
        'estado' => 'recibida',
        'en_garantia' => false,
        'se_cobra' => false,
    ];

    /**
     * @return BelongsTo<Serie, $this>
     */
    public function serie(): BelongsTo
    {
        return $this->belongsTo(Serie::class);
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /**
     * @return BelongsTo<Tercero, $this>
     */
    public function tercero(): BelongsTo
    {
        return $this->belongsTo(Tercero::class);
    }

    /**
     * @return BelongsTo<Deposito, $this>
     */
    public function deposito(): BelongsTo
    {
        return $this->belongsTo(Deposito::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recibidaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recibida_por');
    }

    /**
     * Mueve la orden por el circuito.
     *
     * No incluye la entrega: cerrar una orden es devolver el equipo, y las
     * dos cosas pasan juntas o no pasan.
     *
     * @throws OrdenInvalida
     */
    public function pasarA(EstadoOrden $nuevo): void
    {
        if ($nuevo === EstadoOrden::Entregada) {
            throw OrdenInvalida::pasoNoPermitido($this->estado, $nuevo);
        }

        if (! $this->estado->puedePasarA($nuevo)) {
            throw OrdenInvalida::pasoNoPermitido($this->estado, $nuevo);
        }

        $this->estado = $nuevo;
        $this->save();
    }

    /**
     * @throws OrdenInvalida
     */
    public function marcarParaCobrar(): void
    {
        if ($this->en_garantia) {
            throw OrdenInvalida::enGarantiaNoSeCobra($this);
        }

        $this->se_cobra = true;
        $this->save();
    }

    /**
     * Cuánto hace que el equipo está acá. Es la pregunta que hace el cliente
     * cuando llama.
     */
    public function diasEnTaller(?CarbonImmutable $al = null): int
    {
        $hasta = $this->entregada_el ?? $al ?? CarbonImmutable::now();

        return (int) $this->recibida_el->startOfDay()->diffInDays($hasta->startOfDay());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function abiertas(Builder $query): void
    {
        $query->where('estado', '!=', EstadoOrden::Entregada->value);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'estado' => EstadoOrden::class,
            'en_garantia' => 'boolean',
            'se_cobra' => 'boolean',
            'recibida_el' => 'immutable_date',
            'entregada_el' => 'immutable_date',
            'garantia_al_recibir' => 'immutable_date',
        ];
    }
}
