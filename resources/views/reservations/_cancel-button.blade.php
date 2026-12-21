{{-- Menampilkan pembatalan untuk reservasi yang memenuhi syarat --}}
@if ($reservation->canCancelOnline())

  <form method="POST" action="{{ route('reservations.cancel', $reservation) }}" class="mt-3" onsubmit="return confirm(
                'Apakah Anda yakin ingin membatalkan reservasi ini?'
            )">

    @csrf

    <button type="submit" class="w-full rounded-lg px-4 py-2.5 text-sm
                         font-medium text-red-600 transition
                         hover:bg-red-50 hover:text-red-700">

      Batalkan Reservasi

    </button>

  </form>

@endif