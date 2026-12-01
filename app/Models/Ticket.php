<?php

namespace App\Models;

use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Ticket extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'ticket_order_id',
        'ticket_type_id',
        'kode_tiket',
        'token_hash',
        'status',
        'checked_in_at',
        'checked_in_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'checked_in_at' => 'datetime',
        ];
    }

    public function ticketOrder(): BelongsTo
    {
        return $this->belongsTo(TicketOrder::class);
    }

    public function ticketType(): BelongsTo
    {
        return $this->belongsTo(TicketType::class)->withTrashed();
    }

    public function checkInOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    /**
     * Menghasilkan awalan kode tiket pendek dari subdomain atau nama event.
     */
    public static function codePrefixFor(Event $event): string
    {
        $source = (string) ($event->subdomain ?: $event->nama_event);
        $prefix = Str::lower((string) preg_replace('/[^a-zA-Z0-9]/', '', $source));
        $prefix = substr($prefix, 0, 16);

        return $prefix !== '' ? $prefix : 'tiket';
    }

    /**
     * Mencari nomor urut berikutnya yang aman untuk awalan kode tiket tertentu.
     */
    public static function nextSequenceForPrefix(string $prefix): int
    {
        $existing = static::query()
            ->where('kode_tiket', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('kode_tiket');

        $max = 0;
        $pattern = '/^'.preg_quote($prefix, '/').'(\d+)$/';

        foreach ($existing as $code) {
            if (preg_match($pattern, (string) $code, $matches) === 1) {
                $max = max($max, (int) $matches[1]);
            }
        }

        return $max + 1;
    }

    public static function formatCode(string $prefix, int $sequence): string
    {
        return $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }
}
