<?php

namespace App\Models\Comercial;

use App\Dominio\Comercial\EstadoOportunidad;
use App\Dominio\Comercial\OrigenDeLaConsulta;
use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Models\Terceros\Tercero;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Una consulta del sitio convertida en algo que se trabaja.
 *
 * @property-read int $id
 * @property OrigenDeLaConsulta $origen
 * @property EstadoOportunidad $estado
 * @property CarbonImmutable $recibida_el
 * @property string|null $meses_recupero
 * @property int|null $equipos
 * @property string|null $modelo
 */
class Oportunidad extends Model
{
    protected $table = 'oportunidades';

    protected $fillable = [
        'tercero_id',
        'origen',
        'id_en_el_sitio',
        'estado',
        'nombre',
        'email',
        'telefono',
        'mensaje',
        'producto_interes',
        'idioma',
        'recibida_el',
        'modelo',
        'equipos',
        'moneda',
        'ahorro_mensual',
        'ahorro_anual',
        'meses_recupero',
        'horas_liberadas',
        'asignada_a',
        'notas',
        'cerrada_el',
    ];

    /**
     * @return BelongsTo<Tercero, $this>
     */
    public function tercero(): BelongsTo
    {
        return $this->belongsTo(Tercero::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function asignadaA(): BelongsTo
    {
        return $this->belongsTo(User::class, 'asignada_a');
    }

    public function ahorroMensual(): ?Monto
    {
        return $this->ahorro_mensual === null
            ? null
            : Monto::centavosDe((int) $this->ahorro_mensual, $this->monedaDelRoi());
    }

    public function ahorroAnual(): ?Monto
    {
        return $this->ahorro_anual === null
            ? null
            : Monto::centavosDe((int) $this->ahorro_anual, $this->monedaDelRoi());
    }

    public function monedaDelRoi(): Moneda
    {
        return Moneda::from($this->moneda ?? Moneda::Ars->value);
    }

    public function traeCalculoDeRoi(): bool
    {
        return $this->ahorro_mensual !== null;
    }

    /**
     * Con qué número conviene abrir la conversación.
     */
    public function elGancho(): ?string
    {
        if (! $this->traeCalculoDeRoi()) {
            return null;
        }

        $texto = 'Calculó un ahorro de '.$this->ahorroMensual()->conMoneda().' por mes';

        if ($this->equipos !== null && $this->equipos > 1) {
            $texto .= ' con '.$this->equipos.' equipos';
        }

        return $this->meses_recupero === null
            ? $texto.'.'
            : $texto.', con recupero en '.$this->meses_recupero.' meses.';
    }

    public function escrito(): string
    {
        return 'Consulta '.$this->id.' — '.$this->nombre;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'origen' => OrigenDeLaConsulta::class,
            'estado' => EstadoOportunidad::class,
            'recibida_el' => 'immutable_datetime',
            'cerrada_el' => 'immutable_datetime',
            'id_en_el_sitio' => 'integer',
            'equipos' => 'integer',
        ];
    }
}
