@extends('layouts.auth')

@section('title', 'Undangan tim')

@section('content')
@php
    $statusLabels = [
        'pending' => 'Menunggu diterima',
        'accepted' => 'Sudah diterima',
        'expired' => 'Kedaluwarsa',
        'revoked' => 'Dicabut',
    ];
@endphp

<div>
    <p class="eyebrow">Undangan Tim</p>
    <h1 class="font-display mt-2 text-3xl font-bold tracking-tight text-ink">{{ $invitation->event->nama_event }}</h1>
    <p class="mt-2 text-sm text-muted">Anda diundang bergabung sebagai panitia event ini.</p>
</div>

<div class="mt-6 rounded-md border border-line bg-surface p-5">
    <dl class="grid gap-3 text-sm sm:grid-cols-2">
        <div><dt class="eyebrow">Nama</dt><dd class="mt-1 font-medium text-ink">{{ $invitation->name }}</dd></div>
        <div><dt class="eyebrow">Email</dt><dd class="mt-1 font-medium text-ink">{{ $invitation->email }}</dd></div>
        <div><dt class="eyebrow">Peran</dt><dd class="mt-1 font-medium text-ink">{{ ucfirst(str_replace('_', ' ', $invitation->role->value)) }}</dd></div>
        <div><dt class="eyebrow">Status</dt><dd class="mt-1 font-medium text-ink">{{ $statusLabels[$status] ?? $status }}</dd></div>
    </dl>
</div>

@if(session('error'))
    <div class="mt-5 rounded-md border border-error/40 bg-error/10 px-4 py-3 text-sm text-error">{{ session('error') }}</div>
@endif

@if($errors->any())
    <div class="mt-5 rounded-md border border-error/40 bg-error/10 px-4 py-3 text-sm text-error">
        <ul class="list-disc space-y-1 pl-4">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if($invitation->isPending())
    <form method="POST" action="{{ route('invitations.accept', ['token' => $token]) }}" class="mt-6">
        @csrf
        <button type="submit" class="btn-primary w-full py-2.5">Join Team</button>
    </form>

    <p class="mt-4 text-xs text-muted">
        Jika email ini sudah memiliki akun, Anda akan diminta masuk terlebih dahulu. Akun baru dibuat otomatis setelah verifikasi.
    </p>
@else
    <div class="mt-6 rounded-md border border-line bg-canvas px-4 py-3 text-sm text-muted">
        Undangan ini tidak dapat digunakan lagi.
    </div>
@endif
@endsection
