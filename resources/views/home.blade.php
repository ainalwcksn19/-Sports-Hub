@extends('layouts.app', ['title' => 'SportHub | Reservasi Lapangan Olahraga'])
@section('content')
  <section class="relative overflow-hidden rounded-3xl bg-slate-900 text-white">
    <div class="absolute inset-0 opacity-35"
      style="background: url('{{ asset('images/court-placeholder.svg') }}') center right / cover"></div>
    <div class="relative grid items-center gap-8 px-7 py-14 sm:px-12 sm:py-20 lg:grid-cols-5">
      <div class="lg:col-span-3">
        <p class="text-xs font-semibold uppercase tracking-[.22em] text-blue-300">SPORT HUB · BOOK YOUR GAME</p>
        <h1 class="mt-5 text-4xl font-bold leading-tight tracking-tight sm:text-6xl">Jadwal siap.<br>Waktunya bermain.
        </h1>
        <p class="mt-5 max-w-lg text-base leading-relaxed text-slate-200 sm:text-lg">Temukan lapangan olahraga pilihanmu,
          cek jadwal yang tersedia, dan rencanakan sesi bermain dengan lebih mudah.</p><a
          href="{{ route('fields.index') }}"
          class="mt-8 inline-flex rounded-xl bg-blue-600 px-6 py-3.5 text-sm font-semibold text-white hover:bg-blue-500">Temukan
          Lapangan <span class="ml-3">→</span></a>
      </div>
      <div class="hidden lg:col-span-2 lg:block">
        <div class="rounded-2xl border border-white/20 bg-slate-900/70 p-7 backdrop-blur-sm">
          <p class="text-sm font-semibold text-blue-300">Booking lebih praktis</p>
          <div class="mt-5 space-y-5">
            @foreach(['Pilih jenis olahraga', 'Cek jadwal bermain', 'Lanjutkan reservasi'] as $step)
              <div class="flex items-center gap-4"><span
                  class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-600 font-bold">{{ $loop->iteration }}</span><span
            class="font-medium">{{ $step }}</span></div>@endforeach
          </div>
        </div>
      </div>
    </div>
  </section>
  <section class="mt-12">
    <div class="mb-5">
      <p class="text-xs font-semibold uppercase tracking-widest text-blue-600">Kategori olahraga</p>
      <h2 class="mt-2 text-2xl font-bold sm:text-3xl">Pilih permainanmu</h2>
    </div>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">@foreach(config('fields.types') as $jenis)<a
      href="{{ route('fields.index', ['jenis' => $jenis]) }}"
      class="rounded-xl border border-gray-200 bg-white px-4 py-5 text-center text-sm font-semibold text-slate-700 hover:border-blue-300 hover:bg-blue-50">{{ $jenis }}
    <span class="text-blue-600">→</span></a>@endforeach</div>
  </section>
  <section class="mt-12">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
      <div>
        <p class="text-xs font-semibold uppercase tracking-widest text-blue-600">Jelajahi fasilitas</p>
        <h2 class="mt-2 text-2xl font-bold sm:text-3xl">Pilihan lapangan</h2>
      </div><a href="{{ route('fields.index') }}" class="text-sm font-semibold text-blue-600 hover:underline">Lihat semua
        →</a>
    </div>
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
      @forelse($fields as $field)@include('fields._card', ['field' => $field])@empty<p class="text-sm text-gray-500">Belum
      ada lapangan aktif.</p>@endforelse
    </div>
  </section>
  <section class="mt-12 rounded-2xl border border-blue-100 bg-blue-50 p-7">
    <h2 class="text-xl font-bold text-slate-900">Atur jadwal tanpa ribet.</h2>
    <p class="mt-2 text-sm text-slate-600">Periksa ketersediaan lapangan berdasarkan tanggal sebelum melanjutkan booking.
    </p><a href="{{ route('fields.index') }}" class="mt-4 inline-block font-semibold text-blue-700">Mulai cari jadwal
      →</a>
  </section>
@endsection