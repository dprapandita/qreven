@extends('layouts.app')
@section('title', 'Moderasi Event')

@section('content')
<x-page-header title="Moderasi Event" subtitle="Cari seluruh event, tinjau statusnya, lalu suspend atau pulihkan bila perlu.">
    <x-slot:actions>
        <a href="{{ route('platform.dashboard') }}" class="btn-secondary">Kembali ke administrasi</a>
    </x-slot:actions>
</x-page-header>

<form method="GET" action="{{ route('platform.events.index') }}" class="card mb-6 flex flex-wrap items-end gap-3 p-4">
    <label class="min-w-64 flex-1 text-sm font-medium text-ink">
        Cari event, subdomain, atau pemilik
        <input type="search" name="search" value="{{ $search }}" class="input mt-1" placeholder="contoh: festival atau email">
    </label>
    <label class="text-sm font-medium text-ink">
        Status
        <select name="status" class="input mt-1">
            <option value="">Semua</option>
            <option value="published" @selected($status === 'published')>Published</option>
            <option value="draft" @selected($status === 'draft')>Draft</option>
            <option value="active" @selected($status === 'active')>Tidak ditangguhkan</option>
            <option value="suspended" @selected($status === 'suspended')>Ditangguhkan</option>
        </select>
    </label>
    <button class="btn-primary">Filter</button>
    <a href="{{ route('platform.events.index') }}" class="btn-secondary">Bersihkan</a>
</form>

<section class="card overflow-hidden">
    @forelse($events as $event)
        <article class="border-b border-line p-5 last:border-0">
            <div class="flex flex-wrap items-start gap-3">
                <div class="min-w-0 flex-1">
                    <a href="{{ route('events.show', $event) }}" class="font-display text-sm font-bold text-ink hover:underline">{{ $event->nama_event }}</a>
                    <p class="mt-1 truncate text-xs text-muted">
                        {{ $event->subdomain }}.{{ config('events.base_domain') }}
                        · Pemilik: {{ $event->user?->name ?? 'Akun dihapus' }} ({{ $event->user?->email ?? '—' }})
                    </p>
                    @if($event->is_suspended)
                        <p class="mt-2 text-sm text-error">Ditangguhkan: {{ $event->suspension_reason }}</p>
                    @endif
                </div>
                <x-badge :status="$event->status" />
                @if($event->is_suspended)
                    <x-badge status="suspended" />
                    <form method="POST" action="{{ route('platform.events.restore', $event) }}">
                        @csrf
                        <button class="btn-secondary btn-sm">Pulihkan</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('platform.events.suspend', $event) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input name="reason" type="text" required minlength="5" maxlength="1000" class="input w-56 py-1.5 text-xs" placeholder="Alasan suspend">
                        <button class="btn-secondary btn-sm text-error">Suspend</button>
                    </form>
                @endif
                <a href="{{ route('events.edit', $event) }}" class="btn-ghost btn-sm">Kelola</a>
            </div>
        </article>
    @empty
        <x-empty icon="calendar" title="Event tidak ditemukan" text="Ubah filter pencarian lalu coba lagi." />
    @endforelse
</section>

<div class="mt-6">{{ $events->links() }}</div>
@endsection
