@extends('layouts.app', [
  'title' => 'Reservasi Saya | SportHub'
])

@section('content')

  <div class="mx-auto max-w-6xl">

    {{-- Judul halaman --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">

      <h1 class="border-l-4 border-[#FACC15] pl-3 text-2xl font-bold">
        Reservasi Saya
      </h1>

      <a href="{{ route('fields.index') }}" class="rounded-lg bg-[#FACC15] px-4 py-2.5 text-sm font-semibold
                                text-black transition hover:bg-[#EAB308]">

        Booking Lapangan

      </a>

    </div>

    {{-- Daftar label status reservasi --}}
    @php
      $statusLabels = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'dipesan' => 'Dipesan',
        'selesai' => 'Selesai',
        'batal' => 'Batal',
        'kedaluwarsa' => 'Kedaluwarsa',
      ];
    @endphp

    {{-- Form pencarian dan filter reservasi --}}
    <form method="GET" action="{{ route('reservations.index') }}"
      class="mb-6 rounded-xl border border-gray-200 bg-white p-5">

      <div class="grid items-end gap-4 md:grid-cols-[2fr_1fr_auto]">

        <div>

          <label for="search" class="mb-2 block text-sm font-semibold">

            Cari Reservasi

          </label>

          <input type="text" id="search" name="search" value="{{ $filters['search'] ?? '' }}"
            placeholder="Nama lapangan atau nomor reservasi" maxlength="100" class="w-full rounded-lg border border-gray-300
                                            px-3.5 py-2.5 text-sm outline-none
                                            transition focus:border-[#FACC15]
                                            focus:ring-2 focus:ring-[#FACC15]/30">

          @error('search')
            <p class="mt-1 text-xs text-red-600">
              {{ $message }}
            </p>
          @enderror

        </div>

        <div>

          <label for="status" class="mb-2 block text-sm font-semibold">

            Status Reservasi

          </label>

          <select id="status" name="status" class="w-full rounded-lg border border-gray-300
                                             bg-white px-3.5 py-2.5 text-sm outline-none
                                             transition focus:border-[#FACC15]
                                             focus:ring-2 focus:ring-[#FACC15]/30">

            <option value="">
              Semua Status
            </option>

            @foreach ($statusLabels as $value => $label)

              <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>

                {{ $label }}

              </option>

            @endforeach

          </select>

          @error('status')
            <p class="mt-1 text-xs text-red-600">
              {{ $message }}
            </p>
          @enderror

        </div>

        <div class="flex gap-2">

          <button type="submit" class="rounded-lg bg-[#FACC15] px-4 py-2.5
                                             text-sm font-semibold text-black
                                             hover:bg-[#EAB308]">

            Cari

          </button>

          <a href="{{ route('reservations.index') }}" class="rounded-lg border border-gray-300
                                        px-4 py-2.5 text-sm font-semibold
                                        hover:border-black">

            Reset

          </a>

        </div>

      </div>

    </form>

    {{-- Menampilkan jumlah hasil pencarian --}}
    <p class="mb-4 text-sm text-gray-500">

      {{ $reservations->total() }} reservasi ditemukan

    </p>

    {{-- Menampilkan riwayat reservasi pelanggan --}}
    <div class="grid gap-5 md:grid-cols-2">

      @forelse ($reservations as $reservation)

          @php

            // Mengambil data pembayaran dan status reservasi
            $payment = $reservation->payment;

            $status = $reservation->effectiveStatus();

            // Menentukan warna status reservasi
            $statusClass = match ($status) {
              'menunggu_pembayaran'
              => 'bg-yellow-100 text-yellow-800',

              'dipesan', 'selesai'
              => 'bg-green-100 text-green-700',

              'batal', 'kedaluwarsa'
              => 'bg-red-100 text-red-700',

              default
              => 'bg-gray-100 text-gray-700',
            };

            // Menentukan informasi pembayaran berdasarkan status transaksi
            $paymentLabel = match (true) {

              // Pembayaran yang memerlukan pemeriksaan admin
              $payment?->status === 'perlu_tinjau'
              => 'Perlu Ditinjau',

              // Pembayaran yang telah berhasil diverifikasi
              $payment?->status === 'lunas'
              => 'Lunas',

              // Transaksi atau sesi pembayaran yang dibatalkan
              $payment?->status === 'gagal'
              && in_array(
                $payment->gateway_status,
                ['cancel', 'snap_cancelled'],
                true
              )
              => 'Dibatalkan',

              // Pembayaran yang gagal diproses
              $payment?->status === 'gagal'
              => 'Tidak Berhasil',

              // Pembayaran yang melewati batas waktu
              $payment?->status === 'kedaluwarsa'
              => 'Kedaluwarsa',

              // Pembayaran reservasi offline dikelola oleh admin
              $reservation->sumber === 'offline'
              => 'Dikelola Admin',

              // Reservasi yang dibatalkan sebelum membuat pembayaran
              $status === 'batal'
              => 'Tidak Dibayar',

              // Reservasi yang melewati batas pembayaran
              $status === 'kedaluwarsa'
              => 'Kedaluwarsa',

              // Transaksi yang masih diverifikasi setelah batas pembayaran
              $payment?->status === 'menunggu'
              && $reservation->batas_pembayaran
              && $reservation->batas_pembayaran
                ->lessThanOrEqualTo(now())
              => 'Memeriksa Pembayaran',

              // Pembayaran yang belum diselesaikan pelanggan
              default
              => 'Belum Lunas',
            };

            // Menentukan warna informasi pembayaran
            $paymentClass = match ($paymentLabel) {

              'Lunas'
              => 'text-green-700',

              'Dibatalkan', 'Tidak Berhasil'
              => 'text-red-600',

              'Belum Lunas', 'Memeriksa Pembayaran', 'Perlu Ditinjau'
              => 'text-yellow-700',

              default
              => 'text-gray-600',
            };

          @endphp

          <article class="flex flex-col overflow-hidden rounded-xl
                                                              border border-gray-200 bg-white shadow-sm">

            {{-- Nomor dan status reservasi --}}
            <div class="flex flex-wrap items-center justify-between
                                                              gap-2 border-b border-gray-100 px-5 py-4">

              <p class="text-sm font-semibold">

                Reservasi #{{ $reservation->id }}

              </p>

              <span class="rounded-full px-3 py-1 text-xs
                                                                   font-semibold {{ $statusClass }}">

                {{ $statusLabels[$status] ?? $status }}

              </span>

            </div>

            {{-- Informasi lapangan dan jadwal --}}
            <div class="flex flex-1 flex-col p-5">

              <div class="flex items-start gap-4">

                <img src="{{ $reservation->field->photo_url }}" alt="{{ $reservation->field->nama }}" class="h-20 w-24 rounded-lg border
                                                                     border-gray-200 object-cover">

                <div class="min-w-0 flex-1">

                  <h2 class="font-bold text-[#0A0A0A]">

                    {{ $reservation->field->nama }}

                  </h2>

                  <p class="mt-1 text-sm text-gray-500">

                    {{ $reservation->field->jenis }}

                    ·

                    {{ ucfirst($reservation->sumber) }}

                  </p>

                  <p class="mt-2 text-sm text-gray-700">

                    {{ $reservation->tanggal->translatedFormat('d F Y') }}

                  </p>

                  <p class="mt-1 text-sm text-gray-700">

                    {{ substr($reservation->jam_mulai, 0, 5) }}

                    –

                    {{ substr($reservation->jam_selesai, 0, 5) }}

                    WIB

                  </p>

                </div>

              </div>

              {{-- Informasi biaya dan pembayaran --}}
              <div class="mt-5 flex flex-wrap items-center
                                                                  justify-between gap-3 border-t
                                                                  border-gray-100 pt-4">

                <div>

                  <p class="text-xs text-gray-500">
                    Total Biaya
                  </p>

                  <p class="mt-1 text-lg font-bold">

                    Rp{{ number_format(
          $reservation->total_biaya,
          0,
          ',',
          '.'
        ) }}

                  </p>

                </div>

                <div class="text-right">

                  <p class="text-xs text-gray-500">
                    Pembayaran
                  </p>

                  {{-- Menampilkan informasi status pembayaran --}}
                  <p class="mt-1 text-sm font-semibold {{ $paymentClass }}">

                    {{ $paymentLabel }}

                  </p>

                </div>

              </div>

              {{-- Navigasi detail dan aksi pembayaran --}}
              <div class="mt-auto flex flex-wrap gap-2 pt-5">

                <a href="{{ route('booking.show', $reservation) }}" class="flex-1 rounded-lg border border-gray-300
                                                                    px-4 py-2.5 text-center text-sm font-semibold
                                                                    hover:border-black">

                  Lihat Detail

                </a>

                @if ($reservation->canCancelOnline())

                  <a href="{{ route('booking.show', $reservation) }}" class="flex-1 rounded-lg bg-[#FACC15]
                                                                                  px-4 py-2.5 text-center text-sm
                                                                                  font-semibold text-black
                                                                                  hover:bg-[#EAB308]">

                    Lanjutkan Pembayaran

                  </a>

                @endif

              </div>

              {{-- Pemeriksaan pembayaran melalui server --}}
              @if (
                      $reservation->sumber === 'online'
                      && $reservation->status === 'menunggu_pembayaran'
                      && $payment?->provider === 'midtrans'
                      && $payment?->status === 'menunggu'
                    )

                    <form method="POST" action="{{ route(
                  'booking.payment-status',
                  $reservation
                ) }}" class="mt-2">

                      @csrf

                      <button type="submit" class="w-full rounded-lg border
                                                                                                           border-gray-300 px-3 py-2.5
                                                                                                           text-sm font-semibold
                                                                                                           hover:border-black">

                        Cek Status Pembayaran

                      </button>

                    </form>

              @endif

              {{-- Pembatalan reservasi --}}
              @include('reservations._cancel-button')

            </div>

          </article>

      @empty

        {{-- Tampilan ketika tidak ada riwayat reservasi --}}
        <div class="rounded-xl border border-dashed border-gray-300
                                                bg-white px-6 py-12 text-center md:col-span-2">

          <h2 class="text-lg font-semibold">

            Tidak ada reservasi ditemukan

          </h2>

          <p class="mt-2 text-sm text-gray-500">

            Reservasi Anda akan tampil di sini.

          </p>

          <a href="{{ route('fields.index') }}" class="mt-5 inline-block rounded-lg bg-[#FACC15]
                                                  px-4 py-2.5 text-sm font-semibold
                                                  text-black hover:bg-[#EAB308]">

            Pilih Lapangan

          </a>

        </div>

      @endforelse

    </div>

    {{-- Navigasi halaman riwayat reservasi --}}
    <div class="mt-6">

      {{ $reservations->links() }}

    </div>

  </div>

@endsection