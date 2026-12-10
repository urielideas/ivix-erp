<?php

namespace App\Models\Terceros;

use App\Dominio\Comun\Moneda;
use App\Dominio\Comun\Monto;
use App\Dominio\Terceros\CondicionIibb;
use App\Dominio\Terceros\CondicionIva;
use App\Dominio\Terceros\Cuit;
use App\Dominio\Terceros\Excepciones\CuitInvalido;
use App\Dominio\Terceros\RolTercero;
use App\Dominio\Terceros\TipoDocumento;
use App\Dominio\Terceros\TipoDomicilio;
use App\Models\Compras\FacturaCompra;
use App\Models\Ventas\Comprobante;
use Database\Factories\Terceros\TerceroFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un cliente, un proveedor, un empleado o un transportista.
 *
 * Es una sola entidad con roles, no cuatro tablas: el mismo CUIT puede
 * comprarnos y vendernos, y queremos verlo una sola vez.
 */
class Tercero extends Model
{
    /** @use HasFactory<TerceroFactory> */
    use HasFactory;

    protected $table = 'terceros';

    protected $fillable = [
        'codigo',
        'razon_social',
        'nombre_fantasia',
        'tipo_documento',
        'numero_documento',
        'condicion_iva',
        'condicion_iibb',
        'numero_iibb',
        'es_agente_retencion',
        'es_agente_percepcion',
        'activo',
        'notas',
    ];

    protected $attributes = [
        'activo' => true,
        'es_agente_retencion' => false,
        'es_agente_percepcion' => false,
    ];

    /**
     * @return HasMany<TerceroRol, $this>
     */
    public function roles(): HasMany
    {
        return $this->hasMany(TerceroRol::class);
    }

    /**
     * @return HasMany<Domicilio, $this>
     */
    public function domicilios(): HasMany
    {
        return $this->hasMany(Domicilio::class);
    }

    /**
     * @return HasMany<Contacto, $this>
     */
    public function contactos(): HasMany
    {
        return $this->hasMany(Contacto::class);
    }

    /**
     * El domicilio que va en la factura.
     *
     * El legal es el que corresponde; si no se cargó, vale el comercial. Sin
     * ninguno de los dos el comprobante saldría sin domicilio, y ARCA lo
     * rechaza, así que el que llama tiene que contemplar el null.
     */
    public function domicilioParaFacturar(): ?Domicilio
    {
        return $this->domicilios->first(
            fn (Domicilio $d): bool => $d->tipo === TipoDomicilio::Legal,
        ) ?? $this->domicilios->first(
            fn (Domicilio $d): bool => $d->tipo === TipoDomicilio::Comercial,
        );
    }

    public function tieneRol(RolTercero $rol): bool
    {
        return $this->roles->contains(
            fn (TerceroRol $suyo): bool => $suyo->rol === $rol && $suyo->activo,
        );
    }

    public function rol(RolTercero $rol): ?TerceroRol
    {
        return $this->roles->first(fn (TerceroRol $suyo): bool => $suyo->rol === $rol);
    }

    /**
     * El CUIT como objeto de valor, o null si el tercero no tiene uno.
     *
     * Un consumidor final puede estar identificado solo con el DNI, y en ese
     * caso no hay CUIT que devolver.
     */
    public function cuit(): ?Cuit
    {
        if (! $this->tipoDocumento()->llevaVerificador() || $this->numero_documento === null) {
            return null;
        }

        try {
            return Cuit::de($this->numero_documento);
        } catch (CuitInvalido) {
            return null;
        }
    }

    public function tipoDocumento(): TipoDocumento
    {
        return TipoDocumento::from($this->tipo_documento);
    }

    /**
     * Cómo se lo nombra en pantalla: el nombre de fantasía si lo tiene.
     */
    public function nombre(): string
    {
        return $this->nombre_fantasia ?? $this->razon_social;
    }

    /**
     * El documento como se escribe: `30-71234567-1` o `28.123.456`.
     */
    public function documentoEscrito(): ?string
    {
        if ($this->numero_documento === null) {
            return null;
        }

        if (($cuit = $this->cuit()) !== null) {
            return $cuit->escrito();
        }

        // Solo se separa en miles lo que es un número. El identificador fiscal
        // de un proveedor del exterior puede tener letras, y casteándolo se
        // convertía en cero: el documento desaparecía de la pantalla, del
        // remito y de la orden de compra.
        return ctype_digit($this->numero_documento)
            ? number_format((float) $this->numero_documento, 0, ',', '.')
            : $this->numero_documento;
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
    protected function conRol(Builder $query, RolTercero $rol): void
    {
        $query->whereHas(
            'roles',
            fn (Builder $roles) => $roles->where('rol', $rol->value)->where('activo', true),
        );
    }

    /**
     * @return HasMany<Comprobante, $this>
     */
    public function comprobantes(): HasMany
    {
        return $this->hasMany(Comprobante::class);
    }

    /**
     * Cuánto debe este cliente: la suma de lo que no pagó.
     *
     * Es la pregunta por la que existe la cuenta corriente, así que la
     * respuesta se calcula de los comprobantes y los recibos, no de un
     * saldo guardado que puede quedar viejo.
     */
    /**
     * Lo que IVIX le debe a este proveedor.
     *
     * Es el otro lado de deuda(): un tercero puede ser cliente y proveedor
     * a la vez, y las dos cuentas no se compensan solas.
     */
    public function loQueSeLeDebe(): Monto
    {
        $deuda = Monto::cero(Moneda::Ars);

        foreach ($this->facturasDeCompra()->with('imputaciones')->get() as $factura) {
            $saldo = $factura->saldo();

            if ($saldo->esPositivo()) {
                $deuda = $deuda->mas($saldo);
            }
        }

        return $deuda;
    }

    /**
     * @return HasMany<FacturaCompra, $this>
     */
    public function facturasDeCompra(): HasMany
    {
        return $this->hasMany(FacturaCompra::class);
    }

    public function deuda(): Monto
    {
        $deuda = Monto::cero(Moneda::Ars);

        foreach ($this->comprobantes()->with('imputaciones')->get() as $comprobante) {
            $saldo = $comprobante->saldo();

            if ($saldo->esPositivo()) {
                $deuda = $deuda->mas($saldo);
            }
        }

        return $deuda;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'condicion_iva' => CondicionIva::class,
            'condicion_iibb' => CondicionIibb::class,
            'activo' => 'boolean',
            'es_agente_retencion' => 'boolean',
            'es_agente_percepcion' => 'boolean',
        ];
    }
}
