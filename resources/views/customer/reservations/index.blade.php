@extends('layouts.app', ['title' => 'Reservasi Saya | SportHub'])

@section('content')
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

<div class="mt-5">{{ $reservations->links() }}</div>
@endsection
