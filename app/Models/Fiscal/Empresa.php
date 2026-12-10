<?php

namespace App\Models\Fiscal;

use App\Dominio\Fiscal\EntornoArca;
use App\Dominio\Terceros\CondicionIibb;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Terceros\Cuit;
use App\Dominio\Terceros\Provincia;
use Database\Factories\Fiscal\EmpresaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * La empresa que emite los comprobantes: IVIX.
 *
 * Es una sola fila. Está en una tabla y no en un archivo de configuración
 * porque sus datos cambian (un domicilio, un punto de venta nuevo) y esos
 * cambios tienen que quedar fechados.
 */
class Empresa extends Model
{
    /** @use HasFactory<EmpresaFactory> */
    use HasFactory;

    protected $table = 'empresa';

    protected $fillable = [
        'razon_social',
        'nombre_fantasia',
        'cuit',
        'condicion_iva',
        'condicion_iibb',
        'numero_iibb',
        'inicio_actividades',
        'calle',
        'numero',
        'piso',
        'localidad',
        'provincia',
        'codigo_postal',
        'email',
        'telefono',
        'web',
        'entorno_arca',
    ];

    /**
     * La empresa del sistema. Si no está cargada, no hay nada que facturar.
     */
    public static function actual(): ?self
    {
        return self::query()->orderBy('id')->first();
    }

    /**
     * @return HasMany<PuntoVenta, $this>
     */
    public function puntosVenta(): HasMany
    {
        return $this->hasMany(PuntoVenta::class);
    }

    /**
     * @return HasMany<CertificadoArca, $this>
     */
    public function certificados(): HasMany
    {
        return $this->hasMany(CertificadoArca::class);
    }

    public function cuit(): Cuit
    {
        return Cuit::de($this->cuit);
    }

    public function certificadoVigente(?EntornoArca $entorno = null): ?CertificadoArca
    {
        return $this->certificados()
            ->where('entorno', ($entorno ?? $this->entorno_arca)->value)
            ->where('activo', true)
            ->get()
            ->first(fn (CertificadoArca $c): bool => $c->estaVigente());
    }

    /**
     * Si el sistema puede emitir comprobantes con validez fiscal.
     *
     * Hacen falta las tres cosas: estar apuntando a producción, tener un
     * certificado vigente y tener al menos un punto de venta electrónico
     * habilitado. Falta cualquiera y lo que se emita es una prueba.
     */
    public function puedeFacturarEnFirme(): bool
    {
        return $this->entorno_arca->esFiscal()
            && $this->certificadoVigente() !== null
            && $this->puntosVenta()
                ->where('activo', true)
                ->where('modalidad', 'electronico')
                ->exists();
    }

    /**
     * Qué le falta para poder facturar de verdad, en castellano.
     *
     * @return list<string>
     */
    public function loQueFaltaParaFacturar(): array
    {
        $falta = [];

        if (! $this->entorno_arca->esFiscal()) {
            $falta[] = 'El sistema está apuntando a homologación: lo que se emita es de prueba.';
        }

        if ($this->certificadoVigente(EntornoArca::Produccion) === null) {
            $falta[] = 'No hay un certificado de ARCA vigente para producción.';
        }

        if (! $this->puntosVenta()->where('activo', true)->where('modalidad', 'electronico')->exists()) {
            $falta[] = 'No hay ningún punto de venta electrónico habilitado.';
        }

        return $falta;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'condicion_iva' => CondicionIva::class,
            'condicion_iibb' => CondicionIibb::class,
            'provincia' => Provincia::class,
            'entorno_arca' => EntornoArca::class,
            'inicio_actividades' => 'immutable_date',
        ];
    }
}
