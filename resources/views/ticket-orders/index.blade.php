@extends('layouts.event-management')

@section('event-content')
@php
    $current = request('status', 'all');
    $filters = [
        'all' => 'Semua',
        'pending' => 'Menunggu',
        'paid' => 'Lunas',
        'expired' => 'Kedaluwarsa',
        'cancelled' => 'Dibatalkan',
    ];
@endphp

<div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h2 class="font-display text-lg font-bold text-ink">Pesanan tiket</h2>
        <p class="text-sm text-muted">Pantau pembelian dan status pembayaran.</p>
    </div>
    <div class="inline-flex flex-wrap rounded-md border border-line bg-surface p-1">
        @foreach($filters as $key => $label)
            <a href="{{ request()->fullUrlWithQuery(['status' => $key === 'all' ? null : $key, 'page' => null]) }}"
               class="rounded px-3 py-1.5 text-xs font-medium transition-colors duration-150 {{ $current === $key ? 'bg-ink text-surface' : 'text-muted hover:text-ink' }}">{{ $label }}</a>
        @endforeach
    </div>
</div>

<div class="card overflow-hidden">
    @if($ticketOrders->isEmpty())
        <x-empty icon="orders" title="Belum ada pesanan" text="Pesanan akan muncul di sini setelah peserta membeli tiket." />
    @else
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pembeli</th>
                        <th>Item</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($ticketOrders as $o)
                    @php
                        $itemSummary = $o->items->map(fn ($item) => $item->quantity.'× '.($item->ticketType?->nama_tiket ?? 'Tiket'))->implode(', ');
                    @endphp
                    <tr>
                        <td class="font-mono text-xs font-semibold text-ink">#{{ \Illuminate\Support\Str::limit($o->id, 8, '') }}</td>
                        <td>
                            <p class="font-semibold text-ink">
                                {{ $o->nama_pembeli ?? $o->user?->name ?? '—' }}
                            </p>
                            <p class="text-xs text-muted">
                                {{ $o->email_pembeli ?? $o->user?->email ?? '—' }}
                            </p>
                        </td>
                        <td class="text-xs text-muted">{{ $itemSummary ?: ($o->tickets->count().' tiket') }}</td>
                        <td class="font-mono text-sm font-semibold text-ink"><x-money :value="$o->total_harga ?? 0" /></td>
                        <td><x-badge :status="$o->status_pembayaran ?? null" /></td>
                        <td class="whitespace-nowrap text-xs text-muted"><x-date :value="$o->created_at ?? null" /></td>
                        <td class="whitespace-nowrap text-right">
                            @if($o->isPending())
                                <form method="POST" action="{{ route('orders.pay', [$event, $o]) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-primary btn-sm">
                                        Konfirmasi pembayaran
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('orders.cancel', [$event, $o]) }}" onsubmit="return confirm('Batalkan pesanan ini dan kembalikan kuota tiket?')" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-ghost btn-sm text-error hover:bg-error/10">
                                        Batalkan
                                    </button>
                                </form>
                            @elseif($o->isPaid())
                                <form method="POST" action="{{ route('orders.resend', [$event, $o]) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-secondary btn-sm">
                                        Kirim ulang tiket
                                    </button>
                                </form>
                            @else
                                <span class="text-xs text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <x-pager :items="$ticketOrders" />
    @endif
</div>
@endsection
