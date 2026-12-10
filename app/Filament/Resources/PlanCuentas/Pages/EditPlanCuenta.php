<?php

namespace App\Filament\Resources\PlanCuentas\Pages;

use App\Filament\Resources\PlanCuentas\PlanCuentaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPlanCuenta extends EditRecord
{
    protected static string $resource = PlanCuentaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
