@extends('layouts.app', [
  'title' => 'Booking Lapangan | SportHub'
])

@section('content')

  <div class="mx-auto max-w-6xl">

    {{-- Judul halaman --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">

      <h1 class="border-l-4 border-[#FACC15] pl-3 text-2xl font-bold">
        Booking Lapangan
      </h1>

      <a href="{{ route('fields.show', $field) }}"
        class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold hover:border-black">
        Ubah Jadwal
      </a>

    </div>

    {{-- Pesan kesalahan validasi --}}
    @if ($errors->any())
      <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700">

        <ul class="list-inside list-disc space-y-1">

          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach

        </ul>

      </div>
    @endif

    <form id="booking-form" action="{{ route('booking.store', $field) }}" method="POST"
      class="grid items-start gap-6 lg:grid-cols-[1.5fr_1fr]">

      @csrf

      {{-- Jadwal yang sudah dipilih pada halaman detail --}}
      <input type="hidden" name="tanggal" value="{{ $data['tanggal'] }}">

      <input type="hidden" name="jam_mulai" value="{{ $data['jam_mulai'] }}">

      <input type="hidden" name="jam_selesai" value="{{ $data['jam_selesai'] }}">

      <div class="space-y-6">

        {{-- Informasi pelanggan --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5">

          <h2 class="mb-4 text-lg font-semibold">
            Data Pemesan
          </h2>

          <div class="grid gap-4 sm:grid-cols-2">

            <div>
              <p class="text-xs text-gray-500">Nama</p>
              <p class="mt-1 text-sm font-semibold">
                {{ $customer->nama }}
              </p>
            </div>

            <div>
              <p class="text-xs text-gray-500">Nomor HP</p>
              <p class="mt-1 text-sm font-semibold">
                {{ $customer->no_hp }}
              </p>
            </div>

            <div class="sm:col-span-2">
              <p class="text-xs text-gray-500">Email</p>
              <p class="mt-1 break-all text-sm font-semibold">
                {{ $customer->email }}
              </p>
            </div>

          </div>

        </section>

        {{-- Informasi lapangan dan jadwal --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5">

          <h2 class="mb-4 text-lg font-semibold">
            Informasi Booking
          </h2>

          <div class="flex flex-col gap-4 sm:flex-row">

            <img src="{{ $field->photo_url }}" alt="{{ $field->nama }}"
              class="h-32 w-full rounded-lg object-cover sm:w-48">

            <div class="space-y-1">

              <p class="text-xs font-semibold text-yellow-700">
                {{ $field->jenis }}
              </p>

              <h3 class="text-lg font-bold">
                {{ $field->nama }}
              </h3>

              <p class="text-sm text-gray-600">
                Rp{{ number_format(
    $field->tarif_per_jam,
    0,
    ',',
    '.'
  ) }}/jam
              </p>

            </div>

          </div>

          <div class="mt-5 grid grid-cols-2 gap-4 border-t border-gray-200 pt-4">

            <div>
              <p class="text-xs text-gray-500">Tanggal</p>

              <p class="mt-1 text-sm font-semibold">
                {{ \Carbon\Carbon::parse(
    $data['tanggal']
  )->format('d/m/Y') }}
              </p>
            </div>

            <div>
              <p class="text-xs text-gray-500">Jam bermain</p>

              <p class="mt-1 text-sm font-semibold">
                {{ $data['jam_mulai'] }}
                -
                {{ $data['jam_selesai'] }} WIB
              </p>
            </div>

            <div>
              <p class="text-xs text-gray-500">Durasi</p>

              <p class="mt-1 text-sm font-semibold">
                {{ $duration }} jam
              </p>
            </div>

          </div>

        </section>

        {{-- Pemilihan peralatan --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5">

          <h2 class="text-lg font-semibold">
            Sewa Peralatan
          </h2>

          <p class="mb-4 mt-1 text-sm text-gray-500">
            Opsional. Ketersediaan sesuai jadwal yang dipilih.
          </p>

          <div class="space-y-3">

            @forelse ($equipments as $item)

                      @php
                        $equipment = $item['equipment'];

                        $available = min(
                          1000,
                          $item['available']
                        );

                        $previous = old(
                          "equipment.{$equipment->id}",
                          0
                        );

                        $quantity = is_numeric($previous)
                          ? max(0, min($available, (int) $previous))
                          : 0;
                      @endphp

                      <div class="rounded-lg border border-gray-200 p-3">

                        <div class="flex items-center justify-between gap-4">

                          <div>
                            <p class="text-sm font-semibold">
                              {{ $equipment->nama }}
                            </p>

                            <p class="mt-1 text-xs text-gray-500">
                              Rp{{ number_format(
                $equipment->tarif,
                0,
                ',',
                '.'
              ) }}/unit
                            </p>

                            <p class="mt-1 text-xs {{ $available > 0 ? 'text-green-700' : 'text-red-600' }}">

                              @if ($available > 0)
                                Tersedia {{ $available }} unit
                              @else
                                Tidak tersedia
                              @endif

                            </p>
                          </div>

                          <input type="number" name="equipment[{{ $equipment->id }}]" min="0" max="{{ $available }}"
                            value="{{ $quantity }}" data-equipment-rate="{{ $equipment->tarif }}"
                            aria-label="Jumlah {{ $equipment->nama }}" @disabled($available === 0)
                            class="w-20 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-[#FACC15] focus:outline-none focus:ring-2 focus:ring-[#FACC15]/30 disabled:bg-gray-100">

                        </div>

                        @error('equipment.' . $equipment->id)
                          <p class="mt-2 text-xs text-red-600">
                            {{ $message }}
                            Periksa kembali jumlah pilihan.
                          </p>
                        @enderror

                      </div>

            @empty

              <p class="rounded-lg bg-gray-50 p-4 text-sm text-gray-500">
                Belum ada peralatan yang dapat disewa.
              </p>

            @endforelse

          </div>

        </section>

      </div>

      {{-- Ringkasan biaya booking --}}
      <aside class="rounded-xl border border-gray-200 bg-white p-5 lg:sticky lg:top-24">

        <h2 class="mb-5 text-lg font-semibold">
          Ringkasan Biaya
        </h2>

        <div class="space-y-4 text-sm">

          <div class="flex justify-between gap-3">

            <span class="text-gray-500">
              Sewa lapangan ({{ $duration }} jam)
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

            <span id="equipment-subtotal" class="font-semibold">
              Rp0
            </span>

          </div>

          <div class="flex items-center justify-between gap-3 border-t border-gray-200 pt-4">

            <span class="font-semibold">
              Total biaya
            </span>

            <span id="booking-total" data-field-cost="{{ $fieldCost }}" class="text-xl font-bold">

              Rp{{ number_format(
    $fieldCost,
    0,
    ',',
    '.'
  ) }}

            </span>

          </div>

        </div>

        <div class="mt-5 rounded-lg bg-yellow-50 p-3 text-xs leading-relaxed text-yellow-900">

          Reservasi akan menahan jadwal dan peralatan selama
          {{ config('fields.payment_timeout_minutes') }} menit
          sambil menunggu pembayaran.

        </div>

        <p class="mt-3 text-xs text-gray-500">
          Pembayaran dilakukan setelah konfirmasi booking
          melalui metode pembayaran yang tersedia.
        </p>

        <button type="submit" id="confirm-booking"
          class="mt-5 w-full cursor-pointer rounded-lg bg-[#FACC15] px-4 py-3 text-sm font-bold text-black hover:bg-[#EAB308] disabled:cursor-not-allowed disabled:opacity-50">

          Konfirmasi Booking

        </button>

      </aside>

    </form>

  </div>

  {{-- Menghitung estimasi biaya dari pilihan peralatan --}}
  <script>
    const bookingForm = document.getElementById('booking-form');

    const equipmentInputs = bookingForm.querySelectorAll(
      '[data-equipment-rate]'
    );

    const equipmentSubtotal = document.getElementById(
      'equipment-subtotal'
    );

    const bookingTotal = document.getElementById(
      'booking-total'
    );

    const confirmButton = document.getElementById(
      'confirm-booking'
    );

    const fieldCost = Number(
      bookingTotal.dataset.fieldCost
    );

    // Mengubah nominal menjadi format rupiah
    function formatRupiah(value) {
      return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
      }).format(value);
    }

    // Menghitung estimasi biaya peralatan dan total booking
    function calculateTotal() {
      let equipmentCost = 0;

      equipmentInputs.forEach(function (input) {

        if (input.disabled) {
          return;
        }

        const quantity = Number(input.value || 0);
        const rate = Number(input.dataset.equipmentRate);

        equipmentCost += rate * quantity;
      });

      equipmentSubtotal.textContent = formatRupiah(
        equipmentCost
      );

      bookingTotal.textContent = formatRupiah(
        fieldCost + equipmentCost
      );
    }

    // Memperbarui estimasi ketika jumlah peralatan berubah
    equipmentInputs.forEach(function (input) {
      input.addEventListener('input', calculateTotal);
    });

    // Menghindari pengiriman form berulang
    bookingForm.addEventListener('submit', function () {

      confirmButton.disabled = true;
      confirmButton.textContent = 'Memproses Booking...';

    });

    window.addEventListener('pageshow', function () {
      confirmButton.disabled = false;
      confirmButton.textContent = 'Konfirmasi Booking';
    });

    calculateTotal();
  </script>

@endsection