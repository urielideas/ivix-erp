<?php

namespace App\Models\Tesoreria;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Models\Ventas\Comprobante;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cuánto de un recibo se aplicó a un comprobante.
 *
 * @property-read int $id
 * @property int $importe
 */
class CobroImputacion extends Model
{
    protected $table = 'cobro_imputaciones';

    protected $fillable = ['cobro_id', 'comprobante_id', 'importe'];

    /**
     * @return BelongsTo<Cobro, $this>
     */
    public function cobro(): BelongsTo
    {
        return $this->belongsTo(Cobro::class);
    }

    /**
     * @return BelongsTo<Comprobante, $this>
     */
    public function comprobante(): BelongsTo
    {
        return $this->belongsTo(Comprobante::class);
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
