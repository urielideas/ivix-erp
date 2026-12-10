<?php

namespace App\Models\Tesoreria;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Models\Compras\FacturaCompra;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read int $id
 * @property int $importe
 */
class PagoImputacion extends Model
{
    protected $table = 'pago_imputaciones';

    protected $fillable = ['pago_id', 'factura_compra_id', 'importe'];

    /**
     * @return BelongsTo<Pago, $this>
     */
    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
    }

    /**
     * @return BelongsTo<FacturaCompra, $this>
     */
    public function factura(): BelongsTo
    {
        return $this->belongsTo(FacturaCompra::class, 'factura_compra_id');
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
        return ['importe' => 'integer'];
    }
}
