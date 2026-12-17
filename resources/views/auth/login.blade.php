<x-guest-layout>
    <h2 class="text-2xl font-bold tracking-tight text-neutral-950 mb-6">Masuk ke Akun Anda</h2>

    @if (session('status'))
        <div class="mb-5 rounded-lg border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-neutral-900">
            {{ session('status') }}
        </div>
    @endif

    @if (session()->has('url.intended'))
        <div class="mb-5 rounded-lg border border-yellow-300 bg-yellow-50 px-4 py-3 text-sm text-neutral-900">
            Anda akan diarahkan kembali ke halaman tujuan setelah login berhasil.
        </div>
    @endif

    <form method="POST" action="{{ route('login.post') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-semibold text-neutral-800 mb-1.5">Alamat Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                   class="w-full px-3.5 py-2.5 text-sm text-neutral-950 bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/40 transition"
                   placeholder="contoh@email.com">
            @error('email')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-neutral-800 mb-1.5">Kata Sandi</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                   class="w-full px-3.5 py-2.5 text-sm text-neutral-950 bg-white border border-gray-300 rounded-lg placeholder:text-gray-400 focus:outline-none focus:border-yellow-400 focus:ring-2 focus:ring-yellow-400/40 transition"
                   placeholder="Masukkan kata sandi">
            @error('password')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center">
            <input id="remember" type="checkbox" name="remember"
                   class="w-4 h-4 rounded border-gray-300 text-yellow-500 focus:ring-yellow-400 accent-yellow-400">
            <label for="remember" class="ml-2 text-sm text-neutral-600">Ingat saya</label>
        </div>

        <div>
            <button type="submit"
                    class="w-full py-2.5 px-4 bg-[#FACC15] hover:bg-yellow-500 text-neutral-950 font-semibold text-sm rounded-lg transition-colors cursor-pointer">
                Masuk Sekarang
            </button>
        </div>
    </form>

    <div class="mt-6">
        <div class="relative">
            <div class="absolute inset-0 flex items-center">
                <div class="w-full border-t border-gray-200"></div>
            </div>
            <div class="relative flex justify-center text-xs">
                <span class="px-3 bg-white text-gray-500">Atau mendaftar dengan akun baru</span>
            </div>
        </div>

        <div class="mt-6">
            <a href="{{ route('register') }}"
               class="block w-full text-center py-2.5 px-4 bg-white border border-neutral-950 text-neutral-950 hover:bg-neutral-950 hover:text-white font-semibold text-sm rounded-lg transition-colors">
                Buat akun baru
            </a>
        </div>
    </div>
</x-guest-layout>
