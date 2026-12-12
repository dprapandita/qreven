@extends('layouts.app')
@section('title', 'Manajemen Pengguna')

@section('content')
<x-page-header title="Manajemen Pengguna" subtitle="Cari akun dan tangguhkan akses akun yang melanggar kebijakan.">
    <x-slot:actions>
        <a href="{{ route('platform.dashboard') }}" class="btn-secondary">Kembali ke administrasi</a>
    </x-slot:actions>
</x-page-header>

<form method="GET" action="{{ route('platform.users.index') }}" class="card mb-6 flex flex-wrap items-end gap-3 p-4">
    <label class="min-w-64 flex-1 text-sm font-medium text-ink">
        Cari nama atau email
        <input type="search" name="search" value="{{ $search }}" class="input mt-1" placeholder="contoh: nama@email.com">
    </label>
    <button class="btn-primary">Cari</button>
    @if($search !== '')
        <a href="{{ route('platform.users.index') }}" class="btn-secondary">Bersihkan</a>
    @endif
</form>

<section class="card overflow-hidden">
    @forelse($users as $user)
        <article class="border-b border-line p-5 last:border-0">
            <div class="flex flex-wrap items-start gap-3">
                <div class="min-w-0 flex-1">
                    <p class="truncate font-display text-sm font-bold text-ink">{{ $user->name }}</p>
                    <p class="truncate text-xs text-muted">{{ $user->email }}</p>
                    <p class="mt-1 text-xs text-muted">Bergabung <x-date :value="$user->created_at" /></p>
                    @if(! $user->isActive())
                        <p class="mt-2 text-sm text-error">Ditangguhkan: {{ $user->suspension_reason }}</p>
                    @endif
                </div>
                @if($user->isSuperAdmin())
                    <x-badge status="super_admin" />
                    <span class="text-xs text-muted">Kelola akses melalui terminal</span>
                @elseif($user->isActive())
                    <x-badge status="active" />
                    <form method="POST" action="{{ route('platform.users.suspend', $user) }}" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input name="reason" type="text" required minlength="5" maxlength="1000" class="input w-56 py-1.5 text-xs" placeholder="Alasan penangguhan">
                        <button class="btn-secondary btn-sm text-error">Tangguhkan</button>
                    </form>
                @else
                    <x-badge status="suspended" />
                    <form method="POST" action="{{ route('platform.users.restore', $user) }}">
                        @csrf
                        <button class="btn-secondary btn-sm">Aktifkan kembali</button>
                    </form>
                @endif
            </div>
        </article>
    @empty
        <x-empty icon="users" title="Pengguna tidak ditemukan" text="Ubah kata pencarian lalu coba lagi." />
    @endforelse
</section>

<div class="mt-6">{{ $users->links() }}</div>
@endsection
