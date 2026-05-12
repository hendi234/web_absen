<?php

namespace App\Filament\Resources\ManagerApprovalResource\Pages;

use App\Filament\Resources\ManagerApprovalResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditManagerApproval extends EditRecord
{
    protected static string $resource = ManagerApprovalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
