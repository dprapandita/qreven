<?php

use App\Http\Controllers\VenueQrController;
use App\Mail\TicketLinksMail;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketType;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(LazilyRefreshDatabase::class);

beforeEach(function (): void {
    Mail::fake();

    $this->event = Event::factory()->published()->create([
        'subdomain' => fake()->unique()->slug(2),
    ]);
    $ticketType = TicketType::factory()->for($this->event)->create([
        'harga' => 0,
        'kuota' => 10,
        'capacity' => 10,
    ]);

    $this->post('http://'.$this->event->subdomain.'.localhost/orders/guest', [
        'nama' => 'Tamu Acme',
        'email' => 'tamu@example.com',
        'ticket_type_id' => $ticketType->id,
        'jumlah' => 2,
    ])->assertRedirect();

    Mail::assertSent(TicketLinksMail::class, function (TicketLinksMail $mail): bool {
        $this->links = $mail->links;

        return true;
    });

    $this->tokens = array_map(
        fn (string $link): string => basename((string) parse_url($link, PHP_URL_PATH)),
        $this->links,
    );
});

it('checks in a guest ticket with the venue QR', function () {
    $response = $this->postJson(
        'http://'.$this->event->subdomain.'.localhost/tiket/'.$this->tokens[0].'/checkin',
        ['qr' => VenueQrController::payload($this->event)],
    );

    $response->assertOk()->assertExactJson(['message' => 'Check-in berhasil']);

    $ticket = Ticket::query()->where('token_hash', hash('sha256', $this->tokens[0]))->firstOrFail();
    expect($ticket->checked_in_at)->not->toBeNull();
});

it('rejects a repeated check-in with the used message', function () {
    $this->freezeTime();

    $url = 'http://'.$this->event->subdomain.'.localhost/tiket/'.$this->tokens[0].'/checkin';

    $this->postJson($url, ['qr' => VenueQrController::payload($this->event)])->assertOk();

    $ticket = Ticket::query()->where('token_hash', hash('sha256', $this->tokens[0]))->firstOrFail();
    $usedAt = $ticket->checked_in_at->format('H:i');

    $this->postJson($url, ['qr' => VenueQrController::payload($this->event)])
        ->assertStatus(422)
        ->assertExactJson(['message' => 'Tiket sudah digunakan pukul '.$usedAt]);

    expect($ticket->fresh()->status->value)->toBe('sudah_checkin');
});

it('keeps the second ticket usable after the first one is checked in', function () {
    $url = 'http://'.$this->event->subdomain.'.localhost/tiket/';

    $this->postJson($url.$this->tokens[0].'/checkin', ['qr' => VenueQrController::payload($this->event)])
        ->assertOk();

    $this->postJson($url.$this->tokens[1].'/checkin', ['qr' => VenueQrController::payload($this->event)])
        ->assertOk()
        ->assertExactJson(['message' => 'Check-in berhasil']);

    $ticket = Ticket::query()->where('token_hash', hash('sha256', $this->tokens[1]))->firstOrFail();
    expect($ticket->checked_in_at)->not->toBeNull();
});

it('rejects an expired venue QR', function () {
    $this->freezeTime();
    $expiredPayload = VenueQrController::payload($this->event);
    $this->travel(61)->seconds();

    $this->postJson(
        'http://'.$this->event->subdomain.'.localhost/tiket/'.$this->tokens[1].'/checkin',
        ['qr' => $expiredPayload],
    )
        ->assertStatus(422)
        ->assertExactJson(['message' => 'QR sudah kedaluwarsa. Pindai QR terbaru di layar panitia.']);

    $ticket = Ticket::query()->where('token_hash', hash('sha256', $this->tokens[1]))->firstOrFail();
    expect($ticket->checked_in_at)->toBeNull();
});

it('shows the event and ticket code on the scan page', function () {
    $ticket = Ticket::query()->where('token_hash', hash('sha256', $this->tokens[0]))->firstOrFail();

    $this->get('http://'.$this->event->subdomain.'.localhost/tiket/'.$this->tokens[0].'/scan')
        ->assertOk()
        ->assertSee($this->event->nama_event)
        ->assertSee($ticket->kode_tiket)
        ->assertSee('Gunakan kamera');
});

it('rejects a venue QR issued for another event', function () {
    $otherEvent = Event::factory()->published()->create([
        'subdomain' => fake()->unique()->slug(2),
    ]);

    $this->postJson(
        'http://'.$this->event->subdomain.'.localhost/tiket/'.$this->tokens[0].'/checkin',
        ['qr' => VenueQrController::payload($otherEvent)],
    )
        ->assertStatus(422)
        ->assertExactJson(['message' => 'QR tidak cocok untuk event ini.']);
});
