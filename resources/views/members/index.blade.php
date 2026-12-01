@extends('layouts.event-management')

@section('event-content')
    <section class="card card-pad">
        <h2 class="font-display text-lg font-bold text-ink">Anggota tim</h2>

        <ul class="mt-4 space-y-3">
            @forelse($members as $member)
                <li>
                    <p class="font-semibold">{{ $member->name }}</p>
                    <p class="text-sm text-muted">{{ $member->email }}</p>
                </li>
            @empty
                <li class="text-muted">Belum ada anggota tambahan.</li>
            @endforelse
        </ul>
    </section>
@endsection
