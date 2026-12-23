@php
    $arenaImagePath = null;
    foreach (['sporthub-arena.jpg', 'sporthub-arena.jpeg', 'sporthub-arena.png', 'sporthub-arena.webp'] as $candidate) {
        if (file_exists(public_path('images/' . $candidate))) {
            $arenaImagePath = 'images/' . $candidate;
            break;
        }
    }
@endphp

<x-app-layout :title="$title ?? 'Lokasi & Kontak · SportHub'">
    <div class="mb-7 flex items-start gap-3.5">
        <span class="w-1 h-12 rounded-full bg-[#FACC15] shrink-0 mt-0.5" aria-hidden="true"></span>
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-[#0A0A0A]">Lokasi &amp; Kontak</h1>
            <p class="mt-0.5 text-sm text-gray-500">Temukan lokasi arena, jam operasional, dan saluran bantuan kami.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        <!-- Kartu Kiri: SportHub Arena -->
        <section class="lg:col-span-6 bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-xs flex flex-col">
            <div class="h-1.5 w-full bg-[#FACC15]"></div>
            <div class="p-6 sm:p-7 flex-1 flex flex-col">
                <div class="pb-4 border-b border-gray-100">
                    <h2 class="text-lg font-bold text-[#0A0A0A]">SportHub Arena</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Informasi alamat, jam buka, dan layanan pelanggan.</p>
                </div>

                <div class="divide-y divide-gray-100 flex-1 flex flex-col justify-between">
                    <div class="py-5">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1.5">ALAMAT</p>
                        <p class="text-sm font-medium text-[#0A0A0A]">Jl. Olahraga Raya No. 88, Sleman, DI Yogyakarta 55283</p>
                    </div>

                    <div class="py-5">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">JAM OPERASIONAL</p>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#FEF9C3] text-[#854D0E] border border-[#FDE047]">
                                Buka Setiap Hari
                            </span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-sm text-neutral-700">Senin &ndash; Minggu</span>
                            <span class="text-sm font-semibold text-[#0A0A0A]">07.00 &ndash; 23.00 WIB</span>
                        </div>
                    </div>

                    <div class="py-5 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1.5">TELEPON / WHATSAPP</p>
                            <p class="text-sm font-semibold text-[#0A0A0A]">0812-3456-7890</p>
                        </div>
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-1.5">EMAIL</p>
                            <p class="text-sm font-semibold text-[#0A0A0A]">halo@sporthub.id</p>
                        </div>
                    </div>

                    <div class="pt-5">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 mb-2.5">FASILITAS</p>
                        <div class="flex flex-wrap gap-2">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium text-neutral-700 bg-[#FAFAFA] border border-gray-200">Parkir Luas</span>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium text-neutral-700 bg-[#FAFAFA] border border-gray-200">Mushola</span>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium text-neutral-700 bg-[#FAFAFA] border border-gray-200">Ruang Ganti</span>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium text-neutral-700 bg-[#FAFAFA] border border-gray-200">Kantin</span>
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium text-neutral-700 bg-[#FAFAFA] border border-gray-200">Wi-Fi</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Kartu Kanan: Foto Lokasi -->
        <section class="lg:col-span-6 bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-xs flex flex-col">
            <div class="h-1.5 w-full bg-[#0A0A0A]"></div>
            <div class="p-6 sm:p-7 flex-1 flex flex-col">
                <div class="pb-4 mb-5 border-b border-gray-100">
                    <h2 class="text-lg font-bold text-[#0A0A0A]">Foto Lokasi</h2>
                    <p class="mt-0.5 text-xs text-gray-500">Tampilan fisik area arena.</p>
                </div>

                <div class="mb-5 flex-1 min-h-[240px] rounded-xl overflow-hidden border border-gray-200 bg-[#FAFAFA] flex items-center justify-center">
                    @if ($arenaImagePath)
                        <img src="{{ asset($arenaImagePath) }}" alt="SportHub Arena" class="w-full h-full object-cover">
                    @else
                        <p class="text-xs text-gray-400 text-center px-4">Letakkan foto arena di public/images/sporthub-arena.jpg</p>
                    @endif
                </div>

                <div class="mt-auto p-4 rounded-xl bg-[#FAFAFA] border border-gray-200 grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-0 sm:divide-x sm:divide-gray-200">
                    <div class="sm:pr-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">PATOKAN</p>
                        <p class="mt-1 text-sm font-semibold text-[#0A0A0A]">5 menit dari perempatan utama</p>
                    </div>
                    <div class="sm:pl-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">PATOKAN LAIN</p>
                        <p class="mt-1 text-sm font-semibold text-[#0A0A0A]">Sebelah timur Stadion Maguwoharjo</p>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
