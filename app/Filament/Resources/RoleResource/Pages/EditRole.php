<?php

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->label('Hapus Permanen')
                ->before(function ($record, Actions\DeleteAction $action) {
                    if ($record->users()->count() > 0) {
                        Notification::make()
                            ->title('Gagal Hapus')
                            ->danger()
                            ->body("Role ini masih digunakan oleh user.")
                            ->send();
                        $action->cancel();
                    }
                })
                ->using(fn ($record) => $record->forceDelete()), // Paksa hapus dari DB
        ];
    }
}