<?php

namespace App\Filament\Resources\RequestResource\Pages;

use App\Filament\Resources\RequestResource;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;

class CreateRequest extends CreateRecord
{
    protected static string $resource = RequestResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = Filament::auth()->user();

        // Jika manager membuat pengajuan
        if ($user->id_roles == 3) {

            $data['manager_status'] = 'approved';

            $data['manager_approved_by'] = $user?->employe?->id;

            $data['manager_approved_at'] = now();

        } else {

            // selain manager default pending
            $data['manager_status'] = 'pending';
        }

        // HRD selalu pending dulu
        $data['hrd_status'] = 'pending';

        return $data;
    }
}