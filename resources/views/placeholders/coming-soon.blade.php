@php
    $resolvedHeading = $heading ?? $module ?? 'Halaman Dalam Pengembangan';
    if ($resolvedHeading === 'Modul') {
        $resolvedHeading = 'Halaman Dalam Pengembangan';
    }
    $resolvedDescription = $description ?? $detail ?? 'Halaman ini sedang dalam pengembangan.';
@endphp

@extends($layout ?? 'layouts.app')

@section('content')
<div class="max-w-5xl mx-auto bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-xs">
    <div class="h-1.5 w-full bg-[#FACC15]"></div>
    <div class="px-6 py-16 text-center">
        <div class="mx-auto w-14 h-14 rounded-full bg-[#FEF9C3] flex items-center justify-center mb-5">
            <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="w-7 h-7 text-[#A16207] shrink-0" aria-hidden="true">
                <line x1="9.5" y1="2.5" x2="14.5" y2="2.5"/>
                <line x1="12" y1="2.5" x2="12" y2="5.2"/>
                <line x1="17.6" y1="7.5" x2="19.4" y2="5.7"/>
                <circle cx="12" cy="13.2" r="8" fill="currentColor" fill-opacity="0.1"/>
                <line x1="12" y1="7.2" x2="12" y2="8.2"/>
                <line x1="12" y1="18.2" x2="12" y2="19.2"/>
                <line x1="6" y1="13.2" x2="7" y2="13.2"/>
                <line x1="17" y1="13.2" x2="18" y2="13.2"/>
                <line x1="12" y1="13.2" x2="12" y2="9.6"/>
                <line x1="12" y1="13.2" x2="14.8" y2="14.8"/>
                <circle cx="12" cy="13.2" r="1.1" fill="currentColor" stroke="none"/>
            </svg>
        </div>
        <h1 class="text-2xl font-bold tracking-tight text-[#0A0A0A]">{{ $resolvedHeading }}</h1>
        <p class="mt-2 text-sm text-gray-500">{{ $resolvedDescription }}</p>
    </div>
</div>
@endsection
