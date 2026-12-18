@php($editing = $field->exists)
<form method="POST" action="{{ $editing ? route('admin.fields.update', $field) : route('admin.fields.store') }}"
    enctype="multipart/form-data" class="max-w-3xl space-y-5 rounded-xl border border-gray-200 bg-white p-6">
    @csrf @if($editing) @method('PUT') @endif
    <div><label for="nama" class="text-sm font-semibold">Nama lapangan</label><input id="nama" name="nama"
            value="{{ old('nama', $field->nama) }}" required maxlength="100" placeholder="Contoh: Futsal Court A"
            class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2.5">@error('nama')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div><label for="jenis" class="text-sm font-semibold">Jenis olahraga</label><select id="jenis" name="jenis"
                required class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2.5">
                <option value="">Pilih jenis</option>@foreach(config('fields.types') as $jenis)
                    <option value="{{ $jenis }}" @selected(old('jenis', $field->jenis) === $jenis)>{{ $jenis }}</option>
                @endforeach
            </select>@error('jenis')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div><label for="tarif" class="text-sm font-semibold">Tarif per jam (Rp)</label><input id="tarif" type="number"
                name="tarif_per_jam" min="1" max="9999999999" step="1" required
                value="{{ old('tarif_per_jam', $field->tarif_per_jam === null ? '' : (int) $field->tarif_per_jam) }}"
                class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2.5">@error('tarif_per_jam')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
    </div>

    {{-- Deskripsi lapangan --}}
    <div>
        <label for="deskripsi" class="text-sm font-semibold">
            Deskripsi Lapangan
        </label>

        <textarea id="deskripsi" name="deskripsi" rows="4" maxlength="2000" placeholder="Masukkan deskripsi lapangan..."
            class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2.5">{{ old('deskripsi', $field->deskripsi) }}</textarea>

        @error('deskripsi')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div><label for="foto" class="text-sm font-semibold">Foto lapangan</label><img id="field-photo-preview"
            src="{{ $field->photo_url }}" alt="Pratinjau foto lapangan"
            class="my-3 aspect-video w-full max-w-sm rounded-lg object-cover"><input id="foto" name="foto" type="file"
            accept="image/jpeg,image/png,image/webp" class="block w-full rounded-lg border border-gray-300 p-2 text-sm"
            onchange="if(this.files[0]) { const img = document.getElementById('field-photo-preview'); if(img.dataset.preview) URL.revokeObjectURL(img.dataset.preview); img.dataset.preview = URL.createObjectURL(this.files[0]); img.src = img.dataset.preview; }">
        <p class="mt-1 text-xs text-gray-500">JPG, PNG, atau WebP. Maksimal 2 MB.
            {{ $editing ? 'Kosongkan jika foto tidak berubah.' : 'Opsional.' }}
        </p>@error('foto')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    {{-- Fasilitas lapangan --}}
    <div>
        <label class="text-sm font-semibold">
            Fasilitas Lapangan
        </label>

        <div class="mt-3 grid gap-3 sm:grid-cols-2">

            @foreach (config('fields.facilities') as $facility)
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="fasilitas[]" value="{{ $facility }}" @checked(in_array($facility, (array) old('fasilitas', $field->fasilitas ?? []))) class="h-4 w-4 accent-yellow-500">

                    {{ $facility }}
                </label>
            @endforeach

        </div>

        @error('fasilitas')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror

        @error('fasilitas.*')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div><label for="status" class="text-sm font-semibold">Status lapangan</label><select id="status" name="status"
            required class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2.5">
            <option value="aktif" @selected(old('status', $field->status) === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(old('status', $field->status) === 'nonaktif')>Nonaktif</option>
        </select>
        <p class="mt-1 text-xs text-gray-500">Lapangan nonaktif tidak ditampilkan di katalog.</p>@error('status')
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    </div>
    <div class="flex flex-wrap gap-3 border-t border-gray-100 pt-5"><button
            class="rounded-lg bg-yellow-400 px-5 py-2.5 text-sm font-semibold text-white hover:bg-yellow-500">{{ $editing ? 'Simpan Perubahan' : 'Simpan Lapangan' }}</button><a
            href="{{ route('admin.fields.index') }}"
            class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm">Batal</a></div>
</form>