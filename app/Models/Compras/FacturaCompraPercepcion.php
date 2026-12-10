<?php

namespace App\Models\Compras;

use App\Dominio\Compras\TipoPercepcion;
use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read int $id
 * @property TipoPercepcion $tipo
 * @property int $importe
 */
class FacturaCompraPercepcion extends Model
{
    protected $table = 'factura_compra_percepciones';

    protected $fillable = ['factura_compra_id', 'tipo', 'importe'];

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
        return ['tipo' => TipoPercepcion::class, 'importe' => 'integer'];
    }
}
