<?php

namespace App\Filament\Resources\Comprobantes\Pages;

use App\Filament\Resources\Comprobantes\ComprobanteResource;
use App\Models\Ventas\Comprobante;
use Filament\Resources\Pages\ViewRecord;

class VerComprobante extends ViewRecord
{
    protected static string $resource = ComprobanteResource::class;

    protected string $view = 'filament.resources.comprobantes.ver';

    public function getTitle(): string
    {
        /** @var Comprobante $comprobante */
        $comprobante = $this->record;

        return $comprobante->escrito();
    }

    public function getSubheading(): string
    {
        /** @var Comprobante $comprobante */
        $comprobante = $this->record;

        return $comprobante->tercero->razon_social.
            ' — '.$comprobante->fecha->format('d/m/Y');
    }
}
