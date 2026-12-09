<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Enums\TicketOrderStatus;
use App\Enums\TicketStatus;
use App\Jobs\ExpireTicketOrder;
use App\Mail\TicketLinksMail;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketOrder;
use App\Models\TicketOrderItem;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TicketOrderController extends Controller
{
    public function index(Request $request, Event $event): Collection|View
    {
        $this->authorizeEventAccess($event, 'orders');

        if ($request->expectsJson()) {
            return $event->ticketOrders()
                ->with(['items', 'tickets'])
                ->latest()
                ->get();
        }

        $status = $request->query('status');
        $query = $event->ticketOrders()->with(['user', 'items.ticketType', 'tickets'])->latest();

        if (in_array($status, ['pending', 'paid', 'expired', 'cancelled'], true)) {
            $query->where('status_pembayaran', $status);
        }

        $ticketOrders = $query->paginate(20)->withQueryString();

        return view('ticket-orders.index', compact('event', 'ticketOrders'));
    }

    public function store(Request $request): JsonResponse
    {
        $event = $this->resolveEvent($request);

        abort_unless($event->status === EventStatus::Published, 404);

        $data = $request->validate([
            'ticket_type_id' => ['required', 'uuid'],
            'jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $order = $this->createOrder(
            $event,
            $data['ticket_type_id'],
            $data['jumlah'],
            auth()->id(),
        );

        if ($order->isPaid()) {
            $this->sendTicketLinks($order);
        }

        return response()->json([
            'message' => 'Pemesanan berhasil dibuat',
            'data' => $order->load('items', 'tickets'),
        ], 201);
    }

    public function storeGuest(Request $request): RedirectResponse
    {
        $event = $this->resolveEvent($request);

        abort_unless($event->status === EventStatus::Published, 404);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'ticket_type_id' => ['required', 'uuid'],
            'jumlah' => ['required', 'integer', 'min:1'],
        ]);

        $order = $this->createOrder(
            $event,
            $data['ticket_type_id'],
            $data['jumlah'],
            null,
            $data['nama'],
            $data['email'],
        );

        if (! $order->isPaid()) {
            return back()->with(
                'success',
                'Pesanan tercatat. E-ticket akan dikirim setelah pembayaran dikonfirmasi panitia.'
            );
        }

        $sent = $this->sendTicketLinks($order);

        return back()->with('success', $sent
            ? 'Pesanan berhasil. Periksa email Anda untuk membuka e-ticket.'
            : 'Pesanan tercatat, tetapi email gagal dikirim. Hubungi panitia untuk kirim ulang.'
        );
    }

    private function createOrder(
        Event $event,
        string $ticketTypeId,
        int $jumlah,
        ?string $userId,
        ?string $nama = null,
        ?string $email = null,
    ): TicketOrder {
        $order = DB::transaction(function () use ($event, $ticketTypeId, $jumlah, $userId, $nama, $email): TicketOrder {
            Event::query()->whereKey($event->id)->lockForUpdate()->first();

            $type = $event->ticketTypes()
                ->whereKey($ticketTypeId)
                ->lockForUpdate()
                ->first();

            if ($type === null) {
                throw ValidationException::withMessages([
                    'ticket_type_id' => 'Jenis tiket tidak ditemukan untuk event ini.',
                ]);
            }

            if ($jumlah > $type->kuota) {
                throw ValidationException::withMessages([
                    'ticket_type_id' => $type->kuota < 1
                        ? "Tiket {$type->nama_tiket} sudah habis."
                        : "Kuota tiket {$type->nama_tiket} tersisa {$type->kuota}, kurangi jumlah pesanan.",
                ]);
            }

            $unitPrice = Money::fromCents(Money::toCents((string) $type->harga));
            $total = Money::multiply((string) $type->harga, $jumlah);
            $isFree = Money::toCents($total) === 0;

            $order = TicketOrder::create([
                'user_id' => $userId,
                'nama_pembeli' => $nama,
                'email_pembeli' => $email,
                'event_id' => $event->id,
                'total_harga' => $total,
                'status_pembayaran' => $isFree
                    ? TicketOrderStatus::Paid->value
                    : TicketOrderStatus::Pending->value,
                'paid_at' => $isFree ? now() : null,
                'expires_at' => $isFree
                    ? null
                    : now()->addMinutes(config('events.order_expiry_minutes')),
            ]);

            TicketOrderItem::create([
                'ticket_order_id' => $order->id,
                'ticket_type_id' => $type->id,
                'quantity' => $jumlah,
                'unit_price' => $unitPrice,
                'subtotal' => $total,
            ]);

            $prefix = Ticket::codePrefixFor($event);
            $nextSequence = Ticket::nextSequenceForPrefix($prefix);

            for ($i = 0; $i < $jumlah; $i++) {
                $ticket = Ticket::create([
                    'ticket_order_id' => $order->id,
                    'ticket_type_id' => $type->id,
                    'kode_tiket' => Ticket::formatCode($prefix, $nextSequence + $i),
                    'status' => TicketStatus::Valid->value,
                ]);

                $ticket->forceFill([
                    'token_hash' => hash('sha256', hash_hmac('sha256', $ticket->id, config('app.key'))),
                ])->save();
            }

            $type->decrement('kuota', $jumlah);

            return $order;
        });

        if ($order->isPending()) {
            ExpireTicketOrder::dispatch($order)
                ->delay($order->expires_at)
                ->afterCommit();
        }

        return $order;
    }

    private function sendTicketLinks(TicketOrder $order): bool
    {
        $order->loadMissing(['event', 'tickets', 'user']);

        $links = $order->tickets->map(function (Ticket $ticket) use ($order): string {
            $token = hash_hmac('sha256', $ticket->id, config('app.key'));

            if ($ticket->token_hash === null) {
                $ticket->forceFill([
                    'token_hash' => hash('sha256', $token),
                ])->save();
            }

            return route('event.eticket', [
                'event_subdomain' => $order->event->subdomain,
                'token' => $token,
            ]);
        })->all();

        try {
            Mail::to($order->email_pembeli ?? $order->user?->email)
                ->send(new TicketLinksMail($order, $links));

            return true;
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim tautan tiket', [
                'order_id' => $order->id,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function resend(Event $event, TicketOrder $order): RedirectResponse
    {
        $this->authorizeEventAccess($event, 'orders');

        abort_unless($order->event_id === $event->id, 404);
        abort_unless($order->isPaid(), 422);

        return $this->sendTicketLinks($order)
            ? back()->with('success', 'Email tiket sudah dikirim ulang.')
            : back()->with('error', 'Email gagal dikirim. Periksa konfigurasi email.');
    }

    public function pay(
        Request $request,
        Event $event,
        TicketOrder $order
    ): JsonResponse|RedirectResponse {
        $this->authorizeEventAccess($event, 'orders');

        abort_unless($order->event_id === $event->id, 404);

        $paid = DB::transaction(function () use ($order): bool {
            $order = TicketOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->isPending() && $order->expires_at !== null && $order->expires_at->isPast()) {
                $order->expire();

                return false;
            }

            return $order->markPaid();
        });

        if (! $paid) {
            $message = 'Pesanan tidak dapat dibayar. Periksa status terbarunya.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : back()->with('error', $message);
        }

        $sent = $this->sendTicketLinks($order->refresh());

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pembayaran pesanan dikonfirmasi',
                'data' => $order,
                'email_sent' => $sent,
            ]);
        }

        return $sent
            ? back()->with('success', 'Pembayaran dikonfirmasi dan tiket dikirim.')
            : back()->with('error', 'Pembayaran sudah tercatat, tetapi email gagal dikirim. Gunakan Kirim ulang tiket.');
    }

    public function cancel(Request $request, Event $event, TicketOrder $order): JsonResponse|RedirectResponse
    {
        $this->authorizeEventAccess($event, 'orders');

        abort_unless($order->event_id === $event->id, 404);

        return $this->cancelOrder($request, $order, $event);
    }

    public function cancelOwn(Request $request): JsonResponse|RedirectResponse
    {
        $event = $this->resolveEvent($request);
        $orderId = $request->route('order');

        $order = TicketOrder::query()
            ->whereKey($orderId)
            ->where('event_id', $event->id)
            ->firstOrFail();

        abort_unless(
            $order->user_id === auth()->id() || $event->canManageOrdersBy(auth()->user()),
            403,
        );

        return $this->cancelOrder($request, $order, $event);
    }

    private function cancelOrder(Request $request, TicketOrder $order, Event $event): JsonResponse|RedirectResponse
    {
        $cancelled = DB::transaction(function () use ($order): bool {
            $order = TicketOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $order->isPending()) {
                return false;
            }

            return $order->cancelPending();
        });

        if (! $cancelled) {
            $message = 'Hanya pesanan yang belum dibayar yang dapat dibatalkan.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 422)
                : redirect()->route('orders.index', $event)->with('error', $message);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Pesanan dibatalkan',
            ]);
        }

        return redirect()->route('orders.index', $event)
            ->with('success', 'Pesanan berhasil dibatalkan.');
    }
}
