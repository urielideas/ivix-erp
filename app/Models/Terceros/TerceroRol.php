<?php

namespace App\Models\Terceros;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Terceros\RolTercero;
use App\Models\Contabilidad\PlanCuenta;
use Database\Factories\Terceros\TerceroRolFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lo que un tercero es para la empresa, con las condiciones de ese vínculo.
 *
 * El límite de crédito y los días de pago cuelgan del rol y no del tercero:
 * al mismo taller le podemos dar treinta días como cliente y pagarle a
 * quince como proveedor.
 */
class TerceroRol extends Model
{
    /** @use HasFactory<TerceroRolFactory> */
    use HasFactory;

    protected $table = 'tercero_roles';

    protected $fillable = [
        'tercero_id',
        'rol',
        'cuenta_id',
        'limite_credito',
        'dias_pago',
        'activo',
    ];

    protected $attributes = [
        'activo' => true,
    ];

    /**
     * @return BelongsTo<Tercero, $this>
     */
    public function tercero(): BelongsTo
    {
        return $this->belongsTo(Tercero::class);
    }

    /**
     * @return BelongsTo<PlanCuenta, $this>
     */
    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(PlanCuenta::class, 'cuenta_id');
    }

    public function limiteCredito(): ?Monto
    {
        return $this->limite_credito !== null
            ? Monto::centavosDe($this->limite_credito, Moneda::Ars)
            : null;
    }

    public function tieneLimite(): bool
    {
        return $this->limite_credito !== null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rol' => RolTercero::class,
            'limite_credito' => 'integer',
            'dias_pago' => 'integer',
            'activo' => 'boolean',
        ];
    }
}
