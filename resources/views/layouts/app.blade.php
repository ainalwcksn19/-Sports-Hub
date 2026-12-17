<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Sistem Reservasi Lapangan Olahraga') }} @yield('title')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900 antialiased">

    <!-- Navbar -->
    <nav class="bg-white border-b border-gray-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16 items-center">
                <div class="flex items-center gap-2">
                    <span class="font-bold text-xl text-indigo-600">
                        {{ config('app.name', 'SportHub') }}
                    </span>
                </div>

                <div class="hidden md:flex items-center gap-6">
                    @guest
                        <a href="{{ route('login') }}" class="text-sm font-medium text-gray-600 hover:text-indigo-600 transition-colors">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="text-sm font-medium text-gray-600 hover:text-indigo-600 transition-colors">
                            Daftar
                        </a>
                    @endguest

                    @auth
                        <a href="{{ route('customer.profile') }}" class="text-sm font-medium text-gray-600 hover:text-indigo-600 transition-colors">
                            Profil Saya
                        </a>
                        <form action="{{ route('logout') }}" method="POST" class="inline" style="display: inline;">
                            @csrf
                            <button type="submit" class="text-sm font-medium text-gray-600 hover:text-indigo-600 transition-colors">
                                Keluar
                            </button>
                        </form>
                    @endauth

                    @if (Route::has('fields.index'))
                        <a href="{{ route('fields.index') }}" class="text-sm font-medium text-gray-600 hover:text-indigo-600 transition-colors">
                            Lapangan
                        </a>
                    @endif

                    @if (Route::has('reservations.index'))
                        <a href="{{ route('reservations.index') }}" class="text-sm font-medium text-gray-600 hover:text-indigo-600 transition-colors">
                            Riwayat Reservasi
                        </a>
                    @endif
                </div>

                <div class="-mr-2 flex md:hidden">
                    <button type="button" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-700 focus:outline-none">
                        <span class="sr-only">Buka menu utama</span>
                        <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </nav>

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

    @yield('header')

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @yield('content')
    </main>

</body>
</html>