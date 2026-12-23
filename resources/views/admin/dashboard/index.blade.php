@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">
    <p class="text-sm text-neutral-500">{{ $today->locale('id')->translatedFormat('l, d F Y') }}</p>

    <dl class="grid gap-px overflow-hidden rounded-2xl border border-gray-200 bg-gray-200 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Reservasi hari ini', $activeCount, 'Tidak termasuk yang batal'],
            ['Pendapatan hari ini', 'Rp ' . number_format($todayRevenue, 0, ',', '.'), 'Bulan ini Rp ' . number_format($monthRevenue, 0, ',', '.')],
            ['Lapangan terpakai', $usedFields . ' / ' . $totalFields, 'Dibanding lapangan aktif'],
            ['Stok menipis', $lowStock->count(), 'Jenis peralatan'],
        ] as [$label, $value, $note])
            <div class="bg-white p-5">
                <dt class="text-sm font-medium text-neutral-600">{{ $label }}</dt>
                <dd class="mt-2 text-3xl font-bold tabular-nums">{{ $value }}</dd>
                <dd class="mt-1 text-xs text-neutral-500">{{ $note }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="grid items-start gap-6 xl:grid-cols-3">
        <section class="rounded-2xl border border-gray-200 bg-white xl:col-span-2">
            <div class="flex items-center justify-between border-b border-gray-200 p-5">
                <h2 class="font-semibold">Jadwal hari ini</h2>
                <a href="{{ route('admin.reservations.create') }}" class="rounded-lg bg-[#FACC15] px-3 py-2 text-sm font-semibold">Tambah reservasi</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-neutral-500">
                        <tr>
                            <th class="px-5 py-3 font-medium">Jam</th>
                            <th class="px-5 py-3 font-medium">Lapangan</th>
                            <th class="px-5 py-3 font-medium">Pelanggan</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($reservations as $reservation)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-3 tabular-nums">{{ substr($reservation->jam_mulai, 0, 5) }} - {{ substr($reservation->jam_selesai, 0, 5) }}</td>
                                <td class="px-5 py-3">{{ $reservation->field?->nama ?? '-' }}</td>
                                <td class="px-5 py-3">{{ $reservation->customer?->nama ?? '-' }}</td>
                                <td class="px-5 py-3">{{ ucfirst($reservation->status) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-neutral-500">Belum ada reservasi hari ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white">
            <div class="flex items-center justify-between border-b border-gray-200 p-5">
                <h2 class="font-semibold">Stok menipis</h2>
                <a href="{{ route('admin.equipments.index', ['menipis' => 1]) }}" class="text-sm font-semibold underline">Lihat semua</a>
            </div>
            <ul class="divide-y divide-gray-100">
                @forelse ($lowStock as $equipment)
                    <li class="flex justify-between gap-4 px-5 py-3 text-sm">
                        <a href="{{ route('admin.equipments.edit', $equipment) }}" class="hover:underline">{{ $equipment->nama }}</a>
                        <span class="whitespace-nowrap font-semibold {{ $equipment->stok === 0 ? 'text-red-600' : 'text-amber-700' }}">Sisa {{ $equipment->stok }}</span>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-neutral-500">Semua stok aman.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
@endsection
