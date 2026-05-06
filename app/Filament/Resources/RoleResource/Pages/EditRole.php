<?php

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use App\Models\User;
use Filament\Notifications\Notification;

class EditRole extends EditRecord
{
    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        $actions = [
            Actions\RestoreAction::make(),
            Actions\ForceDeleteAction::make(),
        ];

        // Tambahkan DeleteAction dengan before check
        $actions[] = Actions\DeleteAction::make()
            ->before(function ($record, $action) {
                $jumlah = $record->users()->count();
                if ($jumlah > 0) {
                    Notification::make()
                        ->title('Gagal Hapus Role')
                        ->danger()
                        ->body("Role '{$record->name}' masih digunakan oleh {$jumlah} user. Hapus dibatalkan.")
                        ->send();
                    $action->cancel();
                }
            });

        return $actions;
    }
}
