<?php

namespace App\Models\Fiscal;

use App\Dominio\Fiscal\ModalidadPuntoVenta;
use Database\Factories\Fiscal\PuntoVentaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un punto de venta habilitado por ARCA.
 *
 * El número va en todo comprobante: 0001-00000001.
 */
class PuntoVenta extends Model
{
    /** @use HasFactory<PuntoVentaFactory> */
    use HasFactory;

    protected $table = 'puntos_venta';

    protected $fillable = ['empresa_id', 'numero', 'descripcion', 'modalidad', 'activo'];

    protected $attributes = ['activo' => true];

    /**
     * @return BelongsTo<Empresa, $this>
     */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    /**
     * El número como se escribe en el comprobante: `0001`.
     */
    public function escrito(): string
    {
        return str_pad((string) $this->numero, 4, '0', STR_PAD_LEFT);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'modalidad' => ModalidadPuntoVenta::class,
            'numero' => 'integer',
            'activo' => 'boolean',
        ];
    }
}
