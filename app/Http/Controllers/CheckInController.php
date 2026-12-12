<?php

namespace App\Http\Controllers;

use App\Enums\TicketOrderStatus;
use App\Enums\TicketStatus;
use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CheckInController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        $events = Event::query();

        if (! $user->isSuperAdmin()) {
            $events->where(function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->orWhereHas('members', fn ($members) => $members->whereKey($user->id));
            });
        }

        $events = $events->get()
            ->filter(fn (Event $event) => $event->isPubliclyAvailable() && $event->canCheckInBy($user))
            ->values();

        return view('checkin.index', compact('events'));
    }

    public function verify(Request $request): JsonResponse
    {
        $event = $this->resolveEvent($request);

        abort_unless($event->isPubliclyAvailable(), 404);

        $this->authorizeEventAccess($event, 'checkin');

        $data = $request->validate([
            'kode_tiket' => ['required', 'string'],
        ]);

        $ticket = $this->performCheckIn($event, $data['kode_tiket']);

        return response()->json([
            'message' => 'Check-in berhasil',
            'ticket' => $ticket,
        ]);
    }

    public function verifyForm(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'event_id' => ['required', 'uuid', 'exists:events,id'],
            'kode_tiket' => ['required', 'string'],
        ]);

        $event = Event::query()->findOrFail($data['event_id']);

        $this->authorizeEventAccess($event, 'checkin');

        try {
            $ticket = $this->performCheckIn($event, $data['kode_tiket']);
        } catch (HttpException $exception) {
            return back()->with('error', $exception->getMessage())->withInput();
        }

        return back()
            ->with('success', 'Check-in berhasil.')
            ->with('ticket', [
                'kode_tiket' => $ticket->kode_tiket,
                'status' => $ticket->status instanceof \BackedEnum ? $ticket->status->value : $ticket->status,
            ]);
    }

    public function verifyQr(Request $request, string $event_subdomain, string $token): JsonResponse
    {
        $event = $this->resolveEvent($request);

        $data = $request->validate([
            'qr' => ['required', 'string'],
        ]);

        $parts = explode('|', $data['qr'], 3);
        $signature = hash_hmac('sha256', ($parts[0] ?? '').'|'.($parts[1] ?? ''), config('app.key'));

        if (count($parts) !== 3 || ! hash_equals($signature, $parts[2])) {
            return response()->json(['message' => 'QR tidak cocok untuk event ini.'], 422);
        }

        [$payloadEventId, $expiresAt] = $parts;

        if ((int) $expiresAt < now()->getTimestamp()) {
            return response()->json(['message' => 'QR sudah kedaluwarsa. Pindai QR terbaru di layar panitia.'], 422);
        }

        if ($payloadEventId !== $event->id) {
            return response()->json(['message' => 'QR tidak cocok untuk event ini.'], 422);
        }

        return DB::transaction(function () use ($event, $token): JsonResponse {
            $ticket = Ticket::query()
                ->where('token_hash', hash('sha256', $token))
                ->whereHas('ticketOrder', fn ($query) => $query->where('event_id', $event->id))
                ->lockForUpdate()
                ->first();

            if ($ticket === null) {
                return response()->json(['message' => 'Tiket tidak ditemukan.'], 422);
            }

            $order = $ticket->ticketOrder;

            if (! $order->isPaid()) {
                return response()->json(['message' => 'Tiket belum dibayar.'], 422);
            }

            if ($order->inventory_released_at !== null) {
                return response()->json(['message' => 'Pesanan tiket sudah dibatalkan.'], 422);
            }

            if ($ticket->status === TicketStatus::Cancelled) {
                return response()->json(['message' => 'Tiket dibatalkan.'], 422);
            }

            if ($ticket->checked_in_at !== null) {
                return response()->json([
                    'message' => 'Tiket sudah digunakan pukul '.$ticket->checked_in_at->format('H:i'),
                ], 422);
            }

            $updated = Ticket::query()
                ->whereKey($ticket->id)
                ->whereNull('checked_in_at')
                ->where('status', '!=', TicketStatus::Cancelled->value)
                ->update([
                    'status' => TicketStatus::CheckedIn->value,
                    'checked_in_at' => now(),
                    'checked_in_by' => null,
                ]);

            if ($updated === 0) {
                $ticket->refresh();

                return response()->json([
                    'message' => 'Tiket sudah digunakan pukul '.$ticket->checked_in_at->format('H:i'),
                ], 422);
            }

            return response()->json(['message' => 'Check-in berhasil']);
        });
    }

    private function performCheckIn(Event $event, string $code): Ticket
    {
        return DB::transaction(function () use ($event, $code): Ticket {
            $normalized = trim($code);
            $candidates = array_values(array_unique([$normalized, Str::lower($normalized)]));

            $ticket = Ticket::query()
                ->whereIn('kode_tiket', $candidates)
                ->whereHas('ticketOrder', fn ($query) => $query->where('event_id', $event->id))
                ->lockForUpdate()
                ->first();

            if ($ticket === null) {
                abort(404, 'Tiket tidak ditemukan untuk event ini.');
            }

            $order = $ticket->ticketOrder;

            abort_if($order->status_pembayaran !== TicketOrderStatus::Paid, 422, 'Tiket belum dibayar.');
            abort_if($order->inventory_released_at !== null, 422, 'Pesanan tiket sudah dibatalkan.');
            abort_if($ticket->status === TicketStatus::Cancelled, 422, 'Tiket dibatalkan.');

            $updated = Ticket::query()
                ->whereKey($ticket->id)
                ->whereNull('checked_in_at')
                ->where('status', '!=', TicketStatus::Cancelled->value)
                ->update([
                    'status' => TicketStatus::CheckedIn->value,
                    'checked_in_at' => now(),
                    'checked_in_by' => auth()->id(),
                ]);

            if ($updated === 0) {
                abort(422, 'Tiket sudah digunakan.');
            }

            return $ticket->refresh();
        });
    }
}
