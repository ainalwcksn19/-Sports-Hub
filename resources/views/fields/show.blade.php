@extends('layouts.app', ['title' => $field->nama . ' | SportHub'])

@section('content')

  {{-- Membagi halaman menjadi informasi lapangan dan pemilihan jadwal --}}
  <div class="grid items-start gap-6 lg:grid-cols-[1fr_1.1fr]">

    {{-- Informasi lapangan --}}
    <section>

      {{-- Menampilkan foto lapangan --}}
      <img src="{{ $field->photo_url }}" alt="{{ $field->nama }}" class="aspect-video w-full rounded-2xl
                         border border-gray-200 object-cover">

      {{-- Informasi nama, jenis, tarif, dan jam operasional --}}
      <div class="mt-5 rounded-2xl border border-gray-200
                          bg-white p-6 shadow-xs">

        {{-- Label jenis olahraga --}}
        <span class="rounded-full bg-[#FEF9C3] px-3 py-1
                               text-xs font-semibold text-[#854D0E]">

          {{ $field->jenis }}

        </span>

        {{-- Nama lapangan --}}
        <h1 class="mt-3 text-3xl font-bold tracking-tight text-[#0A0A0A]">

          {{ $field->nama }}

        </h1>

        {{-- Tarif penyewaan lapangan --}}
        <p class="mt-2 text-sm text-gray-500">

          Tarif sewa

        </p>

        <p class="mt-1 text-2xl font-bold text-[#0A0A0A]">

          Rp{{ number_format((float) $field->tarif_per_jam, 0, ',', '.') }}

          <span class="text-sm font-normal text-gray-500">

            / jam

          </span>

        </p>

        {{-- Jam operasional berdasarkan konfigurasi aplikasi --}}
        <p class="mt-5 border-t border-gray-100 pt-4
                            text-sm text-gray-600">

          Jam operasional:

          {{ sprintf('%02d:00', config('fields.opening_hour')) }}–
          {{ sprintf('%02d:00', config('fields.closing_hour')) }}

          WIB

        </p>

      </div>

      {{-- Menampilkan deskripsi dan fasilitas lapangan --}}
      @include('fields._information')

    </section>

    {{-- Komponen Vue.js untuk mengelola pemilihan jadwal --}}
    <section id="field-slots" v-cloak data-api="{{ route('api.fields.slots', $field) }}"
      data-today="{{ now(config('fields.timezone'))->toDateString() }}" data-price="{{ $field->tarif_per_jam }}"
      data-booking-url="{{ Route::has('booking.create') ? route('booking.create', $field) : '' }}"
      class="rounded-2xl border border-gray-200 bg-white p-5 sm:p-6">
      <h2 class="text-xl font-bold">Pilih jadwal bermain</h2>
      <p class="mt-1 text-sm text-gray-500">Pilih tanggal dan slot berurutan sesuai durasi.</p>
      <div class="mt-5 flex flex-wrap items-end gap-3"><label class="flex-1 text-sm font-medium">Tanggal bermain<input
            type="date" v-model="date" :min="today"
            class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2.5"></label><button type="button"
          v-on:click="loadSlots" :disabled="loading"
          class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium disabled:opacity-50">Perbarui</button>
      </div>
      <div v-if="loading" class="mt-5 rounded-lg bg-gray-50 p-4 text-sm text-gray-600">Memuat jadwal...</div>
      <div v-else-if="error" role="alert" class="mt-5 rounded-lg bg-amber-50 p-4 text-sm text-amber-800" v-text="error">
      </div>
      <template v-else>
        <div class="my-5 flex flex-wrap gap-4 text-xs text-gray-500"><span>□ Tersedia</span><span class="text-blue-600">■
            Dipilih</span><span class="text-gray-400">■ Terisi / lewat</span></div>
        <div class="grid grid-cols-3 gap-2 sm:grid-cols-4"><button type="button" v-for="(slot, i) in slots"
            :key="slot.jam_mulai" :disabled="slot.status !== 'tersedia'" :aria-pressed="selected.includes(i)"
            v-on:click="choose(i)"
            :class="slot.status !== 'tersedia' ? 'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed' : selected.includes(i) ? 'bg-blue-600 text-white border-blue-600' : 'bg-white border-gray-300 text-slate-700 hover:border-blue-600'"
            class="rounded-lg border p-3 text-center text-xs font-semibold"><span class="block"
              v-text="slot.jam_mulai"></span><span class="block mt-1 font-normal"
              v-text="slot.jam_selesai"></span></button></div>
      </template>
      <div class="mt-6 space-y-3 border-t border-gray-200 pt-5">
        <div class="flex justify-between gap-3 text-sm"><span class="text-gray-500">Jadwal</span><span
            class="font-semibold" v-text="range || 'Belum dipilih'"></span></div>
        <div class="flex justify-between text-sm"><span class="text-gray-500">Durasi</span><span
            v-text="selected.length + ' jam'"></span></div>
        <div class="flex justify-between"><span class="font-semibold">Estimasi biaya lapangan</span><span
            class="text-xl font-bold text-blue-700" v-text="money(selected.length * price)"></span></div><a
          v-if="bookingLink" :href="bookingLink"
          class="block rounded-lg bg-blue-600 px-5 py-3 text-center text-sm font-semibold text-white hover:bg-blue-700">Lanjutkan
          Booking</a><button v-else disabled
          class="w-full cursor-not-allowed rounded-lg bg-gray-100 px-5 py-3 text-sm font-semibold text-gray-500">Lanjutkan
          Booking</button>
        <p v-if="!bookingUrl" class="text-xs text-gray-500">Form booking akan aktif setelah modul reservasi
          terintegrasi.</p>
        <p class="text-xs text-gray-500">Jadwal dikonfirmasi kembali saat booking. Sewa peralatan dipilih di langkah berikutnya.
      data-booking-url="{{ Route::has('booking.create')
    ? route('booking.create', $field)
    : '' }}" class="overflow-hidden rounded-2xl border
                     border-gray-200 bg-white shadow-xs">

      <div class="h-1.5 w-full bg-[#FACC15]"></div>

      <div class="p-5 sm:p-6">

        {{-- Judul pemilihan jadwal --}}
        <h2 class="text-xl font-bold tracking-tight text-[#0A0A0A]">

          Pilih Jadwal Bermain

        </h2>

        <p class="mt-1 text-sm text-gray-500">

          Pilih tanggal dan slot berurutan sesuai durasi.

        </p>

        {{-- Pemilihan tanggal dan tombol memperbarui jadwal --}}
        <div class="mt-5 flex flex-wrap items-end gap-3">

          <div class="min-w-0 flex-1">

            <label for="booking-date" class="mb-1.5 block text-xs font-semibold text-neutral-800">

              Tanggal Bermain

            </label>

            {{-- Vue.js menghubungkan input tanggal dengan data date --}}
            <input id="booking-date" type="date" v-model="date" :min="today" class="block w-full rounded-lg border
                                     border-gray-300 bg-white px-3.5 py-2.5
                                     text-sm text-[#0A0A0A] focus:outline-none
                                     focus:border-[#FACC15] focus:ring-2
                                     focus:ring-[#FACC15]/30 transition">

          </div>

          {{-- Mengambil kembali ketersediaan jadwal melalui REST API --}}
          <button type="button" v-on:click="loadSlots" :disabled="loading" class="cursor-pointer rounded-lg border
                                 border-gray-300 bg-white px-4 py-2.5
                                 text-sm font-semibold text-[#0A0A0A]
                                 transition-colors hover:border-[#0A0A0A]
                                 disabled:cursor-not-allowed disabled:opacity-50">

            Perbarui

          </button>

        </div>

        {{-- Menampilkan pesan selama data jadwal dimuat --}}
        <div v-if="loading" class="mt-5 rounded-lg bg-gray-50 p-4 text-sm text-gray-600">

          Memuat jadwal...

        </div>

        {{-- Menampilkan pesan jika pengambilan data jadwal gagal --}}
        <div v-else-if="error" role="alert" class="mt-5 rounded-lg bg-amber-50 p-4 text-sm text-amber-800" v-text="error">
        </div>

        {{-- Menampilkan slot setelah data jadwal berhasil dimuat --}}
        <template v-else>

          {{-- Keterangan status slot jadwal --}}
          <div class="my-5 flex flex-wrap gap-4 text-xs text-gray-500">

            <span class="inline-flex items-center gap-1.5">

              <span class="h-3 w-3 rounded-sm border
                                           border-gray-300 bg-white">
              </span>

              Tersedia

            </span>

            <span class="inline-flex items-center gap-1.5">

              <span class="h-3 w-3 rounded-sm bg-[#FACC15]"></span>

              Dipilih

            </span>

            <span class="inline-flex items-center gap-1.5">

              <span class="h-3 w-3 rounded-sm bg-gray-200"></span>

              Terisi / Lewat

            </span>

          </div>

          {{-- Perulangan slot berdasarkan data dari REST API --}}
          <div class="grid grid-cols-3 gap-2 sm:grid-cols-4">

            <button type="button" v-for="(slot, i) in slots" :key="slot.jam_mulai" :disabled="slot.status !== 'tersedia'"
              :aria-pressed="selected.includes(i)" v-on:click="choose(i)"
              :class="slot.status !== 'tersedia'
                                  ? 'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed'
                                  : selected.includes(i)
                                      ? 'bg-[#FACC15] text-[#0A0A0A] border-[#FACC15]'
                                      : 'bg-white border-gray-300 text-neutral-700 hover:border-[#FACC15] cursor-pointer'" class="rounded-lg border p-3 text-center
                                     text-xs font-semibold transition-colors
                                     focus-visible:outline-none
                                     focus-visible:ring-2
                                     focus-visible:ring-[#FACC15]/30">

              {{-- Waktu mulai slot --}}
              <span class="block" v-text="slot.jam_mulai"></span>

              {{-- Waktu selesai slot --}}
              <span class="mt-1 block font-normal" v-text="slot.jam_selesai">
              </span>

            </button>

          </div>

        </template>

        {{-- Ringkasan jadwal dan estimasi biaya --}}
        <div class="mt-6 space-y-3 border-t border-gray-200 pt-5">

          {{-- Rentang waktu yang dipilih pengguna --}}
          <div class="flex justify-between gap-3 text-sm">

            <span class="text-gray-500">

              Jadwal

            </span>

            <span class="font-semibold text-[#0A0A0A]" v-text="range || 'Belum dipilih'">
            </span>

          </div>

          {{-- Durasi berdasarkan jumlah slot yang dipilih --}}
          <div class="flex justify-between text-sm">

            <span class="text-gray-500">

              Durasi

            </span>

            <span class="font-semibold text-[#0A0A0A]" v-text="selected.length + ' jam'">
            </span>

          </div>

          {{-- Perhitungan tarif dikalikan durasi bermain --}}
          <div class="flex flex-wrap items-center justify-between gap-2">

            <span class="text-sm font-semibold text-[#0A0A0A]">

              Estimasi biaya lapangan

            </span>

            <span class="text-xl font-bold text-[#0A0A0A]" v-text="money(selected.length * price)">
            </span>

          </div>

          {{-- Tautan booking aktif ketika jadwal dan route tersedia --}}
          <a v-if="bookingLink" :href="bookingLink" class="block rounded-lg bg-[#FACC15]
                                 px-5 py-3 text-center text-sm font-semibold
                                 text-[#0A0A0A] transition-colors hover:bg-[#EAB308]">

            Lanjutkan Booking

          </a>

          {{-- Tombol tidak aktif ketika booking belum dapat dilakukan --}}
          <button v-else type="button" disabled class="w-full cursor-not-allowed rounded-lg
                                 bg-gray-100 px-5 py-3 text-sm font-semibold
                                 text-gray-500">

            Lanjutkan Booking

          </button>

          {{-- Informasi ketersediaan modul booking --}}
          <p v-if="!bookingUrl" class="text-xs text-gray-500">

            Form booking akan aktif setelah modul reservasi terintegrasi.

          </p>

          {{-- Informasi mengenai konfirmasi jadwal dan biaya --}}
          <p class="text-xs leading-relaxed text-gray-500">

            Jadwal dikonfirmasi kembali saat booking.
            Biaya peralatan belum termasuk.

          </p>

        </div>

      </div>

    </section>

  </div>

@endsection