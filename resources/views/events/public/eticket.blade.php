@php use App\Enums\TicketStatus; @endphp
    <!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>E-Tiket · {{ $event->nama_event }} · {{ $platformSettings?->platform_name ?? config('app.name', 'Qreven') }}</title>
    <meta name="description" content="Tiket masuk untuk {{ $event->nama_event }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link
        href="https://fonts.bunny.net/css?family=inter:400,500,600,700|space-grotesk:500,600,700|jetbrains-mono:400,500,600&display=swap"
        rel="stylesheet">
    <x-theme-init/>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.event-style')
</head>
<body class="min-h-screen bg-canvas text-ink">

<header class="border-b border-line bg-surface">
    <div class="mx-auto flex h-16 max-w-md items-center justify-between px-5">
        <div class="flex items-center gap-2.5">
            <span class="grid size-8 place-items-center rounded border border-ink bg-accent text-ink">
                <x-icon name="qr" class="size-4"/>
            </span>
            <span
                class="font-display text-base font-bold tracking-tight text-ink">{{ $platformSettings?->platform_name ?? config('app.name', 'Qreven') }}</span>
        </div>
        <x-theme-toggle/>
    </div>
</header>

<main class="mx-auto max-w-md px-5 py-10">
    @php
        $statusLabel = match ($ticket->status) {
            TicketStatus::Valid => 'Belum check-in',
            TicketStatus::CheckedIn => 'Sudah check-in',
            TicketStatus::Cancelled => 'Dibatalkan',
        };
        $buyerName = $ticket->ticketOrder->nama_pembeli ?? $ticket->ticketOrder->user?->name;
    @endphp

    <div class="card card-pad">
        <p class="font-mono text-xs uppercase tracking-widest text-muted">E-Tiket</p>
        <h1 class="font-display mt-2 text-2xl font-bold leading-tight tracking-tight text-ink">{{ $event->nama_event }}</h1>
        <p class="mt-1 text-sm text-muted">Tunjukkan tiket ini di pintu masuk.</p>

        <div class="mt-6 border-y border-line">
            <div class="flex items-center justify-between gap-4 border-b border-line py-3">
                <span class="font-mono text-xs text-muted">Jenis tiket</span>
                <span class="text-right text-sm font-semibold text-ink">{{ $ticket->ticketType?->nama_tiket }}</span>
            </div>
            <div class="flex items-center justify-between gap-4 border-b border-line py-3">
                <span class="font-mono text-xs text-muted">Atas nama</span>
                <span class="text-right text-sm font-semibold text-ink">{{ $buyerName }}</span>
            </div>
            <div class="flex items-center justify-between gap-4 border-b border-line py-3">
                <span class="font-mono text-xs text-muted">Kode tiket</span>
                <span class="font-mono text-xs font-semibold text-ink">{{ $ticket->kode_tiket }}</span>
            </div>
            <div class="flex items-center justify-between gap-4 py-3">
                <span class="font-mono text-xs text-muted">Status</span>
                <span
                    class="badge {{ $ticket->status === TicketStatus::Valid ? 'badge-green' : 'badge-red' }}">{{ $statusLabel }}</span>
            </div>
        </div>

        @if($ticket->checked_in_at)
            <p class="mt-6 font-semibold">
                Sudah check-in pukul
                {{ $ticket->checked_in_at->timezone($event->timezone ?: 'UTC')->format('H:i T') }}.
            </p>
        @else
            <a href="{{ route('event.eticket.scan', ['event_subdomain' => $event->subdomain, 'token' => $token]) }}" class="btn btn-primary mt-8 flex w-full items-center justify-center gap-2 py-3 text-base">
                <x-icon name="qr" class="size-5" />
                Scan QR di pintu
            </a>
        @endif
    </div>
</main>

<footer class="border-t border-line bg-surface py-8 text-center font-mono text-xs text-muted">
    Dikelola dengan {{ $platformSettings?->platform_name ?? config('app.name', 'Qreven') }}
</footer>
</body>
</html>
