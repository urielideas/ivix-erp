<?php

namespace App\Models\Ventas;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Ventas\AlicuotaIva;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * El IVA discriminado por alícuota, como va en el comprobante y como lo
 * espera ARCA.
 *
 * @property-read int $id
 * @property AlicuotaIva $alicuota
 * @property int $neto
 * @property int $iva
 */
class ComprobanteAlicuota extends Model
{
    protected $table = 'comprobante_alicuotas';

    protected $fillable = ['comprobante_id', 'alicuota', 'neto', 'iva'];

    /**
     * @return BelongsTo<Comprobante, $this>
     */
    public function comprobante(): BelongsTo
    {
        return $this->belongsTo(Comprobante::class);
    }

    public function netoMonto(): Monto
    {
        return Monto::centavosDe($this->neto, Moneda::Ars);
    }

    public function ivaMonto(): Monto
    {
        return Monto::centavosDe($this->iva, Moneda::Ars);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'alicuota' => AlicuotaIva::class,
            'neto' => 'integer',
            'iva' => 'integer',
        ];
    }
}
