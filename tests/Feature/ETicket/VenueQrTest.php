<?php

use App\Enums\EventRole;
use App\Http\Controllers\VenueQrController;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('returns a signed venue QR as SVG for an authorized owner', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->create();

    $response = $this->actingAs($owner)->get('/check-in/qr?event_id='.$event->id);

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toContain('svg');
    $response->assertSee('<svg', false);
});

it('signs the venue QR payload with the configured TTL', function () {
    $event = Event::factory()->create();
    $earliest = now()->addSeconds(config('events.venue_qr_ttl'))->timestamp;

    $payload = VenueQrController::payload($event);

    $latest = now()->addSeconds(config('events.venue_qr_ttl'))->timestamp;
    [$eventId, $expiresAt, $signature] = explode('|', $payload);

    expect($eventId)->toBe($event->id)
        ->and((int) $expiresAt)->toBeGreaterThanOrEqual($earliest - 2)
        ->and((int) $expiresAt)->toBeLessThanOrEqual($latest + 2)
        ->and($signature)->toBe(hash_hmac('sha256', $event->id.'|'.$expiresAt, config('app.key')));
});

it('forbids a finance member from requesting the venue QR', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->create();
    $finance = User::factory()->create();
    $event->members()->attach($finance->id, ['role' => EventRole::Finance->value]);

    $this->actingAs($finance)->get('/check-in/qr?event_id='.$event->id)
        ->assertForbidden();
});
