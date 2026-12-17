@php
    $rawPageLabel = !empty($header)
        ? $header
        : (!empty($title) && $title !== 'Admin'
            ? $title
            : (trim($__env->yieldContent('title')) ?: ($module ?? null)));

    if (empty($rawPageLabel)) {
        if (request()->routeIs('admin.customers.*')) {
            $rawPageLabel = 'Data Pelanggan';
        } elseif (request()->routeIs('admin.fields.*')) {
            $rawPageLabel = 'Kelola Lapangan';
        } elseif (request()->routeIs('admin.equipments.*')) {
            $rawPageLabel = 'Kelola Peralatan';
        } elseif (request()->routeIs('admin.reservations.*')) {
            $rawPageLabel = 'Data Reservasi';
        } elseif (request()->routeIs('admin.payments.*')) {
            $rawPageLabel = 'Pembayaran';
        } else {
            $rawPageLabel = 'Dashboard';
        }
    }

    $pageLabel = preg_replace('/\s*[·•-]\s*Sports?\s*Hub.*$/i', '', trim((string) $rawPageLabel));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageLabel }} &middot; Admin {{ config('app.name', 'SportHub') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@1,700;1,800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F4F4F5] text-[#0A0A0A] antialiased" style="font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;">

    <div class="min-h-screen flex">

        <!-- Sidebar Kiri -->
        <aside id="admin-sidebar"
               class="fixed inset-y-0 left-0 z-50 w-64 bg-[#0A0A0A] text-white flex flex-col overflow-hidden -translate-x-full transition-transform duration-200 lg:translate-x-0 lg:static lg:shrink-0">
            <!-- Aksen Cahaya & Tekstur Halus -->
            <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_left,rgba(250,204,21,0.14),transparent_50%)]" aria-hidden="true"></div>
            <svg width="260" height="180" viewBox="0 0 260 180" fill="none" class="pointer-events-none select-none absolute bottom-0 left-0 w-full h-44 opacity-20 shrink-0" aria-hidden="true">
                <path d="M-20 150C40 120 80 165 140 130C200 95 230 125 280 85" stroke="#52525B" stroke-width="1"/>
                <path d="M-20 165C45 135 90 180 155 145C210 115 240 140 280 105" stroke="#52525B" stroke-width="1"/>
                <path d="M-20 135C35 105 75 150 135 115C195 80 225 110 280 70" stroke="#71717A" stroke-width="0.9"/>
                <path d="M-20 120C30 90 70 135 130 100C190 65 220 95 280 55" stroke="#3F3F46" stroke-width="0.8"/>
                <path d="M-20 180C50 150 100 190 165 158C215 133 245 155 280 125" stroke="#3F3F46" stroke-width="0.8"/>
            </svg>

            <!-- Header Brand -->
            <div class="relative z-10 px-6 pt-7 pb-5 border-b border-white/10">
                <a href="{{ Route::has('admin.dashboard') ? route('admin.dashboard') : url('/') }}" class="inline-block focus:outline-none">
                    @if (file_exists(public_path('images/logo-sporthub.png')))
                        <img src="{{ asset('images/logo-sporthub.png') }}" alt="SportHub" class="h-9 w-auto object-contain" />
                    @else
                        <span class="inline-block text-3xl font-black italic tracking-tight leading-none select-none" style="font-family: 'Barlow Condensed', ui-sans-serif, system-ui, sans-serif;">
                            <span class="text-white">Sport</span><span class="text-[#FACC15]">Hub</span>
                        </span>
                    @endif
                </a>
                <p class="mt-2 text-[10px] font-medium tracking-[0.28em] uppercase text-neutral-400">Admin Panel</p>
            </div>

            <!-- Daftar Menu -->
            <div class="relative z-10 flex-1 px-4 py-6 overflow-y-auto">
                <p class="px-3 mb-3 text-[11px] font-semibold tracking-[0.14em] uppercase text-neutral-500">Menu Utama</p>

                <nav class="space-y-1.5" aria-label="Menu Admin">
                    @if (Route::has('admin.dashboard'))
                        <a href="{{ route('admin.dashboard') }}"
                           class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors whitespace-nowrap {{ request()->routeIs('admin.dashboard') ? 'bg-[#FACC15] text-[#0A0A0A] font-semibold shadow-sm' : 'text-neutral-300 font-medium hover:text-white hover:bg-white/5' }}">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 shrink-0" aria-hidden="true">
                                <rect x="3" y="3" width="7.5" height="18" rx="2" fill="currentColor" fill-opacity="0.14"/>
                                <rect x="13" y="3" width="8" height="8" rx="2"/>
                                <line x1="15.5" y1="7" x2="18.5" y2="7"/>
                                <rect x="13" y="13.5" width="3.2" height="7.5" rx="1.2"/>
                                <rect x="17.8" y="13.5" width="3.2" height="7.5" rx="1.2" fill="currentColor" fill-opacity="0.14"/>
                            </svg>
                            <span>Dashboard</span>
                        </a>
                    @endif

                    @if (Route::has('admin.customers.index'))
                        <a href="{{ route('admin.customers.index') }}"
                           class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors whitespace-nowrap {{ request()->routeIs('admin.customers.*') ? 'bg-[#FACC15] text-[#0A0A0A] font-semibold shadow-sm' : 'text-neutral-300 font-medium hover:text-white hover:bg-white/5' }}">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 shrink-0" aria-hidden="true">
                                <circle cx="12" cy="8" r="3.2" fill="currentColor" fill-opacity="0.16"/>
                                <path d="M6.8 19.5c0-2.9 2.3-4.8 5.2-4.8s5.2 1.9 5.2 4.8" fill="currentColor" fill-opacity="0.1"/>
                                <circle cx="6" cy="9.5" r="2.1" opacity="0.6"/>
                                <path d="M2.5 18.2c0-2.1 1.4-3.5 3.3-3.8" opacity="0.6"/>
                                <circle cx="18" cy="9.5" r="2.1" opacity="0.6"/>
                                <path d="M21.5 18.2c0-2.1-1.4-3.5-3.3-3.8" opacity="0.6"/>
                            </svg>
                            <span>Data Pelanggan</span>
                        </a>
                    @endif

                    @if (Route::has('admin.fields.index'))
                        <a href="{{ route('admin.fields.index') }}"
                           class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors whitespace-nowrap {{ request()->routeIs('admin.fields.*') ? 'bg-[#FACC15] text-[#0A0A0A] font-semibold shadow-sm' : 'text-neutral-300 font-medium hover:text-white hover:bg-white/5' }}">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 shrink-0" aria-hidden="true">
                                <rect x="2.5" y="5" width="19" height="14" rx="2" fill="currentColor" fill-opacity="0.06"/>
                                <line x1="12" y1="5" x2="12" y2="19"/>
                                <circle cx="12" cy="12" r="2.7" fill="currentColor" fill-opacity="0.16"/>
                                <circle cx="12" cy="12" r="0.6" fill="currentColor" stroke="none"/>
                                <path d="M2.5 8.5h2.3a3.5 3.5 0 0 1 0 7H2.5"/>
                                <path d="M21.5 8.5h-2.3a3.5 3.5 0 0 0 0 7h2.3"/>
                                <rect x="1" y="10.2" width="1.5" height="3.6" rx="0.4"/>
                                <rect x="21.5" y="10.2" width="1.5" height="3.6" rx="0.4"/>
                            </svg>
                            <span>Kelola Lapangan</span>
                        </a>
                    @endif

                    @if (Route::has('admin.equipments.index'))
                        <a href="{{ route('admin.equipments.index') }}"
                           class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors whitespace-nowrap {{ request()->routeIs('admin.equipments.*') ? 'bg-[#FACC15] text-[#0A0A0A] font-semibold shadow-sm' : 'text-neutral-300 font-medium hover:text-white hover:bg-white/5' }}">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 shrink-0" aria-hidden="true">
                                <line x1="3.5" y1="20.5" x2="6.6" y2="17.4" stroke-width="2.2"/>
                                <line x1="6.6" y1="17.4" x2="10.6" y2="13.4"/>
                                <g transform="rotate(45 14.2 9.8)">
                                    <ellipse cx="14.2" cy="9.8" rx="3.8" ry="5" fill="currentColor" fill-opacity="0.1"/>
                                    <line x1="12.7" y1="5.6" x2="12.7" y2="14" stroke-width="0.9" opacity="0.75"/>
                                    <line x1="14.2" y1="4.8" x2="14.2" y2="14.8" stroke-width="0.9" opacity="0.75"/>
                                    <line x1="15.7" y1="5.6" x2="15.7" y2="14" stroke-width="0.9" opacity="0.75"/>
                                    <line x1="10.8" y1="8.3" x2="17.6" y2="8.3" stroke-width="0.9" opacity="0.75"/>
                                    <line x1="10.4" y1="9.8" x2="18" y2="9.8" stroke-width="0.9" opacity="0.75"/>
                                    <line x1="10.8" y1="11.3" x2="17.6" y2="11.3" stroke-width="0.9" opacity="0.75"/>
                                </g>
                                <g transform="translate(17.5 17.5) rotate(-45)">
                                    <circle cx="0" cy="-2.2" r="1.2" fill="currentColor" fill-opacity="0.22"/>
                                    <path d="M-1.1 -1.3 L-2.2 2.4 Q0 3.1 2.2 2.4 L1.1 -1.3"/>
                                    <line x1="0" y1="-1" x2="0" y2="2.6" stroke-width="0.9" opacity="0.8"/>
                                </g>
                            </svg>
                            <span>Kelola Peralatan</span>
                        </a>
                    @endif

                    @if (Route::has('admin.reservations.index'))
                        <a href="{{ route('admin.reservations.index') }}"
                           class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors whitespace-nowrap {{ request()->routeIs('admin.reservations.*') ? 'bg-[#FACC15] text-[#0A0A0A] font-semibold shadow-sm' : 'text-neutral-300 font-medium hover:text-white hover:bg-white/5' }}">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 shrink-0" aria-hidden="true">
                                <path d="M12.5 20H5.5a2 2 0 0 1-2-2V7.5a2 2 0 0 1 2-2h13a2 2 0 0 1 2 2V12"/>
                                <path d="M3.5 9.5h17V7.5a2 2 0 0 0-2-2h-13a2 2 0 0 0-2 2z" fill="currentColor" fill-opacity="0.14"/>
                                <line x1="8" y1="3" x2="8" y2="6.5"/>
                                <line x1="16" y1="3" x2="16" y2="6.5"/>
                                <circle cx="8" cy="13.2" r="0.8" fill="currentColor" stroke="none"/>
                                <circle cx="12" cy="13.2" r="0.8" fill="currentColor" stroke="none"/>
                                <circle cx="8" cy="16.4" r="0.8" fill="currentColor" stroke="none"/>
                                <circle cx="17.5" cy="17.5" r="4" fill="currentColor" fill-opacity="0.16"/>
                                <path d="M15.8 17.5l1.2 1.2 2.3-2.5"/>
                            </svg>
                            <span>Data Reservasi</span>
                        </a>
                    @endif

                    @if (Route::has('admin.payments.index'))
                        <a href="{{ route('admin.payments.index') }}"
                           class="group flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm transition-colors whitespace-nowrap {{ request()->routeIs('admin.payments.*') ? 'bg-[#FACC15] text-[#0A0A0A] font-semibold shadow-sm' : 'text-neutral-300 font-medium hover:text-white hover:bg-white/5' }}">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 shrink-0" aria-hidden="true">
                                <path d="M4.5 7.5V6a2 2 0 0 1 2-2h11a2 2 0 0 1 2 2v3.5" opacity="0.6"/>
                                <path d="M12.5 18.5h-8a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h13a2 2 0 0 1 2 2V12"/>
                                <rect x="2.5" y="10" width="17" height="2.2" fill="currentColor" fill-opacity="0.16" stroke="none"/>
                                <line x1="2.5" y1="10" x2="19.5" y2="10"/>
                                <rect x="5.2" y="14" width="3.5" height="2.4" rx="0.5" fill="currentColor" fill-opacity="0.16"/>
                                <circle cx="17.8" cy="17.2" r="3.7" fill="currentColor" fill-opacity="0.18"/>
                                <circle cx="17.8" cy="17.2" r="1.4" opacity="0.8"/>
                            </svg>
                            <span>Pembayaran</span>
                        </a>
                    @endif
                </nav>
            </div>
        </aside>

        <!-- Backdrop Mobile -->
        <div id="admin-sidebar-backdrop" class="fixed inset-0 z-40 bg-black/50 hidden lg:hidden"></div>

        <!-- Kolom Kanan -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Topbar Putih -->
            <header class="sticky top-0 z-30 h-16 bg-white border-b border-gray-200 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" id="admin-sidebar-toggle"
                            class="lg:hidden p-2 -ml-2 rounded-lg text-neutral-700 hover:bg-neutral-100 transition-colors cursor-pointer"
                            aria-controls="admin-sidebar" aria-expanded="false" aria-label="Buka navigasi admin">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" class="w-6 h-6 shrink-0" aria-hidden="true">
                            <line x1="4" y1="6" x2="20" y2="6" />
                            <line x1="4" y1="12" x2="20" y2="12" />
                            <line x1="4" y1="18" x2="20" y2="18" />
                        </svg>
                    </button>
                    <span class="hidden sm:block w-1 h-5 rounded-full bg-[#FACC15]" aria-hidden="true"></span>
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="text-sm text-neutral-500 font-medium whitespace-nowrap">Panel Admin</span>
                        <span class="text-sm text-neutral-300">/</span>
                        <span class="text-sm font-bold text-[#0A0A0A] truncate">{{ $pageLabel }}</span>
                    </div>
                </div>

                <!-- Sesi Aktif Admin (hanya di pojok kanan atas) -->
                <div class="flex items-center gap-3 shrink-0">
                    <span class="hidden sm:inline text-sm font-semibold text-[#0A0A0A] whitespace-nowrap">{{ auth()->user()->name ?? 'Admin GOR' }}</span>
                    <span class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#0A0A0A] text-[#FACC15] text-[11px] font-semibold tracking-wide">Admin</span>
                    <span class="hidden sm:block h-5 w-px bg-gray-200" aria-hidden="true"></span>
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button type="submit"
                                class="px-4 py-2 rounded-lg bg-[#0A0A0A] hover:bg-neutral-800 text-white text-sm font-semibold whitespace-nowrap transition-colors cursor-pointer">
                            Keluar
                        </button>
                    </form>
                </div>
            </header>

            <!-- Workspace Pola Dot-Grid -->
            <main class="flex-1 px-4 sm:px-6 lg:px-8 py-8 bg-[#F4F4F5] bg-[radial-gradient(#D4D4D8_1px,transparent_1px)] [background-size:20px_20px]">
                <div class="max-w-7xl mx-auto">
                    @if (session('success'))
                        <div class="mb-6 rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-800" role="alert">
                            <strong class="font-semibold">Berhasil!</strong> {{ session('success') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="mb-6 rounded-lg bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800" role="alert">
                            <strong class="font-semibold">Error!</strong> {{ session('error') }}
                        </div>
                    @endif

                    @if (session('warning'))
                        <div class="mb-6 rounded-lg bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-800" role="alert">
                            <strong class="font-semibold">Peringatan!</strong> {{ session('warning') }}
                        </div>
                    @endif

                    @if (session('info'))
                        <div class="mb-6 rounded-lg bg-yellow-50 border border-yellow-200 px-4 py-3 text-sm text-neutral-900" role="alert">
                            <strong class="font-semibold">Info!</strong> {{ session('info') }}
                        </div>
                    @endif

                    @hasSection('content')
                        @yield('content')
                    @else
                        {{ $slot ?? '' }}
                    @endif
                </div>
            </main>

            <!-- Footer Tipis -->
            <footer class="bg-white border-t border-gray-200 py-4 px-6 mt-auto">
                <p class="text-xs text-gray-500 text-center">
                    &copy; {{ date('Y') }} SportHub &bull; Panel Administrator
                </p>
            </footer>
        </div>

    </div>

    <script>
        (function () {
            const toggle = document.getElementById('admin-sidebar-toggle');
            const sidebar = document.getElementById('admin-sidebar');
            const backdrop = document.getElementById('admin-sidebar-backdrop');

            function closeSidebar() {
                if (!sidebar || !backdrop || !toggle) return;
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
                toggle.setAttribute('aria-expanded', 'false');
            }

            if (toggle && sidebar && backdrop) {
                toggle.addEventListener('click', function () {
                    const isClosed = sidebar.classList.contains('-translate-x-full');
                    if (isClosed) {
                        sidebar.classList.remove('-translate-x-full');
                        backdrop.classList.remove('hidden');
                        toggle.setAttribute('aria-expanded', 'true');
                    } else {
                        closeSidebar();
                    }
                });

                backdrop.addEventListener('click', closeSidebar);
                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') {
                        closeSidebar();
                    }
                });
            }
        })();
    </script>
</body>
</html>
