
@extends('layouts.admin', ['title' => 'Kelola Lapangan'])

@section('content')

    {{-- Judul halaman dan tombol tambah lapangan --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">
                Data Lapangan
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Kelola informasi, tarif, dan status lapangan olahraga.
            </p>
        </div>

        <a href="{{ route('admin.fields.create') }}"
           class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 transition-colors">

            <svg class="h-4 w-4" fill="none"
                 stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M12 4v16M4 12h16"/>
            </svg>

            Tambah Lapangan
        </a>
    </div>

    {{-- Form pencarian dan filter data --}}
    <form method="GET"
          action="{{ route('admin.fields.index') }}"
          class="mb-6 grid gap-4 rounded-xl border border-gray-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">

        {{-- Pencarian berdasarkan nama --}}
        <div>
            <label for="search"
                   class="block text-sm font-medium text-gray-700">
                Pencarian
            </label>

            <input type="text"
                   id="search"
                   name="search"
                   value="{{ $filters['search'] ?? '' }}"
                   placeholder="Cari nama lapangan..."
                   class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-blue-500 focus:outline-none">
        </div>

        {{-- Filter berdasarkan jenis lapangan --}}
        <div>
            <label for="jenis"
                   class="block text-sm font-medium text-gray-700">
                Jenis Lapangan
            </label>

            <select id="jenis"
                    name="jenis"
                    class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2">

                <option value="">Semua Jenis</option>

                @foreach (config('fields.types') as $jenis)
                    <option value="{{ $jenis }}"
                        @selected(($filters['jenis'] ?? '') === $jenis)>
                        {{ $jenis }}
                    </option>
                @endforeach

            </select>
        </div>

        {{-- Filter berdasarkan status lapangan --}}
        <div>
            <label for="status"
                   class="block text-sm font-medium text-gray-700">
                Status
            </label>

            <select id="status"
                    name="status"
                    class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2">

                <option value="">Semua Status</option>

                <option value="aktif"
                    @selected(($filters['status'] ?? '') === 'aktif')>
                    Aktif
                </option>

                <option value="nonaktif"
                    @selected(($filters['status'] ?? '') === 'nonaktif')>
                    Nonaktif
                </option>

            </select>
        </div>

        {{-- Tombol filter dan reset --}}
        <div class="flex items-end gap-2">
            <button type="submit"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                Filter
            </button>

            <a href="{{ route('admin.fields.index') }}"
               class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                Reset
            </a>
        </div>

    </form>

    {{-- Pesan kesalahan validasi --}}
    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Tabel data lapangan --}}
    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">

        <table class="w-full min-w-[680px] text-left text-sm">

            {{-- Header tabel --}}
            <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-5 py-4">Lapangan</th>
                    <th class="px-5 py-4">Jenis</th>
                    <th class="px-5 py-4">Tarif / Jam</th>
                    <th class="px-5 py-4">Status</th>
                    <th class="px-5 py-4">Aksi</th>
                </tr>
            </thead>

            {{-- Isi tabel --}}
            <tbody class="divide-y divide-gray-100">

                @forelse ($fields as $field)

                    <tr class="hover:bg-gray-50">

                        {{-- Foto dan nama lapangan --}}
                        <td class="px-5 py-4">
                            <div class="flex items-center gap-3">

                                <img src="{{ $field->photo_url }}"
                                     alt="{{ $field->nama }}"
                                     class="h-12 w-20 rounded-md object-cover">

                                <span class="font-semibold text-gray-900">
                                    {{ $field->nama }}
                                </span>

                            </div>
                        </td>

                        {{-- Jenis lapangan --}}
                        <td class="px-5 py-4 text-gray-600">
                            {{ $field->jenis }}
                        </td>

                        {{-- Tarif lapangan dalam format rupiah --}}
                        <td class="whitespace-nowrap px-5 py-4">
                            Rp{{ number_format((float) $field->tarif_per_jam, 0, ',', '.') }}
                        </td>

                        {{-- Status lapangan --}}
                        <td class="px-5 py-4">

                            <span class="rounded-full px-2.5 py-1 text-xs font-medium
                                {{ $field->status === 'aktif'
                                    ? 'bg-green-50 text-green-700'
                                    : 'bg-gray-100 text-gray-600' }}">

                                {{ ucfirst($field->status) }}

                            </span>

                        </td>

                        {{-- Tombol aksi --}}
                        <td class="whitespace-nowrap px-5 py-4">

                            <a href="{{ route('admin.fields.show', $field) }}"
                               class="mr-3 font-medium text-gray-600 hover:underline">
                                Detail
                            </a>

                            <a href="{{ route('admin.fields.edit', $field) }}"
                               class="mr-3 font-medium text-blue-600 hover:underline">
                                Ubah
                            </a>

                            {{-- Form penghapusan lapangan --}}
                            <form method="POST"
                                  action="{{ route('admin.fields.destroy', $field) }}"
                                  class="inline"
                                  onsubmit="return confirm('Yakin ingin menghapus lapangan ini?')">

                                @csrf
                                @method('DELETE')

                                <button type="submit"
                                        class="font-medium text-red-600 hover:underline">
                                    Hapus
                                </button>

                            </form>

                        </td>

                    </tr>

                @empty

                    {{-- Ditampilkan ketika data tidak ditemukan --}}
                    <tr>
                        <td colspan="5"
                            class="px-5 py-12 text-center text-gray-500">
                            Tidak ada data lapangan yang ditemukan.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{-- Paginasi --}}
    <div class="mt-5">
        {{ $fields->links() }}
    </div>

@endsection
