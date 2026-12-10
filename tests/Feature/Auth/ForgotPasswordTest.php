<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

uses(LazilyRefreshDatabase::class);

it('shows the forgot password link and form', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Lupa kata sandi?');

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('Kirim tautan pemulihan');
});

it('sends a reset notification to a registered user', function () {
    Notification::fake();

    $user = User::factory()->create([
        'email' => 'budi@example.com',
    ]);

    $this->post(route('password.email'), [
        'email' => $user->email,
    ])
        ->assertRedirect()
        ->assertSessionHas('status');

    Notification::assertSentTo($user, ResetPassword::class);
});

it('does not reveal whether an email is registered', function () {
    Notification::fake();

    $this->post(route('password.email'), [
        'email' => 'unknown@example.com',
    ])
        ->assertRedirect()
        ->assertSessionHas('status');

    Notification::assertNothingSent();
});

it('rejects an invalid email on reset link request', function () {
    $this->post(route('password.email'), [
        'email' => 'not-an-email',
    ])
        ->assertSessionHasErrors('email');
});

it('resets a password using a valid reset token', function () {
    $user = User::factory()->create([
        'email' => 'budi@example.com',
        'password' => 'old-password',
    ]);

    $token = Password::createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ])
        ->assertRedirect(route('login'))
        ->assertSessionHas('status');

    expect(Hash::check('new-password-123', $user->refresh()->password))->toBeTrue();
});

it('rejects a password without confirmation', function () {
    $user = User::factory()->create();
    $token = Password::createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'new-password-123',
        'password_confirmation' => 'different-password',
    ])
        ->assertSessionHasErrors('password');

    expect(Hash::check('new-password-123', $user->refresh()->password))->toBeFalse();
});
