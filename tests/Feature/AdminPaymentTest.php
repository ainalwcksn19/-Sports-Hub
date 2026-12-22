<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Customer;
use App\Models\Field;
use App\Models\Reservation;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $customerUser;

    private Customer $customer;

    private Field $field;

    // Menyiapkan akun dan data pengujian
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Mencegah pengujian mengakses API pembayaran sebenarnya
        Http::preventStrayRequests();

        config([
            'midtrans.server_key' => 'test-server-key',
            'midtrans.client_key' => 'test-client-key',
            'midtrans.signature_secret_key' => 'test-secret-key',
            'midtrans.is_production' => false,
        ]);

        // Membuat akun admin
        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        // Membuat akun pelanggan
        $this->customerUser = User::factory()->create([
            'role' => 'pelanggan',
        ]);

        $this->customer = Customer::create([
            'user_id' => $this->customerUser->id,
            'nama' => 'Pelanggan Pengujian',
            'email' => $this->customerUser->email,
            'no_hp' => '081234567890',
            'tipe' => 'umum',
        ]);

        // Membuat lapangan
        $this->field = Field::create([
            'nama' => 'Lapangan Badminton A',
            'jenis' => 'Badminton',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
        ]);
    }

    // Membuat pembayaran beserta reservasinya
    private function createPayment(
        array $attributes = []
    ): Payment {

        $reservation = Reservation::create([
            'customer_id' => $this->customer->id,
            'field_id' => $this->field->id,
            'tanggal' => now(config('fields.timezone'))
                ->addDay()
                ->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'total_biaya' => 200000,
            'sumber' => 'online',
            'status' => 'menunggu_pembayaran',
            'batas_pembayaran' => now()->addMinutes(15),
        ]);

        return $reservation->payment()->create(
            array_merge([
                'provider' => 'midtrans',
                'order_id' => 'SH-TEST-' . $reservation->id,
                'jumlah' => 200000,
                'status' => 'menunggu',
                'snap_token' => 'private-test-snap-token',
                'page_expires_at' => now()->addMinutes(15),
            ], $attributes)
        );
    }

    // Menguji akses pengguna yang belum login
    public function test_guest_cannot_access_admin_payments(): void
    {
        $this->get(route('admin.payments.index'))
            ->assertRedirect(route('login'));
    }

    // Menguji pembatasan akses pelanggan
    public function test_customer_cannot_access_admin_payments(): void
    {
        $payment = $this->createPayment();

        $this->actingAs($this->customerUser)
            ->get(route('admin.payments.index'))
            ->assertForbidden();

        $this->get(route('admin.payments.show', $payment))
            ->assertForbidden();

        $this->post(route('admin.payments.check', $payment))
            ->assertForbidden();
    }

    // Menguji halaman daftar pembayaran
    public function test_admin_can_view_payments(): void
    {
        $payment = $this->createPayment();

        $this->actingAs($this->admin)
            ->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee($payment->order_id)
            ->assertSee('Pelanggan Pengujian')
            ->assertSee('Lapangan Badminton A');
    }

    // Menguji pencarian dan filter status pembayaran
    public function test_admin_can_search_and_filter_payments(): void
    {
        $first = $this->createPayment([
            'order_id' => 'SH-TEST-ALPHA',
            'status' => 'lunas',
        ]);

        $second = $this->createPayment([
            'order_id' => 'SH-TEST-BETA',
            'status' => 'menunggu',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.payments.index', [
                'search' => 'ALPHA',
            ]))
            ->assertOk()
            ->assertSee($first->order_id)
            ->assertDontSee($second->order_id);

        $this->get(route('admin.payments.index', [
            'status' => 'menunggu',
        ]))
            ->assertOk()
            ->assertSee($second->order_id)
            ->assertDontSee($first->order_id);
    }

    // Menguji filter tanggal transaksi berdasarkan WIB
    public function test_admin_can_filter_payment_date_in_wib(): void
    {
        $first = $this->createPayment();

        $first->forceFill([
            'created_at' => '2026-12-20 18:00:00',
        ])->save();

        $second = $this->createPayment();

        $second->forceFill([
            'created_at' => '2026-12-20 15:00:00',
        ])->save();

        // Pukul 18.00 UTC adalah pukul 01.00 WIB hari berikutnya
        $this->actingAs($this->admin)
            ->get(route('admin.payments.index', [
                'tanggal' => '2026-12-21',
            ]))
            ->assertOk()
            ->assertSee($first->order_id)
            ->assertDontSee($second->order_id);
    }

    // Menguji halaman detail dan kerahasiaan token
    public function test_admin_can_view_payment_detail(): void
    {
        $payment = $this->createPayment();

        $this->actingAs($this->admin)
            ->get(route('admin.payments.show', $payment))
            ->assertOk()
            ->assertSee('Detail Pembayaran')
            ->assertSee($payment->order_id)
            ->assertDontSee($payment->snap_token);
    }

    // Menguji sinkronisasi pembayaran melalui Midtrans
    public function test_admin_can_sync_payment_status(): void
    {
        $payment = $this->createPayment();

        // Membentuk simulasi respons Midtrans
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'
                . $payment->order_id . '/status'
            => Http::response([
                'order_id' => $payment->order_id,
                'status_code' => '200',
                'gross_amount' => '200000.00',
                'transaction_id' => 'test-transaction',
                'transaction_status' => 'settlement',
                'payment_type' => 'qris',
                'fraud_status' => 'accept',
                'currency' => 'IDR',
            ], 200),
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.payments.check', $payment))
            ->assertRedirect(
                route('admin.payments.show', $payment)
            )
            ->assertSessionHas('info');

        // Memastikan status pembayaran berubah menjadi lunas
        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'lunas',
        ]);

        // Memastikan status reservasi berubah menjadi dipesan
        $this->assertDatabaseHas('reservations', [
            'id' => $payment->reservation_id,
            'status' => 'dipesan',
        ]);

        Http::assertSentCount(1);
    }

    // Menguji pembayaran yang memerlukan peninjauan
    public function test_review_payment_cannot_be_synced_automatically(): void
    {
        $payment = $this->createPayment([
            'status' => 'perlu_tinjau',
            'review_reason' => 'Nominal pembayaran tidak sesuai.',
        ]);

        Http::fake();

        $this->actingAs($this->admin)
            ->get(route('admin.payments.show', $payment))
            ->assertOk()
            ->assertSee('Nominal pembayaran tidak sesuai.');

        $this->post(route('admin.payments.check', $payment))
            ->assertRedirect(
                route('admin.payments.show', $payment)
            )
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'perlu_tinjau',
        ]);

        Http::assertNothingSent();
    }

    // Menguji kegagalan koneksi ke server pembayaran
    public function test_gateway_error_does_not_change_payment_status(): void
    {
        $payment = $this->createPayment();

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'
                . $payment->order_id . '/status'
            => Http::response([], 500),
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.payments.check', $payment))
            ->assertRedirect(
                route('admin.payments.show', $payment)
            )
            ->assertSessionHas('error');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'menunggu',
        ]);

        $this->assertDatabaseHas('reservations', [
            'id' => $payment->reservation_id,
            'status' => 'menunggu_pembayaran',
        ]);
    }
}
