<?php

namespace Database\Seeders;

use App\Enums\BoothBookingStatus;
use App\Enums\BoothStatus;
use App\Enums\EventRole;
use App\Enums\EventStatus;
use App\Enums\TicketOrderStatus;
use App\Enums\TicketStatus;
use App\Models\BoothBooking;
use App\Models\Event;
use App\Models\EventInvitation;
use App\Models\Rundown;
use App\Models\Ticket;
use App\Models\TicketOrder;
use App\Models\TicketOrderItem;
use App\Models\TicketType;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    private const PASSWORD = 'password';

    public function run(): void
    {
        DB::transaction(function (): void {
            $owner = $this->user('owner@qreven.test', 'Owner Qreven');
            $superAdmin = $this->user('superadmin@qreven.test', 'Super Admin');
            $superAdmin->forceFill(['is_super_admin' => true])->save();
            $administrator = $this->user('admin@qreven.test', 'Admin Event');
            $finance = $this->user('finance@qreven.test', 'Finance Event');
            $checkIn = $this->user('checkin@qreven.test', 'Petugas Check-in');
            $vendor = $this->user('booth@qreven.test', 'Vendor Booth');

            $published = $this->event('festival-nusantara', 'Festival Nusantara', EventStatus::Published, [
                'deskripsi' => 'Festival musik dan kuliner dua hari dengan panggung utama, tenant booth, dan area komunitas.',
                'lokasi' => 'Jakarta Convention Center',
                'tanggal_mulai' => now()->addDays(14)->setTime(10, 0),
                'tanggal_selesai' => now()->addDays(15)->setTime(22, 0),
                'timezone' => 'Asia/Jakarta',
            ], $owner);

            $draft = $this->event('workshop-produk', 'Workshop Produk Digital', EventStatus::Draft, [
                'deskripsi' => 'Workshop intensif untuk tim produk dan desainer. Halaman masih disiapkan.',
                'lokasi' => 'Bandung Creative Hub',
                'tanggal_mulai' => now()->addDays(45)->setTime(9, 0),
                'tanggal_selesai' => now()->addDays(45)->setTime(17, 0),
                'timezone' => 'Asia/Jakarta',
            ], $owner);

            $past = $this->event('run-sehat-2026', 'Run Sehat 2026', EventStatus::Published, [
                'deskripsi' => 'Lari komunitas 5K yang sudah selesai. Data kehadiran dan e-ticket tetap tersimpan.',
                'lokasi' => 'Gelora Bung Karno, Jakarta',
                'tanggal_mulai' => now()->subDays(7)->setTime(5, 30),
                'tanggal_selesai' => now()->subDays(7)->setTime(10, 0),
                'timezone' => 'Asia/Jakarta',
            ], $owner);

            $this->assign($published, [
                [$administrator, EventRole::Administrator],
                [$finance, EventRole::Finance],
                [$checkIn, EventRole::CheckIn],
            ]);
            $this->assign($draft, [
                [$administrator, EventRole::Administrator],
            ]);
            $this->assign($past, [
                [$checkIn, EventRole::CheckIn],
                [$finance, EventRole::Finance],
            ]);

            $this->seedPublishedEvent($published, $owner, $administrator, $finance, $checkIn, $vendor);
            $this->seedDraftEvent($draft, $owner);
            $this->seedPastEvent($past, $owner, $checkIn);
        });
    }

    private function user(string $email, string $name): User
    {
        $user = User::query()->updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => self::PASSWORD],
        );

        $user->forceFill(['email_verified_at' => now()])->save();

        return $user->refresh();
    }

    private function event(string $subdomain, string $name, EventStatus $status, array $attributes, User $owner): Event
    {
        return Event::query()->updateOrCreate(
            ['subdomain' => $subdomain],
            array_merge([
                'user_id' => $owner->id,
                'nama_event' => $name,
                'status' => $status->value,
            ], $attributes),
        );
    }

    /**
     * @param  array<int, array{0: User, 1: EventRole}>  $members
     */
    private function assign(Event $event, array $members): void
    {
        foreach ($members as [$user, $role]) {
            $event->members()->syncWithoutDetaching([$user->id => ['role' => $role->value]]);
            $event->members()->updateExistingPivot($user->id, ['role' => $role->value]);
        }
    }

    private function seedPublishedEvent(Event $event, User $owner, User $administrator, User $finance, User $checkIn, User $vendor): void
    {
        $regular = $event->ticketTypes()->firstOrCreate(
            ['nama_tiket' => 'Reguler'],
            ['harga' => 150000, 'kuota' => 100, 'capacity' => 100],
        );
        $vip = $event->ticketTypes()->firstOrCreate(
            ['nama_tiket' => 'VIP'],
            ['harga' => 450000, 'kuota' => 30, 'capacity' => 30],
        );

        $this->rundowns($event, [
            ['Registrasi Peserta', 0, 1],
            ['Pembukaan Panggung Utama', 1, 2],
            ['Workshop Komunitas', 3, 4],
            ['Penutupan Hari Pertama', 6, 7],
        ]);

        $boothA = $event->booths()->firstOrCreate(
            ['nama_booth' => 'Booth Kopi'],
            ['deskripsi' => 'Kopi single origin dan pastry.', 'harga' => 750000, 'status' => BoothStatus::Available->value],
        );
        $boothB = $event->booths()->firstOrCreate(
            ['nama_booth' => 'Booth Merchandise'],
            ['deskripsi' => 'Kaos, tote bag, dan aksesori event.', 'harga' => 900000, 'status' => BoothStatus::Available->value],
        );

        if (! $boothA->bookings()->exists()) {
            BoothBooking::create([
                'booth_id' => $boothA->id,
                'user_id' => $vendor->id,
                'status' => BoothBookingStatus::Approved->value,
                'catatan' => 'Butuh satu meja tambahan.',
                'approved_at' => now()->subDay(),
            ]);
            $boothA->update(['status' => BoothStatus::Booked->value]);
        }

        if (! $boothB->bookings()->exists()) {
            BoothBooking::create([
                'booth_id' => $boothB->id,
                'user_id' => $vendor->id,
                'status' => BoothBookingStatus::Pending->value,
                'catatan' => 'Menunggu konfirmasi ukuran booth.',
            ]);
        }

        if (! $event->ticketOrders()->exists()) {
            $paid = $this->order($event, $regular, 2, TicketOrderStatus::Paid, $checkIn, checkInFirst: true);
            $this->order($event, $vip, 1, TicketOrderStatus::Pending, null, 'Sinta Dewi', 'sinta@example.com');
            $this->order($event, $regular, 1, TicketOrderStatus::Paid, $finance);
            $this->order($event, $vip, 1, TicketOrderStatus::Paid, null, 'Raka Pratama', 'raka@example.com');

            $paid->forceFill(['metode_pembayaran' => 'QRIS'])->save();
        }

        if (! $event->invitations()->exists()) {
            $this->invitation($event, $owner, $administrator, EventRole::Administrator, EventInvitation::STATUS_ACCEPTED);
            $this->invitation($event, $owner, $vendor, EventRole::CheckIn, EventInvitation::STATUS_PENDING);
            $this->invitation($event, $owner, $finance, EventRole::Finance, EventInvitation::STATUS_EXPIRED);
            $this->invitation($event, $owner, $checkIn, EventRole::Administrator, EventInvitation::STATUS_REVOKED);
        }
    }

    private function seedDraftEvent(Event $event, User $owner): void
    {
        $event->ticketTypes()->firstOrCreate(
            ['nama_tiket' => 'Early Bird'],
            ['harga' => 250000, 'kuota' => 40, 'capacity' => 40],
        );
        $event->ticketTypes()->firstOrCreate(
            ['nama_tiket' => 'Reguler'],
            ['harga' => 350000, 'kuota' => 60, 'capacity' => 60],
        );

        $this->rundowns($event, [
            ['Sesi Pembuka', 0, 1],
            ['Studi Kasus Produk', 1, 3],
            ['Diskusi Panel', 4, 5],
        ]);
    }

    private function seedPastEvent(Event $event, User $owner, User $checkIn): void
    {
        $fiveK = $event->ticketTypes()->firstOrCreate(
            ['nama_tiket' => '5K Umum'],
            ['harga' => 100000, 'kuota' => 80, 'capacity' => 80],
        );

        $this->rundowns($event, [
            ['Registrasi dan Pemanasan', 0, 1],
            ['Flag Off 5K', 1, 1],
            ['Penutupan dan Hadiah', 2, 3],
        ]);

        if (! $event->ticketOrders()->exists()) {
            $this->order($event, $fiveK, 3, TicketOrderStatus::Paid, $checkIn, checkInFirst: true);
        }
    }

    private function rundowns(Event $event, array $rows): void
    {
        foreach ($rows as [$name, $startOffset, $endOffset]) {
            Rundown::query()->updateOrCreate(
                ['event_id' => $event->id, 'nama_kegiatan' => $name],
                [
                    'waktu_mulai' => $event->tanggal_mulai->copy()->addHours($startOffset),
                    'waktu_selesai' => $event->tanggal_mulai->copy()->addHours($endOffset),
                    'deskripsi' => 'Agenda demo: '.$name,
                ],
            );
        }
    }

    private function order(
        Event $event,
        TicketType $ticketType,
        int $quantity,
        TicketOrderStatus $status,
        ?User $buyer = null,
        ?string $guestName = null,
        ?string $guestEmail = null,
        bool $checkInFirst = false,
    ): TicketOrder {
        $unitPrice = Money::fromCents(Money::toCents((string) $ticketType->harga));
        $total = Money::multiply((string) $ticketType->harga, $quantity);

        $order = TicketOrder::create([
            'user_id' => $buyer?->id,
            'nama_pembeli' => $buyer?->name ?? $guestName,
            'email_pembeli' => $buyer?->email ?? $guestEmail,
            'event_id' => $event->id,
            'total_harga' => $total,
            'status_pembayaran' => $status->value,
            'paid_at' => $status === TicketOrderStatus::Paid ? now()->subHours(2) : null,
            'expires_at' => $status === TicketOrderStatus::Pending ? now()->addMinutes(30) : null,
        ]);

        TicketOrderItem::create([
            'ticket_order_id' => $order->id,
            'ticket_type_id' => $ticketType->id,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'subtotal' => $total,
        ]);

        $prefix = Ticket::codePrefixFor($event);
        $sequence = Ticket::nextSequenceForPrefix($prefix);

        for ($i = 0; $i < $quantity; $i++) {
            $ticket = Ticket::create([
                'ticket_order_id' => $order->id,
                'ticket_type_id' => $ticketType->id,
                'kode_tiket' => Ticket::formatCode($prefix, $sequence + $i),
                'status' => TicketStatus::Valid->value,
            ]);

            $ticket->forceFill([
                'token_hash' => hash('sha256', hash_hmac('sha256', $ticket->id, config('app.key'))),
            ])->save();

            if ($checkInFirst && $i === 0 && $status === TicketOrderStatus::Paid) {
                $ticket->forceFill([
                    'status' => TicketStatus::CheckedIn->value,
                    'checked_in_at' => now()->subHour(),
                    'checked_in_by' => $buyer?->id,
                ])->save();
            }
        }

        $ticketType->decrement('kuota', $quantity);

        return $order;
    }

    private function invitation(Event $event, User $owner, User $recipient, EventRole $role, string $status): void
    {
        $token = Str::random(64);

        $attributes = [
            'event_id' => $event->id,
            'invited_by' => $owner->id,
            'name' => $recipient->name,
            'email' => $recipient->email,
            'role' => $role->value,
            'token_hash' => EventInvitation::hashToken($token),
            'expires_at' => now()->addHours(24),
        ];

        if ($status === EventInvitation::STATUS_ACCEPTED) {
            $attributes['accepted_at'] = now()->subDay();
            $attributes['accepted_by'] = $recipient->id;
        } elseif ($status === EventInvitation::STATUS_EXPIRED) {
            $attributes['expires_at'] = now()->subDay();
        } elseif ($status === EventInvitation::STATUS_REVOKED) {
            $attributes['revoked_at'] = now()->subDay();
        }

        EventInvitation::create($attributes);
    }
}
