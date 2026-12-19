@extends('layouts.admin', ['title' => 'Tambah Lapangan'])

@section('content')

  {{-- Judul halaman dan navigasi kembali ke daftar lapangan --}}
  <div class="mb-7 flex flex-col gap-4 sm:flex-row
                  sm:items-center sm:justify-between">

    <div class="flex items-start gap-3.5">

      <span class="mt-0.5 h-12 w-1 shrink-0 rounded-full bg-[#FACC15]" aria-hidden="true">
      </span>

      <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#0A0A0A]">
          Tambah Lapangan
        </h1>

        <p class="mt-0.5 text-sm text-gray-500">
          Tambahkan data lapangan olahraga baru.
        </p>
      </div>

    </div>

    {{-- Tombol menuju halaman pengelolaan lapangan --}}
    <a href="{{ route('admin.fields.index') }}" class="inline-flex items-center justify-center rounded-lg
                     border border-gray-300 bg-white px-4 py-2
                     text-sm font-semibold text-[#0A0A0A]
                     transition-colors hover:border-[#0A0A0A] whitespace-nowrap">

      Kembali

    </a>

  </div>

  {{-- Memanggil form pengisian data lapangan --}}
  @include('admin.fields._form')

@endsection