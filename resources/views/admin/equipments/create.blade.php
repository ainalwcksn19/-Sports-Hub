@extends('layouts.admin', ['title' => 'Tambah Peralatan'])

@section('content')
    <a href="{{ route('admin.equipments.index') }}" class="text-sm font-medium text-blue-600">← Kembali ke daftar peralatan</a>
    <h1 class="mb-5 mt-3 text-2xl font-bold">Tambah Peralatan</h1>

    @include('admin.equipments._form')
@endsection