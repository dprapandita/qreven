<?php

use App\Enums\EventRole;
use App\Mail\EventInvitationMail;
use App\Mail\PasswordSetupMail;
use App\Models\Event;
use App\Models\EventInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

uses(LazilyRefreshDatabase::class);

/**
 * @return array{0: EventInvitation, 1: string}
 */
function makeInvitation(Event $event, string $email, EventRole $role = EventRole::Administrator, array $overrides = []): array
{
    $token = Str::random(40);

    $invitation = EventInvitation::create(array_merge([
        'event_id' => $event->id,
        'invited_by' => $event->user_id,
        'name' => 'Panitia Baru',
        'email' => mb_strtolower($email),
        'role' => $role->value,
        'token_hash' => EventInvitation::hashToken($token),
        'expires_at' => now()->addHours(24),
    ], $overrides));

    return [$invitation, $token];
}

it('lets the owner create an invitation and sends a hashed single-use link', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->create();

    $response = $this->actingAs($owner)->post(route('invitations.store', $event), [
        'name' => 'Panitia Baru',
        'email' => 'Panitia@Example.com',
        'role' => EventRole::Administrator->value,
    ]);

    $response->assertRedirect(route('members.index', $event))
        ->assertSessionHas('invitation_link');

    $invitation = EventInvitation::query()->firstOrFail();
    $link = session('invitation_link');
    $token = basename(parse_url($link, PHP_URL_PATH));

    expect($invitation->email)->toBe('panitia@example.com')
        ->and($invitation->role)->toBe(EventRole::Administrator)
        ->and($invitation->accepted_at)->toBeNull()
        ->and($invitation->expires_at->isFuture())->toBeTrue()
        ->and($invitation->token_hash)->toBe(EventInvitation::hashToken($token))
        ->and($invitation->token_hash)->not->toBe($token);

    Mail::assertSent(EventInvitationMail::class, fn (EventInvitationMail $mail) => $mail->hasTo('panitia@example.com'));
});

it('forbids non-owners from creating or revoking invitations', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $stranger = User::factory()->create();
    $administrator = User::factory()->create();
    $event = Event::factory()->for($owner)->create();
    $event->members()->attach($administrator->id, ['role' => EventRole::Administrator->value]);
    [$invitation] = makeInvitation($event, 'baru@example.com');

    $this->actingAs($stranger)
        ->post(route('invitations.store', $event), [
            'name' => 'X',
            'email' => 'x@example.com',
            'role' => EventRole::CheckIn->value,
        ])
        ->assertNotFound();

    $this->actingAs($administrator)
        ->post(route('invitations.store', $event), [
            'name' => 'X',
            'email' => 'x@example.com',
            'role' => EventRole::CheckIn->value,
        ])
        ->assertForbidden();

    $this->actingAs($stranger)
        ->post(route('invitations.revoke', [$event, $invitation]))
        ->assertNotFound();

    $this->actingAs($administrator)
        ->post(route('invitations.revoke', [$event, $invitation]))
        ->assertForbidden();

    expect($invitation->refresh()->revoked_at)->toBeNull();
});

it('does not create or consume anything on GET invitation page', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->create();
    [$invitation, $token] = makeInvitation($event, 'belum-ada@example.com');

    $this->get(route('invitations.show', ['token' => $token]))
        ->assertOk()
        ->assertSee($event->nama_event)
        ->assertSee('belum-ada@example.com')
        ->assertSee('Join Team');

    $this->assertDatabaseMissing('users', ['email' => 'belum-ada@example.com']);
    expect($invitation->refresh()->accepted_at)->toBeNull();
});

it('creates an account, assigns the invitation role, and authenticates the recipient', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->create();
    [$invitation, $token] = makeInvitation($event, 'baru@example.com', EventRole::Finance);

    $this->post(route('invitations.accept', ['token' => $token]), [
        'role' => EventRole::Administrator->value,
    ])->assertRedirect(route('events.show', $event));

    $this->assertAuthenticated();

    $user = User::query()->where('email', 'baru@example.com')->firstOrFail();

    expect($user->name)->toBe('Panitia Baru')
        ->and($event->members()->whereKey($user->id)->firstOrFail()->pivot->role)->toBe(EventRole::Finance->value)
        ->and($invitation->refresh()->accepted_at)->not->toBeNull()
        ->and($invitation->accepted_by)->toBe($user->id);

    Mail::assertSent(PasswordSetupMail::class, fn (PasswordSetupMail $mail) => $mail->hasTo('baru@example.com'));
});

it('requires an existing account to authenticate instead of consuming the invitation', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $existing = User::factory()->create(['email' => 'lama@example.com']);
    $event = Event::factory()->for($owner)->create();
    [$invitation, $token] = makeInvitation($event, 'lama@example.com', EventRole::CheckIn);

    $this->post(route('invitations.accept', ['token' => $token]))
        ->assertRedirect(route('login'));

    $this->assertGuest();
    expect($invitation->refresh()->accepted_at)->toBeNull()
        ->and($event->members()->whereKey($existing->id)->exists())->toBeFalse();

    Mail::assertNotSent(PasswordSetupMail::class);

    $this->actingAs($existing)
        ->post(route('invitations.accept', ['token' => $token]))
        ->assertRedirect(route('events.show', $event));

    expect($invitation->refresh()->accepted_at)->not->toBeNull()
        ->and($event->members()->whereKey($existing->id)->firstOrFail()->pivot->role)->toBe(EventRole::CheckIn->value);
});

it('rejects an authenticated account whose email does not match the invitation', function () {
    $owner = User::factory()->create();
    $wrong = User::factory()->create(['email' => 'salah@example.com']);
    $event = Event::factory()->for($owner)->create();
    [$invitation, $token] = makeInvitation($event, 'benar@example.com');

    $this->actingAs($wrong)
        ->post(route('invitations.accept', ['token' => $token]))
        ->assertRedirect(route('invitations.show', ['token' => $token]))
        ->assertSessionHas('error');

    expect($invitation->refresh()->accepted_at)->toBeNull()
        ->and($event->members()->whereKey($wrong->id)->exists())->toBeFalse();
});

it('rejects unknown, expired, revoked, and reused invitations', function (string $state) {
    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->create();
    $user = User::factory()->create(['email' => 'penerima@example.com']);

    $overrides = match ($state) {
        'unknown' => [],
        'expired' => ['expires_at' => now()->subMinute()],
        'revoked' => ['revoked_at' => now()],
        'accepted' => ['accepted_at' => now(), 'accepted_by' => $user->id],
    };

    if ($state === 'unknown') {
        $token = Str::random(40);
    } else {
        [, $token] = makeInvitation($event, 'penerima@example.com', overrides: $overrides);
    }

    $response = $this->actingAs($user)->post(route('invitations.accept', ['token' => $token]));

    if ($state === 'unknown') {
        $response->assertNotFound();
    } else {
        $response->assertRedirect(route('invitations.show', ['token' => $token]))
            ->assertSessionHas('error');
    }

    $this->assertDatabaseMissing('event_user', [
        'event_id' => $event->id,
        'user_id' => $user->id,
    ]);
})->with(['unknown', 'expired', 'revoked', 'accepted']);

it('does not duplicate users or memberships when acceptance repeats', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->create();
    [, $token] = makeInvitation($event, 'sekali@example.com');

    $this->post(route('invitations.accept', ['token' => $token]))
        ->assertRedirect(route('events.show', $event));

    $this->post(route('invitations.accept', ['token' => $token]))
        ->assertRedirect(route('invitations.show', ['token' => $token]))
        ->assertSessionHas('error');

    $user = User::query()->where('email', 'sekali@example.com')->firstOrFail();

    $this->assertDatabaseCount('users', 2);
    expect($event->members()->whereKey($user->id)->count())->toBe(1);
});

it('preserves an existing membership role when a duplicate invitation is accepted', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create(['email' => 'anggota@example.com']);
    $event = Event::factory()->for($owner)->create();
    $event->members()->attach($member->id, ['role' => EventRole::Finance->value]);
    [$invitation, $token] = makeInvitation($event, 'anggota@example.com', EventRole::Administrator);

    $this->actingAs($member)
        ->post(route('invitations.accept', ['token' => $token]))
        ->assertRedirect(route('invitations.show', ['token' => $token]))
        ->assertSessionHas('error');

    expect($event->members()->whereKey($member->id)->firstOrFail()->pivot->role)->toBe(EventRole::Finance->value)
        ->and($invitation->refresh()->accepted_at)->toBeNull();
});

it('does not allow an invitation to be managed through another event', function () {
    $owner = User::factory()->create();
    $eventA = Event::factory()->for($owner)->create();
    $eventB = Event::factory()->for($owner)->create();
    [$invitation] = makeInvitation($eventA, 'cross@example.com');

    $this->actingAs($owner)
        ->post(route('invitations.revoke', [$eventB, $invitation]))
        ->assertNotFound();

    expect($invitation->refresh()->revoked_at)->toBeNull();
});

it('shows invitation statuses and a copyable link on the Team page', function () {
    Mail::fake();
    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->create();

    makeInvitation($event, 'pending@example.com');
    makeInvitation($event, 'accepted@example.com', overrides: ['accepted_at' => now(), 'accepted_by' => $owner->id]);
    makeInvitation($event, 'expired@example.com', overrides: ['expires_at' => now()->subMinute()]);
    makeInvitation($event, 'revoked@example.com', overrides: ['revoked_at' => now()]);

    $this->actingAs($owner)
        ->post(route('invitations.store', $event), [
            'name' => 'Penerima Baru',
            'email' => 'baru@example.com',
            'role' => EventRole::Administrator->value,
        ])
        ->assertRedirect(route('members.index', $event))
        ->assertSessionHas('invitation_link');

    $link = session('invitation_link');

    $this->actingAs($owner)
        ->get(route('members.index', $event))
        ->assertOk()
        ->assertSee('Salin tautan')
        ->assertSee($link)
        ->assertSee('Pending')
        ->assertSee('Accepted')
        ->assertSee('Expired')
        ->assertSee('Revoked');
});
