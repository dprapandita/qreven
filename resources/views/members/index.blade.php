@extends('layouts.event-management')

@section('event-content')
@php
    $roleLabels = [
        'administrator' => ['label' => 'Administrator', 'desc' => 'Kelola event, tiket, booth, rundown, pesanan, dan check-in.'],
        'finance'       => ['label' => 'Finance',       'desc' => 'Kelola konfirmasi pembayaran dan pembatalan pesanan.'],
        'check_in'      => ['label' => 'Check-in',      'desc' => 'Akses operasional validasi tiket dan QR venue hari-H.'],
    ];
@endphp

@if(session('invitation_link'))
<div class="mb-5 rounded-md border border-line bg-surface p-4">
    <p class="font-mono text-[11px] uppercase tracking-wider text-muted">Tautan undangan (tampil sekali)</p>
    <div class="mt-2 flex flex-col gap-2 sm:flex-row">
        <input id="invitation-link" readonly value="{{ session('invitation_link') }}" class="input flex-1 font-mono text-xs">
        <button type="button" class="btn-secondary btn-sm" data-copy-invitation>Salin tautan</button>
    </div>
</div>
@endif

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
        <div class="mt-6 space-y-4 border-t border-line pt-5">
            <div>
                <h3 class="font-display text-base font-bold text-ink">Undang anggota baru</h3>
                <p class="mt-1 text-xs text-muted">Kirim tautan undangan sekali pakai. Akun dibuat otomatis bila email belum terdaftar.</p>
            </div>

            <form method="POST" action="{{ route('invitations.store', $event) }}" class="space-y-4">
                @csrf
                <div class="space-y-1.5">
                    <label for="invitation_name" class="label">Nama penerima <span class="text-error">*</span></label>
                    <input id="invitation_name" name="name" type="text" class="input" value="{{ old('name') }}" required>
                    @error('name')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div class="space-y-1.5">
                    <label for="invitation_email" class="label">Email penerima <span class="text-error">*</span></label>
                    <input id="invitation_email" name="email" type="email" class="input" value="{{ old('email') }}" required>
                    @error('email')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div class="space-y-1.5">
                    <label for="invitation_role" class="label">Peran <span class="text-error">*</span></label>
                    <select id="invitation_role" name="role" class="input" required>
                        @foreach($roles as $role)
                            @php($meta = $roleLabels[$role->value] ?? ['label' => ucfirst($role->value)])
                            <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                    @error('role')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="btn-accent w-full">
                    <x-icon name="plus" class="size-4" /> Buat undangan
                </button>
            </form>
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
    <section class="card overflow-hidden lg:col-span-3">
        <div class="border-b border-line px-5 py-4">
            <h3 class="font-display text-base font-bold text-ink">Undangan tim ({{ $invitations->count() }})</h3>
        </div>

        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama / Email</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th>Berlaku sampai</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invitations as $invitation)
                        @php($status = $invitation->status())
                        @php($badge = match($status) {
                            'accepted' => 'badge-green',
                            'pending' => 'badge-accent',
                            'expired' => 'badge-red',
                            default => 'badge-gray',
                        })
                        <tr>
                            <td>
                                <div class="font-display font-bold text-ink">{{ $invitation->name }}</div>
                                <div class="text-xs text-muted">{{ $invitation->email }}</div>
                            </td>
                            <td><span class="badge badge-gray">{{ ucfirst(str_replace('_', ' ', $invitation->role->value)) }}</span></td>
                            <td>
                                <span class="badge {{ $badge }}">{{ ucfirst($status) }}</span>
                                @if($invitation->acceptedBy)
                                    <div class="mt-1 text-xs text-muted">{{ $invitation->acceptedBy->name }}</div>
                                @endif
                            </td>
                            <td class="text-xs text-muted">{{ $invitation->expires_at->format('d M Y H:i') }}</td>
                            <td class="text-right">
                                <div class="flex flex-wrap justify-end gap-2">
                                    @if($invitation->accepted_at === null && $invitation->revoked_at === null)
                                        <form method="POST" action="{{ route('invitations.resend', [$event, $invitation]) }}">
                                            @csrf
                                            <button type="submit" class="btn-secondary btn-sm">Kirim ulang</button>
                                        </form>
                                    @endif
                                    @if($invitation->accepted_at === null && $invitation->revoked_at === null)
                                        <form method="POST" action="{{ route('invitations.revoke', [$event, $invitation]) }}" onsubmit="return confirm(@js('Cabut undangan untuk '.$invitation->email.'?'))">
                                            @csrf
                                            <button type="submit" class="btn-ghost btn-sm text-error hover:bg-error/10">Cabut</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-sm text-muted">Belum ada undangan tim.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>

@push('scripts')
<script>
    document.querySelector('[data-copy-invitation]')?.addEventListener('click', async (event) => {
        const input = document.getElementById('invitation-link');

        if (!input) return;

        try {
            await navigator.clipboard.writeText(input.value);
            event.currentTarget.textContent = 'Tersalin';
        } catch {
            input.select();
        }
    });
</script>
@endpush
@endsection
