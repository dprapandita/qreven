@extends('layouts.event-management')

@section('event-content')
@php
    $canManage = auth()->user() && $event->canBeManagedBy(auth()->user());
@endphp

    <div class="mb-5">
        <h2 class="font-display text-lg font-bold text-ink">Pemesanan booth</h2>
        <p class="text-sm text-muted">
            Pengajuan dari vendor untuk booth di event ini.
        </p>
    </div>

    <div class="card overflow-hidden">
        @if($bookings->isEmpty())
            <x-empty
                icon="users"
                title="Belum ada pemesanan booth"
                text="Pengajuan vendor akan tampil di sini."
            />
        @else
            <div class="overflow-x-auto">
                <table class="data-table">
                    <thead>
                    <tr>
                        <th scope="col">Booth</th>
                        <th scope="col">Pemesan</th>
                        <th scope="col">Email</th>
                        <th scope="col">Catatan</th>
                        <th scope="col">Status</th>
                        <th scope="col">Diajukan</th>
                        @if($canManage)
                            <th scope="col" class="text-right">Aksi</th>
                        @endif
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($bookings as $booking)
                        <tr>
                            <td class="font-display font-bold text-ink">
                                {{ $booking->booth?->nama_booth ?? '—' }}
                            </td>
                            <td class="font-semibold text-ink">
                                {{ $booking->user?->name ?? '—' }}
                            </td>
                            <td class="text-muted">
                                {{ $booking->user?->email ?? '—' }}
                            </td>
                            <td>{{ $booking->catatan ?? '—' }}</td>
                            <td>
                                <x-badge :status="$booking->status" />
                            </td>
                            <td class="whitespace-nowrap text-xs text-muted">
                                <x-date :value="$booking->created_at" />
                            </td>
                            @if($canManage)
                                <td class="whitespace-nowrap text-right">
                                    @if($booking->status === \App\Enums\BoothBookingStatus::Pending)
                                        <form method="POST" action="{{ route('booth-bookings.update', [$event, $booking]) }}" class="inline">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="status" value="disetujui">
                                            <button type="submit" class="btn-accent btn-sm">Setujui</button>
                                        </form>
                                        <form method="POST" action="{{ route('booth-bookings.update', [$event, $booking]) }}" onsubmit="return confirm('Tolak pengajuan booth ini?')" class="inline">
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="status" value="ditolak">
                                            <button type="submit" class="btn-ghost btn-sm text-error hover:bg-error/10">Tolak</button>
                                        </form>
                                    @elseif($booking->status === \App\Enums\BoothBookingStatus::Approved)
                                        <form method="POST" action="{{ route('booth-bookings.cancel', [$event, $booking]) }}" onsubmit="return confirm('Batalkan booking booth ini dan buka kembali ketersediaannya?')" class="inline">
                                            @csrf
                                            <input type="hidden" name="_ui" value="1">
                                            <button type="submit" class="btn-ghost btn-sm text-error hover:bg-error/10">Batalkan</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-muted">—</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <x-pager :items="$bookings" />
        @endif
    </div>
@endsection
