<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'Sports Hub') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50">

    <div class="min-h-screen flex flex-col lg:flex-row bg-gray-50">

        <!-- Kolom Kiri: Visual & Branding (hidden di mobile) -->
        <div class="hidden lg:flex lg:w-1/2 bg-gradient-to-br from-blue-700 to-blue-600 text-white p-8 lg:p-12 flex flex-col justify-between">
            <div class="space-y-8">
                <div class="flex items-center gap-3">
                    <svg class="w-8 h-8 bg-white/20 rounded-lg p-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.384-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path>
                    </svg>
                    <div>
                        <h1 class="text-2xl font-bold tracking-tight">{{ config('app.name', 'GOR Arena') }}</h1>
                        <p class="text-blue-100 text-sm">Sistem Reservasi Lapangan Olahraga</p>
                    </div>
                </div>

                <div>
                    <p class="text-blue-200 text-lg leading-relaxed">
                        Tempat terbaik untuk menyewa lapangan olahraga favoritmu. Jadwal real-time, sewa peralatan lengkap, dan pembayaran praktis.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 text-blue-100 text-xs font-medium border border-white/10 backdrop-blur-sm">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        Jadwal Real-Time
                    </span>
                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 text-blue-100 text-xs font-medium border border-white/10 backdrop-blur-sm">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        Sewa Peralatan
                    </span>
                    <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 text-blue-100 text-xs font-medium border border-white/10 backdrop-blur-sm">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                        Pembayaran Praktis
                    </span>
                </div>
            </div>

            <div class="mt-8">
                <p class="text-blue-200/70 text-xs uppercase tracking-widest font-semibold">
                    &copy; {{ date('Y') }} {{ config('app.name', 'GOR Arena') }} — Hak Cipta Dilindungi
                </p>
            </div>
        </div>

        <!-- Kolom Kanan: Form Autentikasi -->
        <div class="w-full lg:w-1/2 bg-white flex flex-col justify-between p-6 sm:p-12">
            <div class="flex justify-between items-start mb-8">
                <div>
                    <a href="{{ Route::has('home') ? route('home') : url('/') }}" class="text-sm text-gray-500 hover:text-blue-600 transition-colors flex items-center gap-1">
                        ← Kembali ke Beranda
                    </a>
                </div>
            </div>

            <div class="max-w-md w-full mx-auto">
                {{ $slot }}
            </div>
        </div>

    </div>

</body>
</html>