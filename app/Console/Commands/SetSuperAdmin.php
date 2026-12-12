<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SetSuperAdmin extends Command
{
    protected $signature = 'users:set-super-admin {email} {--revoke : Remove super administrator access}';

    protected $description = 'Grant or revoke global super administrator access for a user';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('Pengguna tidak ditemukan. Buat akun terlebih dahulu.');

            return self::FAILURE;
        }

        $isRevoking = $this->option('revoke');

        if ($isRevoking && $user->isSuperAdmin()) {
            $remainingSuperAdmins = User::query()
                ->where('is_super_admin', true)
                ->where('id', '!=', $user->id)
                ->count();

            if ($remainingSuperAdmins === 0) {
                $this->error('Role Super Admin terakhir tidak dapat dicabut.');

                return self::FAILURE;
            }
        }

        DB::transaction(function () use ($user, $isRevoking): void {
            $oldIsSuperAdmin = $user->isSuperAdmin();
            $newIsSuperAdmin = ! $isRevoking;

            $user->forceFill(['is_super_admin' => ! $isRevoking])->save();

            AuditLog::query()->create([
                'actor_id' => null,
                'action' => $isRevoking ? 'super_admin.revoked' : 'super_admin.granted',
                'subject_type' => 'User',
                'subject_id' => (string) $user->id,
                'reason' => 'Diubah melalui perintah Artisan.',
                'old_values' => ['is_super_admin' => $oldIsSuperAdmin],
                'new_values' => ['is_super_admin' => $newIsSuperAdmin],
                'created_at' => now(),
            ]);
        });

        $this->info($isRevoking
            ? "Akses Super Admin dicabut dari {$user->email}."
            : "Akses Super Admin diberikan kepada {$user->email}.");

        return self::SUCCESS;
    }
}
