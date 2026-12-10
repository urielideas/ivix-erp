<?php

namespace App\Models\Tesoreria;

use App\Dominio\Comun\Moneda;
use App\Dominio\Tesoreria\TipoCuenta;
use App\Models\Contabilidad\PlanCuenta;
use Database\Factories\Tesoreria\CuentaTesoreriaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dónde está la plata: una caja, una cuenta bancaria, una billetera.
 *
 * @property-read int $id
 * @property string $codigo
 * @property TipoCuenta $tipo
 * @property Moneda $moneda
 */
class CuentaTesoreria extends Model
{
    /** @use HasFactory<CuentaTesoreriaFactory> */
    use HasFactory;

    protected $table = 'cuentas_tesoreria';

    protected $fillable = [
        'codigo',
        'nombre',
        'tipo',
        'moneda',
        'cuenta_contable_id',
        'banco',
        'cbu',
        'numero_cuenta',
        'activa',
    ];

    /**
     * @return BelongsTo<PlanCuenta, $this>
     */
    public function cuentaContable(): BelongsTo
    {
        return $this->belongsTo(PlanCuenta::class, 'cuenta_contable_id');
    }

    public function escrito(): string
    {
        return $this->codigo.' — '.$this->nombre;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoCuenta::class,
            'moneda' => Moneda::class,
            'activa' => 'boolean',
        ];
    }
}
