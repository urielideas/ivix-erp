<?php

namespace App\Models\Inventario;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Inventario\TipoProducto;
use App\Dominio\Ventas\AlicuotaIva;
use App\Models\Contabilidad\PlanCuenta;
use Database\Factories\Inventario\ProductoFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lo que IVIX vende, compra o repone.
 *
 * @property-read int $id
 * @property string $codigo
 * @property string $nombre
 * @property TipoProducto $tipo
 * @property bool $lleva_serie
 * @property int $garantia_meses
 * @property bool $activo
 */
class Producto extends Model
{
    /** @use HasFactory<ProductoFactory> */
    use HasFactory;

    protected $table = 'productos';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'tipo',
        'lleva_serie',
        'unidad',
        'garantia_meses',
        'precio_lista',
        'alicuota_iva',
        'activo',
        'cuenta_venta_id',
        'cuenta_costo_id',
        'cuenta_stock_id',
    ];

    protected $attributes = [
        'tipo' => 'bien',
        'lleva_serie' => false,
        'unidad' => 'unidad',
        'garantia_meses' => 0,
        'activo' => true,
    ];

    /**
     * @return HasMany<Serie, $this>
     */
    public function series(): HasMany
    {
        return $this->hasMany(Serie::class);
    }

    /**
     * @return HasMany<MovimientoStock, $this>
     */
    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoStock::class);
    }

    /**
     * @return BelongsTo<PlanCuenta, $this>
     */
    public function cuentaVenta(): BelongsTo
    {
        return $this->belongsTo(PlanCuenta::class, 'cuenta_venta_id');
    }

    /**
     * @return BelongsTo<PlanCuenta, $this>
     */
    public function cuentaCosto(): BelongsTo
    {
        return $this->belongsTo(PlanCuenta::class, 'cuenta_costo_id');
    }

    /**
     * @return BelongsTo<PlanCuenta, $this>
     */
    public function cuentaStock(): BelongsTo
    {
        return $this->belongsTo(PlanCuenta::class, 'cuenta_stock_id');
    }

    /**
     * Cuántas unidades hay para vender.
     *
     * En los productos con serie el stock no se guarda en ningún lado: son
     * las series. Un contador aparte termina discrepando, y entonces hay dos
     * verdades y ninguna confiable.
     */
    public function disponible(): int
    {
        return $this->lleva_serie
            ? $this->series()->disponibles()->count()
            : 0;
    }

    public function enCasa(): int
    {
        return $this->lleva_serie
            ? $this->series()->enCasa()->count()
            : 0;
    }

    /**
     * Si ya tiene historia, cambiarle el seguimiento por serie dejaría stock
     * que no se puede explicar.
     */
    public function tieneMovimientos(): bool
    {
        return $this->movimientos()->exists();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function activos(Builder $query): void
    {
        $query->where('activo', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function conSerie(Builder $query): void
    {
        $query->where('lleva_serie', true);
    }

    /**
     * El precio de lista como importe, o null si no tiene.
     *
     * Devolver cero cuando no hay precio sería decir que es gratis.
     */
    public function precio(): ?Monto
    {
        if ($this->precio_lista === null) {
            return null;
        }

        return Monto::centavosDe($this->precio_lista, Moneda::Ars);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoProducto::class,
            'lleva_serie' => 'boolean',
            'alicuota_iva' => AlicuotaIva::class,
            'precio_lista' => 'integer',
            'activo' => 'boolean',
            'garantia_meses' => 'integer',
        ];
    }
}
