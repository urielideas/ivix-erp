<?php

namespace App\Models\Compras;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Fiscal\LetraComprobante;
use App\Dominio\Ventas\TipoComprobante;
use App\Models\Contabilidad\Asiento;
use App\Models\Terceros\Tercero;
use App\Models\Tesoreria\PagoImputacion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una factura que le hicieron a IVIX.
 *
 * @property-read int $id
 * @property TipoComprobante $tipo
 * @property LetraComprobante $letra
 * @property string $punto_venta
 * @property int $numero
 * @property int $neto
 * @property int $iva
 * @property int $percepciones
 * @property int $total
 * @property CarbonImmutable $fecha
 */
class FacturaCompra extends Model
{
    protected $table = 'facturas_compra';

    protected $fillable = [
        'tipo',
        'letra',
        'punto_venta',
        'numero',
        'tercero_id',
        'fecha',
        'vence_el',
        'moneda',
        'neto',
        'iva',
        'percepciones',
        'total',
        'cae',
        'asiento_id',
        'registrado_por',
        'observaciones',
    ];

    /**
     * @return BelongsTo<Tercero, $this>
     */
    public function tercero(): BelongsTo
    {
        return $this->belongsTo(Tercero::class);
    }

    /**
     * @return BelongsTo<Asiento, $this>
     */
    public function asiento(): BelongsTo
    {
        return $this->belongsTo(Asiento::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    /**
     * @return HasMany<FacturaCompraRenglon, $this>
     */
    public function renglones(): HasMany
    {
        return $this->hasMany(FacturaCompraRenglon::class)->orderBy('orden');
    }

    /**
     * @return HasMany<FacturaCompraPercepcion, $this>
     */
    public function percepcionesCobradas(): HasMany
    {
        return $this->hasMany(FacturaCompraPercepcion::class);
    }

    /**
     * @return HasMany<PagoImputacion, $this>
     */
    public function imputaciones(): HasMany
    {
        return $this->hasMany(PagoImputacion::class, 'factura_compra_id');
    }

    /**
     * Lo que todavía se le debe al proveedor por esta factura.
     */
    public function saldo(): Monto
    {
        $pagado = Monto::centavosDe(
            (int) $this->imputaciones()->sum('importe'),
            Moneda::from($this->moneda ?? 'ARS'),
        );

        return $this->totalMonto()->menos($pagado);
    }

    public function estaCancelada(): bool
    {
        return ! $this->saldo()->esPositivo();
    }

    public function escrito(): string
    {
        return sprintf(
            '%s %s %s-%08d',
            $this->tipo->etiqueta(),
            $this->letra->value,
            $this->punto_venta,
            $this->numero,
        );
    }

    public function netoMonto(): Monto
    {
        return $this->importe('neto');
    }

    public function ivaMonto(): Monto
    {
        return $this->importe('iva');
    }

    public function percepcionesMonto(): Monto
    {
        return $this->importe('percepciones');
    }

    public function totalMonto(): Monto
    {
        return $this->importe('total');
    }

    private function importe(string $columna): Monto
    {
        return Monto::centavosDe(
            (int) $this->getAttributeValue($columna),
            Moneda::from($this->moneda ?? 'ARS'),
        );
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoComprobante::class,
            'letra' => LetraComprobante::class,
            'fecha' => 'immutable_date',
            'vence_el' => 'immutable_date',
            'numero' => 'integer',
            'neto' => 'integer',
            'iva' => 'integer',
            'percepciones' => 'integer',
            'total' => 'integer',
        ];
    }
}
