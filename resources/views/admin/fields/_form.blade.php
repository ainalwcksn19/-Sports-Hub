@php
    // Menentukan apakah form digunakan untuk tambah atau edit data
    $editing = $field->exists;

    // Class yang digunakan bersama pada setiap input form
    $inputClass = 'w-full px-3.5 py-2.5 text-sm text-[#0A0A0A]
            bg-white border border-gray-300 rounded-lg
            placeholder:text-gray-400 focus:outline-none
            focus:border-[#FACC15] focus:ring-2
            focus:ring-[#FACC15]/30 transition';
@endphp

{{-- Card form pengelolaan lapangan --}}
<div class="max-w-3xl overflow-hidden rounded-2xl
            border border-gray-200 bg-white shadow-xs">

    <div class="h-1.5 w-full bg-[#FACC15]"></div>

    {{-- Action form disesuaikan dengan proses tambah atau edit --}}
    <form method="POST" action="{{ $editing
    ? route('admin.fields.update', $field)
    : route('admin.fields.store') }}" enctype="multipart/form-data" class="space-y-4 p-6 sm:p-7">

        {{-- Perlindungan CSRF dan method PUT untuk proses edit --}}
        @csrf

        @if ($editing)
            @method('PUT')
        @endif

        {{-- Input nama lapangan --}}
        <div>

            <label for="nama" class="mb-1.5 block text-xs font-semibold text-neutral-800">

                Nama Lapangan

            </label>

            <input id="nama" type="text" name="nama" value="{{ old('nama', $field->nama) }}" maxlength="100"
                placeholder="Masukkan nama lapangan" required class="{{ $inputClass }}">

            @error('nama')

                <p class="mt-1.5 text-xs text-red-600">
                    {{ $message }}
                </p>

            @enderror

        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">

            {{-- Pilihan jenis olahraga dari konfigurasi fields --}}
            <div>

                <label for="jenis" class="mb-1.5 block text-xs font-semibold text-neutral-800">

                    Jenis Olahraga

                </label>

                <select id="jenis" name="jenis" required class="{{ $inputClass }}">

                    <option value="">Pilih jenis olahraga</option>

                    @foreach (config('fields.types') as $jenis)

                        <option value="{{ $jenis }}" @selected(old('jenis', $field->jenis) === $jenis)>

                            {{ $jenis }}

                        </option>

                    @endforeach

                </select>

                @error('jenis')

                    <p class="mt-1.5 text-xs text-red-600">
                        {{ $message }}
                    </p>

                @enderror

            </div>

            {{-- Input tarif penyewaan lapangan per jam --}}
            <div>

                <label for="tarif" class="mb-1.5 block text-xs font-semibold text-neutral-800">

                    Tarif per Jam (Rp)

                </label>

                <input id="tarif" type="number" name="tarif_per_jam" min="1" max="9999999999" step="1" value="{{ old(
    'tarif_per_jam',
    $field->tarif_per_jam === null
    ? ''
    : (int) $field->tarif_per_jam
) }}" placeholder="Masukkan tarif" required
                    class="{{ $inputClass }}">

                @error('tarif_per_jam')

                    <p class="mt-1.5 text-xs text-red-600">
                        {{ $message }}
                    </p>

                @enderror

            </div>

        </div>

        {{-- Input deskripsi yang menjelaskan karakteristik lapangan --}}
        <div>

            <label for="deskripsi" class="mb-1.5 block text-xs font-semibold text-neutral-800">

                Deskripsi Lapangan (Opsional)

            </label>

            <textarea id="deskripsi" name="deskripsi" rows="4" maxlength="2000"
                placeholder="Masukkan deskripsi lapangan"
                class="{{ $inputClass }}">{{ old('deskripsi', $field->deskripsi) }}</textarea>

            @error('deskripsi')

                <p class="mt-1.5 text-xs text-red-600">
                    {{ $message }}
                </p>

            @enderror

        </div>

        {{-- Pengunggahan dan pratinjau foto lapangan --}}
        <div>

            <label for="foto" class="mb-1.5 block text-xs font-semibold text-neutral-800">

                Foto Lapangan (Opsional)

            </label>

            {{-- Menampilkan foto yang tersimpan atau gambar bawaan --}}
            <img id="field-photo-preview" src="{{ $field->photo_url }}" alt="Pratinjau foto lapangan" class="my-3 aspect-video w-full max-w-sm
                       rounded-lg border border-gray-200 object-cover">

            {{-- Menampilkan pratinjau ketika pengguna memilih foto --}}
            <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="{{ $inputClass }}"
                onchange="
                    if (this.files[0]) {
                        const img = document.getElementById('field-photo-preview');

                        if (img.dataset.preview) {
                            URL.revokeObjectURL(img.dataset.preview);
                        }

                        img.dataset.preview = URL.createObjectURL(this.files[0]);
                        img.src = img.dataset.preview;
                    }
                ">

            <p class="mt-1.5 text-xs text-gray-500">

                JPG, PNG, atau WebP. Maksimal 2 MB.

                {{ $editing ? 'Kosongkan jika foto tidak berubah.' : '' }}

            </p>

            @error('foto')

                <p class="mt-1.5 text-xs text-red-600">
                    {{ $message }}
                </p>

            @enderror

        </div>

        {{-- Pilihan fasilitas lapangan --}}
        <div>

            <fieldset>

                <legend class="mb-1.5 block text-xs font-semibold text-neutral-800">

                    Fasilitas Lapangan

                </legend>

                <div class="grid gap-3 rounded-lg border border-gray-200
                            p-4 sm:grid-cols-2">

                    @foreach (config('fields.facilities') as $facility)

                        <label class="flex cursor-pointer items-center
                                          gap-2.5 text-sm text-neutral-700">

                            {{-- Mempertahankan pilihan fasilitas saat edit atau validasi gagal --}}
                            <input type="checkbox" name="fasilitas[]" value="{{ $facility }}" @checked(
                                in_array(
                                    $facility,
                                    (array) old('fasilitas', $field->fasilitas ?? []),
                                    true
                                )
                            ) class="h-4 w-4 accent-[#FACC15]
                                           focus-visible:ring-2
                                           focus-visible:ring-[#FACC15]/30">

                            {{ $facility }}

                        </label>

                    @endforeach

                </div>

            </fieldset>

            @error('fasilitas')

                <p class="mt-1.5 text-xs text-red-600">
                    {{ $message }}
                </p>

            @enderror

            @error('fasilitas.*')

                <p class="mt-1.5 text-xs text-red-600">
                    {{ $message }}
                </p>

            @enderror

        </div>

        {{-- Menentukan apakah lapangan ditampilkan dalam katalog --}}
        <div>

            <label for="status" class="mb-1.5 block text-xs font-semibold text-neutral-800">

                Status Lapangan

            </label>

            <select id="status" name="status" required class="{{ $inputClass }}">

                <option value="aktif" @selected(old('status', $field->status) === 'aktif')>

                    Aktif

                </option>

                <option value="nonaktif" @selected(old('status', $field->status) === 'nonaktif')>

                    Nonaktif

                </option>

            </select>

            <p class="mt-1.5 text-xs text-gray-500">

                Lapangan nonaktif tidak ditampilkan dalam katalog.

            </p>

            @error('status')

                <p class="mt-1.5 text-xs text-red-600">
                    {{ $message }}
                </p>

            @enderror

        </div>

        {{-- Tombol membatalkan atau menyimpan data --}}
        <div class="flex items-center justify-end gap-3
                    border-t border-gray-100 pt-4">

            <a href="{{ route('admin.fields.index') }}" class="rounded-lg border border-gray-300 bg-white
                       px-4 py-2.5 text-sm font-semibold text-[#0A0A0A]
                       transition-colors hover:border-[#0A0A0A]">

                Batal

            </a>

            <button type="submit" class="cursor-pointer rounded-lg bg-[#FACC15]
                       px-5 py-2.5 text-sm font-semibold text-[#0A0A0A]
                       transition-colors hover:bg-[#EAB308]">

                {{ $editing ? 'Simpan Perubahan' : 'Simpan' }}

            </button>

        </div>

    </form>

</div>