<?php

use App\Enums\TicketOrderStatus;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketOrder;
use App\Models\TicketOrderItem;
use App\Models\TicketType;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

function overdueOrder(int $quantity = 2): array
{
    $event = Event::factory()->published()->create();
    $ticketType = TicketType::factory()->for($event)->create([
        'kuota' => 10 - $quantity,
        'capacity' => 10,
    ]);
    $order = TicketOrder::factory()->for($event)->create([
        'status_pembayaran' => TicketOrderStatus::Pending->value,
        'expires_at' => now()->subMinute(),
        'total_harga' => '200000.00',
    ]);
    TicketOrderItem::factory()->create([
        'ticket_order_id' => $order->id,
        'ticket_type_id' => $ticketType->id,
        'quantity' => $quantity,
        'unit_price' => '100000.00',
        'subtotal' => '200000.00',
    ]);
    Ticket::factory()->count($quantity)->create([
        'ticket_order_id' => $order->id,
        'ticket_type_id' => $ticketType->id,
    ]);

    return [$order, $ticketType];
}

it('recovers overdue pending orders and restores inventory once', function () {
    [$order, $ticketType] = overdueOrder();

    $this->artisan('orders:expire-overdue')->assertSuccessful();

    expect($order->refresh()->status_pembayaran)->toBe(TicketOrderStatus::Expired)
        ->and($order->inventory_released_at)->not->toBeNull()
        ->and($ticketType->refresh()->kuota)->toBe(10);

    $this->artisan('orders:expire-overdue')->assertSuccessful();

    expect($ticketType->refresh()->kuota)->toBe(10);
});

it('does not expire a paid order during recovery', function () {
    [$order, $ticketType] = overdueOrder();
    $order->forceFill([
        'status_pembayaran' => TicketOrderStatus::Paid->value,
        'paid_at' => now()->subMinutes(5),
        'expires_at' => now()->subMinute(),
    ])->save();

    $this->artisan('orders:expire-overdue')->assertSuccessful();

    expect($order->refresh()->status_pembayaran)->toBe(TicketOrderStatus::Paid)
        ->and($order->inventory_released_at)->toBeNull()
        ->and($ticketType->refresh()->kuota)->toBe(8);
});
