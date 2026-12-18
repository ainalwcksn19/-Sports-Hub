@extends('layouts.app', ['title' => 'SportHub | Reservasi Lapangan Olahraga'])

@section('content')

    @php
        // Menentukan route berdasarkan halaman katalog yang sedang diakses
        $catalogRoute = request()->routeIs('landing')
            ? 'landing'
            : 'fields.index';

        // Class untuk menyeragamkan tampilan dan efek fokus input
        $inputClass = 'w-full px-3.5 py-2.5 text-sm text-[#0A0A0A]
                    bg-white border border-gray-300 rounded-lg
                    placeholder:text-gray-400 focus:outline-none
                    focus:border-[#FACC15] focus:ring-2
                    focus:ring-[#FACC15]/30 transition';
    @endphp

    {{-- Bagian pengenalan website SportHub --}}
    <section class="rounded-2xl bg-[#0A0A0A] px-6 py-8 text-white sm:px-8">

        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">

            Temukan lapangan pilihanmu.

        </h1>

        <p class="mt-3 max-w-xl text-sm leading-relaxed text-gray-300">

            Pilih lapangan olahraga, periksa ketersediaan jadwal,
            dan reservasi waktu bermain dengan mudah.

        </p>

    </section>

    {{-- Form pencarian dan penyaringan katalog lapangan --}}
    <div class="my-6 rounded-2xl border border-gray-200 bg-white p-5 shadow-xs">

        <form method="GET" action="{{ route($catalogRoute) }}"
            class="grid grid-cols-1 items-end gap-4 sm:grid-cols-2 lg:grid-cols-12">

            {{-- Pencarian lapangan berdasarkan nama --}}
            <div class="lg:col-span-4">

                <label for="search" class="mb-1.5 block text-xs font-semibold text-neutral-800">

                    Cari Lapangan

                </label>

                <input id="search" type="text" name="search" maxlength="100" value="{{ $filters['search'] ?? '' }}"
                    placeholder="Cari nama lapangan..." class="{{ $inputClass }}">

            </div>

            {{-- Penyaringan berdasarkan jenis olahraga --}}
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

            {{-- Pengurutan berdasarkan waktu penambahan atau tarif --}}
            <div class="lg:col-span-3">

                <label for="sort" class="mb-1.5 block text-xs font-semibold text-neutral-800">

                    Urutkan

                </label>

                <select id="sort" name="sort" class="{{ $inputClass }}">

                    <option value="latest" @selected(($filters['sort'] ?? 'latest') === 'latest')>

                        Terbaru

                    </option>

                    <option value="price_low" @selected(($filters['sort'] ?? '') === 'price_low')>

                        Harga Terendah

                    </option>

                    <option value="price_high" @selected(($filters['sort'] ?? '') === 'price_high')>

                        Harga Tertinggi

                    </option>

                </select>

            </div>

            {{-- Tombol menjalankan pencarian dan menghapus filter --}}
            <div class="flex items-end gap-2 lg:col-span-2">

                <button type="submit" class="flex-1 cursor-pointer rounded-lg bg-[#FACC15]
                               px-4 py-2.5 text-sm font-semibold text-[#0A0A0A]
                               transition-colors hover:bg-[#EAB308]">

                    Cari

                </button>

                <a href="{{ route($catalogRoute) }}" class="rounded-lg border border-gray-300 bg-white
                               px-4 py-2.5 text-sm font-semibold text-[#0A0A0A]
                               transition-colors hover:border-[#0A0A0A]">

                    Reset

                </a>

            </div>

        </form>

    </div>

    {{-- Pesan kesalahan validasi pencarian --}}
    @if ($errors->any())

        <p class="mb-4 rounded-lg border border-red-200 bg-red-50
                          p-3 text-sm text-red-700">

            {{ $errors->first() }}

        </p>

    @endif

    {{-- Judul katalog dan jumlah hasil pencarian --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-2">

        <h2 class="text-xl font-bold tracking-tight text-[#0A0A0A]">

            Daftar Lapangan

        </h2>

        <p class="text-sm text-gray-500">

            {{ $fields->total() }} lapangan ditemukan

        </p>

    </div>

    {{-- Menampilkan setiap lapangan dalam bentuk kartu --}}
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">

        @forelse ($fields as $field)

            @include('fields._card', ['field' => $field])

        @empty

            {{-- Pesan ketika tidak terdapat lapangan yang sesuai --}}
            <div class="col-span-full rounded-2xl border
                                border-gray-200 bg-white py-16 text-center shadow-xs">

                <p class="font-semibold text-[#0A0A0A]">

                    Tidak ada lapangan yang ditemukan.

                </p>

                <p class="mt-2 text-sm text-gray-500">

                    Silakan gunakan kata kunci atau filter lainnya.

                </p>

                <a href="{{ route($catalogRoute) }}" class="mt-3 inline-block text-sm font-semibold
                                   text-yellow-700 hover:underline">

                    Lihat semua lapangan

                </a>

            </div>

        @endforelse

    </div>

    {{-- Navigasi halaman katalog --}}
    @if ($fields->hasPages())

        <div class="mt-8">

            {{ $fields->links() }}

        </div>

    @endif

@endsection