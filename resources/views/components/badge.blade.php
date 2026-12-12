@props(['status' => null])
@php
    $value = $status instanceof \BackedEnum ? $status->value : $status;
    $key = strtolower((string) $value);
    $color = match (true) {
        in_array($key, ['paid','lunas','confirmed','approved','disetujui','published','active','checked_in','used','success','tersedia']) => 'badge-green',
        in_array($key, ['pending','waiting','menunggu','draft','unpaid','review']) => 'badge-amber',
        in_array($key, ['cancelled','canceled','dibatalkan','rejected','ditolak','expired','failed','refunded','dipesan','suspended']) => 'badge-red',
        $key === '' => 'badge-gray',
        default => 'badge-accent',
    };
    $labels = [
        'draft' => 'Draft', 'published' => 'Terbit', 'pending' => 'Menunggu', 'menunggu' => 'Menunggu',
        'paid' => 'Lunas', 'confirmed' => 'Dikonfirmasi', 'approved' => 'Disetujui', 'disetujui' => 'Disetujui',
        'rejected' => 'Ditolak', 'ditolak' => 'Ditolak', 'cancelled' => 'Dibatalkan', 'canceled' => 'Dibatalkan',
        'dibatalkan' => 'Dibatalkan', 'expired' => 'Kedaluwarsa', 'used' => 'Terpakai', 'checked_in' => 'Check-in',
        'active' => 'Aktif', 'failed' => 'Gagal', 'tersedia' => 'Tersedia', 'dipesan' => 'Dipesan',
        'suspended' => 'Ditangguhkan',
    ];
    $label = $labels[$key] ?? ($key === '' ? '—' : ucfirst(str_replace('_', ' ', $key)));
@endphp
<span {{ $attributes->merge(['class' => "badge $color"]) }}>{{ $slot->isEmpty() ? $label : $slot }}</span>
