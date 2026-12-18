@extends('layouts.admin', ['title' => 'Kelola Peralatan'])

@section('content')

    {{-- Judul halaman dan tombol tambah --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Data Peralatan</h1>
            <p class="mt-1 text-sm text-gray-500">
                Kelola stok, tarif sewa, dan kondisi peralatan pendukung lapangan.
            </p>
        </div>

        <a href="{{ route('admin.equipments.create') }}"
            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
            Tambah Peralatan
        </a>
    </div>

    {{-- Form pencarian dan filter --}}
    <form method="GET" action="{{ route('admin.equipments.index') }}"
            class="mb-6 grid gap-4 rounded-xl border border-gray-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">

        <div>
            <label for="search" class="block text-sm font-medium text-gray-700">Pencarian</label>
            <input type="text" id="search" name="search" value="{{ $filters['search'] ?? '' }}"
                    placeholder="Cari nama peralatan..."
                    class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2">
        </div>

        <div>
            <label for="kategori" class="block text-sm font-medium text-gray-700">Kategori</label>
            <select id="kategori" name="kategori"
                    class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2">
                <option value="">Semua Kategori</option>
                @foreach (config('equipment.categories') as $kategori)
                    <option value="{{ $kategori }}" @selected(($filters['kategori'] ?? '') === $kategori)>
                        {{ $kategori }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="flex items-end">
            <label class="flex items-center gap-2 pb-2 text-sm text-gray-700">
                <input type="checkbox" name="menipis" value="1" @checked(! empty($filters['menipis']))
                        class="h-4 w-4 accent-blue-600">
                Hanya stok menipis
            </label>
        </div>

        <div class="flex items-end gap-2">
            <button type="submit"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                Filter
            </button>
            <a href="{{ route('admin.equipments.index') }}"
                class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                Reset
            </a>
        </div>
    </form>

    {{-- Tabel data peralatan --}}
    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
        <table class="w-full min-w-[720px] text-left text-sm">

            <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-5 py-4">Nama</th>
                    <th class="px-5 py-4">Kategori</th>
                    <th class="px-5 py-4">Stok</th>
                    <th class="px-5 py-4">Tarif / Unit</th>
                    <th class="px-5 py-4">Kondisi</th>
                    <th class="px-5 py-4">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-100">
                @forelse ($equipments as $equipment)
                    <tr class="hover:bg-gray-50">

                        <td class="px-5 py-4 font-semibold text-gray-900">{{ $equipment->nama }}</td>

                        <td class="px-5 py-4 text-gray-600">{{ $equipment->kategori }}</td>

                        {{-- Stok dengan penanda menipis atau habis --}}
                        <td class="whitespace-nowrap px-5 py-4">
                            <span class="font-semibold">{{ $equipment->stok }}</span>

                            @if ($equipment->stok === 0)
                                <span class="ml-2 rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-700">Habis</span>
                            @elseif ($equipment->isLowStock())
                                <span class="ml-2 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700">Menipis</span>
                            @endif
                        </td>

                        {{-- Tarif dalam format rupiah --}}
                        <td class="whitespace-nowrap px-5 py-4">
                            Rp{{ number_format((float) $equipment->tarif, 0, ',', '.') }}
                        </td>

                        {{-- Kondisi dengan warna sesuai tingkat kerusakan --}}
                        <td class="px-5 py-4">
                            <span class="rounded-full px-2.5 py-1 text-xs font-medium
                                {{ match ($equipment->kondisi) {
                                    'baik' => 'bg-green-50 text-green-700',
                                    'rusak_ringan' => 'bg-yellow-50 text-yellow-700',
                                    default => 'bg-red-50 text-red-700',
                                } }}">
                                {{ config('equipment.conditions')[$equipment->kondisi] ?? $equipment->kondisi }}
                            </span>
                        </td>

                        {{-- Tombol aksi --}}
                        <td class="whitespace-nowrap px-5 py-4">
                            <a href="{{ route('admin.equipments.edit', $equipment) }}"
                                class="mr-3 font-medium text-blue-600 hover:underline">
                                Ubah
                            </a>

                            <form method="POST" action="{{ route('admin.equipments.destroy', $equipment) }}"
                                class="inline"
                                onsubmit="return confirm('Yakin ingin menghapus peralatan ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-medium text-red-600 hover:underline">
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-5 py-12 text-center text-gray-500">
                            Tidak ada data peralatan yang ditemukan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Paginasi --}}
    <div class="mt-5">
        {{ $equipments->links() }}
    </div>

@endsection