<x-admin-layout>
    <div class="mb-7 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-start gap-3.5">
            <span class="w-1 h-12 rounded-full bg-[#FACC15] shrink-0 mt-0.5" aria-hidden="true"></span>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-[#0A0A0A]">Ubah Pelanggan</h1>
                <p class="mt-0.5 text-sm text-gray-500">Perbarui data dan tipe keanggotaan untuk {{ $customer->nama }}.</p>
            </div>
        </div>

        <a href="{{ route('admin.customers.index') }}"
           class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-white border border-gray-300 hover:border-[#0A0A0A] text-[#0A0A0A] text-sm font-semibold whitespace-nowrap transition-colors">
            Kembali
        </a>
    </div>

    <div class="max-w-3xl bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-xs">
        <div class="h-1.5 w-full bg-[#FACC15]"></div>

        <div class="p-6 sm:p-7">
            <form method="POST" action="{{ route('admin.customers.update', $customer->id) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="nama" class="block text-xs font-semibold text-neutral-800 mb-1.5">Nama Lengkap</label>
                        <input id="nama" type="text" name="nama" value="{{ old('nama', $customer->nama) }}" required
                               placeholder="Masukkan nama lengkap"
                               class="w-full px-3.5 py-2.5 text-sm text-[#0A0A0A] bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30 transition">
                        @error('nama')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="no_hp" class="block text-xs font-semibold text-neutral-800 mb-1.5">Nomor Handphone</label>
                        <input id="no_hp" type="tel" name="no_hp" value="{{ old('no_hp', $customer->no_hp) }}" required
                               placeholder="08xxxxxxxxxx"
                               class="w-full px-3.5 py-2.5 text-sm text-[#0A0A0A] bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30 transition">
                        @error('no_hp')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold text-neutral-800 mb-1.5">Alamat Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $customer->email) }}" required
                           placeholder="contoh@email.com"
                           class="w-full px-3.5 py-2.5 text-sm text-[#0A0A0A] bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30 transition">
                    @error('email')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="alamat" class="block text-xs font-semibold text-neutral-800 mb-1.5">Alamat</label>
                    <textarea id="alamat" name="alamat" rows="3"
                              placeholder="Alamat lengkap pelanggan"
                              class="w-full px-3.5 py-2.5 text-sm text-[#0A0A0A] bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30 transition">{{ old('alamat', $customer->alamat) }}</textarea>
                    @error('alamat')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="tipe" class="block text-xs font-semibold text-neutral-800 mb-1.5">Tipe Keanggotaan</label>
                    <select id="tipe" name="tipe" required
                            class="w-full px-3.5 py-2.5 text-sm text-[#0A0A0A] bg-white border border-gray-300 rounded-lg focus:outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30 transition">
                        <option value="umum" {{ $customer->tipe === 'umum' ? 'selected' : '' }}>Umum</option>
                        <option value="member" {{ $customer->tipe === 'member' ? 'selected' : '' }}>Member</option>
                    </select>
                    <p class="mt-1.5 text-xs text-gray-500">
                        {{ $customer->user_id !== null ? 'Mengubah tipe akan mempengaruhi akun user terkait.' : 'Pelanggan walk-in tanpa akun login.' }}
                    </p>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100">
                    <a href="{{ route('admin.customers.index') }}"
                       class="px-4 py-2.5 rounded-lg bg-white border border-gray-300 hover:border-[#0A0A0A] text-[#0A0A0A] text-sm font-semibold transition-colors">
                        Batal
                    </a>
                    <button type="submit"
                            class="px-5 py-2.5 rounded-lg bg-[#FACC15] hover:bg-[#EAB308] text-[#0A0A0A] text-sm font-semibold transition-colors cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
