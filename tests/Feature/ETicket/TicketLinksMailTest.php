<?php

use App\Mail\TicketLinksMail;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketOrder;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(LazilyRefreshDatabase::class);

it('emails private ticket links for a free guest order', function () {
    Mail::fake();

    $event = Event::factory()->published()->create([
        'subdomain' => fake()->unique()->slug(2),
    ]);
    $ticketType = TicketType::factory()->for($event)->create([
        'harga' => 0,
        'kuota' => 10,
        'capacity' => 10,
    ]);

    $this->post('http://'.$event->subdomain.'.localhost/orders/guest', [
        'nama' => 'Tamu Acme',
        'email' => 'tamu@example.com',
        'ticket_type_id' => $ticketType->id,
        'jumlah' => 2,
    ])->assertRedirect();

    $order = TicketOrder::query()->where('event_id', $event->id)->firstOrFail();

    $mail = null;

    Mail::assertSent(TicketLinksMail::class, function (TicketLinksMail $sent) use (&$mail): bool {
        $mail = $sent;

        return true;
    });

    expect($mail)->not->toBeNull()
        ->and($mail->hasTo('tamu@example.com'))->toBeTrue()
        ->and($mail->links)->toHaveCount(2);

    $tokens = array_map(
        fn (string $link): string => basename((string) parse_url($link, PHP_URL_PATH)),
        $mail->links,
    );

    expect(count(array_unique($tokens)))->toBe(2)
        ->and($order->tickets()->pluck('token_hash')->all())
        ->toEqualCanonicalizing(array_map(fn (string $token): string => hash('sha256', $token), $tokens));

    expect($order->tickets()->get()->map(
        fn (Ticket $ticket): string => hash_hmac('sha256', $ticket->id, config('app.key')),
    )->all())->toEqualCanonicalizing($tokens);

    foreach ($mail->links as $link) {
        expect($link)->toStartWith('http://'.$event->subdomain.'.localhost/tiket/');
    }
});

it('keeps a paid order intact when ticket mail delivery fails', function () {
    Mail::shouldReceive('to->send')->andThrow(new RuntimeException('SMTP gagal'));

    $event = Event::factory()->published()->create([
        'subdomain' => fake()->unique()->slug(2),
    ]);
    $ticketType = TicketType::factory()->for($event)->create([
        'harga' => 0,
        'kuota' => 10,
        'capacity' => 10,
    ]);

    $this->post('http://'.$event->subdomain.'.localhost/orders/guest', [
        'nama' => 'Tamu Acme',
        'email' => 'tamu@example.com',
        'ticket_type_id' => $ticketType->id,
        'jumlah' => 2,
    ])->assertRedirect()->assertSessionHas('success');

    $order = TicketOrder::query()->where('event_id', $event->id)->firstOrFail();

    expect($order->isPaid())->toBeTrue()
        ->and($order->tickets()->count())->toBe(2);
});

it('emails ticket links only after a paid guest order is confirmed', function () {
    Mail::fake();

    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->published()->create([
        'subdomain' => fake()->unique()->slug(2),
    ]);
    $ticketType = TicketType::factory()->for($event)->create([
        'harga' => 100000,
        'kuota' => 10,
        'capacity' => 10,
    ]);

    $this->post('http://'.$event->subdomain.'.localhost/orders/guest', [
        'nama' => 'Tamu Acme',
        'email' => 'tamu@example.com',
        'ticket_type_id' => $ticketType->id,
        'jumlah' => 2,
    ])->assertRedirect();

    $order = TicketOrder::query()->where('event_id', $event->id)->firstOrFail();

    expect($order->isPending())->toBeTrue();

    Mail::assertNothingSent();

    $this->actingAs($owner)
        ->postJson(route('orders.pay', [$event, $order]))
        ->assertOk();

    expect($order->refresh()->isPaid())->toBeTrue();

    Mail::assertSent(TicketLinksMail::class, function (TicketLinksMail $mail): bool {
        return $mail->hasTo('tamu@example.com') && count($mail->links) === 2;
    });
});
