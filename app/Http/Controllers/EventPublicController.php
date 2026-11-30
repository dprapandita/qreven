<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\BoothBooking;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventPublicController extends Controller
{
    public function show(Request $request): View
    {
        $event = $this->resolveEvent($request);

        $event->load(['ticketTypes', 'booths', 'rundowns']);

        $myBoothBookings = collect();

        if (auth()->check()) {
            $myBoothBookings = BoothBooking::query()
                ->where('user_id', auth()->id())
                ->whereHas('booth', fn ($query) => $query->where('event_id', $event->id))
                ->with('booth')
                ->latest()
                ->get();
        }

        return view('events.public.show', compact('event', 'myBoothBookings'));
    }

    public function tickets(Request $request): View|JsonResponse
    {
        $event = $this->resolveEvent($request);
        $ticketTypes = $event->ticketTypes()->orderBy('harga')->get();

        if ($request->wantsJson()) {
            return response()->json([
                'event' => $event->nama_event,
                'ticket_types' => $ticketTypes,
            ]);
        }

        return view('events.public.tickets', compact('event', 'ticketTypes'));
    }

    public function eticket(Request $request, string $event_subdomain, string $token): View
    {
        $event = $this->resolveEvent($request);

        $ticket = Ticket::query()
            ->where('token_hash', hash('sha256', $token))
            ->with(['ticketOrder', 'ticketType'])
            ->firstOrFail();

        $order = $ticket->ticketOrder;

        abort_unless($order !== null && $order->event_id === $event->id && $order->isPaid(), 404);
        abort_if($ticket->status === TicketStatus::Cancelled, 404);

        return view('events.public.eticket', compact('event', 'ticket', 'token'));
    }

    public function scan(Request $request, string $event_subdomain, string $token): View
    {
        $event = $this->resolveEvent($request);

        $ticket = Ticket::query()
            ->where('token_hash', hash('sha256', $token))
            ->whereHas('ticketOrder', fn ($query) => $query->where('event_id', $event->id))
            ->firstOrFail();

        return view('events.public.scan', compact('event', 'ticket', 'token'));
    }
}
