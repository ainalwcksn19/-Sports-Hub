//
import { createApp } from 'vue/dist/vue.esm-bundler.js';

// Mengambil elemen jadwal pada halaman detail lapangan
const element = document.getElementById('field-slots');

// Vue hanya dijalankan apabila elemen tersebut tersedia
if (element) {

    let activeRequest = null;

    createApp({

        // Data yang digunakan pada halaman detail lapangan
        data() {
            return {
                apiUrl: element.dataset.api,
                bookingUrl: element.dataset.bookingUrl || '',
                today: element.dataset.today,
                date: element.dataset.today,
                price: Number(element.dataset.price),

                slots: [],
                selected: [],

                loading: true,
                error: '',
            };
        },

        computed: {

            // Menampilkan rentang jam yang dipilih
            range() {

                if (this.selected.length === 0) {
                    return '';
                }

                const indexes = [...this.selected]
                    .sort((a, b) => a - b);

                const first = this.slots[indexes[0]];

                const last = this.slots[
                    indexes[indexes.length - 1]
                ];

                return `${first.jam_mulai} - ${last.jam_selesai}`;
            },

            // Membentuk URL menuju halaman booking
            bookingLink() {

                if (
                    !this.bookingUrl ||
                    this.selected.length === 0 ||
                    this.loading ||
                    this.error
                ) {
                    return '';
                }

                const indexes = [...this.selected]
                    .sort((a, b) => a - b);

                const first = this.slots[indexes[0]];

                const last = this.slots[
                    indexes[indexes.length - 1]
                ];

                const url = new URL(
                    this.bookingUrl,
                    window.location.origin
                );

                // Mengirim jadwal yang dipilih ke form booking
                url.searchParams.set('tanggal', this.date);

                url.searchParams.set(
                    'jam_mulai',
                    first.jam_mulai
                );

                url.searchParams.set(
                    'jam_selesai',
                    last.jam_selesai
                );

                url.searchParams.set(
                    'durasi',
                    String(this.selected.length)
                );

                return url.toString();
            },

        },

        watch: {

            // Memuat ulang jadwal ketika tanggal berubah
            date() {
                this.loadSlots();
            },

        },

        methods: {

            // Mengambil slot jadwal dari REST API
            async loadSlots() {

                // Membatalkan request sebelumnya jika masih berjalan
                if (activeRequest) {
                    activeRequest.abort();
                }

                this.loading = true;
                this.error = '';
                this.slots = [];
                this.selected = [];

                // Validasi tanggal pada sisi pengguna
                if (!this.date || this.date < this.today) {

                    this.error = 'Silakan pilih tanggal yang valid.';
                    this.loading = false;

                    return;
                }

                const controller = new AbortController();

                activeRequest = controller;

                try {

                    const url = new URL(
                        this.apiUrl,
                        window.location.origin
                    );

                    url.searchParams.set('date', this.date);

                    const response = await fetch(url.toString(), {
                        method: 'GET',

                        headers: {
                            'Accept': 'application/json',
                        },

                        cache: 'no-store',

                        signal: controller.signal,
                    });

                    // Menangani kondisi ketika layanan jadwal tidak tersedia
                    if (response.status === 503) {
                        throw new Error(
                            'Jadwal belum tersedia. Silahkan coba kembali.'
                        );
                    }

                    if (!response.ok) {
                        throw new Error(
                            'Gagal mengambil jadwal. Silakan coba kembali.'
                        );
                    }

                    // Mengambil respons JSON dari API
                    const result = await response.json();

                    // Mengonversi tarif lapangan menjadi angka
                    const price = Number(result.tarif_per_jam);

                    // Memastikan data jadwal valid
                    if (!Array.isArray(result.slots)) {
                        throw new Error(
                            'Data jadwal tidak valid.'
                        );
                    }

                    // Memastikan tarif lapangan valid
                    if (!Number.isFinite(price) || price <= 0) {
                        throw new Error(
                            'Tarif lapangan tidak valid.'
                        );
                    }

                    // Menghindari respons lama ketika tanggal berubah
                    if (activeRequest !== controller) {
                        return;
                    }

                    // Memperbarui jadwal dan tarif lapangan
                    this.slots = result.slots;
                    this.price = price;

                } catch (error) {

                    if (
                        error.name !== 'AbortError' &&
                        activeRequest === controller
                    ) {
                        this.error = error.message;
                    }

                } finally {

                    if (activeRequest === controller) {
                        this.loading = false;
                        activeRequest = null;
                    }

                }
            },

            // Memilih slot jam bermain
            choose(index) {

                const slot = this.slots[index];

                // Slot yang tidak tersedia tidak dapat dipilih
                if (
                    this.loading ||
                    !slot ||
                    slot.status !== 'tersedia'
                ) {
                    return;
                }

                // Jika belum ada slot yang dipilih
                if (this.selected.length === 0) {
                    this.selected = [index];
                    return;
                }

                const indexes = [...this.selected]
                    .sort((a, b) => a - b);

                const first = indexes[0];

                const last = indexes[indexes.length - 1];

                // Membatalkan pilihan slot
                if (indexes.includes(index)) {

                    if (index === first || index === last) {

                        this.selected = indexes.filter(
                            item => item !== index
                        );

                    } else {

                        // Menjaga agar pilihan tetap berurutan
                        this.selected = indexes.filter(
                            item => item < index
                        );

                    }

                    return;
                }

                // Menambahkan slot sebelum atau sesudah pilihan
                if (
                    index === first - 1 ||
                    index === last + 1
                ) {

                    this.selected = [...indexes, index]
                        .sort((a, b) => a - b);

                } else {

                    // Memulai pilihan baru jika jam tidak berurutan
                    this.selected = [index];

                }
            },

            // Mengubah angka menjadi format rupiah
            money(value) {

                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    maximumFractionDigits: 0,
                }).format(value);

            },

        },

        // Memuat jadwal pertama kali ketika halaman dibuka
        mounted() {
            this.loadSlots();
        },

        beforeUnmount() {
            if (activeRequest) {
                activeRequest.abort();
            }
        },

    }).mount(element);

}