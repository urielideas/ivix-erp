<?php

namespace App\Models\Ventas;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Ventas\AlicuotaIva;
use App\Models\Inventario\Producto;
use App\Models\Inventario\Serie;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un renglón de un comprobante, ya emitido.
 *
 * @property-read int $id
 * @property string $cantidad
 * @property int $precio_unitario
 * @property int $neto
 * @property AlicuotaIva $alicuota
 */
class ComprobanteRenglon extends Model
{
    protected $table = 'comprobante_renglones';

    protected $fillable = [
        'comprobante_id',
        'orden',
        'producto_id',
        'serie_id',
        'detalle',
        'cantidad',
        'precio_unitario',
        'descuento_porciento',
        'alicuota',
        'neto',
    ];

    /**
     * @return BelongsTo<Comprobante, $this>
     */
    public function comprobante(): BelongsTo
    {
        return $this->belongsTo(Comprobante::class);
    }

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

    public function precioUnitario(): Monto
    {
        return Monto::centavosDe($this->precio_unitario, Moneda::Ars);
    }

    public function netoMonto(): Monto
    {
        return Monto::centavosDe($this->neto, Moneda::Ars);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'alicuota' => AlicuotaIva::class,
            'precio_unitario' => 'integer',
            'neto' => 'integer',
            'orden' => 'integer',
        ];
    }
}
