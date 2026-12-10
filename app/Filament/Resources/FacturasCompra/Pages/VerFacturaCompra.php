<?php

namespace App\Filament\Resources\FacturasCompra\Pages;

use App\Filament\Resources\FacturasCompra\FacturaCompraResource;
use App\Models\Compras\FacturaCompra;
use Filament\Resources\Pages\ViewRecord;

class VerFacturaCompra extends ViewRecord
{
    protected static string $resource = FacturaCompraResource::class;

    protected string $view = 'filament.resources.facturas-compra.ver';

    public function getTitle(): string
    {
        /** @var FacturaCompra $factura */
        $factura = $this->record;

        return $factura->escrito();
    }

    public function getSubheading(): string
    {
        /** @var FacturaCompra $factura */
        $factura = $this->record;

        return $factura->tercero->razon_social.' — '.$factura->fecha->format('d/m/Y');
    }
}
