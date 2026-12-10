<?php

namespace App\Filament\Resources\Pagos\Pages;

use App\Filament\Resources\Pagos\PagoResource;
use App\Models\Tesoreria\Pago;
use Filament\Resources\Pages\ViewRecord;

class VerPago extends ViewRecord
{
    protected static string $resource = PagoResource::class;

    protected string $view = 'filament.resources.pagos.ver';

    public function getTitle(): string
    {
        /** @var Pago $pago */
        $pago = $this->record;

        return $pago->escrito();
    }

    public function getSubheading(): string
    {
        /** @var Pago $pago */
        $pago = $this->record;

        return $pago->tercero->razon_social.' — '.$pago->fecha->format('d/m/Y');
    }
}
