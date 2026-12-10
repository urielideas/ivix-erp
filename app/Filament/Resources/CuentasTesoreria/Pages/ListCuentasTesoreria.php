<?php

namespace App\Filament\Resources\CuentasTesoreria\Pages;

use App\Filament\Resources\CuentasTesoreria\CuentaTesoreriaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListCuentasTesoreria extends ListRecords
{
    protected static string $resource = CuentaTesoreriaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nueva cuenta')];
    }
}
