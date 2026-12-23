@extends('layouts.app', ['title' => 'Booking Lapangan | SportHub'])

@section('content')
<div class="mx-auto max-w-3xl space-y-6">

    <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
        <a href="{{ route('fields.show', $field) }}"
            class="text-sm font-medium text-gray-500 hover:text-[#0A0A0A]">
            ← Kembali ke detail lapangan
        </a>

        <h1 class="mt-4 text-2xl font-bold text-[#0A0A0A]">
            Booking Lapangan
        </h1>

        <p class="mt-1 text-gray-500">
            Lengkapi jadwal pemesanan lapangan kamu.
        </p>
    </section>

    <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
            <img
                src="{{ $field->photo_url }}"
                alt="{{ $field->nama }}"
                class="h-28 w-full rounded-xl object-cover sm:w-40">

            <div>
                <p class="text-sm text-gray-500">
                    {{ $field->jenis }}
                </p>

                <h2 class="text-xl font-bold text-[#0A0A0A]">
                    {{ $field->nama }}
                </h2>

                <p class="mt-1 font-semibold text-[#0A0A0A]">
                    Rp{{ number_format((float) $field->tarif_per_jam, 0, ',', '.') }}
                    <span class="font-normal text-gray-500">/ jam</span>
                </p>
            </div>
        </div>

        <form method="POST"
            action="{{ route('booking.store', $field) }}"
            class="mt-6 space-y-5">

            @csrf

            {{-- Tanggal --}}
            <div>
                <label for="tanggal"
                    class="mb-2 block text-sm font-semibold text-gray-800">
                    Tanggal Bermain
                </label>

                <input
                    id="tanggal"
                    name="tanggal"
                    type="date"
                    min="{{ $today }}"
                    value="{{ old('tanggal', $tanggal) }}"
                    required
                    class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30">

                @error('tanggal')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Jam: dikunci per 1 jam --}}
            <div>
                <label for="jam_mulai"
                    class="mb-2 block text-sm font-semibold text-gray-800">
                    Jam Bermain (1 jam)
                </label>

                <select
                    id="jam_mulai"
                    name="jam_mulai"
                    required
                    onchange="document.getElementById('jam_selesai').value = this.value ? String(parseInt(this.value) + 1).padStart(2, '0') + ':00' : ''"
                    class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-[#FACC15]">

                    <option value="">Pilih jam</option>

                    @for ($hour = config('fields.opening_hour'); $hour < config('fields.closing_hour'); $hour++)
                        <option value="{{ sprintf('%02d:00', $hour) }}"
                        @selected(old('jam_mulai', $jamMulai)===sprintf('%02d:00', $hour))>
                        {{ sprintf('%02d:00', $hour) }} – {{ sprintf('%02d:00', $hour + 1) }}
                        </option>
                        @endfor
                </select>

                <input
                    type="hidden"
                    id="jam_selesai"
                    name="jam_selesai"
                    value="{{ old('jam_mulai', $jamMulai) ? sprintf('%02d:00', (int) old('jam_mulai', $jamMulai) + 1) : '' }}">

                @error('jam_mulai')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('jam_selesai')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('jadwal')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            @include('customer.sewa-peralatan')

            {{-- Informasi --}}
            <div class="rounded-lg bg-gray-50 p-4 text-sm text-gray-600">
                Jam operasional:
                {{ sprintf('%02d:00', config('fields.opening_hour')) }}
                –
                {{ sprintf('%02d:00', config('fields.closing_hour')) }} WIB.

                Total biaya dihitung berdasarkan tarif lapangan dan sewa peralatan.
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-[#FACC15] px-5 py-3.5 text-sm font-bold text-[#0A0A0A] transition hover:bg-[#EAB308]">
                Konfirmasi Booking
            </button>

        </form>
        <div id="waktu" hidden
            data-hari="{{ now(config('fields.timezone'))->toDateString() }}"
            data-jam="{{ now(config('fields.timezone'))->hour }}"></div>

        <script>
            (function() {
                const waktu = document.getElementById('waktu').dataset;
                const tanggal = document.getElementById('tanggal');
                const mulai = document.getElementById('jam_mulai');
                const selesai = document.getElementById('jam_selesai');

                function kunciJamLewat() {
                    Array.from(mulai.options).forEach(function(o) {
                        if (o.value) {
                            o.disabled = tanggal.value === waktu.hari && parseInt(o.value) <= Number(waktu.jam);
                        }
                    });

                    if (mulai.selectedOptions[0].disabled) {
                        mulai.value = '';
                        selesai.value = '';
                    }
                }

                tanggal.addEventListener('change', kunciJamLewat);
                kunciJamLewat();
            })();
        </script>
        @include('customer.popup-qris')
    </section>
</div>
@endsection