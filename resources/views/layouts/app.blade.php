<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'Sports Hub') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-gray-50 text-gray-900 antialiased">

    <header class="sticky top-0 z-40 bg-white border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-row items-center justify-between h-16 gap-4">
                {{-- Kiri: Brand --}}
                <a href="{{ Route::has('home') ? route('home') : url('/') }}" class="flex items-center gap-2.5 shrink-0">
                    <svg class="w-6 h-6 text-blue-600 shrink-0" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="2" y="5" width="20" height="14" rx="2" />
                        <line x1="12" y1="5" x2="12" y2="19" />
                        <circle cx="12" cy="12" r="2.5" />
                    </svg>
                    <span class="text-lg font-bold text-gray-900 whitespace-nowrap">Sports Hub</span>
                </a>

                {{-- Tengah: Navigasi Desktop --}}
                <nav class="hidden md:flex items-center gap-8 h-full">
                    @if (Route::has('fields.index'))
                        <a href="{{ route('fields.index') }}"
                           class="inline-flex items-center h-full px-1 border-b-2 text-sm whitespace-nowrap transition-colors {{ request()->routeIs('fields.*') ? 'border-blue-600 text-blue-600 font-semibold' : 'border-transparent text-gray-600 hover:text-gray-900 font-medium' }}">
                            Lapangan
                        </a>
                    @endif

                    @if (auth()->check() && auth()->user()->role === 'pelanggan' && Route::has('reservations.index'))
                        <a href="{{ route('reservations.index') }}"
                           class="inline-flex items-center h-full px-1 border-b-2 text-sm whitespace-nowrap transition-colors {{ request()->routeIs('reservations.*') ? 'border-blue-600 text-blue-600 font-semibold' : 'border-transparent text-gray-600 hover:text-gray-900 font-medium' }}">
                            Reservasi Saya
                        </a>
                    @endif

                    @if (Route::has('contact'))
                        <a href="{{ route('contact') }}"
                        class="inline-flex items-center h-full px-1 border-b-2 text-sm whitespace-nowrap transition-colors {{ request()->routeIs('contact') ? 'border-blue-600 text-blue-600 font-semibold' : 'border-transparent text-gray-600 hover:text-gray-900 font-medium' }}">
                            Lokasi &amp; Kontak
                        </a>
                    @endif
                </nav>

                {{-- Kanan: Aksi Akun Desktop --}}
                <div class="hidden md:flex items-center gap-3 shrink-0">
                    @guest
                        <a href="{{ route('login') }}" class="px-3.5 py-2 text-sm font-medium text-gray-700 hover:text-gray-900 whitespace-nowrap">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg transition-colors whitespace-nowrap">
                            Daftar
                        </a>
                    @else
                        @if (auth()->user()->role === 'pelanggan')
                            <a href="{{ route('customer.profile') }}" title="{{ auth()->user()->name }}"
                               class="inline-flex items-center gap-2 px-2 py-1.5 text-sm font-medium rounded-lg whitespace-nowrap transition-colors {{ request()->routeIs('customer.profile*') ? 'text-blue-600' : 'text-gray-700 hover:text-gray-900' }}">
                                <svg class="w-5 h-5 shrink-0" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="8" r="4" />
                                    <path d="M4 20c0-4 3.6-6 8-6s8 2 8 6" />
                                </svg>
                                <span>Profil Saya</span>
                            </a>
                        @else
                            <span class="text-sm font-medium text-gray-700 whitespace-nowrap">{{ auth()->user()->name }}</span>
                        @endif

                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit" class="px-4 py-1.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition-colors cursor-pointer whitespace-nowrap">
                                Logout
                            </button>
                        </form>
                    @endguest
                </div>

                {{-- Tombol Hamburger Mobile --}}
                <button type="button" id="mobile-menu-btn" aria-label="Buka menu navigasi" aria-expanded="false"
                        class="md:hidden inline-flex items-center justify-center p-2 rounded-lg text-gray-600 hover:text-gray-900 hover:bg-gray-100">
                    <svg class="w-6 h-6 shrink-0" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <line x1="4" y1="6" x2="20" y2="6" />
                        <line x1="4" y1="12" x2="20" y2="12" />
                        <line x1="4" y1="18" x2="20" y2="18" />
                    </svg>
                </button>
            </div>
        </div>
    </header>
        {{-- Menu Dropdown Mobile --}}
        <div id="mobile-menu" class="hidden md:hidden border-t border-gray-200 bg-white px-4 py-3 space-y-1">
            @if (Route::has('fields.index'))
                <a href="{{ route('fields.index') }}"
                   class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('fields.*') ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:bg-gray-50' }}">
                    Lapangan
                </a>
            @endif

            @if (auth()->check() && auth()->user()->role === 'pelanggan' && Route::has('reservations.index'))
                <a href="{{ route('reservations.index') }}"
                   class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('reservations.*') ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:bg-gray-50' }}">
                    Reservasi Saya
                </a>
            @endif

            @if (Route::has('contact'))
                <a href="{{ route('contact') }}"
                   class="block px-3 py-2 rounded-lg text-sm font-medium {{ request()->routeIs('contact') ? 'bg-blue-50 text-blue-600' : 'text-gray-700 hover:bg-gray-50' }}">
                    Lokasi &amp; Kontak
                </a>
            @endif

            <div class="pt-3 mt-2 border-t border-gray-200 space-y-1">
                @guest
                    <a href="{{ route('login') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Masuk</a>
                    <a href="{{ route('register') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 text-center">Daftar</a>
                @else
                    @if (auth()->user()->role === 'pelanggan')
                        <a href="{{ route('customer.profile') }}" class="block px-3 py-2 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Profil Saya</a>
                    @else
                        <div class="px-3 py-2 text-sm font-medium text-gray-700">{{ auth()->user()->name }}</div>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left px-3 py-2 rounded-lg text-sm font-medium text-red-600 hover:bg-red-50">Logout</button>
                    </form>
                @endguest
            </div>
        </div>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @if (session('success'))
            <div class="mb-6 rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-6 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
        @endif
        @if (session('warning'))
            <div class="mb-6 rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">{{ session('warning') }}</div>
        @endif
        @if (session('info'))
            <div class="mb-6 rounded-lg bg-blue-50 border border-blue-200 px-4 py-3 text-sm text-blue-800">{{ session('info') }}</div>
        @endif

        @hasSection('content')
            @yield('content')
        @else
            {{ $slot ?? '' }}
        @endif
    </main>

    <footer class="bg-white border-t border-gray-200 py-6 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-sm text-gray-500">
            &copy; {{ date('Y') }} Sports Hub &bull; Sistem Reservasi Lapangan Olahraga
        </div>
    </footer>

    <script>
        (function () {
            const btn = document.getElementById('mobile-menu-btn');
            const menu = document.getElementById('mobile-menu');
            if (btn && menu) {
                btn.addEventListener('click', function () {
                    const isHidden = menu.classList.toggle('hidden');
                    btn.setAttribute('aria-expanded', String(!isHidden));
                });
            }
        })();
    </script>
</body>
</html>