<?php

use App\Models\AuditLog;
use App\Models\PlatformSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('updates platform branding and support details and records the change', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_super_admin' => true])->save();

    $this->actingAs($admin)
        ->put(route('platform.settings.update'), [
            'platform_name' => 'Festival Hub',
            'support_email' => 'help@example.com',
            'support_url' => 'https://example.com/help',
        ])
        ->assertRedirect(route('platform.settings.edit'))
        ->assertSessionHas('success');

    expect(PlatformSetting::query()->findOrFail(1)->only([
        'platform_name',
        'support_email',
        'support_url',
    ]))->toMatchArray([
        'platform_name' => 'Festival Hub',
        'support_email' => 'help@example.com',
        'support_url' => 'https://example.com/help',
    ]);

    $this->assertDatabaseHas('audit_logs', [
        'actor_id' => $admin->id,
        'action' => 'platform.settings.updated',
        'subject_type' => 'PlatformSetting',
        'subject_id' => '1',
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Festival Hub')
        ->assertSee('help@example.com');

    expect(AuditLog::query()->where('action', 'platform.settings.updated')->exists())->toBeTrue();
});

it('rejects unsafe support URLs and leaves platform settings unchanged', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_super_admin' => true])->save();
    $settings = PlatformSetting::query()->findOrFail(1);

    $this->actingAs($admin)
        ->put(route('platform.settings.update'), [
            'platform_name' => 'Unsafe',
            'support_email' => null,
            'support_url' => 'javascript:alert(1)',
        ])
        ->assertSessionHasErrors('support_url');

    expect($settings->fresh()->platform_name)->toBe('Qreven')
        ->and(AuditLog::query()->where('action', 'platform.settings.updated')->exists())->toBeFalse();
});

it('denies platform setting changes to non-super-admin users', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('platform.settings.update'), [
            'platform_name' => 'Unauthorized',
            'support_email' => null,
            'support_url' => null,
        ])
        ->assertForbidden();

    expect(PlatformSetting::query()->findOrFail(1)->platform_name)->toBe('Qreven');
});
