@extends('layouts.admin', ['title' => 'Kelola Lapangan'])

@section('content')

    {{-- Class untuk mengatur tampilan dan efek fokus input --}}
    @php
        $inputClass = 'w-full px-3.5 py-2.5 text-sm text-[#0A0A0A]
                    bg-white border border-gray-300 rounded-lg
                    placeholder:text-gray-400 focus:outline-none
                    focus:border-[#FACC15] focus:ring-2
                    focus:ring-[#FACC15]/30 transition';
    @endphp

    {{-- Judul halaman dan tombol tambah lapangan --}}
    <div class="mb-7 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

        <div class="flex items-start gap-3.5">

            <span class="mt-0.5 h-12 w-1 shrink-0 rounded-full bg-[#FACC15]" aria-hidden="true">
            </span>

            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#0A0A0A]">
                    Data Lapangan
                </h1>

                <p class="mt-0.5 text-sm text-gray-500">
                    Kelola informasi, tarif, dan status lapangan olahraga.
                </p>
            </div>

        </div>

        <a href="{{ route('admin.fields.create') }}" class="inline-flex items-center justify-center rounded-lg bg-[#FACC15]
                       px-4 py-2.5 text-sm font-semibold text-[#0A0A0A]
                       shadow-xs transition-colors hover:bg-[#EAB308] whitespace-nowrap">

            + Tambah Lapangan

        </a>

    </div>

    {{-- Form pencarian dan filter menggunakan parameter GET --}}
    <div class="mb-6 rounded-2xl border border-gray-200 bg-white p-5 shadow-xs">

        <form method="GET" action="{{ route('admin.fields.index') }}"
            class="grid grid-cols-1 items-end gap-4 sm:grid-cols-2 lg:grid-cols-12">

            {{-- Pencarian berdasarkan nama lapangan --}}
            <div class="lg:col-span-4">

                <label for="search" class="mb-1.5 block text-xs font-semibold text-neutral-800">
                    Pencarian
                </label>

                <input id="search" type="text" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="100"
                    placeholder="Cari nama lapangan..." class="{{ $inputClass }}">

            </div>

            {{-- Filter berdasarkan jenis olahraga --}}
            <div class="lg:col-span-3">

                <label for="jenis" class="mb-1.5 block text-xs font-semibold text-neutral-800">
                    Jenis Olahraga
                </label>

                <select id="jenis" name="jenis" class="{{ $inputClass }}">

                    <option value="">Semua Jenis</option>

                    @foreach (config('fields.types') as $jenis)

                        <option value="{{ $jenis }}" @selected(($filters['jenis'] ?? '') === $jenis)>
                            {{ $jenis }}
                        </option>

                    @endforeach

                </select>

            </div>

            {{-- Filter berdasarkan status lapangan --}}
            <div class="lg:col-span-3">

                <label for="status" class="mb-1.5 block text-xs font-semibold text-neutral-800">
                    Status
                </label>

                <select id="status" name="status" class="{{ $inputClass }}">

                    <option value="">Semua Status</option>

                    <option value="aktif" @selected(($filters['status'] ?? '') === 'aktif')>
                        Aktif
                    </option>

                    <option value="nonaktif" @selected(($filters['status'] ?? '') === 'nonaktif')>
                        Nonaktif
                    </option>

                </select>

            </div>

            {{-- Tombol menerapkan dan menghapus filter --}}
            <div class="flex items-end gap-2 lg:col-span-2">

                <button type="submit" class="flex-1 cursor-pointer rounded-lg bg-[#0A0A0A]
                               px-4 py-2.5 text-sm font-semibold text-white
                               transition-colors hover:bg-neutral-800">

                    Filter

                </button>

                <a href="{{ route('admin.fields.index') }}" class="rounded-lg border border-gray-300 bg-white
                               px-4 py-2.5 text-sm font-semibold text-[#0A0A0A]
                               transition-colors hover:border-[#0A0A0A]">

                    Reset

                </a>

            </div>

        </form>

    </div>

    {{-- Menampilkan pesan apabila validasi pencarian gagal --}}
    @if ($errors->any())

        <div class="mb-4 rounded-lg border border-red-200 bg-red-50
                            p-3 text-sm text-red-700">

            {{ $errors->first() }}

        </div>

    @endif

    {{-- Card yang membungkus tabel data lapangan --}}
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xs">

        <div class="h-1.5 w-full bg-[#FACC15]"></div>

        <div class="overflow-x-auto">

            <table class="w-full min-w-[680px] border-collapse text-left">

                {{-- Judul kolom tabel --}}
                <thead class="border-b border-gray-200 bg-[#FAFAFA]">

                    <tr>
                        <th class="px-6 py-3.5 text-[11px] font-semibold uppercase
                                       tracking-wider text-gray-500">
                            Lapangan
                        </th>

                        <th class="px-6 py-3.5 text-[11px] font-semibold uppercase
                                       tracking-wider text-gray-500">
                            Jenis
                        </th>

                        <th class="px-6 py-3.5 text-[11px] font-semibold uppercase
                                       tracking-wider text-gray-500 whitespace-nowrap">
                            Tarif / Jam
                        </th>

                        <th class="px-6 py-3.5 text-[11px] font-semibold uppercase
                                       tracking-wider text-gray-500">
                            Status
                        </th>

                        <th class="px-6 py-3.5 text-[11px] font-semibold uppercase
                                       tracking-wider text-gray-500">
                            Aksi
                        </th>
                    </tr>

                </thead>

                {{-- Menampilkan data lapangan dari database --}}
                <tbody class="divide-y divide-gray-100">

                    @forelse ($fields as $field)

                        <tr class="transition-colors hover:bg-[#FAFAFA]/70">

                            {{-- Foto dan nama lapangan --}}
                            <td class="px-6 py-4">

                                <div class="flex items-center gap-3">

                                    <img src="{{ $field->photo_url }}" alt="{{ $field->nama }}"
                                        class="h-12 w-20 rounded-md object-cover">

                                    <span class="text-sm font-semibold text-[#0A0A0A]">
                                        {{ $field->nama }}
                                    </span>

                                </div>

                            </td>

                            {{-- Jenis olahraga --}}
                            <td class="px-6 py-4 text-sm text-neutral-700">
                                {{ $field->jenis }}
                            </td>

                            {{-- Menampilkan tarif dalam format rupiah --}}
                            <td class="px-6 py-4 text-sm text-neutral-700 whitespace-nowrap">

                                Rp{{ number_format((float) $field->tarif_per_jam, 0, ',', '.') }}

                            </td>

                            {{-- Indikator status aktif dan nonaktif --}}
                            <td class="px-6 py-4 whitespace-nowrap">

                                @if ($field->status === 'aktif')

                                    <span class="inline-flex items-center gap-1.5
                                                             text-sm font-semibold text-emerald-600">

                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>

                                        Aktif

                                    </span>

                                @else

                                    <span class="inline-flex items-center gap-1.5
                                                             text-sm font-medium text-gray-500">

                                        <span class="h-1.5 w-1.5 rounded-full bg-gray-400"></span>

                                        Nonaktif

                                    </span>

                                @endif

                            </td>

                            {{-- Tombol detail, ubah, dan hapus lapangan --}}
                            <td class="px-6 py-4 whitespace-nowrap">

                                <div class="flex items-center gap-2">

                                    <a href="{{ route('admin.fields.show', $field) }}" class="rounded-md border border-gray-300 bg-white
                                                       px-3 py-1 text-xs font-semibold text-[#0A0A0A]
                                                       transition-colors hover:border-[#0A0A0A]">

                                        Detail

                                    </a>

                                    <a href="{{ route('admin.fields.edit', $field) }}" class="rounded-md border border-gray-300 bg-white
                                                       px-3 py-1 text-xs font-semibold text-[#0A0A0A]
                                                       transition-colors hover:border-[#FACC15]">

                                        Ubah

                                    </a>

                                    {{-- Form DELETE dengan konfirmasi sebelum menghapus data --}}
                                    <form method="POST" action="{{ route('admin.fields.destroy', $field) }}"
                                        onsubmit="return confirm('Yakin ingin menghapus lapangan ini?')">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="cursor-pointer rounded-md border
                                                           border-red-200 bg-red-50 px-3 py-1
                                                           text-xs font-semibold text-red-600
                                                           transition-colors hover:bg-red-100">

                                            Hapus

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @empty

                        {{-- Pesan ketika tidak ada data yang ditemukan --}}
                        <tr>

                            <td colspan="5" class="px-6 py-12 text-center text-sm text-gray-500">

                                Tidak ada data lapangan yang ditemukan.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- Informasi jumlah data dan navigasi paginasi --}}
        <div class="flex flex-col gap-3 border-t border-gray-100
                        px-6 py-4 sm:flex-row sm:items-center sm:justify-between">

            <p class="text-xs text-gray-500">
                Total {{ $fields->total() }} lapangan
            </p>

            @if ($fields->hasPages())

                {{ $fields->links() }}

            @endif

        </div>

    </div>

@endsection