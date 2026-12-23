@if (session('bayar_id'))
    @php($bayar = \App\Models\Reservation::find(session('bayar_id')))

    <div style="position:fixed; inset:0; z-index:999; background:rgba(0,0,0,.6);
                display:flex; align-items:center; justify-content:center; padding:16px;">
        <form method="POST" action="{{ route('payment.pay', $bayar) }}"
              class="w-full max-w-sm space-y-4 rounded-2xl bg-white p-6 text-center">
            @csrf
            <h2 class="text-2xl font-bold">Bayar dengan QRIS</h2>
            <p class="text-sm text-red-600">SportHub</p>

            <img class="mx-auto" width="220" height="220" alt="QR simulasi"
                 src="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=SIMULASI-SPORTHUB-{{ $bayar->id }}">

            <p class="text-xl font-bold">Rp{{ number_format($bayar->total_biaya, 0, ',', '.') }}</p>

            <button class="w-full rounded-lg bg-yellow-400 py-3 font-semibold">Saya Sudah Bayar</button>
            <a href="{{ url('/reservations') }}" class="block text-sm text-gray-500">Bayar nanti</a>
        </form>
    </div>
@endif