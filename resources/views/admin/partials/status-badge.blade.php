@props(['status' => 'menunggu_konfirmasi'])

@php
    $label = \App\Models\Order::STATUSES[$status] ?? ucfirst(str_replace('_', ' ', (string) $status));
    $badgeClass = match ($status) {
        'menunggu_konfirmasi' => 'badge-baru',
        'dikonfirmasi'        => 'badge-dikonfirmasi',
        'diproses'            => 'badge-diproses',
        'dikirim'             => 'badge-dikirim',
        'selesai'             => 'badge-selesai',
        'dibatalkan'          => 'badge-dibatalkan',
        default               => 'badge-dikonfirmasi',
    };
@endphp

<span class="badge {{ $badgeClass }}">{{ $label }}</span>
