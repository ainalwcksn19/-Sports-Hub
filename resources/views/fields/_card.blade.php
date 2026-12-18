<article class="group overflow-hidden rounded-xl border
                border-gray-200 bg-white shadow-sm transition
                hover:-translate-y-1 hover:shadow-md">

    {{-- Foto lapangan --}}
    <a href="{{ route('fields.show', $field) }}" class="relative block overflow-hidden">

        <img src="{{ $field->photo_url }}" alt="{{ $field->nama }}" loading="lazy" class="aspect-video w-full object-cover transition
                   duration-300 group-hover:scale-105">

        {{-- Jenis olahraga --}}
        <span class="absolute left-3 top-3 rounded-full
                     bg-yellow-400 px-3 py-1.5 text-xs
                     font-semibold text-black">

            {{ $field->jenis }}

        </span>

    </a>

    {{-- Informasi lapangan --}}
    <div class="p-5">

        <h3 class="text-lg font-bold text-gray-900">

            <a href="{{ route('fields.show', $field) }}" class="hover:text-yellow-600">

                {{ $field->nama }}

            </a>

        </h3>

        <p class="mt-2 text-xs text-gray-500">
            Tarif sewa per jam
        </p>

        <p class="mt-1 text-xl font-bold text-gray-900">

            Rp{{ number_format((float) $field->tarif_per_jam, 0, ',', '.') }}

            <span class="text-xs font-normal text-gray-500">
                / jam
            </span>

        </p>

        {{-- Tombol detail lapangan --}}
        <a href="{{ route('fields.show', $field) }}" class="mt-5 block rounded-lg bg-yellow-400
                  px-4 py-2.5 text-center text-sm
                  font-semibold text-black hover:bg-yellow-500">

            Lihat Jadwal

        </a>

    </div>

</article>