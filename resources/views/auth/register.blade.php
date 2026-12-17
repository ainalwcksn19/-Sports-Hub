<x-guest-layout>
    <h2 class="text-2xl font-bold tracking-tight text-neutral-950 mb-6">Buat Akun Baru</h2>

    @if (session('status'))
        <div class="mb-5 rounded-lg border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-neutral-900">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('register.post') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-sm font-semibold text-neutral-800 mb-1.5">Nama Lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name"
                   class="w-full px-3.5 py-2.5 text-sm text-neutral-950 bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/40 transition"
                   placeholder="Masukkan nama lengkap">
            @error('name')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="no_hp" class="block text-sm font-semibold text-neutral-800 mb-1.5">Nomor Handphone</label>
                <input id="no_hp" type="tel" name="no_hp" value="{{ old('no_hp') }}" required autocomplete="tel"
                       class="w-full px-3.5 py-2.5 text-sm text-neutral-950 bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/40 transition"
                       placeholder="08xxxxxxxxxx">
                @error('no_hp')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="email" class="block text-sm font-semibold text-neutral-800 mb-1.5">Alamat Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                       class="w-full px-3.5 py-2.5 text-sm text-neutral-950 bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/40 transition"
                       placeholder="contoh@email.com">
                @error('email')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="alamat" class="block text-sm font-semibold text-neutral-800 mb-1.5">Alamat (Opsional)</label>
            <textarea id="alamat" name="alamat" rows="3"
                      class="w-full px-3.5 py-2.5 text-sm text-neutral-950 bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/40 transition"
                      placeholder="Alamat lengkap Anda">{{ old('alamat') }}</textarea>
            @error('alamat')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="password" class="block text-sm font-semibold text-neutral-800 mb-1.5">Kata Sandi</label>
                <input id="password" type="password" name="password" required minlength="8"
                       class="w-full px-3.5 py-2.5 text-sm text-neutral-950 bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/40 transition"
                       placeholder="Min. 8 karakter">
                @error('password')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-neutral-800 mb-1.5">Konfirmasi Kata Sandi</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8"
                       class="w-full px-3.5 py-2.5 text-sm text-neutral-950 bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/40 transition"
                       placeholder="Ulangi kata sandi">
                @error('password_confirmation')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="pt-1">
            <button type="submit"
                    class="w-full py-2.5 px-4 bg-[#FACC15] hover:bg-yellow-500 text-neutral-950 font-semibold text-sm rounded-lg transition-colors cursor-pointer">
                Daftar Sekarang
            </button>
        </div>
    </form>

    <div class="mt-6">
        <div class="relative">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-gray-200"></div>
            </div>
            <div class="relative flex justify-center text-xs">
                <span class="px-3 bg-white text-gray-500">Sudah memiliki akun?</span>
            </div>
        </div>

        <div class="mt-6">
            <a href="{{ route('login') }}"
               class="block w-full text-center py-2.5 px-4 bg-white border border-neutral-950 text-neutral-950 hover:bg-neutral-950 hover:text-white font-semibold text-sm rounded-lg transition-colors">
                Masuk ke akun Anda
            </a>
        </div>
    </div>
</x-guest-layout>
