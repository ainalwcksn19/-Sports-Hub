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
@endsection
