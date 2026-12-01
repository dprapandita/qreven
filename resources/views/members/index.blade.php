@extends('layouts.event-management')

@section('event-content')
@php
    $roleLabels = [
        'administrator' => ['label' => 'Administrator', 'desc' => 'Kelola event, tiket, booth, rundown, pesanan, dan check-in.'],
        'finance'       => ['label' => 'Finance',       'desc' => 'Kelola konfirmasi pembayaran dan pembatalan pesanan.'],
        'check_in'      => ['label' => 'Check-in',      'desc' => 'Akses operasional validasi tiket dan QR venue hari-H.'],
    ];
@endphp

<div class="mb-5">
    <h2 class="font-display text-lg font-bold text-ink">Tim pengelola</h2>
    <p class="text-sm text-muted">Tambahkan panitia dan atur peran akses untuk event ini.</p>
</div>

<div class="grid gap-6 lg:grid-cols-3">
    <section class="card card-pad lg:col-span-1">
        <h3 class="font-display text-base font-bold text-ink">Tambah anggota</h3>
        <p class="mt-1 text-xs text-muted">Masukkan email pengguna yang sudah terdaftar di Qreven.</p>

        <form method="POST" action="{{ route('members.store', $event) }}" class="mt-5 space-y-4">
            @csrf
            <input type="hidden" name="_ui" value="1">

            <x-field name="email" label="Email pengguna" required>
                <input id="email" name="email" type="email" class="input" value="{{ old('email') }}" placeholder="panitia@contoh.com" required>
            </x-field>

            <x-field name="role" label="Peran" required>
                <select id="role" name="role" class="input" required>
                    @foreach($roles as $role)
                        @php($meta = $roleLabels[$role->value] ?? ['label' => ucfirst($role->value), 'desc' => ''])
                        <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $meta['label'] }}</option>
                    @endforeach
                </select>
            </x-field>

            <button type="submit" class="btn-accent w-full">
                <x-icon name="plus" class="size-4" /> Tambah anggota
            </button>
        </form>

        <div class="mt-6 space-y-2 border-t border-line pt-4 text-xs text-muted">
            @foreach($roleLabels as $meta)
                <p><strong class="text-ink">{{ $meta['label'] }}:</strong> {{ $meta['desc'] }}</p>
            @endforeach
        </div>
    </section>

    <section class="card overflow-hidden lg:col-span-2">
        <div class="border-b border-line px-5 py-4">
            <h3 class="font-display text-base font-bold text-ink">Daftar anggota ({{ $members->count() + 1 }})</h3>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @if($event->user)
                        <tr>
                            <td class="font-display font-bold text-ink">{{ $event->user->name }}</td>
                            <td class="text-muted">{{ $event->user->email }}</td>
                            <td><span class="badge badge-accent">Pemilik</span></td>
                            <td class="text-right text-xs text-muted">—</td>
                        </tr>
                    @endif

                    @forelse($members as $m)
                        @php($roleValue = $m->pivot->role ?? '')
                        @php($roleLabel = $roleLabels[$roleValue]['label'] ?? ucfirst(str_replace('_', ' ', $roleValue)))
                        <tr>
                            <td class="font-display font-bold text-ink">{{ $m->name }}</td>
                            <td class="text-muted">{{ $m->email }}</td>
                            <td><span class="badge badge-gray">{{ $roleLabel }}</span></td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('members.destroy', [$event, $m]) }}" onsubmit="return confirm(@js('Hapus '.$m->name.' dari tim event?'))" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="_ui" value="1">
                                    <button type="submit" class="btn-ghost btn-sm text-error hover:bg-error/10" title="Hapus anggota">
                                        <x-icon name="trash" class="size-4" />
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-sm text-muted">
                                Belum ada anggota tim tambahan. Gunakan form di samping untuk mengundang panitia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
