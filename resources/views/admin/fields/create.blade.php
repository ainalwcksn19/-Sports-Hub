@extends('layouts.admin', ['title' => 'Tambah Lapangan'])
@section('content')
  <a href="{{ route('admin.fields.index') }}" class="text-sm font-medium text-yellow-700">← Kembali ke daftar lapangan</a>
  <h1 class="mb-5 mt-3 text-2xl font-bold">Tambah Lapangan</h1>
  @include('admin.fields._form')
@endsection