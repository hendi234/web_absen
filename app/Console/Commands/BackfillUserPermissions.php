<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class BackfillUserPermissions extends Command
{
    protected $signature = 'users:backfill-permissions {--dry-run : Hanya tampilkan perubahan tanpa menyimpan}';

    protected $description = 'Isi kolom users.permissions yang masih kosong dengan preset sesuai role (Admin/Management/Finance), '
        . 'agar tetap punya akses setelah hasPermission() menjadi fail-closed.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $updated = 0;
        $skipped = 0;
        $unknown = [];

        User::query()->orderBy('id')->each(function (User $user) use ($dryRun, &$updated, &$skipped, &$unknown) {
            $roleId = $user->roleId();
            $preset = User::defaultModulePermissionsForRoleId($roleId);

            if (!$user->hasEmptyPermissions()) {
                $skipped++;
                return;
            }

            if (empty($preset)) {
                // Super Admin / Atasan / Karyawan tidak butuh permission modul.
                $known = array_merge(
                    User::ROLE_SUPERADMIN_IDS,
                    User::ROLE_ATASAN_IDS,
                    User::ROLE_KARYAWAN_IDS
                );
                if (!in_array($roleId, $known, true)) {
                    $unknown[] = "user #{$user->id} ({$user->name}) role_id={$roleId}";
                }
                $skipped++;
                return;
            }

            $this->line(($dryRun ? '[DRY-RUN] ' : '') . "user #{$user->id} {$user->name} (role {$roleId}) => "
                . implode(',', array_keys(array_filter($preset))));

            if (!$dryRun) {
                // Pakai query langsung agar tidak memicu event/updated_by lain.
                User::whereKey($user->id)->update(['permissions' => json_encode($preset)]);
            }
            $updated++;
        });

        $this->info(($dryRun ? '[DRY-RUN] ' : '') . "Selesai. Diisi: {$updated}, dilewati: {$skipped}.");

        if (!empty($unknown)) {
            $this->warn('User dengan role TIDAK DIKENAL (tidak bisa login/akses dashboard):');
            foreach ($unknown as $line) {
                $this->warn(' - ' . $line);
            }
        }

        return self::SUCCESS;
    }
}
