@props(['equipments', 'held' => []])

{{--
    Komponen pilih peralatan.
    $equipments : daftar peralatan dari database
    $held       : [equipment_id => jumlah] yang sedang ditahan reservasi ini (kosong saat tambah)
    Input terkirim sebagai equipment[ID] = jumlah
--}}
<div class="space-y-2">
    <label class="block text-sm font-medium">Sewa Peralatan (opsional)</label>

    @forelse ($equipments as $equipment)
        @php
            $heldQty = $held[$equipment->id] ?? 0;
            // Saat edit, stok yang ditahan reservasi ini ikut dihitung tersedia
            $available = $equipment->stok + $heldQty;
            $disabled = $equipment->kondisi === 'rusak_berat' || $available < 1;
        @endphp

        <div class="rounded-md border px-3 py-2">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-medium">{{ $equipment->nama }}</p>
                    <p class="text-xs text-gray-500">
                        Rp {{ number_format((float) $equipment->tarif, 0, ',', '.') }}/unit
                        · tersedia {{ $available }}
                        @if ($equipment->kondisi === 'rusak_berat')
                            · rusak berat
                        @endif
                    </p>
                </div>

                <input type="number"
                    name="equipment[{{ $equipment->id }}]"
                    min="0"
                    max="{{ $available }}"
                    value="{{ old("equipment.{$equipment->id}", $heldQty) }}"
                    data-equipment-rate="{{ (float) $equipment->tarif }}"
                    @disabled($disabled)
                    class="w-20 rounded-md border px-2 py-1 text-right disabled:bg-gray-100">
            </div>

            @error("equipment.{$equipment->id}")
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    @empty
        <p class="text-sm text-gray-500">Belum ada data peralatan.</p>
    @endforelse
</div>