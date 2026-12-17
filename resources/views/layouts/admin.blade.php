<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'Sports Hub') }} · Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-gray-50 text-gray-900 antialiased">

    <!-- Topbar -->
    <header class="sticky top-0 z-40 bg-white border-b border-gray-200 h-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-full flex items-center justify-between">
            <div class="flex items-center gap-3 shrink-0">
                <button type="button" id="admin-sidebar-toggle" class="md:hidden p-2 text-gray-600 hover:bg-gray-100 rounded-lg focus:outline-none" aria-controls="admin-sidebar" aria-expanded="false">
                    <span class="sr-only">Buka navigasi</span>
                    <svg class="w-6 h-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
                <a href="{{ route('admin.dashboard') }}" class="hidden md:flex items-center gap-2">
                    <svg class="w-6 h-6 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7 7V7m7 7V7" />
                    </svg>
                    <span class="text-gray-900 font-bold text-lg">Sports Hub Admin</span>
                </a>
            </div>

            <div class="hidden md:flex items-center gap-4 ml-auto">
                <span class="text-sm text-gray-700">{{ auth()->user()->name }}</span>
                <span class="text-xs font-medium bg-blue-100 text-blue-700 px-2 py-0.5 rounded">Admin</span>
                <form method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg px-3 py-1.5 text-sm font-medium">Keluar</button>
                </form>
            </div>
        </div>
    </header>

    <div class="flex flex-1 overflow-hidden">
        <!-- Sidebar Desktop -->
        <aside id="admin-sidebar"
               class="fixed left-0 top-16 z-30 w-64 bg-white border-r border-gray-200 transform transition-transform duration-300 -translate-x-full md:translate-x-0 md:relative md:static md:inset-0 md:auto md:z-auto h-[calc(100vh-4rem)] overflow-y-auto">
            <div class="p-6 border-b border-gray-200">
                <span class="font-bold text-xl text-blue-600">Sports Hub</span>
                <p class="text-xs text-gray-500 mt-1">Admin Panel</p>
            </div>

            <nav class="px-4 py-6 space-y-1">
                <a href="{{ route('admin.dashboard') }}"
                   class="{{ request()->routeIs('admin.dashboard') ? 'bg-blue-50 text-blue-600 font-semibold border-r-2 border-blue-600' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}
                      flex items-center gap-3 px-3 py-2.5 rounded-r-lg transition-colors"
                >
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    Dashboard
                </a>

                <a href="{{ route('admin.customers.index') }}"
                   class="{{ request()->routeIs('admin.customers.*') ? 'bg-blue-50 text-blue-600 font-semibold border-r-2 border-blue-600' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}
                      flex items-center gap-3 px-3 py-2.5 rounded-r-lg transition-colors"
                >
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    Data Pelanggan
                </a>

                @if (Route::has('admin.fields.index'))
                    <a href="{{ route('admin.fields.index') }}"
                       class="{{ request()->routeIs('admin.fields.*') ? 'bg-blue-50 text-blue-600 font-semibold border-r-2 border-blue-600' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}
                          flex items-center gap-3 px-3 py-2.5 rounded-r-lg transition-colors"
                    >
                        <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        Kelola Lapangan
                    </a>
                @endif

                @if (Route::has('admin.equipments.index'))
                    <a href="{{ route('admin.equipments.index') }}"
                       class="{{ request()->routeIs('admin.equipments.*') ? 'bg-blue-50 text-blue-600 font-semibold border-r-2 border-blue-600' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}
                          flex items-center gap-3 px-3 py-2.5 rounded-r-lg transition-colors"
                    >
                        <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        Kelola Peralatan
                    </a>
                @endif

                @if (Route::has('admin.reservations.index'))
                    <a href="{{ route('admin.reservations.index') }}"
                       class="{{ request()->routeIs('admin.reservations.*') ? 'bg-blue-50 text-blue-600 font-semibold border-r-2 border-blue-600' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}
                          flex items-center gap-3 px-3 py-2.5 rounded-r-lg transition-colors"
                    >
                        <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        Data Reservasi
                    </a>
                @endif

                @if (Route::has('admin.payments.index'))
                    <a href="{{ route('admin.payments.index') }}"
                       class="{{ request()->routeIs('admin.payments.*') ? 'bg-blue-50 text-blue-600 font-semibold border-r-2 border-blue-600' : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' }}
                          flex items-center gap-3 px-3 py-2.5 rounded-r-lg transition-colors"
                    >
                        <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Pembayaran
                    </a>
                @endif
            </nav>

            <div class="p-4 border-t border-gray-200">
                <form action="{{ route('logout') }}" method="POST" class="block">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-3 px-3 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 text-sm font-medium transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <!-- Backdrop Mobile -->
        <div id="admin-sidebar-overlay" class="fixed inset-0 z-20 bg-black/50 hidden md:hidden" onclick="document.getElementById('admin-sidebar').classList.add('-translate-x-full'); this.classList.add('hidden'); document.getElementById('admin-sidebar-toggle').setAttribute('aria-expanded','false');"></div>

        <!-- Main Content -->
        <main class="flex-1 overflow-y-auto pt-16 pb-8 min-h-0">
            <!-- Flash Messages -->
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
                @if (session('success'))
                    <div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded relative" role="alert">
                        <strong class="font-bold">Berhasil!</strong> <span class="block sm:inline">{{ session('success') }}</span>
                    </div>
                @endif

                @if (session('error'))
                    <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded relative" role="alert">
                        <strong class="font-bold">Error!</strong> <span class="block sm:inline">{{ session('error') }}</span>
                    </div>
                @endif

                @if (session('warning'))
                    <div class="bg-yellow-50 border border-yellow-200 text-yellow-800 px-4 py-3 rounded relative" role="alert">
                        <strong class="font-bold">Peringatan!</strong> <span class="block sm:inline">{{ session('warning') }}</span>
                    </div>
                @endif

                @if (session('info'))
                    <div class="bg-blue-50 border border-blue-200 text-blue-800 px-4 py-3 rounded relative" role="alert">
                        <strong class="font-bold">Info!</strong> <span class="block sm:inline">{{ session('info') }}</span>
                    </div>
                @endif
            </div>

            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-8">
                @yield('header')
                @if (isset($slot) && trim($slot ?? ''))
                    {{ $slot }}
                @else
                    @yield('content')
                @endif
            </div>
        </main>
    </div>

    <script>
        (function () {
            var toggle = document.getElementById('admin-sidebar-toggle');
            var sidebar = document.getElementById('admin-sidebar');
            var overlay = document.getElementById('admin-sidebar-overlay');
            if (toggle && sidebar && overlay) {
                toggle.addEventListener('click', function () {
                    var open = !sidebar.classList.contains('-translate-x-full');
                    sidebar.classList.toggle('-translate-x-full');
                    overlay.classList.toggle('hidden');
                    toggle.setAttribute('aria-expanded', open ? 'false' : 'true');
                });
            }
        })();
    </script>
</body>
</html>