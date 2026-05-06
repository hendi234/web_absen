<?php

namespace App\Filament\Resources\CabangResource\Pages;

use App\Filament\Resources\CabangResource;
use Filament\Resources\Pages\EditRecord;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use App\Models\Employe;

class EditCabang extends EditRecord
{
    protected static string $resource = CabangResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->before(function ($record, $action) {
                    $jumlah = Employe::where('cabang_id', $record->id)->count();

                    if ($jumlah > 0) {
                        Notification::make()
                            ->title('Gagal Hapus Cabang')
                            ->danger()
                            ->body("Cabang '{$record->name}' masih digunakan oleh {$jumlah} karyawan. Hapus dibatalkan.")
                            ->send();

                        // Batalkan delete supaya tidak error
                        $action->cancel();
                    }
                }),
        ];
    }
}
