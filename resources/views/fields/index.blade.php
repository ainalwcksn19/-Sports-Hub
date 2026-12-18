@extends('layouts.app', ['title' => 'SportHub | Reservasi Lapangan Olahraga'])

@section('content')

    @php
        $catalogRoute = request()->routeIs('landing')
            ? 'landing'
            : 'fields.index';
    @endphp

    {{-- Bagian pengenalan --}}
    <section class="rounded-2xl bg-[#171717] px-6 py-8 text-white sm:px-8">

        <h1 class="text-3xl font-bold sm:text-4xl">
            Temukan lapangan pilihanmu.
        </h1>

        <p class="mt-3 max-w-xl text-sm leading-relaxed text-gray-300">
            Pilih lapangan olahraga, periksa ketersediaan jadwal,
            dan reservasi waktu bermain dengan mudah.
        </p>

    </section>

    {{-- Form pencarian dan filter --}}
    <form method="GET" action="{{ route($catalogRoute) }}" class="my-6 grid gap-4 rounded-xl border border-gray-200
                     bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">

        {{-- Pencarian nama lapangan --}}
        <div>
            <label for="search" class="text-sm font-medium">
                Cari Lapangan
            </label>

            <input type="text" id="search" name="search" maxlength="100" value="{{ $filters['search'] ?? '' }}"
                placeholder="Cari nama lapangan..." class="mt-1 block w-full rounded-lg border
                           border-gray-300 px-3 py-2.5 text-sm">
        </div>

        {{-- Filter jenis olahraga --}}
        <div>
            <label for="jenis" class="text-sm font-medium">
                Jenis Olahraga
            </label>

            <select id="jenis" name="jenis" class="mt-1 block w-full rounded-lg border
                           border-gray-300 px-3 py-2.5 text-sm">

                <option value="">Semua Jenis</option>

                @foreach (config('fields.types') as $jenis)

                    <option value="{{ $jenis }}" @selected(($filters['jenis'] ?? '') === $jenis)>
                        {{ $jenis }}
                    </option>

                @endforeach

            </select>
        </div>

        {{-- Pengurutan lapangan --}}
        <div>
            <label for="sort" class="text-sm font-medium">
                Urutkan
            </label>

            <select id="sort" name="sort" class="mt-1 block w-full rounded-lg border
                           border-gray-300 px-3 py-2.5 text-sm">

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

        {{-- Tombol pencarian dan reset --}}
        <div class="flex items-end gap-2">

            <button type="submit" class="rounded-lg bg-yellow-400 px-5 py-2.5
                           text-sm font-semibold text-black
                           hover:bg-yellow-500">
                Cari
            </button>

            <a href="{{ route($catalogRoute) }}" class="rounded-lg border border-gray-300
                          px-4 py-2.5 text-sm hover:bg-gray-50">
                Reset
            </a>

        </div>

    </form>

    {{-- Pesan kesalahan --}}
    @if ($errors->any())

        <p class="mb-4 rounded-lg bg-red-50 p-3
                          text-sm text-red-700">
            {{ $errors->first() }}
        </p>

    @endif

    {{-- Judul daftar lapangan --}}
    <div class="mb-5 flex flex-wrap items-center
                    justify-between gap-2">

        <h2 class="text-xl font-bold">
            Daftar Lapangan
        </h2>

        <p class="text-sm text-gray-500">
            {{ $fields->total() }} lapangan ditemukan
        </p>

    </div>

    {{-- Daftar lapangan --}}
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">

        @forelse ($fields as $field)

            @include('fields._card', ['field' => $field])

        @empty

            <div class="col-span-full rounded-xl border
                                border-gray-200 bg-white py-16 text-center">

                <p class="font-semibold">
                    Tidak ada lapangan yang ditemukan.
                </p>

                <p class="mt-2 text-sm text-gray-500">
                    Silakan gunakan kata kunci atau filter lainnya.
                </p>

                <a href="{{ route($catalogRoute) }}" class="mt-3 inline-block text-sm font-semibold
                                  text-yellow-600 hover:underline">
                    Lihat semua lapangan
                </a>

            </div>

        @endforelse

    </div>

    {{-- Paginasi --}}
    <div class="mt-8">
        {{ $fields->links() }}
    </div>

@endsection