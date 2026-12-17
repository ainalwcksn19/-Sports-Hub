@php
    $isHome = request()->routeIs('home') || request()->is('/');
    $isFields = request()->routeIs('fields.index');
    $isAdminLayout = (($layout ?? 'layouts.app') === 'layouts.admin');
@endphp

@extends($layout ?? 'layouts.app')
@section('content')
<div class="bg-white border border-gray-200 rounded-lg p-8 text-center">
    <h1 class="text-2xl font-semibold text-gray-900 mb-2">{{ $module ?? 'Modul' }}</h1>
    <p class="text-gray-500 mb-6">{{ $detail ?? 'Halaman ini sedang dalam pengembangan.' }}</p>

    @if ($isAdminLayout)
        @if (Route::has('admin.customers.index'))
            <a href="{{ route('admin.customers.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-blue-600 hover:text-blue-700">
                Kembali ke Data Pelanggan
                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7 7V7m7 7V7" />
                </svg>
            </a>
        @endif
    @elseif ($isHome)
        @if (Route::has('fields.index'))
            <a href="{{ route('fields.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-blue-600 hover:text-blue-700">
                Lihat Lapangan →
                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7 7V7m7 7V7" />
                </svg>
            </a>
        @endif
    @elseif (!$isFields && Route::has('fields.index'))
        <a href="{{ route('fields.index') }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-blue-600 hover:text-blue-700">
            Kembali ke Lapangan
            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-7 7V7m7 7V7" />
            </svg>
        </a>
    @endif
</div>
@endsection
