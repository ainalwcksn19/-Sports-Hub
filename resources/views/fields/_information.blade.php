{{-- Deskripsi lapangan --}}
<div class="mt-5 rounded-2xl border border-gray-200 bg-white p-6">

  <h2 class="mb-3 text-lg font-bold">
    Deskripsi Lapangan
  </h2>

  <p class="whitespace-pre-line text-sm leading-relaxed text-gray-600">
    {{ $field->deskripsi ?: 'Deskripsi belum tersedia.' }}
  </p>

</div>

{{-- Fasilitas lapangan --}}
<div class="mt-5 rounded-2xl border border-gray-200 bg-white p-6">

  <h2 class="mb-4 text-lg font-bold">
    Fasilitas Lapangan
  </h2>

  <div class="grid gap-3 sm:grid-cols-2">

    @forelse ($field->fasilitas ?? [] as $facility)

      <div class="flex items-center gap-2 text-sm text-gray-700">
        <span class="font-bold text-green-600">✓</span>
        {{ $facility }}
      </div>

    @empty

      <p class="text-sm text-gray-500">
        Informasi fasilitas belum tersedia.
      </p>

    @endforelse

  </div>

</div>