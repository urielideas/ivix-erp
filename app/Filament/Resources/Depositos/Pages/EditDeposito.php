<?php

namespace App\Filament\Resources\Depositos\Pages;

use App\Filament\Resources\Depositos\DepositoResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDeposito extends EditRecord
{
    protected static string $resource = DepositoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
