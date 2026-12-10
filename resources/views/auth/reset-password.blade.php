@extends('layouts.auth')

@section('title', 'Atur ulang kata sandi')

@section('content')
<div>
    <p class="eyebrow">Pemulihan Akun</p>
    <h1 class="font-display mt-2 text-3xl font-bold tracking-tight text-ink">Atur ulang kata sandi</h1>
    <p class="mt-2 text-sm text-muted">Buat kata sandi baru untuk akun Anda.</p>
</div>

<form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-5">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <x-field name="email" label="Email">
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autofocus autocomplete="email" class="input" placeholder="kamu@email.com">
    </x-field>
    <x-field name="password" label="Kata sandi baru" required>
        <x-password-input id="password" name="password" placeholder="Minimal 8 karakter" />
    </x-field>
    <x-field name="password_confirmation" label="Ulangi kata sandi" required>
        <x-password-input id="password_confirmation" name="password_confirmation" placeholder="Ulangi kata sandi" />
    </x-field>

    <button type="submit" class="btn-primary w-full py-2.5">Perbarui kata sandi</button>
</form>
@endsection
