<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ !empty($title) ? $title : (trim($__env->yieldContent('title')) ?: config('app.name', 'SportHub')) }}
    </title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@1,700;1,800&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    class="min-h-screen flex flex-col bg-[#F6F6F7] bg-[radial-gradient(#D4D4D8_1px,transparent_1px)] [background-size:20px_20px] text-[#0A0A0A] antialiased"
    style="font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;">

    <header class="sticky top-0 z-40 bg-white border-b border-gray-200">
        <div
            class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between lg:grid lg:grid-cols-3 gap-4">
            {{-- Kolom Kiri: Logo Wordmark SportHub --}}
            <div class="flex items-center">
                <a href="{{ url('/') }}" class="inline-flex items-center w-fit focus:outline-none">
                    @if (file_exists(public_path('images/logo-sporthub-dark.png')))
                        <img src="{{ asset('images/logo-sporthub-dark.png') }}" alt="SportHub"
                            class="h-8 w-auto object-contain" />
                    @else
                        <span class="inline-block text-2xl font-black italic tracking-tight leading-none select-none"
                            style="font-family: 'Barlow Condensed', ui-sans-serif, system-ui, sans-serif;">
                            <span class="text-[#0A0A0A]">Sport</span><span class="text-[#EAB308]">Hub</span>
                        </span>
                    @endif
                </a>
            </div>

            {{-- Kolom Tengah: Menu Navigasi Desktop --}}
            <nav class="hidden lg:flex items-center justify-center gap-8" aria-label="Navigasi utama">
                @if (Route::has('fields.index'))
                    @php $fieldsActive = request()->routeIs('landing', 'fields.*'); @endphp
                    <a href="{{ route('fields.index') }}"
                        class="relative inline-flex items-center py-2 text-sm whitespace-nowrap transition-colors {{ $fieldsActive ? 'text-[#0A0A0A] font-semibold' : 'text-gray-500 hover:text-[#0A0A0A] font-medium' }}">
                        Lapangan
                        @if ($fieldsActive)
                            <span class="absolute -bottom-0.5 left-1/2 -translate-x-1/2 w-1.5 h-1.5 rounded-full bg-[#FACC15]"
                                aria-hidden="true"></span>
                        @endif
                    </a>
                @endif

                @if (auth()->check() && auth()->user()->role === 'pelanggan' && Route::has('reservations.index'))
                    @php $reservationsActive = request()->routeIs('reservations.*', 'booking.show'); @endphp
                    <a href="{{ route('reservations.index') }}"
                        class="relative inline-flex items-center py-2 text-sm whitespace-nowrap transition-colors {{ $reservationsActive ? 'text-[#0A0A0A] font-semibold' : 'text-gray-500 hover:text-[#0A0A0A] font-medium' }}">
                        Reservasi Saya
                        @if ($reservationsActive)
                            <span class="absolute -bottom-0.5 left-1/2 -translate-x-1/2 w-1.5 h-1.5 rounded-full bg-[#FACC15]"
                                aria-hidden="true"></span>
                        @endif
                    </a>
                @endif

                @if (Route::has('contact'))
                    @php $contactActive = request()->routeIs('contact'); @endphp
                    <a href="{{ route('contact') }}"
                        class="relative inline-flex items-center py-2 text-sm whitespace-nowrap transition-colors {{ $contactActive ? 'text-[#0A0A0A] font-semibold' : 'text-gray-500 hover:text-[#0A0A0A] font-medium' }}">
                        Lokasi &amp; Kontak
                        @if ($contactActive)
                            <span class="absolute -bottom-0.5 left-1/2 -translate-x-1/2 w-1.5 h-1.5 rounded-full bg-[#FACC15]"
                                aria-hidden="true"></span>
                        @endif
                    </a>
                @endif
            </nav>

            {{-- Kolom Kanan: Aksi Akun Desktop --}}
            <div class="hidden lg:flex items-center justify-end gap-4">
                @guest
                    <a href="{{ route('login') }}"
                        class="text-sm font-medium text-[#0A0A0A] hover:text-yellow-600 whitespace-nowrap transition-colors">
                        Masuk
                    </a>
                    <span class="h-5 w-px bg-gray-200" aria-hidden="true"></span>
                    <a href="{{ route('register') }}"
                        class="px-4 py-2 rounded-lg bg-[#0A0A0A] hover:bg-neutral-800 text-white text-sm font-semibold whitespace-nowrap transition-colors">
                        Daftar
                    </a>
                @else
                    @if (auth()->user()->role === 'pelanggan')
                        <a href="{{ route('customer.profile') }}" title="{{ auth()->user()->name }}"
                            class="inline-flex items-center gap-1.5 text-sm whitespace-nowrap transition-colors {{ request()->routeIs('customer.profile*') ? 'text-[#CA8A04] font-semibold' : 'text-[#0A0A0A] hover:text-[#CA8A04] font-medium' }}">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 shrink-0" aria-hidden="true">
                                <circle cx="12" cy="8" r="4" />
                                <path d="M4 20c0-4 3.6-6 8-6s8 2 8 6" />
                            </svg>
                            <span>Profil Saya</span>
                        </a>
                    @else
                        <span class="text-sm font-medium text-[#0A0A0A] whitespace-nowrap">{{ auth()->user()->name }}</span>
                    @endif

                    <span class="h-5 w-px bg-gray-200" aria-hidden="true"></span>

                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit"
                            class="px-4 py-2 rounded-lg bg-[#0A0A0A] hover:bg-neutral-800 text-white text-sm font-semibold whitespace-nowrap transition-colors cursor-pointer">
                            Logout
                        </button>
                    </form>
                @endguest
            </div>

            {{-- Tombol Hamburger Mobile --}}
            <button type="button" id="mobile-menu-btn" aria-label="Buka menu navigasi" aria-expanded="false"
                class="lg:hidden inline-flex items-center justify-center p-2 rounded-lg text-[#0A0A0A] hover:bg-gray-100 transition-colors cursor-pointer">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                    stroke-linecap="round" class="w-6 h-6 shrink-0" aria-hidden="true">
                    <line x1="4" y1="6" x2="20" y2="6" />
                    <line x1="4" y1="12" x2="20" y2="12" />
                    <line x1="4" y1="18" x2="20" y2="18" />
                </svg>
            </button>
        </div>

        {{-- Menu Dropdown Mobile --}}
        <div id="mobile-menu" class="hidden lg:hidden border-t border-gray-200 bg-white px-4 py-3 space-y-1">
            @if (Route::has('fields.index'))
                <a href="{{ route('fields.index') }}"
                    class="block px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('landing', 'fields.*') ? 'bg-yellow-50 text-[#0A0A0A] font-semibold border-l-2 border-[#FACC15]' : 'font-medium text-gray-600 hover:bg-gray-50 hover:text-[#0A0A0A]' }}">
                    Lapangan
                </a>
            @endif

            @if (auth()->check() && auth()->user()->role === 'pelanggan' && Route::has('reservations.index'))
                <a href="{{ route('reservations.index') }}"
                    class="block px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('reservations.*', 'booking.show') ? 'bg-yellow-50 text-[#0A0A0A] font-semibold border-l-2 border-[#FACC15]' : 'font-medium text-gray-600 hover:bg-gray-50 hover:text-[#0A0A0A]' }}">
                    Reservasi Saya
                </a>
            @endif

            @if (Route::has('contact'))
                <a href="{{ route('contact') }}"
                    class="block px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('contact') ? 'bg-yellow-50 text-[#0A0A0A] font-semibold border-l-2 border-[#FACC15]' : 'font-medium text-gray-600 hover:bg-gray-50 hover:text-[#0A0A0A]' }}">
                    Lokasi &amp; Kontak
                </a>
            @endif

            <div class="pt-3 mt-2 border-t border-gray-200 space-y-2">
                @guest
                    <a href="{{ route('login') }}"
                        class="block px-3 py-2 rounded-lg text-sm font-medium text-[#0A0A0A] hover:bg-gray-50 transition-colors">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}"
                        class="block px-3 py-2.5 rounded-lg bg-[#0A0A0A] hover:bg-neutral-800 text-white text-sm font-semibold text-center transition-colors">
                        Daftar
                    </a>
                @else
                    @if (auth()->user()->role === 'pelanggan')
                        <a href="{{ route('customer.profile') }}"
                            class="block px-3 py-2 rounded-lg text-sm transition-colors {{ request()->routeIs('customer.profile*') ? 'bg-yellow-50 text-[#CA8A04] font-semibold border-l-2 border-[#FACC15]' : 'font-medium text-[#0A0A0A] hover:bg-gray-50 hover:text-[#CA8A04]' }}">
                            Profil Saya
                        </a>
                    @else
                        <div class="px-3 py-2 text-sm font-medium text-[#0A0A0A]">{{ auth()->user()->name }}</div>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"
                            class="w-full px-3 py-2.5 rounded-lg bg-[#0A0A0A] hover:bg-neutral-800 text-white text-sm font-semibold text-center transition-colors cursor-pointer">
                            Logout
                        </button>
                    </form>
                @endguest
            </div>
        </div>
    </header>

    <main class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        @if (session('success'))
            <div class="mb-6 rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-6 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800">
                {{ session('error') }}
            </div>
        @endif
        @if (session('warning'))
            <div class="mb-6 rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800">
                {{ session('warning') }}
            </div>
        @endif
        @if (session('info'))
            <div class="mb-6 rounded-lg bg-yellow-50 border border-yellow-200 px-4 py-3 text-sm text-neutral-900">
                {{ session('info') }}
            </div>
        @endif

        @hasSection('content')
            @yield('content')
        @else
            {{ $slot ?? '' }}
        @endif
    </main>

    <footer class="bg-white border-t border-gray-200 py-5 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <p class="text-xs text-gray-500 text-center">
                &copy; {{ date('Y') }} SportHub &bull; Sistem Reservasi Lapangan Olahraga
            </p>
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