<x-admin-layout title="Detail Pembayaran">

  @php
    // Mengambil informasi reservasi
    $reservation = $payment->reservation;

    // Menentukan zona waktu operasional
    $timezone = config('fields.timezone');
  @endphp

  {{-- Judul halaman dan tombol kembali --}}
  <div class="mb-6 flex flex-wrap items-center
                justify-between gap-4">

    <div class="border-l-4 border-[#FACC15] pl-3">

      <h1 class="text-2xl font-bold text-gray-900">
        Detail Pembayaran
      </h1>

      <p class="mt-1 text-sm text-gray-500">
        Informasi transaksi pembayaran pelanggan.
      </p>

    </div>

    <a href="{{ route('admin.payments.index') }}" class="rounded-lg border border-gray-300
                  bg-white px-4 py-2.5 text-sm font-semibold
                  hover:border-black">

      Kembali

    </a>

  </div>

  <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">

    {{-- Informasi transaksi pembayaran --}}
    <section class="rounded-xl border border-gray-200
                        bg-white p-6 shadow-sm">

      <div class="mb-5 flex flex-wrap items-center
                        justify-between gap-3">

        <h2 class="text-lg font-semibold">
          Informasi Pembayaran
        </h2>

        @include('admin.payments._status', [
          'payment' => $payment
        ])

      </div>

      @php
        // Menyiapkan informasi pembayaran yang akan ditampilkan
        $paymentDetails = [
          'Order ID' => $payment->order_id ?? '-',

          'Transaction ID' => $payment->transaction_id ?? '-',

          'Penyedia Pembayaran' => ucfirst($payment->provider),

          'Metode Pembayaran' => $payment->metode
            ? ucwords(str_replace('_', ' ', $payment->metode))
            : '-',

          'Status Midtrans' => $payment->gateway_status ?? '-',

          'Tanggal Transaksi' => $payment->created_at
            ->copy()
            ->timezone($timezone)
            ->format('d/m/Y H:i') . ' WIB',

          'Waktu Pembayaran' => $payment->paid_at
            ? $payment->paid_at
              ->copy()
              ->timezone($timezone)
              ->format('d/m/Y H:i') . ' WIB'
            : '-',
        ];
      @endphp

      {{-- Menampilkan rincian pembayaran --}}
      <dl class="divide-y divide-gray-100">

        @foreach ($paymentDetails as $label => $value)

          <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-2">

            <dt class="text-sm text-gray-500">

              {{ $label }}

            </dt>

            <dd class="break-all text-sm font-medium
                                     text-gray-900 sm:text-right">

              {{ $value }}

            </dd>

          </div>

        @endforeach

      </dl>

      {{-- Nominal pembayaran --}}
      <div class="mt-4 rounded-lg bg-gray-50 p-4">

        <p class="text-sm text-gray-500">
          Nominal Transaksi
        </p>

        <p class="mt-1 text-2xl font-bold text-gray-900">

          Rp{{ number_format(
  (float) $payment->jumlah,
  0,
  ',',
  '.'
) }}

        </p>

      </div>

    </section>

    {{-- Informasi pelanggan dan reservasi --}}
    <section class="rounded-xl border border-gray-200
                        bg-white p-6 shadow-sm">

      <h2 class="mb-5 text-lg font-semibold">
        Informasi Reservasi
      </h2>

      @php
        // Menyiapkan informasi reservasi dan pelanggan
        $reservationDetails = [
          'Nomor Reservasi' => '#' . $reservation->id,

          'Nama Pelanggan' => $reservation->customer->nama ?? '-',

          'Email' => $reservation->customer->email ?? '-',

          'Nomor HP' => $reservation->customer->no_hp ?? '-',

          'Lapangan' => $reservation->field->nama ?? '-',

          'Tanggal Bermain' => $reservation->tanggal
            ->format('d/m/Y'),

          'Jam Bermain' =>
            substr($reservation->jam_mulai, 0, 5)
            . ' - '
            . substr($reservation->jam_selesai, 0, 5)
            . ' WIB',

          'Sumber Reservasi' => ucfirst($reservation->sumber),

          'Status Reservasi' => ucfirst(
            str_replace('_', ' ', $reservation->status)
          ),
        ];
      @endphp

      {{-- Menampilkan rincian reservasi --}}
      <dl class="divide-y divide-gray-100">

        @foreach ($reservationDetails as $label => $value)

          <div class="grid grid-cols-1 gap-1 py-3 sm:grid-cols-2">

            <dt class="text-sm text-gray-500">

              {{ $label }}

            </dt>

            <dd class="break-words text-sm font-medium
                                     text-gray-900 sm:text-right">

              {{ $value }}

            </dd>

          </div>

        @endforeach

      </dl>

    </section>

  </div>

  {{-- Informasi transaksi yang memerlukan peninjauan --}}
  @if ($payment->status === 'perlu_tinjau')

    <section class="mt-6 rounded-xl border border-orange-200
                          bg-orange-50 p-5">

      <h2 class="font-semibold text-orange-800">
        Pembayaran Perlu Ditinjau
      </h2>

      <p class="mt-2 text-sm text-orange-700">

        {{ $payment->review_reason
      ?? 'Transaksi memerlukan pemeriksaan lebih lanjut.' }}

      </p>

      <p class="mt-2 text-sm text-orange-700">
        Periksa transaksi pada dashboard Midtrans Sandbox.
        Status pembayaran tidak dapat diubah secara otomatis.
      </p>

    </section>

  @endif

  {{-- Pemeriksaan status transaksi --}}
  @if ($payment->canCheckStatus())

    <section class="mt-6 flex flex-wrap items-center
                          justify-between gap-4 rounded-xl border
                          border-gray-200 bg-white p-5 shadow-sm">

      <div>

        <h2 class="font-semibold text-gray-900">
          Sinkronisasi Pembayaran
        </h2>

        <p class="mt-1 text-sm text-gray-500">
          Periksa status transaksi melalui server Midtrans.
        </p>

      </div>

      <form method="POST" action="{{ route('admin.payments.check', $payment) }}">

        @csrf

        <button type="submit" class="rounded-lg bg-[#FACC15] px-5 py-2.5
                             text-sm font-semibold text-black
                             transition hover:bg-[#EAB308]">

          Cek Status Pembayaran

        </button>

      </form>

    </section>

  @endif

</x-admin-layout>