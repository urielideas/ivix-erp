<?php

namespace App\Models\Tesoreria;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Models\Contabilidad\Asiento;
use App\Models\Terceros\Tercero;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Una orden de pago a un proveedor.
 *
 * @property-read int $id
 * @property int $numero
 * @property int $entregado
 * @property int $retenido
 * @property int $imputado
 * @property CarbonImmutable $fecha
 */
class Pago extends Model
{
    protected $table = 'pagos';

    protected $fillable = [
        'numero',
        'tercero_id',
        'fecha',
        'moneda',
        'entregado',
        'retenido',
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
     * @return HasMany<PagoSalida, $this>
     */
    public function salidas(): HasMany
    {
        return $this->hasMany(PagoSalida::class);
    }

    /**
     * @return HasMany<PagoImputacion, $this>
     */
    public function imputaciones(): HasMany
    {
        return $this->hasMany(PagoImputacion::class);
    }

    /**
     * @return HasMany<PagoRetencion, $this>
     */
    public function retenciones(): HasMany
    {
        return $this->hasMany(PagoRetencion::class);
    }

    public function escrito(): string
    {
        return sprintf('Orden de pago %08d', $this->numero);
    }

    public function entregadoMonto(): Monto
    {
        return $this->importe('entregado');
    }

    public function retenidoMonto(): Monto
    {
        return $this->importe('retenido');
    }

    public function imputadoMonto(): Monto
    {
        return $this->importe('imputado');
    }

    /**
     * Lo que se pagó de más y todavía no tiene factura contra la cual ir.
     */
    public function anticipoMonto(): Monto
    {
        return $this->entregadoMonto()->mas($this->retenidoMonto())->menos($this->imputadoMonto());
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
            'fecha' => 'immutable_date',
            'numero' => 'integer',
            'entregado' => 'integer',
            'retenido' => 'integer',
            'imputado' => 'integer',
        ];
    }
}
