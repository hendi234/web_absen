<?php

namespace App\Filament\Resources\HrdApprovalResource\Pages;

use App\Filament\Resources\HrdApprovalResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditHrdApproval extends EditRecord
{
    protected static string $resource = HrdApprovalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
