<?php

namespace App\Filament\Resources\DivisionResource\Pages;

use App\Filament\Resources\DivisionResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Filament\Notifications\Notification;

class EditDivision extends EditRecord
{
    protected static string $resource = DivisionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function ($record, $action) {
                    $jumlah = $record->employes()->count();

                    if ($jumlah > 0) {
                        Notification::make()
                            ->title('Gagal Hapus Divisi')
                            ->danger()
                            ->body("Divisi '{$record->name}' masih digunakan oleh {$jumlah} karyawan. Hapus dibatalkan.")
                            ->send();

                        $action->cancel(); // batalkan delete tanpa error
                    }
                }),
        ];
    }
}
