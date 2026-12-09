@extends('layouts.auth')

@section('title', 'Atur kata sandi')

@section('content')
<div>
    <p class="eyebrow">Akun Baru</p>
    <h1 class="font-display mt-2 text-3xl font-bold tracking-tight text-ink">Atur kata sandi</h1>
    <p class="mt-2 text-sm text-muted">Buat kata sandi untuk {{ $user->email }} agar dapat masuk kembali.</p>
</div>

<form method="POST" action="{{ URL::temporarySignedRoute('password.setup.store', now()->addDay(), ['user' => $user->id]) }}" class="mt-8 space-y-5">
    @csrf
    <x-field name="password" label="Kata sandi baru" required>
        <x-password-input id="password" name="password" placeholder="Minimal 8 karakter" />
    </x-field>
    <x-field name="password_confirmation" label="Ulangi kata sandi" required>
        <x-password-input id="password_confirmation" name="password_confirmation" placeholder="Ulangi kata sandi" />
    </x-field>
    <button type="submit" class="btn-primary w-full py-2.5">Simpan kata sandi</button>
</form>
@endsection
