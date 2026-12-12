<?php

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

function platformSuperAdmin(): User
{
    $user = User::factory()->create();
    $user->forceFill(['is_super_admin' => true])->save();

    return $user;
}

it('suspends a regular user and records the reason in the audit log', function () {
    $admin = platformSuperAdmin();
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('platform.users.suspend', $user), [
            'reason' => 'Pelanggaran aturan platform',
        ])
        ->assertRedirect();

    expect($user->fresh()->isActive())->toBeFalse()
        ->and($user->fresh()->suspension_reason)->toBe('Pelanggaran aturan platform');

    $this->assertDatabaseHas('audit_logs', [
        'actor_id' => $admin->id,
        'action' => 'user.suspended',
        'subject_type' => 'User',
        'subject_id' => $user->id,
        'reason' => 'Pelanggaran aturan platform',
    ]);

    $this->post(route('platform.users.restore', $user))
        ->assertRedirect();

    expect($user->fresh()->isActive())->toBeTrue();
    $this->assertDatabaseHas('audit_logs', [
        'actor_id' => $admin->id,
        'action' => 'user.restored',
        'subject_id' => $user->id,
    ]);
});

it('does not allow regular users to suspend accounts', function () {
    $user = User::factory()->create();
    $target = User::factory()->create();

    $this->actingAs($user)
        ->post(route('platform.users.suspend', $target), [
            'reason' => 'Pelanggaran aturan platform',
        ])
        ->assertForbidden();

    expect($target->fresh()->isActive())->toBeTrue();
});

it('prevents suspending super admins from the platform dashboard', function () {
    $admin = platformSuperAdmin();
    $anotherAdmin = platformSuperAdmin();

    $this->actingAs($admin)
        ->post(route('platform.users.suspend', $anotherAdmin), [
            'reason' => 'Pelanggaran aturan platform',
        ])
        ->assertUnprocessable();

    expect($anotherAdmin->fresh()->isActive())->toBeTrue();
});

it('rejects login for a suspended account', function () {
    $user = User::factory()->create([
        'email' => 'suspended@example.com',
        'password' => 'secret123',
        'is_active' => false,
    ]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secret123',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('ends an existing session after the account is suspended', function () {
    $user = User::factory()->create(['is_active' => false]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('suspends an event public page until a super admin restores it', function () {
    $admin = platformSuperAdmin();
    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->published()->create([
        'subdomain' => 'suspend-me',
    ]);

    $this->actingAs($admin)
        ->post(route('platform.events.suspend', $event), [
            'reason' => 'Event melanggar kebijakan',
        ])
        ->assertRedirect();

    $this->actingAs($owner)
        ->get('http://suspend-me.localhost/')
        ->assertNotFound();

    expect($event->fresh()->is_suspended)->toBeTrue();

    $this->actingAs($admin)
        ->post(route('platform.events.restore', $event))
        ->assertRedirect();

    $this->get('http://suspend-me.localhost/')->assertOk();

    expect($event->fresh()->is_suspended)->toBeFalse();
    expect(AuditLog::query()->where('subject_id', $event->id)->count())->toBe(2);
});

it('requires a meaningful reason before suspending an event', function () {
    $admin = platformSuperAdmin();
    $event = Event::factory()->published()->create();

    $this->actingAs($admin)
        ->post(route('platform.events.suspend', $event), [
            'reason' => 'bad',
        ])
        ->assertSessionHasErrors('reason');

    expect($event->fresh()->is_suspended)->toBeFalse();
});
