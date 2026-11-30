<?php

use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketOrder;
use App\Models\TicketType;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(LazilyRefreshDatabase::class);

it('creates a guest order with buyer details and unique ticket tokens', function () {
    Mail::fake();

    $event = Event::factory()->published()->create([
        'subdomain' => fake()->unique()->slug(2),
    ]);
    $ticketType = TicketType::factory()->for($event)->create([
        'harga' => 0,
        'kuota' => 10,
        'capacity' => 10,
    ]);

    $response = $this->post('http://'.$event->subdomain.'.localhost/orders/guest', [
        'nama' => 'Tamu Acme',
        'email' => 'tamu@example.com',
        'ticket_type_id' => $ticketType->id,
        'jumlah' => 2,
    ]);

    $response->assertRedirect()->assertSessionHas('success');

    $order = TicketOrder::query()->where('event_id', $event->id)->firstOrFail();
    $tokens = $order->tickets()->pluck('token_hash')->all();

    expect($order->nama_pembeli)->toBe('Tamu Acme')
        ->and($order->email_pembeli)->toBe('tamu@example.com')
        ->and($order->user_id)->toBeNull()
        ->and($order->tickets()->count())->toBe(2)
        ->and($tokens[0])->not->toBeNull()
        ->and(count(array_filter($tokens)))->toBe(2)
        ->and(count(array_unique($tokens)))->toBe(2)
        ->and($ticketType->refresh()->kuota)->toBe(8);

    $order->tickets()->get()->each(function (Ticket $ticket): void {
        expect($ticket->token_hash)->toBe(
            hash('sha256', hash_hmac('sha256', $ticket->id, config('app.key'))),
        );
    });
});
