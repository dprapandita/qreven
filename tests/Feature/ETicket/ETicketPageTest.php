<?php

use App\Enums\TicketStatus;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketOrder;
use App\Models\TicketType;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(LazilyRefreshDatabase::class);

it('shows the private e-ticket page for a paid order', function () {
    $event = Event::factory()->published()->create([
        'nama_event' => 'Event Acme',
        'subdomain' => fake()->unique()->slug(2),
    ]);
    $ticketType = TicketType::factory()->for($event)->create([
        'nama_tiket' => 'Tiket Reguler',
    ]);
    $order = TicketOrder::factory()->for($event)->paid()->create([
        'user_id' => null,
        'nama_pembeli' => 'Tamu Acme',
        'email_pembeli' => 'tamu@example.com',
    ]);
    $token = 'token-'.fake()->unique()->uuid();
    $ticket = Ticket::factory()
        ->for($order, 'ticketOrder')
        ->for($ticketType)
        ->create(['token_hash' => hash('sha256', $token)]);

    $this->get('http://'.$event->subdomain.'.localhost/tiket/'.$token)
        ->assertOk()
        ->assertSee('Event Acme')
        ->assertSee('Tiket Reguler')
        ->assertSee('Tamu Acme')
        ->assertSee($ticket->kode_tiket)
        ->assertSee('Scan QR di pintu');
});

it('returns 404 for an unknown token', function () {
    $event = Event::factory()->published()->create([
        'subdomain' => fake()->unique()->slug(2),
    ]);
    $order = TicketOrder::factory()->for($event)->paid()->create([
        'user_id' => null,
        'nama_pembeli' => 'Tamu Acme',
    ]);
    Ticket::factory()->for($order, 'ticketOrder')->create([
        'token_hash' => hash('sha256', 'token-benar'),
    ]);

    $this->get('http://'.$event->subdomain.'.localhost/tiket/token-salah')
        ->assertNotFound();
});

it('returns 404 when the token belongs to another event', function () {
    $eventA = Event::factory()->published()->create([
        'subdomain' => fake()->unique()->slug(2),
    ]);
    $eventB = Event::factory()->published()->create([
        'subdomain' => fake()->unique()->slug(2),
    ]);
    $order = TicketOrder::factory()->for($eventB)->paid()->create([
        'user_id' => null,
        'nama_pembeli' => 'Tamu Acme',
    ]);
    Ticket::factory()->for($order, 'ticketOrder')->create([
        'token_hash' => hash('sha256', 'token-event-b'),
    ]);

    $this->get('http://'.$eventA->subdomain.'.localhost/tiket/token-event-b')
        ->assertNotFound();
});

it('returns 404 when the order is not paid', function () {
    $event = Event::factory()->published()->create([
        'subdomain' => fake()->unique()->slug(2),
    ]);
    $order = TicketOrder::factory()->for($event)->create([
        'user_id' => null,
        'nama_pembeli' => 'Tamu Acme',
    ]);
    Ticket::factory()->for($order, 'ticketOrder')->create([
        'token_hash' => hash('sha256', 'token-belum-bayar'),
    ]);

    $this->get('http://'.$event->subdomain.'.localhost/tiket/token-belum-bayar')
        ->assertNotFound();
});

it('returns 404 when the ticket is cancelled', function () {
    $event = Event::factory()->published()->create([
        'subdomain' => fake()->unique()->slug(2),
    ]);
    $order = TicketOrder::factory()->for($event)->paid()->create([
        'user_id' => null,
        'nama_pembeli' => 'Tamu Acme',
    ]);
    Ticket::factory()->for($order, 'ticketOrder')->create([
        'status' => TicketStatus::Cancelled,
        'token_hash' => hash('sha256', 'token-dibatalkan'),
    ]);

    $this->get('http://'.$event->subdomain.'.localhost/tiket/token-dibatalkan')
        ->assertNotFound();
});

it('throttles public self check-in requests', function () {
    $route = Route::getRoutes()->getByName('event.eticket.checkin');

    expect($route->gatherMiddleware())->toContain('throttle:30,1');
});
