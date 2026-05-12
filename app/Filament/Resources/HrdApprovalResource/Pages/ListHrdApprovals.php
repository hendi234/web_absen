<?php

namespace App\Filament\Resources\HrdApprovalResource\Pages;

use App\Filament\Resources\HrdApprovalResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListHrdApprovals extends ListRecords
{
    protected static string $resource = HrdApprovalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
