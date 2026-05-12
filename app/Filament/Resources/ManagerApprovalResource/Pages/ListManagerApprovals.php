<?php

namespace App\Filament\Resources\ManagerApprovalResource\Pages;

use App\Filament\Resources\ManagerApprovalResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListManagerApprovals extends ListRecords
{
    protected static string $resource = ManagerApprovalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
