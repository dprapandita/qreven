<?php

use App\Enums\BoothBookingStatus;
use App\Enums\BoothStatus;
use App\Enums\EventRole;
use App\Enums\TicketOrderStatus;
use App\Models\Booth;
use App\Models\BoothBooking;
use App\Models\Event;
use App\Models\TicketOrder;
use App\Models\TicketType;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('renders ticket orders html view with guest buyers and confirms payment via form', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->published()->create(['subdomain' => 'order-ui-event']);
    $ticketType = TicketType::factory()->for($event)->create(['harga' => 50000, 'kuota' => 10, 'capacity' => 10]);

    $this->post('http://'.$event->subdomain.'.localhost/orders/guest', [
        'nama' => 'Budi Tamu',
        'email' => 'budi@example.com',
        'ticket_type_id' => $ticketType->id,
        'jumlah' => 2,
    ])->assertRedirect();

    $order = TicketOrder::query()->where('event_id', $event->id)->firstOrFail();

    $this->actingAs($owner)
        ->get(route('orders.index', $event))
        ->assertOk()
        ->assertViewIs('ticket-orders.index')
        ->assertSee('Budi Tamu')
        ->assertSee('budi@example.com')
        ->assertSee('Konfirmasi pembayaran')
        ->assertSee('Batalkan');

    $this->actingAs($owner)
        ->get(route('orders.index', [$event, 'status' => TicketOrderStatus::Paid->value]))
        ->assertOk()
        ->assertDontSee('Budi Tamu');

    $this->actingAs($owner)
        ->from(route('orders.index', $event))
        ->post(route('orders.pay', [$event, $order]))
        ->assertRedirect(route('orders.index', $event))
        ->assertSessionHas('success');

    expect($order->refresh()->status_pembayaran)->toBe(TicketOrderStatus::Paid);

    $this->actingAs($owner)
        ->get(route('orders.index', $event))
        ->assertOk()
        ->assertSee('Kirim ulang tiket');
});

it('cancels a pending ticket order from the html orders page', function () {
    $owner = User::factory()->create();
    $buyer = User::factory()->create();
    $event = Event::factory()->for($owner)->published()->create(['subdomain' => 'cancel-ui-event']);
    $ticketType = TicketType::factory()->for($event)->create(['harga' => 50000, 'kuota' => 10, 'capacity' => 10]);

    $this->actingAs($buyer)->postJson('http://'.$event->subdomain.'.localhost/orders', [
        'ticket_type_id' => $ticketType->id,
        'jumlah' => 2,
    ])->assertCreated();

    $order = TicketOrder::query()->where('event_id', $event->id)->firstOrFail();

    $this->actingAs($owner)
        ->post(route('orders.cancel', [$event, $order]))
        ->assertRedirect(route('orders.index', $event))
        ->assertSessionHas('success');

    expect($order->refresh()->status_pembayaran)->toBe(TicketOrderStatus::Cancelled)
        ->and($ticketType->refresh()->kuota)->toBe(10);
});

it('renders members view for owner and manages team members by email', function () {
    $owner = User::factory()->create();
    $administrator = User::factory()->create();
    $invitee = User::factory()->create(['email' => 'panitia@example.com']);
    $event = Event::factory()->for($owner)->create();

    $event->members()->attach($administrator->id, ['role' => EventRole::Administrator->value]);

    $this->actingAs($administrator)
        ->get(route('members.index', $event))
        ->assertForbidden();

    $this->actingAs($owner)
        ->get(route('members.index', $event))
        ->assertOk()
        ->assertViewIs('members.index')
        ->assertSee($owner->email);

    $this->actingAs($owner)
        ->post(route('members.store', $event), [
            '_ui' => '1',
            'email' => 'panitia@example.com',
            'role' => EventRole::CheckIn->value,
        ])
        ->assertRedirect(route('members.index', $event))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('event_user', [
        'event_id' => $event->id,
        'user_id' => $invitee->id,
        'role' => EventRole::CheckIn->value,
    ]);

    $this->actingAs($owner)
        ->post(route('members.store', $event), [
            '_ui' => '1',
            'email' => 'panitia@example.com',
            'role' => EventRole::Finance->value,
        ])
        ->assertSessionHasErrors('email');

    $this->actingAs($owner)
        ->delete(route('members.destroy', [$event, $invitee]), ['_ui' => '1'])
        ->assertRedirect(route('members.index', $event))
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('event_user', [
        'event_id' => $event->id,
        'user_id' => $invitee->id,
    ]);
});

it('renders booth bookings html view and allows cancelling approved booking via ui', function () {
    $owner = User::factory()->create();
    $vendor = User::factory()->create();
    $event = Event::factory()->for($owner)->published()->create();
    $booth = Booth::factory()->for($event)->create(['status' => BoothStatus::Booked->value]);
    $booking = BoothBooking::factory()->for($booth)->for($vendor)->create([
        'status' => BoothBookingStatus::Approved->value,
        'approved_at' => now(),
    ]);

    $this->actingAs($owner)
        ->get(route('booth-bookings.index', $event))
        ->assertOk()
        ->assertViewIs('booth-bookings.index')
        ->assertSee($booth->nama_booth)
        ->assertSee('Batalkan');

    $this->actingAs($owner)
        ->post(route('booth-bookings.cancel', [$event, $booking]), ['_ui' => '1'])
        ->assertRedirect(route('booth-bookings.index', $event))
        ->assertSessionHas('success');

    expect($booking->refresh()->status)->toBe(BoothBookingStatus::Cancelled)
        ->and($booth->refresh()->status)->toBe(BoothStatus::Available);
});

it('edits a ticket type and expands capacity when quota is increased via ui', function () {
    $owner = User::factory()->create();
    $event = Event::factory()->for($owner)->create();
    $ticketType = TicketType::factory()->for($event)->create([
        'nama_tiket' => 'Early Bird',
        'harga' => 50000,
        'kuota' => 10,
        'capacity' => 10,
    ]);

    $this->actingAs($owner)
        ->get(route('ticket-types.edit', [$event, $ticketType]))
        ->assertOk()
        ->assertViewIs('ticket-types.edit')
        ->assertSee('Early Bird');

    $this->actingAs($owner)
        ->put(route('ticket-types.update', [$event, $ticketType]), [
            'nama_tiket' => 'Early Bird Updated',
            'harga' => 75000,
            'kuota' => 25,
        ])
        ->assertRedirect(route('ticket-types.index', $event))
        ->assertSessionHas('success');

    expect($ticketType->refresh())
        ->nama_tiket->toBe('Early Bird Updated')
        ->kuota->toBe(25)
        ->capacity->toBe(25);
});
