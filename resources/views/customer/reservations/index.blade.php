@extends('layouts.app', ['title' => 'Reservasi Saya | SportHub'])

@section('content')
<<<<<<< Updated upstream
<div class="space-y-6">

=======
<h1 class="text-2xl font-bold">Reservasi Saya</h1>

<div class="mt-5 space-y-3">
    @forelse ($reservations as $reservation)
        <article class="rounded-2xl border border-gray-200 bg-white p-5">
            <div class="flex justify-between gap-3">
                <h2 class="font-semibold">{{ $reservation->field?->nama ?? '-' }}</h2>
                <span class="text-sm">{{ ucfirst($reservation->status) }}</span>
            </div>
            <p class="mt-1 text-sm text-gray-600">{{ $reservation->tanggal->format('d/m/Y') }}, {{ substr($reservation->jam_mulai, 0, 5) }} - {{ substr($reservation->jam_selesai, 0, 5) }}</p>
            @if ($reservation->equipments->isNotEmpty())
                <p class="mt-1 text-sm text-gray-600">Alat: {{ $reservation->equipments->map(fn ($e) => $e->nama . ' x' . $e->pivot->jumlah)->join(', ') }}</p>
            @endif
            <p class="mt-2 font-bold">Rp {{ number_format((float) $reservation->total_biaya, 0, ',', '.') }}</p>
        </article>
    @empty
        <p class="text-sm text-gray-500">Belum ada reservasi. <a href="{{ route('fields.index') }}" class="text-blue-600 underline">Pilih lapangan</a></p>
    @endforelse
</div>
>>>>>>> Stashed changes
    {{-- Header --}}
    <section class="flex flex-col gap-5 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#0A0A0A]">
                Reservasi Saya
            </h1>
            <p class="mt-2 text-base text-gray-500">
                Riwayat pemesanan lapangan kamu.
            </p>
        </div>

        <a href="{{ route('fields.index') }}"
           class="inline-flex items-center justify-center rounded-lg bg-[#FACC15] px-5 py-3 text-sm font-semibold text-[#0A0A0A] transition hover:bg-[#EAB308]">
            + Booking Lapangan
        </a>
    </section>

    {{-- Filter --}}
    <section class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
        <form method="GET"
              action="{{ route('reservations.index') }}"
              class="space-y-3">

            <input
                id="search"
                name="search"
                type="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Cari nama lapangan..."
                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-4 text-base text-[#0A0A0A] outline-none transition placeholder:text-gray-400 focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30"
            >

            <select
                id="status"
                name="status"
                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3.5 text-base text-[#0A0A0A] outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30">

                <option value="">Semua Status</option>

                <option value="dipesan"
                    @selected(($filters['status'] ?? '') === 'dipesan')>
                    Dipesan
                </option>

                <option value="selesai"
                    @selected(($filters['status'] ?? '') === 'selesai')>
                    Selesai
                </option>

                <option value="batal"
                    @selected(($filters['status'] ?? '') === 'batal')>
                    Dibatalkan
                </option>
            </select>

            <div class="flex justify-start pt-1">
                <button type="submit"
                    class="rounded-lg bg-[#FACC15] px-6 py-3 text-sm font-semibold text-[#0A0A0A] transition hover:bg-[#EAB308]">
                    Cari
                </button>

                <a href="{{ route('reservations.index') }}"
                   class="ml-3 rounded-lg bg-gray-200 px-6 py-3 text-sm font-medium text-gray-800 transition hover:bg-gray-300">
                    Reset
                </a>
            </div>
        </form>
    </section>

    {{-- Daftar Reservasi --}}
    <section class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">

        <div class="border-b border-gray-200 px-6 py-6">
            <h2 class="text-xl font-bold text-[#0A0A0A]">
                Daftar Reservasi
            </h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] border-collapse text-left text-sm">

                <thead class="bg-gray-100 text-[#0A0A0A]">
                    <tr>
                        <th class="px-5 py-4 font-semibold">No</th>
                        <th class="px-5 py-4 font-semibold">Lapangan</th>
                        <th class="px-5 py-4 font-semibold">Tanggal</th>
                        <th class="px-5 py-4 font-semibold">Jam</th>
                        <th class="px-5 py-4 font-semibold">Total Biaya</th>
                        <th class="px-5 py-4 font-semibold">Status</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">

                    @forelse ($reservations as $reservation)
                        <tr class="text-gray-700 hover:bg-gray-50/70">

                            <td class="px-5 py-4">
                                {{ $loop->iteration }}
                            </td>

                            <td class="px-5 py-4 font-semibold text-[#0A0A0A]">
                                {{ $reservation->field?->nama ?? 'Lapangan dihapus' }}
                            </td>

                            <td class="px-5 py-4">
                                {{ $reservation->tanggal->translatedFormat('d M Y') }}
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                {{ substr($reservation->jam_mulai, 0, 5) }}
                                –
                                {{ substr($reservation->jam_selesai, 0, 5) }}
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                Rp{{ number_format((float) $reservation->total_biaya, 0, ',', '.') }}
                            </td>

                            <td class="px-5 py-4">
                                @php
                                    $statusClass = match ($reservation->status) {
                                        'dipesan' => 'bg-amber-100 text-amber-800',
                                        'selesai' => 'bg-green-100 text-green-800',
                                        'batal' => 'bg-red-100 text-red-800',
                                        default => 'bg-gray-100 text-gray-700',
                                    };

                                    $statusLabel = match ($reservation->status) {
                                        'dipesan' => 'Dipesan',
                                        'selesai' => 'Selesai',
                                        'batal' => 'Dibatalkan',
                                        default => ucfirst($reservation->status),
                                    };
                                @endphp

                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusClass }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-gray-500">
                                Belum ada reservasi.
                            </td>
                        </tr>
                    @endforelse

                </tbody>
            </table>
        </div>
    </section>
</div>
@include('customer.popup-qris')
@endsection
