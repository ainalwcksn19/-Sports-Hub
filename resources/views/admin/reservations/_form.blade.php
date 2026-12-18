
@csrf

<div class="space-y-4">

    <!-- Pilih pelanggan -->
    <div>

        <label class="block text-sm font-medium mb-1">
            Pilih Pelanggan
        </label>

        <select name="customer_id"
            required
            class="w-full border rounded-md px-3 py-2">

            <option value="">-- Pilih Pelanggan --</option>

            @foreach ($customers as $customer)

                <option value="{{ $customer->id }}"
                    @selected(old('customer_id', $reservation->customer_id ?? '') == $customer->id)>

                    {{ $customer->nama }} - {{ $customer->no_hp }}

                </option>

            @endforeach

        </select>

        @error('customer_id')
            <p class="text-red-600 text-sm">{{ $message }}</p>
        @enderror

    </div>

    <!-- Pilih lapangan -->
    <div>

        <label class="block text-sm font-medium mb-1">
            Pilih Lapangan
        </label>

        <select name="field_id"
            id="field_id"
            required
            class="w-full border rounded-md px-3 py-2">

            <option value="">-- Pilih Lapangan --</option>

            @foreach ($fields as $field)

                <option value="{{ $field->id }}"
                    data-rate="{{ $field->hourly_rate }}"
                    @selected(old('field_id', $reservation->field_id ?? '') == $field->id)>

                    {{ $field->display_name }}
                    - Rp {{ number_format($field->hourly_rate, 0, ',', '.') }}/jam

                </option>

            @endforeach

        </select>

        @error('field_id')
            <p class="text-red-600 text-sm">{{ $message }}</p>
        @enderror

    </div>

    <!-- Tanggal -->
    <div>

        <label class="block text-sm font-medium mb-1">
            Tanggal Reservasi
        </label>

        <input type="date"
            name="tanggal"
            value="{{ old('tanggal', isset($reservation) ? \Carbon\Carbon::parse($reservation->tanggal)->format('Y-m-d') : date('Y-m-d')) }}"
            required
            class="w-full border rounded-md px-3 py-2">

        @error('tanggal')
            <p class="text-red-600 text-sm">{{ $message }}</p>
        @enderror

    </div>

    <!-- Jam -->
    <div class="grid grid-cols-2 gap-4">

        <div>

            <label class="block text-sm font-medium mb-1">
                Jam Mulai
            </label>

            <input type="time"
                name="jam_mulai"
                id="jam_mulai"
                value="{{ old('jam_mulai', isset($reservation) ? substr($reservation->jam_mulai, 0, 5) : '') }}"
                required
                class="w-full border rounded-md px-3 py-2">

            @error('jam_mulai')
                <p class="text-red-600 text-sm">{{ $message }}</p>
            @enderror

        </div>

        <div>

            <label class="block text-sm font-medium mb-1">
                Jam Selesai
            </label>

            <input type="time"
                name="jam_selesai"
                id="jam_selesai"
                value="{{ old('jam_selesai', isset($reservation) ? substr($reservation->jam_selesai, 0, 5) : '') }}"
                required
                class="w-full border rounded-md px-3 py-2">

            @error('jam_selesai')
                <p class="text-red-600 text-sm">{{ $message }}</p>
            @enderror

        </div>

    </div>
        <!-- Peralatan -->
    <x-equipment-picker :equipments="$equipments" :held="$held" />


    <!-- Estimasi biaya -->
    <div class="bg-indigo-50 p-4 rounded-md">

        <p class="text-sm text-indigo-800">
            Estimasi total biaya:
        </p>

        <h3 id="estimasi-biaya"
            class="font-bold text-lg text-indigo-700">
            Rp 0
        </h3>

        <p class="text-xs text-gray-500 mt-1">
            Biaya = tarif lapangan per jam + tarif peralatan x jumlah.
        </p>

    </div>

    <!-- Status -->
    <div>

        <label class="block text-sm font-medium mb-1">
            Status Reservasi
        </label>

        <select name="status"
            required
            class="w-full border rounded-md px-3 py-2">

            <option value="dipesan"
                @selected(old('status', $reservation->status ?? 'dipesan') == 'dipesan')>
                Dipesan
            </option>

            <option value="selesai"
                @selected(old('status', $reservation->status ?? '') == 'selesai')>
                Selesai
            </option>

            <option value="batal"
                @selected(old('status', $reservation->status ?? '') == 'batal')>
                Batal
            </option>

        </select>

        @error('status')
            <p class="text-red-600 text-sm">{{ $message }}</p>
        @enderror

    </div>

</div>

<!-- JavaScript menghitung biaya -->
<script>
document.addEventListener('DOMContentLoaded', function () {

    const field = document.getElementById('field_id');
    const mulai = document.getElementById('jam_mulai');
    const selesai = document.getElementById('jam_selesai');
    const output = document.getElementById('estimasi-biaya');
    const items = document.querySelectorAll('[data-equipment-rate]');

    // Total biaya peralatan: tarif x jumlah untuk tiap input
    function biayaPeralatan() {
        let total = 0;
        items.forEach(function (input) {
            total += Number(input.dataset.equipmentRate) * Number(input.value || 0);
        });
        return total;
    }

    function hitungBiaya() {
        const rate = Number(field.selectedOptions[0]?.dataset.rate || 0);
        let biayaLapangan = 0;

        if (rate && mulai.value && selesai.value) {
            const [jam1, menit1] = mulai.value.split(':').map(Number);
            const [jam2, menit2] = selesai.value.split(':').map(Number);
            const totalMenit = (jam2 * 60 + menit2) - (jam1 * 60 + menit1);

            if (totalMenit <= 0) {
                output.textContent = 'Jam tidak valid';
                return;
            }

            biayaLapangan = rate * totalMenit / 60;
        }

        output.textContent = 'Rp ' +
            new Intl.NumberFormat('id-ID').format(biayaLapangan + biayaPeralatan());
    }

    field.addEventListener('change', hitungBiaya);
    mulai.addEventListener('change', hitungBiaya);
    selesai.addEventListener('change', hitungBiaya);
    items.forEach(function (input) { input.addEventListener('input', hitungBiaya); });

    hitungBiaya();
});
</script>