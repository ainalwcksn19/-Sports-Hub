@extends('layouts.app', [
  'title' => 'Konfirmasi Booking | SportHub'
])

@section('content')

  <div class="mx-auto max-w-4xl">

    {{-- Judul halaman --}}
    <h1 class="mb-6 border-l-4 border-[#FACC15] pl-3 text-2xl font-bold">
      Konfirmasi Booking
    </h1>

    {{-- Informasi status reservasi --}}
    <section class="mb-6 rounded-xl border border-gray-200 bg-white p-6">

      <div class="flex flex-wrap items-center justify-between gap-3">

        <div>

          <p class="text-xs text-gray-500">
            Nomor Reservasi
          </p>

          <h2 class="mt-1 text-xl font-bold">
            #{{ $reservation->id }}
          </h2>

        </div>

        @php
          $statusLabel = $expired
            ? 'Kedaluwarsa'
            : match ($reservation->status) {
              'menunggu_pembayaran' => 'Menunggu Pembayaran',
              'dipesan' => 'Dipesan',
              'selesai' => 'Selesai',
              'batal' => 'Batal',
              default => 'Kedaluwarsa',
            };
        @endphp

        <span class="rounded-full px-3 py-1.5 text-xs font-semibold
                      {{ $expired || $reservation->status === 'batal'
    ? 'bg-red-100 text-red-700'
    : ($reservation->status === 'menunggu_pembayaran'
      ? 'bg-yellow-100 text-yellow-800'
      : 'bg-green-100 text-green-700') }}">

          {{ $statusLabel }}

        </span>

      </div>

      @if ($expired)

        <div class="mt-5 rounded-lg bg-red-50 p-4 text-sm text-red-700">
          Batas pembayaran telah berakhir. Silakan melakukan booking ulang.
        </div>

      @elseif ($reservation->status === 'menunggu_pembayaran')

        <div class="mt-5 rounded-lg bg-yellow-50 p-4">

          <p class="text-sm font-semibold text-yellow-900">
            Reservasi menunggu pembayaran
          </p>

          <p class="mt-2 text-sm text-yellow-800">

            Batas pembayaran:

            <strong>
              {{ $reservation->batas_pembayaran
          ?->copy()
        ->timezone(config('fields.timezone'))
        ->format('d/m/Y H:i:s') ?? '-' }}
              WIB
            </strong>

          </p>

        </div>

      @endif

    </section>

    <div class="grid items-start gap-6 lg:grid-cols-[1.3fr_1fr]">

      <div class="space-y-6">

        {{-- Informasi pemesan --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5">

          <h2 class="mb-4 text-lg font-semibold">
            Data Pemesan
          </h2>

          <dl class="space-y-3 text-sm">

            <div class="flex justify-between gap-3">
              <dt class="text-gray-500">Nama</dt>
              <dd>{{ $customer->nama }}</dd>
            </div>

            <div class="flex justify-between gap-3">
              <dt class="text-gray-500">Nomor HP</dt>
              <dd>{{ $customer->no_hp }}</dd>
            </div>

            <div class="flex justify-between gap-3">
              <dt class="text-gray-500">Email</dt>
              <dd class="break-all text-right">
                {{ $customer->email }}
              </dd>
            </div>

          </dl>

        </section>

        {{-- Informasi lapangan dan jadwal --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5">

          <h2 class="mb-4 text-lg font-semibold">
            Detail Lapangan
          </h2>

          <img src="{{ $reservation->field->photo_url }}" alt="{{ $reservation->field->nama }}"
            class="aspect-video w-full rounded-lg object-cover">

          <h3 class="mt-4 text-lg font-bold">
            {{ $reservation->field->nama }}
          </h3>

          <p class="mt-1 text-sm text-gray-500">
            {{ $reservation->field->jenis }}
          </p>

          <dl class="mt-5 space-y-3 border-t border-gray-200 pt-4 text-sm">

            <div class="flex justify-between gap-3">

              <dt class="text-gray-500">Tanggal</dt>

              <dd class="font-medium">
                {{ $reservation->tanggal->format('d/m/Y') }}
              </dd>

            </div>

            <div class="flex justify-between gap-3">

              <dt class="text-gray-500">Jam bermain</dt>

              <dd class="font-medium">
                {{ substr($reservation->jam_mulai, 0, 5) }}
                -
                {{ substr($reservation->jam_selesai, 0, 5) }}
                WIB
              </dd>

            </div>

            <div class="flex justify-between gap-3">

              <dt class="text-gray-500">Durasi</dt>

              <dd class="font-medium">
                {{ $duration }} jam
              </dd>

            </div>

          </dl>

        </section>

        {{-- Informasi peralatan yang dipesan --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5">

          <h2 class="mb-4 text-lg font-semibold">
            Peralatan yang Disewa
          </h2>

          <div class="space-y-3">

            @forelse ($reservation->equipments as $equipment)

                      <div class="flex items-center justify-between gap-3 border-b border-gray-100 pb-3">

                        <div>

                          <p class="text-sm font-semibold">
                            {{ $equipment->nama }}
                          </p>

                          <p class="mt-1 text-xs text-gray-500">

                            {{ $equipment->pivot->jumlah }} unit
                            × Rp{{ number_format(
                $equipment->pivot->tarif,
                0,
                ',',
                '.'
              ) }}

                          </p>

                        </div>

                        <p class="text-sm font-semibold">

                          Rp{{ number_format(
                $equipment->pivot->jumlah
                * $equipment->pivot->tarif,
                0,
                ',',
                '.'
              ) }}

                        </p>

                      </div>

            @empty

              <p class="text-sm text-gray-500">
                Tidak ada peralatan yang disewa.
              </p>

            @endforelse

          </div>

        </section>

      </div>

      {{-- Rincian pembayaran --}}
      <aside class="rounded-xl border border-gray-200 bg-white p-5 lg:sticky lg:top-24">

        <h2 class="mb-5 text-lg font-semibold">
          Ringkasan Biaya
        </h2>

        <div class="space-y-4 text-sm">

          <div class="flex justify-between gap-3">

            <span class="text-gray-500">
              Sewa lapangan
            </span>

            <span class="font-semibold">
              Rp{{ number_format(
    $fieldCost,
    0,
    ',',
    '.'
  ) }}
            </span>

          </div>

          <div class="flex justify-between gap-3">

            <span class="text-gray-500">
              Sewa peralatan
            </span>

            <span class="font-semibold">
              Rp{{ number_format(
    $equipmentCost,
    0,
    ',',
    '.'
  ) }}
            </span>

          </div>

          <div class="flex items-center justify-between gap-3 border-t border-gray-200 pt-4">

            <span class="font-semibold">
              Total biaya
            </span>

            <span class="text-xl font-bold">

              Rp{{ number_format(
    $reservation->total_biaya,
    0,
    ',',
    '.'
  ) }}

            </span>

          </div>

        </div>

        @if (
            !$expired &&
            $reservation->status === 'menunggu_pembayaran'
          )

          <div class="mt-5 rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-900">

            Pembayaran online belum tersedia.
            Integrasi Midtrans akan diaktifkan pada tahap berikutnya.

          </div>

        @endif

        <a href="{{ route('fields.index') }}"
          class="mt-5 block w-full rounded-lg border border-gray-300 px-4 py-3 text-center text-sm font-semibold hover:border-black">

          Kembali ke Katalog Lapangan

        </a>

      </aside>

    </div>

  </div>

@endsection