@extends('layouts.auth')

@section('title', 'Lupa kata sandi')

@section('content')
<div>
    <p class="eyebrow">Pemulihan Akun</p>
    <h1 class="font-display mt-2 text-3xl font-bold tracking-tight text-ink">Lupa kata sandi?</h1>
    <p class="mt-2 text-sm text-muted">Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.</p>
</div>

@if(session('status'))
    <div class="mt-6 rounded-md border border-success/40 bg-success/10 px-4 py-3 text-sm text-success">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
    @csrf
    <x-field name="email" label="Email">
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email" class="input" placeholder="kamu@email.com">
    </x-field>

    <button type="submit" class="btn-primary w-full py-2.5">Kirim tautan pemulihan</button>
</form>

<p class="mt-8 text-center text-sm text-muted">
    <a href="{{ route('login') }}" class="font-semibold text-ink underline underline-offset-4 hover:text-muted">Kembali ke halaman masuk</a>
</p>
@endsection
