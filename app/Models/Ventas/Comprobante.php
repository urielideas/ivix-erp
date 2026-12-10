<?php

namespace App\Models\Ventas;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Fiscal\LetraComprobante;
use App\Dominio\Ventas\TipoComprobante;
use App\Models\Contabilidad\Asiento;
use App\Models\Fiscal\PuntoVenta;
use App\Models\Terceros\Tercero;
use App\Models\Tesoreria\CobroImputacion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un comprobante de venta.
 *
 * Una vez emitido no se toca: si está mal, se corrige con una nota de
 * crédito. Por eso no hay pantalla de edición.
 *
 * @property-read int $id
 * @property TipoComprobante $tipo
 * @property LetraComprobante $letra
 * @property int $numero
 * @property CarbonImmutable $fecha
 * @property int $neto
 * @property int $iva
 * @property int $total
 * @property bool $es_fiscal
 * @property ?string $cae
 */
class Comprobante extends Model
{
    protected $table = 'comprobantes';

    protected $fillable = [
        'tipo',
        'letra',
        'punto_venta_id',
        'numero',
        'tercero_id',
        'fecha',
        'vence_el',
        'moneda',
        'cotizacion',
        'neto',
        'iva',
        'total',
        'estado',
        'es_fiscal',
        'cae',
        'cae_vence',
        'asiento_id',
        'emitido_por',
        'observaciones',
    ];

    /**
     * @return BelongsTo<PuntoVenta, $this>
     */
    public function puntoVenta(): BelongsTo
    {
        return $this->belongsTo(PuntoVenta::class);
    }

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
    public function emitidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'emitido_por');
    }

    /**
     * @return HasMany<ComprobanteRenglon, $this>
     */
    public function renglones(): HasMany
    {
        return $this->hasMany(ComprobanteRenglon::class)->orderBy('orden');
    }

    /**
     * @return HasMany<ComprobanteAlicuota, $this>
     */
    public function alicuotas(): HasMany
    {
        return $this->hasMany(ComprobanteAlicuota::class);
    }

    /**
     * Como lo escribe cualquiera: «Factura A 0001-00000001».
     */
    public function escrito(): string
    {
        return sprintf(
            '%s %s %04d-%08d',
            $this->tipo->etiqueta(),
            $this->letra->value,
            $this->puntoVenta?->numero ?? 0,
            $this->numero,
        );
    }

    public function estaEmitido(): bool
    {
        return $this->estado === 'emitido';
    }

    /**
     * Nunca. Está acá para que la respuesta sea una sola y esté escrita.
     */
    public function sePuedeEditar(): bool
    {
        return false;
    }

    /**
     * Lo que hay que decirle a quien lo mira, cuando no es lo que parece.
     */
    public function advertencia(): ?string
    {
        if ($this->es_fiscal) {
            return null;
        }

        return 'Este comprobante es de prueba y no tiene validez fiscal: todavía '.
            'no está cargado el certificado de ARCA.';
    }

    /**
     * @return HasMany<CobroImputacion, $this>
     */
    public function imputaciones(): HasMany
    {
        return $this->hasMany(CobroImputacion::class);
    }

    /**
     * Lo que todavía se debe de este comprobante.
     *
     * Se calcula sumando lo imputado y no se guarda aparte: un contador de
     * «pagado» que se mantiene a mano se desincroniza el día que alguien
     * borre o corrija un recibo, y entonces la cuenta corriente miente sin
     * que nada lo indique.
     */
    public function saldo(): Monto
    {
        $cobrado = Monto::centavosDe(
            (int) $this->imputaciones()->sum('importe'),
            Moneda::from($this->moneda ?? 'ARS'),
        );

        return $this->totalMonto()->menos($cobrado);
    }

    public function estaCancelado(): bool
    {
        return ! $this->saldo()->esPositivo();
    }

    /**
     * Los importes, leídos como Monto.
     *
     * Son métodos y no accesores encima de las columnas a propósito. Un
     * accesor que devuelve un objeto sobre una columna hace que
     * `toArray()` entregue ese objeto, y la pantalla que guarda el
     * registro en el estado de Livewire --que solo serializa tipos
     * simples-- tira 500 con toda la suite en verde.
     */
    public function netoMonto(): Monto
    {
        return $this->importe('neto');
    }

    public function ivaMonto(): Monto
    {
        return $this->importe('iva');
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
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function emitidos(Builder $query): void
    {
        $query->where('estado', 'emitido');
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
            'cae_vence' => 'immutable_date',
            'es_fiscal' => 'boolean',
            'numero' => 'integer',
            'neto' => 'integer',
            'iva' => 'integer',
            'total' => 'integer',
        ];
    }
}
