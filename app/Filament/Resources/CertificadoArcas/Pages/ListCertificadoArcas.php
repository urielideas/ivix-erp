<?php

namespace App\Filament\Resources\CertificadoArcas\Pages;

use App\Filament\Resources\CertificadoArcas\CertificadoArcaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCertificadoArcas extends ListRecords
{
    protected static string $resource = CertificadoArcaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
