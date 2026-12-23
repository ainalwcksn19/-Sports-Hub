@extends('layouts.app', ['title' => 'Booking ' . $field->nama . ' | SportHub'])

@section('content')
<div class="mx-auto max-w-xl">
    <a href="{{ route('fields.show', $field) }}" class="text-sm font-semibold text-blue-600">Kembali pilih jadwal</a>

    <form method="POST" action="{{ route('booking.store', $field) }}" class="mt-4 space-y-5 rounded-2xl border border-gray-200 bg-white p-6">
        @csrf
        <h1 class="text-2xl font-bold">Booking {{ $field->nama }}</h1>

        @if ($errors->any())
            <div role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="grid gap-3 sm:grid-cols-3">
            <label class="text-sm font-medium">Tanggal
                <input type="date" name="tanggal" value="{{ $tanggal }}" required class="mt-1 block w-full rounded-md border px-2 py-2">
            </label>
            <label class="text-sm font-medium">Jam mulai
                <input type="time" name="jam_mulai" value="{{ $jamMulai }}" step="3600" required class="mt-1 block w-full rounded-md border px-2 py-2">
            </label>
            <label class="text-sm font-medium">Jam selesai
                <input type="time" name="jam_selesai" value="{{ $jamSelesai }}" step="3600" required class="mt-1 block w-full rounded-md border px-2 py-2">
            </label>
        </div>

        <x-equipment-picker :equipments="$equipments" />

        <div class="flex justify-between border-t pt-4 font-semibold">
            <span>Total biaya</span>
            <span id="booking-total" data-rate="{{ (float) $field->tarif_per_jam }}" class="text-blue-700"></span>
        </div>

        <button class="w-full rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700">Simpan booking</button>
        <p class="text-xs text-gray-500">Pembayaran online belum tersedia.</p>
    </form>
</div>

<script>
    (() => {
        const total = document.getElementById('booking-total');
        const form = total.closest('form');
        const update = () => {
            const hours = Math.max(0, (parseInt(form.jam_selesai.value) || 0) - (parseInt(form.jam_mulai.value) || 0));
            let sum = hours * Number(total.dataset.rate);
            form.querySelectorAll('[data-equipment-rate]').forEach(input => {
                sum += (Number(input.value) || 0) * Number(input.dataset.equipmentRate);
            });
            total.textContent = 'Rp ' + sum.toLocaleString('id-ID');
        };
        form.addEventListener('input', update);
        update();
    })();
</script>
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
                class="h-28 w-full rounded-xl object-cover sm:w-40"
            >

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
                    class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30"
                >

                @error('tanggal')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Jam --}}
            <div class="grid gap-4 sm:grid-cols-2">

                <div>
                    <label for="jam_mulai"
                           class="mb-2 block text-sm font-semibold text-gray-800">
                        Jam Mulai
                    </label>

                    <select
                        id="jam_mulai"
                        name="jam_mulai"
                        required
                        class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-[#FACC15]">

                        <option value="">Pilih jam mulai</option>

                        @for ($hour = config('fields.opening_hour'); $hour < config('fields.closing_hour'); $hour++)
                            @php($time = sprintf('%02d:00', $hour))

                            <option value="{{ $time }}"
                                @selected(old('jam_mulai', $jamMulai) === $time)>
                                {{ $time }}
                            </option>
                        @endfor
                    </select>

                    @error('jam_mulai')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="jam_selesai"
                           class="mb-2 block text-sm font-semibold text-gray-800">
                        Jam Selesai
                    </label>

                    <select
                        id="jam_selesai"
                        name="jam_selesai"
                        required
                        class="w-full rounded-lg border border-gray-300 px-4 py-3 outline-none focus:border-[#FACC15]">

                        <option value="">Pilih jam selesai</option>

                        @for ($hour = config('fields.opening_hour') + 1; $hour <= config('fields.closing_hour'); $hour++)
                            @php($time = sprintf('%02d:00', $hour))

                            <option value="{{ $time }}"
                                @selected(old('jam_selesai', $jamSelesai) === $time)>
                                {{ $time }}
                            </option>
                        @endfor
                    </select>

                    @error('jam_selesai')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Informasi --}}
            <div class="rounded-lg bg-gray-50 p-4 text-sm text-gray-600">
                Jam operasional:
                {{ sprintf('%02d:00', config('fields.opening_hour')) }}
                –
                {{ sprintf('%02d:00', config('fields.closing_hour')) }} WIB.

                Total biaya dihitung berdasarkan durasi dan tarif lapangan.
            </div>

            <button
                type="submit"
                class="w-full rounded-lg bg-[#FACC15] px-5 py-3.5 text-sm font-bold text-[#0A0A0A] transition hover:bg-[#EAB308]">
                Konfirmasi Booking
            </button>

        </form>
    </section>
</div>
@endsection
