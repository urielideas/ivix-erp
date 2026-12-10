<?php

namespace App\Models\Tesoreria;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Tesoreria\TipoRetencion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read int $id
 * @property TipoRetencion $tipo
 * @property int $importe
 */
class PagoRetencion extends Model
{
    protected $table = 'pago_retenciones';

    protected $fillable = ['pago_id', 'tipo', 'importe', 'certificado'];

    /**
     * @return BelongsTo<Pago, $this>
     */
    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class);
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
        return ['tipo' => TipoRetencion::class, 'importe' => 'integer'];
    }
}
