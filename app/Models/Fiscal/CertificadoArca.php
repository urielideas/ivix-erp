<?php

namespace App\Models\Fiscal;

use App\Dominio\Fiscal\EntornoArca;
use Carbon\CarbonImmutable;
use Database\Factories\Fiscal\CertificadoArcaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * El certificado con el que el sistema se identifica ante ARCA.
 *
 * El certificado y su clave privada se guardan cifrados. Quien lea la base de
 * datos no tiene que poder firmar comprobantes a nombre de la empresa.
 */
class CertificadoArca extends Model
{
    /** @use HasFactory<CertificadoArcaFactory> */
    use HasFactory;

    /**
     * Cuántos días antes del vencimiento conviene empezar a avisar.
     *
     * Renovar un certificado ante ARCA no es inmediato, y sin él se corta la
     * facturación.
     */
    public const DIAS_DE_AVISO = 30;

    protected $table = 'certificados_arca';

    protected $fillable = [
        'empresa_id',
        'entorno',
        'certificado',
        'clave_privada',
        'nombre_comun',
        'huella',
        'desde',
        'hasta',
        'activo',
    ];

    protected $attributes = ['activo' => true];

    /**
     * Nunca van a una respuesta JSON ni a un volcado de depuración.
     *
     * @var list<string>
     */
    protected $hidden = ['certificado', 'clave_privada'];

    /**
     * @return BelongsTo<Empresa, $this>
     */
    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function estaVigente(): bool
    {
        $ahora = CarbonImmutable::now();

        return $this->desde !== null
            && $this->hasta !== null
            && $ahora->greaterThanOrEqualTo($this->desde)
            && $ahora->lessThanOrEqualTo($this->hasta);
    }

    /**
     * Cuántos días faltan para que venza. Negativo si ya venció.
     */
    public function diasParaVencer(): int
    {
        return $this->hasta === null
            ? 0
            : (int) CarbonImmutable::now()->startOfDay()->diffInDays($this->hasta->startOfDay(), false);
    }

    public function estaPorVencer(): bool
    {
        return $this->diasParaVencer() <= self::DIAS_DE_AVISO;
    }

    /**
     * Cómo se lo muestra sin revelarlo: la huella alcanza para distinguir dos.
     */
    public function huellaCorta(): string
    {
        return strtoupper(substr((string) $this->huella, 0, 16));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'entorno' => EntornoArca::class,
            'certificado' => 'encrypted',
            'clave_privada' => 'encrypted',
            'desde' => 'immutable_datetime',
            'hasta' => 'immutable_datetime',
            'activo' => 'boolean',
        ];
    }
}
