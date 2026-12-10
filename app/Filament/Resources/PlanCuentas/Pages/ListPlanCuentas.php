<?php

namespace App\Filament\Resources\PlanCuentas\Pages;

use App\Filament\Resources\PlanCuentas\PlanCuentaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPlanCuentas extends ListRecords
{
    protected static string $resource = PlanCuentaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
