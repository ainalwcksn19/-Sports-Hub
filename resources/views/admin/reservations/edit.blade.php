
<x-admin-layout>

    <div class="max-w-2xl mx-auto pb-8">

        <div class="bg-white rounded-lg shadow p-6">

            <h2 class="text-lg font-semibold mb-6">
                Edit Reservasi #{{ $reservation->id }}
            </h2>

            <form method="POST"
                action="{{ route('admin.reservations.update', $reservation->id) }}">

                @method('PUT')

                @include('admin.reservations._form')

                <div class="flex justify-end gap-3 mt-6">

                    <a href="{{ route('admin.reservations.index') }}"
                        class="px-4 py-2 bg-gray-200 rounded-md">
                        Batal
                    </a>

                    <button type="submit"
                        class="px-4 py-2 bg-[#FACC15] text-[#0A0A0A] rounded-md">
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </div>

    </div>

</x-admin-layout>
