@props(['equipments', 'held' => []])

{{-- Komponen pemilihan peralatan untuk reservasi --}}
<div class="space-y-2">

    <label class="block text-sm font-medium">
        Sewa Peralatan (opsional)
    </label>

    <p class="text-xs text-gray-500">
        Ketersediaan peralatan diperiksa berdasarkan tanggal
        dan jam bermain ketika reservasi disimpan.
    </p>

    @forelse ($equipments as $equipment)

        @php
            // Mengambil jumlah peralatan pada reservasi sebelumnya
            $previousQuantity = $held[$equipment->id] ?? 0;

            // Menentukan batas awal berdasarkan stok fisik
            $maximum = max(
                $equipment->stok,
                $previousQuantity
            );

            // Peralatan rusak atau tanpa stok tidak dapat dipilih
            // kecuali untuk menampilkan riwayat sebelumnya
            $disabled = (
                $equipment->kondisi === 'rusak_berat' ||
                $equipment->stok < 1
            ) && $previousQuantity === 0;
        @endphp

        <div class="rounded-md border px-3 py-2">

            <div class="flex items-center justify-between gap-3">

                {{-- Informasi nama, tarif, dan stok peralatan --}}
                <div>

                    <p class="text-sm font-medium">
                        {{ $equipment->nama }}
                    </p>

                    <p class="text-xs text-gray-500">

                        Rp {{
            number_format(
                (float) $equipment->tarif,
                0,
                ',',
                '.'
            )
                                }}/unit

                        · Stok total {{ $equipment->stok }}

                        @if ($equipment->kondisi === 'rusak_berat')
                            · Rusak berat
                        @endif

                    </p>

                </div>

                {{-- Input jumlah peralatan yang akan disewa --}}
                <input type="number" name="equipment[{{ $equipment->id }}]" min="0" max="{{ $maximum }}" value="{{ old(
            "equipment.{$equipment->id}",
            $previousQuantity
        ) }}" data-equipment-rate="{{ (float) $equipment->tarif }}" @disabled($disabled) class="w-20 rounded-md border px-2 py-1
                                   text-right disabled:bg-gray-100">

            </div>

            {{-- Menampilkan pesan kesalahan pada peralatan --}}
            @error("equipment.{$equipment->id}")

                <p class="mt-1 text-sm text-red-600">
                    {{ $message }}
                </p>

            @enderror

        </div>

    @empty

        <p class="text-sm text-gray-500">
            Belum ada data peralatan.
        </p>

    @endforelse

    {{-- Menampilkan pesan validasi umum peralatan --}}
    @error('equipment')

        <p class="text-sm text-red-600">
            {{ $message }}
        </p>

    @enderror

</div>