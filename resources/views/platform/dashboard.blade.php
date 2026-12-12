@extends('layouts.app')
@section('title', 'Administrasi Platform')

@section('content')
<x-page-header title="Administrasi Platform" :subtitle="'Ringkasan seluruh pengguna dan event di '.$settings->platform_name.'.'">
    <x-slot:actions>
        <a href="{{ route('platform.users.index') }}" class="btn-secondary">Kelola pengguna</a>
        <a href="{{ route('platform.events.index') }}" class="btn-secondary">Semua event</a>
        <a href="{{ route('platform.settings.edit') }}" class="btn-secondary">Pengaturan</a>
    </x-slot:actions>
</x-page-header>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Total pengguna" :value="$userCount" icon="users" hint="Akun terdaftar" />
    <x-stat label="Total event" :value="$eventCount" icon="calendar" hint="Termasuk draft" />
    <x-stat label="Event published" :value="$publishedEventCount" icon="calendar" hint="Terlihat publik" />
    <x-stat label="Menunggu pembayaran" :value="$pendingOrderCount" icon="orders" hint="Semua event" />
</div>

<section class="card mt-8 overflow-hidden">
    <div class="flex items-center justify-between border-b border-line px-5 py-4">
        <h2 class="font-display text-base font-bold text-ink">Event terbaru</h2>
        <a href="{{ route('platform.events.index') }}" class="text-xs font-semibold text-ink underline underline-offset-4 hover:text-muted">Semua event →</a>
    </div>
    @forelse($recentEvents as $event)
        <div class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-4 last:border-0">
            <div class="min-w-0 flex-1">
                <a href="{{ route('events.show', $event) }}" class="font-display text-sm font-bold text-ink hover:underline">{{ $event->nama_event }}</a>
                <p class="mt-0.5 truncate text-xs text-muted">
                    Pemilik: {{ $event->user?->name ?? 'Akun dihapus' }} · {{ $event->subdomain }}.{{ config('events.base_domain') }}
                </p>
                @if($event->is_suspended)
                    <p class="mt-1 text-xs text-error">Ditangguhkan: {{ $event->suspension_reason }}</p>
                @endif
            </div>
            <x-badge :status="$event->status" />
            @if($event->is_suspended)
                <x-badge status="suspended" />
            @endif
            @if($event->is_suspended)
                <form method="POST" action="{{ route('platform.events.restore', $event) }}">
                    @csrf
                    <button class="btn-secondary btn-sm">Pulihkan</button>
                </form>
            @else
                <form method="POST" action="{{ route('platform.events.suspend', $event) }}" class="flex flex-wrap items-center gap-2">
                    @csrf
                    <input name="reason" type="text" required minlength="5" maxlength="1000" class="input w-48 py-1.5 text-xs" placeholder="Alasan suspend">
                    <button class="btn-secondary btn-sm text-error">Suspend</button>
                </form>
            @endif
            <a href="{{ route('events.edit', $event) }}" class="btn-ghost btn-sm">Kelola</a>
        </div>
    @empty
        <x-empty icon="calendar" title="Belum ada event" text="Event yang dibuat penyelenggara akan muncul di sini." />
    @endforelse
</section>

<section class="card mt-6 overflow-hidden">
    <div class="flex items-center justify-between border-b border-line px-5 py-4">
        <h2 class="font-display text-base font-bold text-ink">Pengguna terbaru</h2>
        <a href="{{ route('platform.users.index') }}" class="text-xs font-semibold text-ink underline underline-offset-4 hover:text-muted">Semua pengguna →</a>
    </div>
    @forelse($recentUsers as $user)
        <div class="flex flex-wrap items-center gap-3 border-b border-line px-5 py-4 last:border-0">
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-ink">{{ $user->name }}</p>
                <p class="truncate text-xs text-muted">{{ $user->email }}</p>
            </div>
            @if($user->isSuperAdmin())
                <x-badge status="super_admin" />
            @else
                <span class="text-xs text-muted">Pengguna</span>
            @endif
            <span class="text-xs text-muted"><x-date :value="$user->created_at" /></span>
        </div>
    @empty
        <x-empty icon="users" title="Belum ada pengguna" text="Akun pengguna akan muncul di sini." />
    @endforelse
</section>

<section class="card mt-6 flex flex-wrap items-center justify-between gap-4 p-5">
    <div>
        <p class="eyebrow">Identitas platform</p>
        <p class="mt-1 font-display text-base font-bold text-ink">{{ $settings->platform_name }}</p>
        <p class="mt-1 text-sm text-muted">
            {{ $settings->support_email ?? 'Email dukungan belum diatur' }}
            @if($settings->support_url) · {{ $settings->support_url }} @endif
        </p>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('platform.audit-logs.index') }}" class="btn-secondary btn-sm">Lihat audit log</a>
        <a href="{{ route('platform.settings.edit') }}" class="btn-secondary btn-sm">Ubah pengaturan</a>
    </div>
</section>
@endsection
