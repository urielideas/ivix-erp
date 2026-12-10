<?php

namespace App\Models\Tesoreria;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Models\Contabilidad\Asiento;
use App\Models\Fiscal\PuntoVenta;
use App\Models\Terceros\Tercero;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un recibo: la plata que entró de un cliente y a qué se aplicó.
 *
 * @property-read int $id
 * @property int $numero
 * @property int $recibido
 * @property int $imputado
 * @property CarbonImmutable $fecha
 */
class Cobro extends Model
{
    protected $table = 'cobros';

    protected $fillable = [
        'punto_venta_id',
        'numero',
        'tercero_id',
        'fecha',
        'moneda',
        'recibido',
        'imputado',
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
     * @return BelongsTo<PuntoVenta, $this>
     */
    public function puntoVenta(): BelongsTo
    {
        return $this->belongsTo(PuntoVenta::class);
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
     * @return HasMany<CobroPago, $this>
     */
    public function pagos(): HasMany
    {
        return $this->hasMany(CobroPago::class);
    }

    /**
     * @return HasMany<CobroImputacion, $this>
     */
    public function imputaciones(): HasMany
    {
        return $this->hasMany(CobroImputacion::class);
    }

    public function escrito(): string
    {
        return sprintf('Recibo %04d-%08d', $this->puntoVenta?->numero ?? 0, $this->numero);
    }

    public function recibidoMonto(): Monto
    {
        return Monto::centavosDe($this->recibido, $this->monedaDelCobro());
    }

    public function imputadoMonto(): Monto
    {
        return Monto::centavosDe($this->imputado, $this->monedaDelCobro());
    }

    /**
     * Lo que entró y no se aplicó a ninguna deuda: plata del cliente que
     * todavía no se le facturó.
     */
    public function anticipo(): Monto
    {
        return $this->recibidoMonto()->menos($this->imputadoMonto());
    }

    private function monedaDelCobro(): Moneda
    {
        return Moneda::from($this->moneda ?? 'ARS');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha' => 'immutable_date',
            'numero' => 'integer',
            'recibido' => 'integer',
            'imputado' => 'integer',
        ];
    }
}
