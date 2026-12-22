@php
  // Menentukan warna berdasarkan status pembayaran
  $statusClass = match ($payment->status) {

    'lunas'
    => 'bg-green-100 text-green-700',

    'menunggu'
    => 'bg-yellow-100 text-yellow-700',

    'gagal'
    => 'bg-red-100 text-red-700',

    'perlu_tinjau'
    => 'bg-orange-100 text-orange-700',

    default
    => 'bg-gray-100 text-gray-700',
  };
@endphp

{{-- Menampilkan label status pembayaran --}}
<span class="inline-flex rounded-full px-3 py-1
             text-xs font-semibold {{ $statusClass }}">

  {{ $payment->statusLabel() }}

</span>