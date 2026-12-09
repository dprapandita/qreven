<p>Halo {{ $invitation->name }},</p>

<p>{{ $invitation->invitedBy->name }} mengundang Anda bergabung ke tim <strong>{{ $invitation->event->nama_event }}</strong> sebagai <strong>{{ $invitation->role->value }}</strong>.</p>

<p><a href="{{ $link }}">Buka undangan</a></p>

<p>Tautan ini berlaku 24 jam dan hanya dapat digunakan sekali.</p>
