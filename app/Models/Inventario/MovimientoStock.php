<?php

namespace App\Models\Inventario;

use App\Dominio\Inventario\EstadoSerie;
use App\Dominio\Inventario\MotivoMovimiento;
use App\Models\Terceros\Tercero;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Un movimiento de stock. No se edita ni se borra: es la historia.
 *
 * @property-read int $id
 * @property MotivoMovimiento $motivo
 * @property ?EstadoSerie $estado_anterior
 * @property ?EstadoSerie $estado_nuevo
 * @property CarbonImmutable $fecha
 * @property int $cantidad
 */
class MovimientoStock extends Model
{
    protected $table = 'movimientos_stock';

    protected $fillable = [
        'producto_id',
        'serie_id',
        'motivo',
        'estado_anterior',
        'estado_nuevo',
        'deposito_origen_id',
        'deposito_destino_id',
        'tercero_id',
        'cantidad',
        'fecha',
        'origen_type',
        'origen_id',
        'registrado_por',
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
     * @return BelongsTo<Serie, $this>
     */
    public function serie(): BelongsTo
    {
        return $this->belongsTo(Serie::class);
    }

    /**
     * @return BelongsTo<Deposito, $this>
     */
    public function depositoOrigen(): BelongsTo
    {
        return $this->belongsTo(Deposito::class, 'deposito_origen_id');
    }

    /**
     * @return BelongsTo<Deposito, $this>
     */
    public function depositoDestino(): BelongsTo
    {
        return $this->belongsTo(Deposito::class, 'deposito_destino_id');
    }

    /**
     * @return BelongsTo<Tercero, $this>
     */
    public function tercero(): BelongsTo
    {
        return $this->belongsTo(Tercero::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    /**
     * La operación que lo causó, si nació de una.
     *
     * @return MorphTo<Model, $this>
     */
    public function origen(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Una línea legible para la historia de la serie.
     */
    public function escrito(): string
    {
        $texto = $this->motivo->etiqueta();

        if ($this->depositoDestino !== null) {
            $texto .= $this->depositoOrigen !== null
                ? " — de {$this->depositoOrigen->nombre} a {$this->depositoDestino->nombre}"
                : " — a {$this->depositoDestino->nombre}";
        }

        if ($this->tercero !== null) {
            $texto .= " — {$this->tercero->razon_social}";
        }

        return $texto;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'motivo' => MotivoMovimiento::class,
            'estado_anterior' => EstadoSerie::class,
            'estado_nuevo' => EstadoSerie::class,
            'fecha' => 'immutable_date',
            'cantidad' => 'integer',
        ];
    }
}
