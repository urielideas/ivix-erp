<?php

namespace App\Models\Contabilidad;

use App\Dominio\Comun\Moneda;
use App\Dominio\Contabilidad\TipoCuenta;
use Database\Factories\Contabilidad\PlanCuentaFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una cuenta del plan.
 *
 * @property-read int $id
 * @property string $codigo
 * @property string $nombre
 * @property TipoCuenta $tipo
 * @property bool $imputable
 * @property bool $activa
 */
class PlanCuenta extends Model
{
    /** @use HasFactory<PlanCuentaFactory> */
    use HasFactory;

    protected $table = 'plan_cuentas';

    protected $fillable = [
        'codigo',
        'nombre',
        'tipo',
        'padre_id',
        'imputable',
        'activa',
        'moneda_origen',
        'notas',
    ];

    protected $attributes = [
        'imputable' => true,
        'activa' => true,
    ];

    /**
     * @return BelongsTo<self, $this>
     */
    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'padre_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function hijas(): HasMany
    {
        return $this->hasMany(self::class, 'padre_id');
    }

    /**
     * @return HasMany<AsientoRenglon, $this>
     */
    public function renglones(): HasMany
    {
        return $this->hasMany(AsientoRenglon::class, 'plan_cuenta_id');
    }

    #[Scope]
    protected function imputables(Builder $query): Builder
    {
        return $query->where('imputable', true)->where('activa', true);
    }

    /**
     * Si acepta que se le cargue un importe.
     *
     * Una cuenta de agrupación existe para sumar a sus hijas, no para recibir
     * imputaciones: si se le carga un importe, el saldo del grupo deja de ser
     * la suma de sus partes.
     */
    public function aceptaImputacion(): bool
    {
        return $this->imputable && $this->activa;
    }

    public function monedaOrigen(): ?Moneda
    {
        return $this->moneda_origen !== null
            ? Moneda::from($this->moneda_origen)
            : null;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoCuenta::class,
            'imputable' => 'boolean',
            'activa' => 'boolean',
        ];
    }
}
