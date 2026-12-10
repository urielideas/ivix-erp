<?php

namespace App\Models\Contabilidad;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use Database\Factories\Contabilidad\AsientoRenglonFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un renglón de un asiento: una cuenta y un importe, del debe o del haber.
 *
 * @property-read int $id
 * @property int $orden
 * @property int $debe
 * @property int $haber
 */
class AsientoRenglon extends Model
{
    /** @use HasFactory<AsientoRenglonFactory> */
    use HasFactory;

    protected $table = 'asiento_renglones';

    protected $fillable = [
        'asiento_id',
        'orden',
        'plan_cuenta_id',
        'debe',
        'haber',
        'importe_origen',
        'moneda_origen',
        'cotizacion',
        'detalle',
    ];

    protected $attributes = [
        'debe' => 0,
        'haber' => 0,
    ];

    /**
     * @return BelongsTo<Asiento, $this>
     */
    public function asiento(): BelongsTo
    {
        return $this->belongsTo(Asiento::class);
    }

    /**
     * @return BelongsTo<PlanCuenta, $this>
     */
    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(PlanCuenta::class, 'plan_cuenta_id');
    }

    public function esDelDebe(): bool
    {
        return $this->debe !== 0;
    }

    public function importe(Moneda $moneda): Monto
    {
        return Monto::centavosDe($this->debe !== 0 ? $this->debe : $this->haber, $moneda);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'debe' => 'integer',
            'haber' => 'integer',
            'importe_origen' => 'integer',
        ];
    }
}
