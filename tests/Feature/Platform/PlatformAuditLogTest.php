<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('shows moderation audit records to super admins', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_super_admin' => true])->save();

    AuditLog::query()->create([
        'actor_id' => $admin->id,
        'action' => 'user.suspended',
        'subject_type' => 'User',
        'subject_id' => 'user-123',
        'reason' => 'Pelanggaran kebijakan platform',
        'old_values' => ['is_active' => true],
        'new_values' => ['is_active' => false],
        'created_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('platform.audit-logs.index'))
        ->assertOk()
        ->assertSee('user.suspended')
        ->assertSee('Pelanggaran kebijakan platform')
        ->assertSee('Lihat perubahan');
});

it('denies audit log access to regular users', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('platform.audit-logs.index'))
        ->assertForbidden();
});
