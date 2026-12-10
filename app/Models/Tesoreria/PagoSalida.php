<?php

namespace App\Models\Tesoreria;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Tesoreria\MedioDePago;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read int $id
 * @property MedioDePago $medio
 * @property int $importe
 */
class PagoSalida extends Model
{
    protected $table = 'pago_salidas';

    protected $fillable = [
        'pago_id',
        'cuenta_tesoreria_id',
        'medio',
        'importe',
        'referencia',
        'acreditacion',
    ];

    /**
     * @return BelongsTo<Pago, $this>
     */
    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
    }

    /**
     * @return BelongsTo<CuentaTesoreria, $this>
     */
    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(CuentaTesoreria::class, 'cuenta_tesoreria_id');
    }

    public function importeMonto(): Monto
    {
        return Monto::centavosDe($this->importe, Moneda::Ars);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'medio' => MedioDePago::class,
            'importe' => 'integer',
            'acreditacion' => 'immutable_date',
        ];
    }
}
