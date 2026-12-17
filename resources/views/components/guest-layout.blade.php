<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'SportHub') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@1,700;1,800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-neutral-950 antialiased" style="font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;">

    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-2 bg-white text-neutral-950 antialiased">

        <!-- Panel Kiri: Visual & Branding (desktop) -->
        <aside class="hidden lg:flex relative flex-col justify-between p-12 bg-[#0A0A0A] text-white overflow-hidden">
            <!-- Lapisan Foto Latar Blur Menyatu -->
        @if (file_exists(public_path('images/auth-bg.jpg')))
            <img src="{{ asset('images/auth-bg.jpg') }}" alt="" aria-hidden="true"
                class="absolute inset-0 w-full h-full object-cover object-center opacity-100 pointer-events-none select-none" />
        @endif
            <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-br from-[#0A0A0A]/90 via-[#0A0A0A]/65 to-[#0A0A0A]/95 pointer-events-none"></div>
            <div aria-hidden="true" class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_left,rgba(250,204,21,0.16),transparent_55%)] pointer-events-none"></div>
            <div aria-hidden="true" class="absolute inset-0 bg-gradient-to-t from-[#0A0A0A] via-transparent to-[#0A0A0A]/50 pointer-events-none"></div>

            <!-- Konten Atas: Wordmark SportHub -->
            <div class="relative z-10">
                <a href="{{ Route::has('fields.index') ? route('fields.index') : url('/') }}" class="inline-block focus:outline-none">
                    @if (file_exists(public_path('images/logo-sporthub.png')))
                        <img src="{{ asset('images/logo-sporthub.png') }}" alt="SportHub" class="h-11 w-auto object-contain" />
                    @else
                        <span class="inline-block text-4xl font-black italic tracking-tight leading-none select-none" style="font-family: 'Barlow Condensed', ui-sans-serif, system-ui, sans-serif;">
                            <span class="text-white">Sport</span><span class="text-[#FACC15]">Hub</span>
                        </span>
                    @endif
                </a>
                <p class="mt-1.5 text-sm text-neutral-400">Sistem Reservasi Lapangan Olahraga</p>
            </div>

            <!-- Konten Tengah: Deskripsi & Pill Badge -->
            <div class="relative z-10 my-auto max-w-lg">
                <p class="text-lg leading-relaxed text-neutral-200">
                    Tempat terbaik untuk menyewa lapangan olahraga favoritmu. Jadwal real-time, sewa peralatan lengkap, dan pembayaran praktis.
                </p>

                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-[#0A0A0A]/75 border border-yellow-400/40 backdrop-blur-sm text-xs font-medium text-white">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="w-4 h-4 shrink-0 text-[#FACC15]" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z" />
                        </svg>
                        Jadwal Real-Time
                    </span>
                    <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-[#0A0A0A]/75 border border-yellow-400/40 backdrop-blur-sm text-xs font-medium text-white">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="w-4 h-4 shrink-0 text-[#FACC15]" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3a9 9 0 0 0 0 18M3.6 9h16.8M3.6 15h16.8" />
                        </svg>
                        Sewa Peralatan
                    </span>
                    <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-[#0A0A0A]/75 border border-yellow-400/40 backdrop-blur-sm text-xs font-medium text-white">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="w-4 h-4 shrink-0 text-[#FACC15]" aria-hidden="true">
                            <rect x="2.5" y="5.5" width="19" height="13" rx="2.5" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 10h19M6.5 14.5h4" />
                        </svg>
                        Pembayaran Praktis
                    </span>
                </div>
            </div>

            <!-- Konten Bawah: Copyright -->
            <div class="relative z-10">
                <p class="text-xs tracking-wider uppercase text-neutral-500">
                    &copy; {{ date('Y') }} SPORTHUB &mdash; HAK CIPTA DILINDUNGI
                </p>
            </div>
        </aside>

        <!-- Panel Kanan: Form Autentikasi -->
        <main class="flex flex-col min-h-screen bg-white px-6 py-8 sm:px-10 lg:px-16">
            <!-- Header Ringkas Mobile -->
            <div class="lg:hidden mb-6 -mx-6 -mt-8 px-6 py-5 bg-[#0A0A0A] sm:-mx-10 sm:px-10">
                <a href="{{ Route::has('fields.index') ? route('fields.index') : url('/') }}" class="inline-block focus:outline-none">
                    @if (file_exists(public_path('images/logo-sporthub.png')))
                        <img src="{{ asset('images/logo-sporthub.png') }}" alt="SportHub" class="h-9 w-auto object-contain" />
                    @else
                        <span class="inline-block text-3xl font-black italic tracking-tight leading-none select-none" style="font-family: 'Barlow Condensed', ui-sans-serif, system-ui, sans-serif;">
                            <span class="text-white">Sport</span><span class="text-[#FACC15]">Hub</span>
                        </span>
                    @endif
                </a>
                <p class="mt-1 text-xs text-neutral-400">Sistem Reservasi Lapangan Olahraga</p>
            </div>

            <!-- Tautan Kembali -->
            <div>
                <a href="{{ Route::has('fields.index') ? route('fields.index') : url('/') }}"
                   class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-600 hover:text-neutral-950 transition-colors">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="w-4 h-4 shrink-0" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    <span>Kembali ke Lapangan</span>
                </a>
            </div>

            <!-- Pembungkus Form Terpusat -->
            <div class="flex-1 flex items-center justify-center py-8">
                <div class="w-full max-w-md">
                    @hasSection('content')
                        @yield('content')
                    @else
                        {{ $slot ?? '' }}
                    @endif
                </div>
            </div>
        </main>

    </div>

</body>
</html>
