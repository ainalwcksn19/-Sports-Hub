<x-app-layout>
    <div class="mb-7 flex items-start gap-3.5">
        <span class="w-1 h-12 rounded-full bg-[#FACC15] shrink-0 mt-0.5" aria-hidden="true"></span>
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#0A0A0A]">Profil Saya</h1>
            <p class="mt-0.5 text-sm text-gray-500">Kelola informasi akun dan keamanan kata sandi Anda.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        <!-- Kartu Kiri: Informasi Profil -->
        <section class="lg:col-span-7 bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-xs flex flex-col">
            <div class="h-1.5 w-full bg-[#FACC15]"></div>
            <div class="p-6 sm:p-7 flex-1 flex flex-col">
                <div class="pb-4 mb-5 border-b border-gray-100">
                    <h2 class="text-lg font-bold text-[#0A0A0A]">Informasi Profil</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Perbarui data diri yang terdaftar pada akun Anda.</p>
                </div>

                <div class="mb-5 px-4 py-3 rounded-lg bg-[#FAFAFA] border border-gray-200 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <span class="text-sm font-medium text-neutral-700">Status Keanggotaan</span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $customer->tipe === 'member' ? 'bg-[#0A0A0A] text-[#FACC15] border-[#0A0A0A]' : 'bg-[#FEF9C3] text-[#854D0E] border-[#FDE047]' }}">
                            {{ ucfirst($customer->tipe) }}
                        </span>
                    </div>
                    <span class="text-xs text-gray-400">Hanya admin yang dapat mengubah</span>
                </div>

                <form method="POST" action="{{ route('customer.profile.update') }}" class="space-y-4 flex-1 flex flex-col">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="nama" class="block text-xs font-semibold text-neutral-800 mb-1.5">Nama Lengkap</label>
                            <input id="nama" type="text" name="nama" value="{{ old('nama', $customer->nama) }}" required
                                   class="w-full px-3.5 py-2.5 text-sm text-[#0A0A0A] bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30 transition">
                            @error('nama')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="no_hp" class="block text-xs font-semibold text-neutral-800 mb-1.5">Nomor Handphone</label>
                            <input id="no_hp" type="tel" name="no_hp" value="{{ old('no_hp', $customer->no_hp) }}" required
                                   class="w-full px-3.5 py-2.5 text-sm text-[#0A0A0A] bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30 transition">
                            @error('no_hp')
                                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-semibold text-neutral-800 mb-1.5">Alamat Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $customer->email) }}" required
                               class="w-full px-3.5 py-2.5 text-sm text-[#0A0A0A] bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30 transition">
                        @error('email')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="alamat" class="block text-xs font-semibold text-neutral-800 mb-1.5">Alamat</label>
                        <textarea id="alamat" name="alamat" rows="3"
                                  class="w-full px-3.5 py-2.5 text-sm text-[#0A0A0A] bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30 transition">{{ old('alamat', $customer->alamat) }}</textarea>
                        @error('alamat')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mt-auto pt-2">
                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-lg bg-[#FACC15] hover:bg-[#EAB308] text-[#0A0A0A] font-semibold text-sm transition-colors cursor-pointer">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <!-- Kartu Kanan: Ganti Kata Sandi -->
        <section class="lg:col-span-5 bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-xs flex flex-col">
            <div class="h-1.5 w-full bg-[#0A0A0A]"></div>
            <div class="p-6 sm:p-7 flex-1 flex flex-col">
                <div class="pb-4 mb-5 border-b border-gray-100">
                    <h2 class="text-lg font-bold text-[#0A0A0A]">Ganti Kata Sandi</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Gunakan kombinasi kata sandi yang aman.</p>
                </div>

                <form method="POST" action="{{ route('customer.password.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="block text-xs font-semibold text-neutral-800 mb-1.5">Kata Sandi Saat Ini</label>
                        <input id="current_password" type="password" name="current_password" required
                               placeholder="Masukkan kata sandi saat ini"
                               class="w-full px-3.5 py-2.5 text-sm text-[#0A0A0A] bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30 transition">
                        @error('current_password')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-semibold text-neutral-800 mb-1.5">Kata Sandi Baru</label>
                        <input id="password" type="password" name="password" required minlength="8"
                               placeholder="Masukkan kata sandi baru"
                               class="w-full px-3.5 py-2.5 text-sm text-[#0A0A0A] bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30 transition">
                        @error('password')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-xs font-semibold text-neutral-800 mb-1.5">Konfirmasi Kata Sandi Baru</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8"
                               placeholder="Ulangi kata sandi baru"
                               class="w-full px-3.5 py-2.5 text-sm text-[#0A0A0A] bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-[#FACC15] focus:ring-2 focus:ring-[#FACC15]/30 transition">
                        @error('password_confirmation')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="pt-2">
                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-lg bg-[#0A0A0A] hover:bg-neutral-800 text-white font-semibold text-sm transition-colors cursor-pointer">
                            Ubah Kata Sandi
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </div>
</x-app-layout>
