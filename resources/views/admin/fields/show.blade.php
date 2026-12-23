@extends('layouts.admin', ['title' => 'Detail Lapangan'])

@section('content')

  {{-- Judul halaman detail lapangan --}}
  <div class="mb-7 flex flex-col gap-4 sm:flex-row
                  sm:items-center sm:justify-between">

    <div class="flex items-start gap-3.5">

      <span class="mt-0.5 h-12 w-1 shrink-0 rounded-full bg-[#FACC15]" aria-hidden="true">
      </span>

      <div>
        <h1 class="text-2xl font-bold tracking-tight text-[#0A0A0A]">
          Detail Lapangan
        </h1>

        <p class="mt-0.5 text-sm text-gray-500">
          Informasi lengkap {{ $field->nama }}.
        </p>
      </div>

    </div>

    {{-- Navigasi kembali dan perubahan data lapangan --}}
    <div class="flex flex-wrap items-center gap-2">

      <a href="{{ route('admin.fields.index') }}" class="inline-flex items-center justify-center rounded-lg
                         border border-gray-300 bg-white px-4 py-2
                         text-sm font-semibold text-[#0A0A0A]
                         transition-colors hover:border-[#0A0A0A]">

        Kembali

      </a>

      <a href="{{ route('admin.fields.edit', $field) }}" class="inline-flex items-center justify-center rounded-lg
                         bg-[#FACC15] px-4 py-2 text-sm font-semibold
                         text-[#0A0A0A] transition-colors hover:bg-[#EAB308]">

        Edit Lapangan

      </a>

    </div>

  </div>

  {{-- Card informasi utama lapangan --}}
  <div class="max-w-4xl overflow-hidden rounded-2xl border
                  border-gray-200 bg-white shadow-xs">

    <div class="h-1.5 w-full bg-[#FACC15]"></div>

    <div class="grid gap-6 p-6 md:grid-cols-2">

      {{-- Foto lapangan --}}
      <div>

        <img src="{{ $field->photo_url }}" alt="{{ $field->nama }}" class="aspect-video w-full rounded-xl
                             border border-gray-200 object-cover">

      </div>

      {{-- Informasi lapangan dari database --}}
      <dl class="space-y-4">

        {{-- Nama lapangan --}}
        <div>

          <dt class="text-xs font-medium text-gray-500">
            Nama Lapangan
          </dt>

          <dd class="mt-1 text-lg font-bold text-[#0A0A0A]">
            {{ $field->nama }}
          </dd>

        </div>

        {{-- Jenis olahraga --}}
        <div>

          <dt class="text-xs font-medium text-gray-500">
            Jenis Olahraga
          </dt>

          <dd class="mt-1 text-sm text-neutral-700">
            {{ $field->jenis }}
          </dd>

        </div>

        {{-- Tarif penyewaan lapangan --}}
        <div>

          <dt class="text-xs font-medium text-gray-500">
            Tarif per Jam
          </dt>

          <dd class="mt-1 font-semibold text-[#0A0A0A]">

            Rp{{ number_format((float) $field->tarif_per_jam, 0, ',', '.') }}

          </dd>

        </div>

        {{-- Status operasional lapangan --}}
        <div>

          <dt class="text-xs font-medium text-gray-500">
            Status Lapangan
          </dt>

          <dd class="mt-1">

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

          </dd>

        </div>

        {{-- Jumlah reservasi yang menggunakan lapangan --}}
        <div>

          <dt class="text-xs font-medium text-gray-500">
            Jumlah Riwayat Reservasi
          </dt>

          <dd class="mt-1 text-sm text-neutral-700">

            {{ $reservationCount ?? 'Modul reservasi belum tersedia' }}

          </dd>

        </div>

      </dl>

    </div>

  </div>

  {{-- Menampilkan komponen deskripsi dan fasilitas lapangan --}}
  <div class="max-w-4xl">

    @include('fields._information')

  </div>

@endsection