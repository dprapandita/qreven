@extends('layouts.event-management')

@section('event-content')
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
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <x-pager :items="$bookings" />
        @endif
    </div>
@endsection
