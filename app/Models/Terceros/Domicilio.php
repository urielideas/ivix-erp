<?php

namespace App\Models\Terceros;

use App\Dominio\Terceros\Provincia;
use App\Dominio\Terceros\TipoDomicilio;
use Database\Factories\Terceros\DomicilioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Domicilio extends Model
{
    /** @use HasFactory<DomicilioFactory> */
    use HasFactory;

    protected $table = 'domicilios';

    protected $fillable = [
        'tercero_id',
        'tipo',
        'calle',
        'numero',
        'piso',
        'departamento',
        'localidad',
        'provincia',
        'codigo_postal',
        'pais',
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
     * El domicilio en una línea, como va en un comprobante o en un remito.
     */
    public function escrito(): string
    {
        $calle = $this->calle.($this->numero !== null ? ' '.$this->numero : '');

        $partes = [$calle];

        if ($this->piso !== null) {
            $partes[] = $this->departamento !== null
                ? "piso {$this->piso} «{$this->departamento}»"
                : "piso {$this->piso}";
        } elseif ($this->departamento !== null) {
            $partes[] = "depto. {$this->departamento}";
        }

        $partes[] = $this->localidad;

        $provincia = $this->provincia->etiqueta();
        $partes[] = $this->codigo_postal !== null
            ? "{$provincia} ({$this->codigo_postal})"
            : $provincia;

        return implode(', ', $partes);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoDomicilio::class,
            'provincia' => Provincia::class,
        ];
    }
}
