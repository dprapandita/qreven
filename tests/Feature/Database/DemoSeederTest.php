<?php

use App\Models\BoothBooking;
use App\Models\Event;
use App\Models\EventInvitation;
use App\Models\Ticket;
use App\Models\TicketOrder;
use App\Models\TicketType;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('seeds consistent demo data without duplicating it', function () {
    $this->seed(DemoSeeder::class);

    expect(User::count())->toBe(5)
        ->and(Event::count())->toBe(3)
        ->and(TicketOrder::where('status_pembayaran', 'pending')->exists())->toBeTrue()
        ->and(TicketOrder::where('status_pembayaran', 'paid')->exists())->toBeTrue()
        ->and(Ticket::whereNotNull('checked_in_at')->exists())->toBeTrue()
        ->and(Ticket::whereNull('checked_in_at')->exists())->toBeTrue()
        ->and(BoothBooking::count())->toBeGreaterThan(0)
        ->and(EventInvitation::count())->toBe(4);

    $orders = TicketOrder::count();
    $invitations = EventInvitation::count();

    foreach (TicketType::with('tickets')->get() as $ticketType) {
        expect($ticketType->kuota + $ticketType->tickets->count())->toBe($ticketType->capacity);
    }

    $this->seed(DemoSeeder::class);

    expect(User::count())->toBe(5)
        ->and(Event::count())->toBe(3)
        ->and(TicketOrder::count())->toBe($orders)
        ->and(EventInvitation::count())->toBe($invitations);
});
