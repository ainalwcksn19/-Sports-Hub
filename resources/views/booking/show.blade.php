@extends('layouts.app', [
  'title' => 'Detail Reservasi | SportHub'
])

@section('content')

  <div class="mx-auto max-w-4xl">

    {{-- Judul halaman detail reservasi --}}
    <h1 class="mb-6 border-l-4 border-[#FACC15] pl-3 text-2xl font-bold">
      Detail Reservasi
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
          // Menentukan nama status berdasarkan kondisi pembayaran dan reservasi
          $statusLabel = match (true) {
            $payment?->status === 'perlu_tinjau'
            => 'Pembayaran Perlu Diperiksa',

            $checkingPayment
            => 'Memeriksa Pembayaran',

            $expired
            => 'Kedaluwarsa',

            $reservation->status === 'menunggu_pembayaran'
            => 'Menunggu Pembayaran',

            $reservation->status === 'dipesan'
            => 'Dipesan',

            $reservation->status === 'selesai'
            => 'Selesai',

            $reservation->status === 'batal'
            => 'Batal',

            default
            => 'Kedaluwarsa',
          };

          // Menentukan warna indikator berdasarkan status pembayaran
          $statusClass = match (true) {
            $payment?->status === 'perlu_tinjau',
            $checkingPayment
            => 'bg-yellow-100 text-yellow-800',

            $expired,
            $reservation->status === 'batal',
            $reservation->status === 'kedaluwarsa'
            => 'bg-red-100 text-red-700',

            $reservation->status === 'menunggu_pembayaran'
            => 'bg-yellow-100 text-yellow-800',

            $reservation->status === 'dipesan',
            $reservation->status === 'selesai'
            => 'bg-green-100 text-green-700',

            default
            => 'bg-gray-100 text-gray-700',
          };
        @endphp

        {{-- Menampilkan indikator status reservasi --}}
        <span class="rounded-full px-3 py-1.5 text-xs font-semibold {{ $statusClass }}">
          {{ $statusLabel }}
        </span>

      </div>

      @if ($payment?->status === 'perlu_tinjau')

        <div class="mt-5 rounded-lg bg-yellow-50 p-4 text-sm text-yellow-900">
          Pembayaran memerlukan pemeriksaan pengelola.
          Jangan melakukan pembayaran ulang untuk reservasi ini.
        </div>

      @elseif ($checkingPayment)

        <div class="mt-5 rounded-lg bg-yellow-50 p-4 text-sm text-yellow-900">
          Batas pembayaran telah berakhir.
          Sistem sedang memastikan status transaksi dari Midtrans.
        </div>

      @elseif ($expired)

        <div class="mt-5 rounded-lg bg-red-50 p-4 text-sm text-red-700">
          Batas pembayaran telah berakhir.
          Silakan melakukan booking ulang.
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

        {{-- Aksi pembayaran pelanggan --}}
        @if ($reservation->sumber === 'online')
          @if (
              $reservation->status === 'menunggu_pembayaran'
              && !$deadlinePassed
              && $payment?->status !== 'perlu_tinjau'
              && (
                !$payment ||
                $payment->status === 'menunggu'
              )
            )

            @if (config('midtrans.client_key'))

              <button type="button" id="pay-button" data-url="{{ route('booking.pay', $reservation) }}"
                class="mt-5 w-full cursor-pointer rounded-lg bg-[#FACC15] px-4 py-3 text-sm font-bold text-black hover:bg-[#EAB308] disabled:opacity-50">

                Bayar Sekarang

              </button>

            @else

              <p class="mt-5 rounded-lg bg-yellow-50 p-3 text-sm text-yellow-900">
                Konfigurasi pembayaran belum tersedia.
              </p>

            @endif

          @endif

          {{-- Memeriksa status pembayaran dari server --}}
          @if (
              $payment &&
              $payment->status !== 'perlu_tinjau'
            )

            <form id="payment-check-form" method="POST" action="{{ route('booking.payment-status', $reservation) }}"
              class="mt-3">

              @csrf

              <button type="submit"
                class="w-full rounded-lg border border-gray-300 px-4 py-3 text-sm font-semibold hover:border-black">

                Cek Status Pembayaran

              </button>

            </form>

          @endif

          {{-- Menangani pembayaran yang baru dimulai --}}
          @if (!$payment)

            <form id="payment-check-form" method="POST" action="{{ route('booking.payment-status', $reservation) }}">

              @csrf

            </form>

          @endif

          {{-- Menampilkan pesan pembayaran --}}
          <p id="payment-message" class="mt-3 text-sm text-red-600">
          </p>

          @if ($payment?->status === 'lunas')

            <div class="mt-5 rounded-lg bg-green-50 p-4 text-sm font-semibold text-green-700">
              Pembayaran berhasil. Reservasi telah dikonfirmasi.
            </div>

          @endif

          {{-- Menampilkan pembatalan reservasi online --}}
          @include('reservations._cancel-button')

        @else

          {{-- Informasi pembayaran reservasi offline --}}
          <div class="mt-5 rounded-lg bg-gray-50 p-4 text-sm text-gray-700">

            Reservasi ini dibuat secara offline.
            Pembayaran dan perubahan reservasi dikelola oleh admin.

          </div>

        @endif

        {{-- Kembali ke riwayat reservasi pelanggan --}}
        <a href="{{ route('reservations.index') }}" class="mt-3 block w-full rounded-lg border border-gray-300
                px-4 py-3 text-center text-sm font-semibold
                hover:border-black">

          Kembali ke Reservasi Saya

        </a>

        <a href="{{ route('fields.index') }}"
          class="mt-5 block w-full rounded-lg border border-gray-300 px-4 py-3 text-center text-sm font-semibold hover:border-black">

          Kembali ke Katalog Lapangan

        </a>

      </aside>

    </div>

  </div>

  @if (
      $reservation->sumber === 'online'
      && config('midtrans.client_key')
      && !config('midtrans.is_production')
    )

    {{-- Memuat JavaScript Midtrans Sandbox --}}
    <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ config('midtrans.client_key') }}">
    </script>

    <script>
      const payButton = document.getElementById(
        'pay-button'
      );

      const paymentMessage = document.getElementById(
        'payment-message'
      );

      const checkForm = document.getElementById(
        'payment-check-form'
      );

      // Memeriksa transaksi melalui server setelah popup ditutup
      function checkPayment() {
        if (checkForm) {
          checkForm.requestSubmit();
        }
      }

      if (payButton) {

        payButton.addEventListener('click', async function () {

          payButton.disabled = true;
          payButton.textContent = 'Menyiapkan Pembayaran...';
          paymentMessage.textContent = '';

          try {

            if (!window.snap) {
              throw new Error(
                'Midtrans belum berhasil dimuat.'
              );
            }

            const response = await fetch(
              payButton.dataset.url,
              {
                method: 'POST',

                headers: {
                  'Accept': 'application/json',

                  'X-CSRF-TOKEN': document
                    .querySelector(
                      'meta[name="csrf-token"]'
                    )
                    .content
                }
              }
            );

            const result = await response.json();

            if (
              !response.ok ||
              !result.snap_token
            ) {
              throw new Error(
                result.message ||
                'Pembayaran belum dapat diproses.'
              );
            }

            // Membuka popup pembayaran Midtrans
            window.snap.pay(result.snap_token, {

              onSuccess: function () {
                checkPayment();
              },

              onPending: function () {
                checkPayment();
              },

              onError: function () {
                checkPayment();
              },

              onClose: function () {
                checkPayment();
              }
            });

          } catch (error) {

            paymentMessage.textContent =
              error.message;

            payButton.disabled = false;

            payButton.textContent =
              'Bayar Sekarang';
          }
        });
      }
    </script>

  @endif

@endsection