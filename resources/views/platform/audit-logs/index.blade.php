@extends('layouts.app')
@section('title', 'Audit Log')

@section('content')
<x-page-header title="Audit Log" subtitle="Riwayat perubahan administrasi dan moderasi platform.">
    <x-slot:actions>
        <a href="{{ route('platform.dashboard') }}" class="btn-secondary">Kembali ke administrasi</a>
    </x-slot:actions>
</x-page-header>

<form method="GET" action="{{ route('platform.audit-logs.index') }}" class="card mb-6 flex flex-wrap items-end gap-3 p-4">
    <label class="text-sm font-medium text-ink">
        Aksi
        <select name="action" class="input mt-1">
            <option value="">Semua aksi</option>
            @foreach(['user.suspended', 'user.restored', 'event.created', 'event.updated', 'event.deleted', 'event.suspended', 'event.restored', 'platform.settings.updated', 'super_admin.granted', 'super_admin.revoked'] as $option)
                <option value="{{ $option }}" @selected($action === $option)>{{ $option }}</option>
            @endforeach
        </select>
    </label>
    <label class="text-sm font-medium text-ink">
        Jenis target
        <select name="subject_type" class="input mt-1">
            <option value="">Semua target</option>
            @foreach(['User', 'Event', 'PlatformSetting'] as $option)
                <option value="{{ $option }}" @selected($subjectType === $option)>{{ $option }}</option>
            @endforeach
        </select>
    </label>
    <button class="btn-primary">Filter</button>
    <a href="{{ route('platform.audit-logs.index') }}" class="btn-secondary">Bersihkan</a>
</form>

<section class="card overflow-hidden">
    @forelse($logs as $log)
        <article class="border-b border-line p-5 last:border-0">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="font-display text-sm font-bold text-ink">{{ $log->action }}</p>
                    <p class="mt-1 text-xs text-muted">
                        {{ $log->actor?->name ?? 'Sistem / akun dihapus' }}
                        · {{ $log->subject_type }} #{{ $log->subject_id }}
                        · {{ $log->created_at->format('d M Y H:i:s') }}
                    </p>
                    @if($log->reason)
                        <p class="mt-2 text-sm text-muted">Alasan: {{ $log->reason }}</p>
                    @endif
                </div>
                @if($log->old_values || $log->new_values)
                    <details class="max-w-full text-xs">
                        <summary class="cursor-pointer font-semibold text-ink">Lihat perubahan</summary>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2">
                            @if($log->old_values)
                                <pre class="overflow-auto rounded bg-canvas p-3 text-muted">Sebelum: {{ json_encode($log->old_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            @endif
                            @if($log->new_values)
                                <pre class="overflow-auto rounded bg-canvas p-3 text-muted">Sesudah: {{ json_encode($log->new_values, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            @endif
                        </div>
                    </details>
                @endif
            </div>
        </article>
    @empty
        <x-empty icon="inbox" title="Belum ada catatan audit" text="Aksi moderasi dan perubahan pengaturan akan tercatat di sini." />
    @endforelse
</section>

<div class="mt-6">{{ $logs->links() }}</div>
@endsection
