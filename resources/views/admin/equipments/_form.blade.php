@php($editing = $equipment->exists)
<form method="POST"
    action="{{ $editing ? route('admin.equipments.update', $equipment) : route('admin.equipments.store') }}"
    class="max-w-3xl space-y-5 rounded-xl border border-gray-200 bg-white p-6">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    {{-- Nama peralatan --}}
    <div>
        <label for="nama" class="text-sm font-semibold">Nama peralatan</label>
        <input id="nama" name="nama" value="{{ old('nama', $equipment->nama) }}" required maxlength="100"
            placeholder="Contoh: Bola Futsal"
            class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2.5">
        @error('nama')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-5 sm:grid-cols-2">

        {{-- Kategori --}}
        <div>
            <label for="kategori" class="text-sm font-semibold">Kategori</label>
            <select id="kategori" name="kategori" required
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2.5">
                <option value="">Pilih kategori</option>
                @foreach (config('equipment.categories') as $kategori)
                    <option value="{{ $kategori }}" @selected(old('kategori', $equipment->kategori) === $kategori)>
                        {{ $kategori }}
                    </option>
                @endforeach
            </select>
            @error('kategori')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Kondisi --}}
        <div>
            <label for="kondisi" class="text-sm font-semibold">Kondisi</label>
            <select id="kondisi" name="kondisi" required
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2.5">
                @foreach (config('equipment.conditions') as $value => $label)
                    <option value="{{ $value }}" @selected(old('kondisi', $equipment->kondisi) === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('kondisi')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Stok --}}
        <div>
            <label for="stok" class="text-sm font-semibold">Stok tersedia</label>
            <input id="stok" type="number" name="stok" min="0" max="100000" step="1" required
                value="{{ old('stok', $equipment->stok ?? 0) }}"
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2.5">
            @error('stok')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- Tarif --}}
        <div>
            <label for="tarif" class="text-sm font-semibold">Tarif sewa per unit (Rp)</label>
            <input id="tarif" type="number" name="tarif" min="0" max="9999999999" step="1" required
                value="{{ old('tarif', (int) ($equipment->tarif ?? 0)) }}"
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2.5">
            @error('tarif')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="flex flex-wrap gap-3 border-t border-gray-100 pt-5">
        <button class="rounded-lg bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
            {{ $editing ? 'Simpan Perubahan' : 'Simpan Peralatan' }}
        </button>
        <a href="{{ route('admin.equipments.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm">
            Batal
        </a>
    </div>
</form>