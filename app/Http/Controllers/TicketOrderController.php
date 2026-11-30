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
use Illuminate\Support\Str;

class TicketOrderController extends Controller
{
    public function index(Event $event): Collection
    {
        $this->authorizeEventAccess($event, 'orders');

        return $event->ticketOrders()
            ->with(['items', 'tickets'])
            ->latest()
            ->get();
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

        if ($order->isPaid()) {
            $this->sendTicketLinks($order);
        }

        return back()->with('success', 'Pemesanan tiket berhasil dibuat. Tautan tiket akan dikirim ke email Anda.');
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
            $type = $event->ticketTypes()
                ->whereKey($ticketTypeId)
                ->lockForUpdate()
                ->first();

            abort_if($type === null, 422, 'Jenis tiket tidak ditemukan untuk event ini.');
            abort_if($jumlah > $type->kuota, 422, 'Kuota tiket tidak mencukupi.');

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

            for ($i = 0; $i < $jumlah; $i++) {
                $ticket = Ticket::create([
                    'ticket_order_id' => $order->id,
                    'ticket_type_id' => $type->id,
                    'kode_tiket' => Str::uuid(),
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
            ExpireTicketOrder::dispatch($order)->afterCommit();
        }

        return $order;
    }

    private function sendTicketLinks(TicketOrder $order): void
    {
        $links = $order->tickets()->get()->map(function (Ticket $ticket) use ($order): string {
            $token = hash_hmac('sha256', $ticket->id, config('app.key'));

            return route('event.eticket', [
                'event_subdomain' => $order->event->subdomain,
                'token' => $token,
            ]);
        })->all();

        try {
            Mail::to($order->email_pembeli ?? $order->user?->email)
                ->send(new TicketLinksMail($order, $links));
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim tautan tiket', [
                'order_id' => $order->id,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function pay(Event $event, TicketOrder $order): JsonResponse
    {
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
            return response()->json([
                'message' => 'Pesanan tidak dapat dibayar.',
            ], 422);
        }

        $this->sendTicketLinks($order->refresh());

        return response()->json([
            'message' => 'Pembayaran pesanan dikonfirmasi',
            'data' => $order->refresh(),
        ]);
    }

    public function cancel(Event $event, TicketOrder $order): JsonResponse
    {
        $this->authorizeEventAccess($event, 'orders');

        abort_unless($order->event_id === $event->id, 404);

        return $this->cancelOrder($order);
    }

    public function cancelOwn(Request $request): JsonResponse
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

        return $this->cancelOrder($order);
    }

    private function cancelOrder(TicketOrder $order): JsonResponse
    {
        $cancelled = DB::transaction(function () use ($order): bool {
            $order = TicketOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $order->isPending()) {
                return false;
            }

            return $order->cancelPending();
        });

        if (! $cancelled) {
            return response()->json([
                'message' => 'Hanya pesanan yang belum dibayar yang dapat dibatalkan.',
            ], 422);
        }

        return response()->json([
            'message' => 'Pesanan dibatalkan',
        ]);
    }
}
