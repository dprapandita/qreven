@extends('layouts.app')
@section('title', 'Check-in')

@section('content')
<x-page-header title="Check-in Peserta" subtitle="Pilih event dan scan atau masukkan kode tiket untuk validasi masuk." />

@if(! $events->isEmpty())
    <section class="card card-pad mb-6">
        <h2 class="font-display text-base font-bold text-ink">QR Venue</h2>
        <p class="mt-1 text-xs text-muted">Tampilkan QR ini di layar; peserta memindainya untuk check-in sendiri. QR diperbarui otomatis setiap {{ config('events.venue_qr_ttl') }} detik.</p>
        <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-end">
            <x-field name="qr_event_id" label="Event QR" class="w-full sm:max-w-xs">
                <select id="qr_event_id" class="input" required>
                    @foreach($events as $ev)
                        <option value="{{ $ev->id }}">{{ $ev->nama_event }}</option>
                    @endforeach
                </select>
            </x-field>
            <img id="venue-qr" alt="QR venue untuk check-in" class="size-48 rounded border border-line bg-white p-2">
        </div>
    </section>
@endif

<div class="grid gap-6 lg:grid-cols-5">
    <section class="card card-pad lg:col-span-3">
        <div class="flex items-center gap-3 border-b border-line pb-4">
            <span class="grid size-10 place-items-center rounded border border-ink bg-accent text-ink">
                <x-icon name="qr" class="size-5" />
            </span>
            <div>
                <h2 class="font-display text-base font-bold text-ink">Validasi Tiket</h2>
                <p class="text-xs text-muted">Masukkan kode tiket peserta (UUID).</p>
            </div>
        </div>

        @if($events->isEmpty())
            <x-empty icon="calendar" title="Belum ada event untuk check-in" text="Buat atau bergabung ke event terlebih dahulu untuk melakukan check-in." />
        @else
            <form method="POST" action="{{ route('checkin.verify') }}" class="mt-6 space-y-5">
                @csrf
                <x-field name="event_id" label="Event" required>
                    <select id="event_id" name="event_id" class="input" required>
                        @foreach($events as $ev)
                            <option value="{{ $ev->id }}" @selected(old('event_id') === $ev->id)>{{ $ev->nama_event }}</option>
                        @endforeach
                    </select>
                </x-field>

                <x-field name="kode_tiket" label="Kode tiket" required>
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <input id="kode_tiket" name="kode_tiket" value="{{ old('kode_tiket') }}" autofocus autocomplete="off" required
                               class="input flex-1 py-3 font-mono text-sm font-semibold" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx">
                        <button type="submit" class="btn-accent px-6 py-3"><x-icon name="check" class="size-4" /> Check-in</button>
                    </div>
                </x-field>
            </form>
        @endif
    </section>

    <section class="card card-pad lg:col-span-2">
        <h2 class="font-display text-base font-bold text-ink">Hasil Terakhir</h2>
        @if(session('ticket'))
            @php
                $checkedTicket = session('ticket');
                $checkedCode = data_get($checkedTicket, 'kode_tiket');
                $checkedStatus = data_get($checkedTicket, 'status');
                $checkedStatusValue = $checkedStatus instanceof \BackedEnum ? $checkedStatus->value : $checkedStatus;
            @endphp
            <div class="mt-4 rounded-md border border-success/40 bg-success/10 p-4">
                <span class="badge badge-green">Berhasil</span>
                <p class="mt-2 font-mono text-xs font-semibold text-ink">{{ $checkedCode }}</p>
                <p class="mt-1 text-xs text-muted">Status: {{ $checkedStatusValue }}</p>
            </div>
        @else
            <p class="mt-4 text-sm text-muted">Belum ada validasi check-in pada sesi ini.</p>
        @endif
    </section>
</div>

@push('scripts')
<script>
    (() => {
        const select = document.getElementById('qr_event_id');
        const image = document.getElementById('venue-qr');

        if (!select || !image) {
            return;
        }

        const refresh = () => {
            if (select.value) {
                image.src = '{{ route('checkin.qr') }}' + '?event_id=' + encodeURIComponent(select.value) + '&t=' + Date.now();
            }
        };

        select.addEventListener('change', refresh);
        refresh();
        setInterval(refresh, {{ config('events.venue_qr_ttl') }} * 1000);
    })();
</script>
@endpush
@endsection
