@extends('layouts.admin', ['title' => 'Detail Lapangan'])
@section('content')
  <a href="{{ route('admin.fields.index') }}" class="text-sm font-medium text-yellow-700">← Kembali ke daftar lapangan</a>
  <div class="my-5 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-bold">Detail Lapangan</h1><a href="{{ route('admin.fields.edit', $field) }}"
      class="rounded-lg bg-yellow-400 px-4 py-2.5 text-sm font-semibold text-white">Edit Lapangan</a>
  </div>
  <div class="grid max-w-4xl gap-6 rounded-xl border border-gray-200 bg-white p-6 md:grid-cols-2"><img
      src="{{ $field->photo_url }}" alt="{{ $field->nama }}" class="aspect-video w-full rounded-xl object-cover">
    <dl class="space-y-4">
      <div>
        <dt class="text-xs text-gray-500">Nama</dt>
        <dd class="text-lg font-bold">{{ $field->nama }}</dd>
      </div>
      <div>
        <dt class="text-xs text-gray-500">Jenis</dt>
        <dd>{{ $field->jenis }}</dd>
      </div>
      <div>
        <dt class="text-xs text-gray-500">Tarif per jam</dt>
        <dd class="font-semibold text-yellow-700">Rp{{ number_format((float) $field->tarif_per_jam, 0, ',', '.') }}</dd>
      </div>
      <div>
        <dt class="text-xs text-gray-500">Status</dt>
        <dd>{{ ucfirst($field->status) }}</dd>
      </div>
      <div>
        <dt class="text-xs text-gray-500">Jumlah riwayat reservasi</dt>
        <dd>{{ $reservationCount ?? 'Modul reservasi belum tersedia' }}</dd>
      </div>
    </dl>
  </div>

  <div class="max-w-4xl">
    @include('fields._information')
  </div>

@endsection