<?php

namespace App\Filament\Resources\Cobros\Pages;

use App\Filament\Resources\Cobros\CobroResource;
use App\Models\Tesoreria\Cobro;
use Filament\Resources\Pages\ViewRecord;

class VerCobro extends ViewRecord
{
    protected static string $resource = CobroResource::class;

    protected string $view = 'filament.resources.cobros.ver';

    public function getTitle(): string
    {
        /** @var Cobro $cobro */
        $cobro = $this->record;

        return $cobro->escrito();
    }

    public function getSubheading(): string
    {
        /** @var Cobro $cobro */
        $cobro = $this->record;

        return $cobro->tercero->razon_social.' — '.$cobro->fecha->format('d/m/Y');
    }
}
