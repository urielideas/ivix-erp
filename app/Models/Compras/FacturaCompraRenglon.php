<?php

namespace App\Models\Compras;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Ventas\AlicuotaIva;
use App\Models\Contabilidad\PlanCuenta;
use App\Models\Inventario\Producto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read int $id
 * @property int $neto
 * @property AlicuotaIva $alicuota
 */
class FacturaCompraRenglon extends Model
{
    protected $table = 'factura_compra_renglones';

    protected $fillable = [
        'factura_compra_id',
        'orden',
        'producto_id',
        'cuenta_id',
        'detalle',
        'cantidad',
        'precio_unitario',
        'descuento_porciento',
        'alicuota',
        'neto',
    ];

    /**
     * @return BelongsTo<FacturaCompra, $this>
     */
    public function factura(): BelongsTo
    {
        return $this->belongsTo(FacturaCompra::class, 'factura_compra_id');
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /**
     * @return BelongsTo<PlanCuenta, $this>
     */
    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(PlanCuenta::class, 'cuenta_id');
    }

    public function precioUnitario(): Monto
    {
        return Monto::centavosDe((int) $this->precio_unitario, Moneda::Ars);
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
