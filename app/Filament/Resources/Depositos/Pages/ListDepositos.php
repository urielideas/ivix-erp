<?php

namespace App\Filament\Resources\Depositos\Pages;

use App\Filament\Resources\Depositos\DepositoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDepositos extends ListRecords
{
    protected static string $resource = DepositoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
