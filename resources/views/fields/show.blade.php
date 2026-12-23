@extends('layouts.app', ['title' => $field->nama . ' | SportHub'])
@section('content')
  <a href="{{ route('fields.index') }}" class="text-sm font-semibold text-blue-600">← Semua lapangan</a>
  <div class="mt-5 grid gap-6 lg:grid-cols-[1fr_1.1fr]">
    <section><img src="{{ $field->photo_url }}" alt="{{ $field->nama }}"
        class="aspect-video w-full rounded-2xl border border-gray-200 object-cover">
      <div class="mt-5 rounded-2xl border border-gray-200 bg-white p-6"><span
          class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">{{ $field->jenis }}</span>
        <h1 class="mt-3 text-3xl font-bold tracking-tight">{{ $field->nama }}</h1>
        <p class="mt-2 text-sm text-gray-500">Tarif sewa</p>
        <p class="mt-1 text-2xl font-bold">Rp{{ number_format((float) $field->tarif_per_jam, 0, ',', '.') }} <span
            class="text-sm font-normal text-gray-500">/ jam</span></p>
        <p class="mt-5 border-t border-gray-100 pt-4 text-sm text-gray-600">Jam operasional:
          {{ sprintf('%02d:00', config('fields.opening_hour')) }}–{{ sprintf('%02d:00', config('fields.closing_hour')) }}
          WIB
        </p>
      </div>

      @include('fields._information')

    </section>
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
        </p>
      </div>
    </section>
  </div>
@endsection