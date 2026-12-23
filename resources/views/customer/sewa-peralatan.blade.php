@php
    $equipments = $equipments ?? \App\Models\Equipment::orderBy('nama')->get();
@endphp

<div class="space-y-2">
    <p class="text-sm font-medium">Sewa Peralatan (opsional)</p>

    @forelse ($equipments as $item)
        <label class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 p-3">
            <span>
                <span class="block text-sm font-medium">{{ $item->nama }}</span>
                <span class="block text-xs text-gray-500">
                    Rp{{ number_format($item->tarif_sewa, 0, ',', '.') }} · Stok {{ $item->stok }}
                </span>
            </span>
            <input type="number" name="equipment[{{ $item->id }}]"
                   min="0" max="{{ max(0, $item->stok) }}"
                   value="{{ old('equipment.'.$item->id, 0) }}"
                   class="w-20 rounded-md border border-gray-300 p-2 text-center">
        </label>
    @empty
        <p class="text-sm text-gray-500">Belum ada peralatan.</p>
    @endforelse
</div>