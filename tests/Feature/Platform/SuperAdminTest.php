<?php

use App\Models\AuditLog;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('denies platform administration to regular authenticated users', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('platform.dashboard'))
        ->assertForbidden();
});

it('redirects guest users to login before showing the platform dashboard', function () {
    $this->get(route('platform.dashboard'))
        ->assertRedirect(route('login'));
});

it('shows platform-wide metrics and event and user lists to super admins', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->forceFill(['is_super_admin' => true])->save();
    $owner = User::factory()->create(['name' => 'Event Owner']);
    $event = Event::factory()->for($owner)->create([
        'nama_event' => 'Festival Global',
        'subdomain' => 'festival-global',
    ]);

    $this->actingAs($superAdmin)
        ->get(route('platform.dashboard'))
        ->assertOk()
        ->assertSee('Festival Global')
        ->assertSee('Event Owner')
        ->assertSee('Total pengguna')
        ->assertSee('Total event')
        ->assertSee('Semua event')
        ->assertDontSee('Event Saya')
        ->assertDontSee('Check-in');
});

it('keeps event and check-in navigation for regular organizers', function () {
    $organizer = User::factory()->create();

    $this->actingAs($organizer)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Event Saya')
        ->assertSee('Check-in')
        ->assertDontSee('Administrasi');
});

it('lets super admins access and manage events owned by other users', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->forceFill(['is_super_admin' => true])->save();
    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->create([
        'nama_event' => 'Event lintas akun',
        'subdomain' => 'event-lintas-akun',
    ]);

    $this->actingAs($superAdmin)
        ->get(route('events.index'))
        ->assertOk()
        ->assertSee('Event lintas akun');

    $this->delete(route('events.destroy', $event))
        ->assertRedirect(route('events.index'));

    expect($event->fresh()->trashed())->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'actor_id' => $superAdmin->id,
        'action' => 'event.deleted',
        'subject_type' => 'Event',
        'subject_id' => $event->id,
    ]);
});

it('does not allow public registration to assign super admin access', function () {
    $this->post(route('register.store'), [
        'name' => 'Escalated User',
        'email' => 'escalated@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'is_super_admin' => true,
    ])->assertRedirect(route('dashboard'));

    expect(User::query()->where('email', 'escalated@example.com')->firstOrFail()->isSuperAdmin())
        ->toBeFalse();
});

it('grants and revokes super admin access through the console command', function () {
    $user = User::factory()->create(['is_super_admin' => false]);
    $anotherSuperAdmin = User::factory()->create();
    $anotherSuperAdmin->forceFill(['is_super_admin' => true])->save();

    $this->artisan('users:set-super-admin', ['email' => $user->email])
        ->assertSuccessful();

    expect($user->fresh()->isSuperAdmin())->toBeTrue();

    $this->artisan('users:set-super-admin', [
        'email' => $user->email,
        '--revoke' => true,
    ])->assertSuccessful();

    expect($user->fresh()->isSuperAdmin())->toBeFalse()
        ->and($anotherSuperAdmin->fresh()->isSuperAdmin())->toBeTrue();

    expect(AuditLog::query()->whereIn('action', [
        'super_admin.granted',
        'super_admin.revoked',
    ])->count())->toBe(2);
});

it('prevents revoking the last super admin', function () {
    $superAdmin = User::factory()->create();
    $superAdmin->forceFill(['is_super_admin' => true])->save();

    $this->artisan('users:set-super-admin', [
        'email' => $superAdmin->email,
        '--revoke' => true,
    ])->assertFailed();

    expect($superAdmin->fresh()->isSuperAdmin())->toBeTrue();
});
