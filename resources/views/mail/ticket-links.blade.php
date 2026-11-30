<p>Halo {{ $order->nama_pembeli ?? $order->user?->name }},</p>

<p>Terima kasih telah memesan tiket untuk {{ $order->event->nama_event }}. Berikut tautan tiket Anda:</p>

@foreach ($links as $link)
    <p>Tiket {{ $loop->iteration }}: <a href="{{ $link }}">{{ $link }}</a></p>
@endforeach

<p>Simpan tautan ini dengan baik. Setiap tautan bersifat privat dan hanya berlaku untuk satu tiket.</p>
