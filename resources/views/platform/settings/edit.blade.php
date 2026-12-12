@extends('layouts.app')
@section('title', 'Pengaturan Platform')

@section('content')
<x-page-header title="Pengaturan Platform" subtitle="Atur nama platform dan informasi kontak yang tampil kepada pengguna.">
    <x-slot:actions>
        <a href="{{ route('platform.dashboard') }}" class="btn-secondary">Kembali ke administrasi</a>
    </x-slot:actions>
</x-page-header>

<form method="POST" action="{{ route('platform.settings.update') }}" class="card max-w-2xl space-y-5 p-6">
    @csrf
    @method('PUT')

    <x-field name="platform_name" label="Nama platform">
        <input id="platform_name" name="platform_name" type="text" value="{{ old('platform_name', $settings->platform_name) }}" required maxlength="100" class="input">
    </x-field>

    <x-field name="support_email" label="Email dukungan">
        <input id="support_email" name="support_email" type="email" value="{{ old('support_email', $settings->support_email) }}" maxlength="255" class="input" placeholder="support@example.com">
    </x-field>

    <x-field name="support_url" label="URL pusat bantuan">
        <input id="support_url" name="support_url" type="url" value="{{ old('support_url', $settings->support_url) }}" maxlength="2048" class="input" placeholder="https://example.com/help">
    </x-field>

    <p class="rounded-md border border-line bg-canvas px-4 py-3 text-sm text-muted">
        Kredensial payment gateway dan rahasia integrasi tetap dikelola melalui environment server, bukan halaman ini.
    </p>

    <div class="flex justify-end">
        <button class="btn-primary">Simpan pengaturan</button>
    </div>
</form>
@endsection
