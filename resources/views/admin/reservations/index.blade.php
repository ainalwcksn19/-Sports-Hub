<x-admin-layout>
    <div class="max-w-7xl mx-auto pb-8">

        <div class="flex justify-between items-center mb-6">
            <h2 class="text-lg font-semibold text-gray-900">
                Data Reservasi
            </h2>

            <a href="{{ route('admin.reservations.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded-md">
                + Tambah Reservasi
            </a>
        </div>

        @if (session('success'))
            <div class="bg-green-100 text-green-700 p-3 rounded mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-red-100 text-red-700 p-3 rounded mb-4">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- Form pencarian -->
        <form method="GET" class="bg-white p-4 rounded-lg shadow mb-6">

            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">

                <div>
                    <label class="block text-sm mb-1">
                        Cari Pelanggan
                    </label>

                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama atau nomor HP"
                        class="w-full border rounded-md px-3 py-2">
                </div>

                <div>
                    <label class="block text-sm mb-1">
                        Filter Tanggal
                    </label>

                    <input type="date" name="tanggal" value="{{ request('tanggal') }}"
                        class="w-full border rounded-md px-3 py-2">
                </div>

                <div>
                    <label class="block text-sm mb-1">
                        Status
                    </label>

                    <select name="status" class="w-full border rounded-md px-3 py-2">

                        <option value="" @selected(!request()->filled('status'))>
                            Semua Status
                        </option>

                        <option value="menunggu_pembayaran" @selected(request('status') === 'menunggu_pembayaran')>
                            Menunggu Pembayaran
                        </option>

                        <option value="dipesan" @selected(request('status') === 'dipesan')>
                            Dipesan
                        </option>

                        <option value="selesai" @selected(request('status') === 'selesai')>
                            Selesai
                        </option>

                        <option value="batal" @selected(request('status') === 'batal')>
                            Batal
                        </option>

                        <option value="kedaluwarsa" @selected(request('status') === 'kedaluwarsa')>
                            Kedaluwarsa
                        </option>

                    </select>
                </div>

                <div class="flex items-end gap-2">

                    <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-md">
                        Cari
                    </button>

                    <a href="{{ route('admin.reservations.index') }}" class="bg-gray-200 px-4 py-2 rounded-md">
                        Reset
                    </a>

                </div>

            </div>
        </form>

        <!-- Tabel reservasi -->
        <div class="bg-white rounded-lg shadow overflow-x-auto">

            <table class="w-full text-left">

                <thead class="bg-gray-100">

                    <tr>
                        <th class="p-3">Pelanggan</th>
                        <th class="p-3">Lapangan</th>
                        <th class="p-3">Tanggal</th>
                        <th class="p-3">Jam</th>
                        <th class="p-3">Total Biaya</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Aksi</th>
                    </tr>

                </thead>

                <tbody>

                    @forelse ($reservations as $reservation)

                        <tr class="border-t">

                            <td class="p-3">
                                {{ $reservation->customer?->nama ?? '-' }}
                            </td>

                            <td class="p-3">
                                {{ $fieldNames[$reservation->field_id] ?? 'Lapangan #' . $reservation->field_id }}
                            </td>

                            <td class="p-3">
                                {{ \Carbon\Carbon::parse($reservation->tanggal)->format('d-m-Y') }}
                            </td>

                            <td class="p-3">
                                {{ substr($reservation->jam_mulai, 0, 5) }}
                                -
                                {{ substr($reservation->jam_selesai, 0, 5) }}
                            </td>

                            <td class="p-3">
                                Rp {{ number_format($reservation->total_biaya, 0, ',', '.') }}
                            </td>

                            <td class="p-3">

                                {{-- Menampilkan status berdasarkan kondisi reservasi --}}
                                @if ($reservation->status === 'dipesan')

                                    <span class="bg-blue-100 text-blue-700 px-2 py-1 rounded">
                                        Dipesan
                                    </span>

                                @elseif ($reservation->status === 'menunggu_pembayaran')

                                    <span class="bg-yellow-100 text-yellow-700 px-2 py-1 rounded">
                                        Menunggu Pembayaran
                                    </span>

                                @elseif ($reservation->status === 'selesai')

                                    <span class="bg-green-100 text-green-700 px-2 py-1 rounded">
                                        Selesai
                                    </span>

                                @elseif ($reservation->status === 'kedaluwarsa')

                                    <span class="bg-gray-100 text-gray-700 px-2 py-1 rounded">
                                        Kedaluwarsa
                                    </span>

                                @else

                                    <span class="bg-red-100 text-red-700 px-2 py-1 rounded">
                                        Batal
                                    </span>

                                @endif

                            </td>

                            <td class="p-3 whitespace-nowrap">

                                {{-- Reservasi offline yang masih aktif dapat diperbarui --}}
                                @if (
                                                            $reservation->sumber === 'offline' &&
                                                            $reservation->status === 'dipesan'
                                                        )
                                                        <a href="{{ route(
                                        'admin.reservations.edit',
                                        $reservation->id
                                    ) }}" class="text-blue-600">

                                                            Edit

                                                        </a>
                                @endif

                                {{-- Penghapusan langsung hanya berlaku untuk reservasi offline --}}
                                @if ($reservation->sumber === 'offline')

                                                        <form action="{{ route(
                                        'admin.reservations.destroy',
                                        $reservation->id
                                    ) }}" method="POST" class="inline"
                                                            onsubmit="return confirm('Yakin ingin menghapus reservasi ini?')">

                                                            @csrf
                                                            @method('DELETE')

                                                            <button type="submit" class="text-red-600 ml-2">
                                                                Hapus
                                                            </button>

                                                        </form>

                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7" class="text-center p-6 text-gray-500">
                                Belum ada data reservasi.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="mt-4">
            {{ $reservations->links() }}
        </div>

    </div>
</x-admin-layout>