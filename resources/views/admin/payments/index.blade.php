<x-admin-layout title="Data Pembayaran">

  {{-- Judul halaman --}}
  <div class="mb-6 border-l-4 border-[#FACC15] pl-3">

    <h1 class="text-2xl font-bold text-gray-900">
      Data Pembayaran
    </h1>

    <p class="mt-1 text-sm text-gray-500">
      Pantau transaksi pembayaran reservasi pelanggan.
    </p>

  </div>

  {{-- Form pencarian dan filter --}}
  <div class="mb-6 rounded-2xl border border-gray-200
                bg-white p-5 shadow-sm">

    <form method="GET" action="{{ route('admin.payments.index') }}"
      class="grid grid-cols-1 gap-4 items-end lg:grid-cols-12">

      {{-- Pencarian transaksi --}}
      <div class="lg:col-span-4">

        <label for="search" class="mb-1.5 block text-xs font-semibold">
          Pencarian
        </label>

        <input type="text" id="search" name="search" maxlength="100" value="{{ $filters['search'] ?? '' }}"
          placeholder="Pelanggan, lapangan, atau Order ID" class="w-full rounded-lg border border-gray-300
                           px-3.5 py-2.5 text-sm outline-none
                           focus:border-[#FACC15]
                           focus:ring-2 focus:ring-[#FACC15]/30">

        @error('search')
          <p class="mt-1 text-xs text-red-600">
            {{ $message }}
          </p>
        @enderror

      </div>

      {{-- Filter status pembayaran --}}
      <div class="lg:col-span-3">

        <label for="status" class="mb-1.5 block text-xs font-semibold">
          Status Pembayaran
        </label>

        <select id="status" name="status" class="w-full rounded-lg border border-gray-300
                           bg-white px-3.5 py-2.5 text-sm outline-none
                           focus:border-[#FACC15]
                           focus:ring-2 focus:ring-[#FACC15]/30">

          <option value="">Semua Status</option>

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

      {{-- Filter tanggal transaksi --}}
      <div class="lg:col-span-3">

        <label for="tanggal" class="mb-1.5 block text-xs font-semibold">
          Tanggal Transaksi
        </label>

        <input type="date" id="tanggal" name="tanggal" value="{{ $filters['tanggal'] ?? '' }}" class="w-full rounded-lg border border-gray-300
                           px-3.5 py-2.5 text-sm outline-none
                           focus:border-[#FACC15]
                           focus:ring-2 focus:ring-[#FACC15]/30">

        @error('tanggal')
          <p class="mt-1 text-xs text-red-600">
            {{ $message }}
          </p>
        @enderror

      </div>

      {{-- Tombol pencarian dan reset --}}
      <div class="flex gap-2 lg:col-span-2">

        <button type="submit" class="flex-1 rounded-lg bg-[#0A0A0A]
                           px-4 py-2.5 text-sm font-semibold
                           text-white hover:bg-neutral-800">
          Filter
        </button>

        <a href="{{ route('admin.payments.index') }}" class="rounded-lg border border-gray-300
                          px-4 py-2.5 text-sm font-semibold
                          hover:bg-gray-100">

          Reset

        </a>

      </div>

    </form>

  </div>

  {{-- Tabel pembayaran --}}
  <div class="overflow-hidden rounded-2xl border
                border-gray-200 bg-white shadow-sm">

    <div class="h-1.5 bg-[#FACC15]"></div>

    <div class="overflow-x-auto">

      <table class="w-full min-w-[1100px] text-left text-sm">

        <thead class="border-b border-gray-200
                              bg-gray-50 text-gray-700">

          <tr>

            <th class="px-4 py-4">No</th>

            <th class="px-4 py-4">Transaksi</th>

            <th class="px-4 py-4">Pelanggan</th>

            <th class="px-4 py-4">Lapangan</th>

            <th class="px-4 py-4">Tanggal</th>

            <th class="px-4 py-4">Nominal</th>

            <th class="px-4 py-4">Metode</th>

            <th class="px-4 py-4">Status</th>

            <th class="px-4 py-4 text-center">Aksi</th>

          </tr>

        </thead>

        <tbody class="divide-y divide-gray-100">

          @forelse ($payments as $payment)

                    <tr class="text-gray-700 hover:bg-gray-50">

                      {{-- Nomor urut --}}
                      <td class="px-4 py-4">

                        {{ $payments->firstItem() + $loop->index }}

                      </td>

                      {{-- Identitas transaksi --}}
                      <td class="px-4 py-4">

                        <p class="font-semibold text-gray-900">

                          {{ $payment->order_id ?? '-' }}

                        </p>

                        <p class="mt-1 text-xs text-gray-500">

                          Reservasi #{{ $payment->reservation_id }}

                        </p>

                      </td>

                      {{-- Nama pelanggan --}}
                      <td class="px-4 py-4">

                        {{ $payment->reservation->customer->nama ?? '-' }}

                      </td>

                      {{-- Nama lapangan --}}
                      <td class="px-4 py-4">

                        {{ $payment->reservation->field->nama ?? '-' }}

                      </td>

                      {{-- Tanggal transaksi --}}
                      <td class="px-4 py-4">

                        {{ $payment->created_at
              ->copy()
              ->timezone(config('fields.timezone'))
              ->format('d/m/Y H:i') }}

                      </td>

                      {{-- Nominal transaksi --}}
                      <td class="whitespace-nowrap px-4 py-4
                                                 font-semibold text-gray-900">

                        Rp{{ number_format(
              (float) $payment->jumlah,
              0,
              ',',
              '.'
            ) }}

                      </td>

                      {{-- Metode pembayaran --}}
                      <td class="px-4 py-4">

                        {{ $payment->metode
              ? ucwords(str_replace('_', ' ', $payment->metode))
              : '-' }}

                      </td>

                      {{-- Status pembayaran --}}
                      <td class="px-4 py-4">

                        @include('admin.payments._status', [
                          'payment' => $payment
                        ])

                      </td>

                      {{-- Tombol detail --}}
                      <td class="px-4 py-4 text-center">

                        <a href="{{ route('admin.payments.show', $payment) }}" class="rounded-lg border border-gray-300
                                                    px-3 py-2 text-xs font-semibold
                                                    hover:border-[#FACC15]
                                                    hover:bg-yellow-50">

                          Detail

                        </a>

                      </td>

                    </tr>

          @empty

            <tr>

              <td colspan="9" class="px-4 py-12 text-center text-gray-500">

                Tidak ada data pembayaran.

              </td>

            </tr>

          @endforelse

        </tbody>

      </table>

    </div>

    {{-- Navigasi halaman --}}
    <div class="border-t border-gray-200 px-5 py-4">

      {{ $payments->links() }}

    </div>

  </div>

</x-admin-layout>