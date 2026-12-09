<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;

uses(LazilyRefreshDatabase::class);

it('sets a password through a signed link', function () {
    $user = User::factory()->create();

    $this->get(URL::temporarySignedRoute('password.setup', now()->addHour(), ['user' => $user->id]))
        ->assertOk()
        ->assertSee($user->email);

    $this->post(URL::temporarySignedRoute('password.setup.store', now()->addHour(), ['user' => $user->id]), [
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ])->assertRedirect(route('login'));

    expect(Hash::check('new-password-123', $user->refresh()->password))->toBeTrue();
});

it('rejects an unsigned password setup link', function () {
    $user = User::factory()->create();

    $this->get(route('password.setup', ['user' => $user->id]))->assertForbidden();
});
