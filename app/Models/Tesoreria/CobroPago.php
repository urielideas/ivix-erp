<?php

namespace App\Models\Tesoreria;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Tesoreria\MedioDePago;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read int $id
 * @property MedioDePago $medio
 * @property int $importe
 */
class CobroPago extends Model
{
    protected $table = 'cobro_pagos';

    protected $fillable = [
        'cobro_id',
        'cuenta_tesoreria_id',
        'medio',
        'importe',
        'referencia',
        'acreditacion',
    ];

    /**
     * @return BelongsTo<Cobro, $this>
     */
    public function cobro(): BelongsTo
    {
        return $this->belongsTo(Cobro::class);
    }

    /**
     * @return BelongsTo<CuentaTesoreria, $this>
     */
    public function cuenta(): BelongsTo
    {
        return $this->belongsTo(CuentaTesoreria::class, 'cuenta_tesoreria_id');
    }

    public function importeMonto(): Monto
    {
        return Monto::centavosDe($this->importe, Moneda::Ars);
    }

    public function escrito(): string
    {
        $escrito = $this->medio->etiqueta().' '.$this->importeMonto()->escrito();

        return $this->referencia === null ? $escrito : $escrito.' ('.$this->referencia.')';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'medio' => MedioDePago::class,
            'importe' => 'integer',
            'acreditacion' => 'immutable_date',
        ];
    }
}
