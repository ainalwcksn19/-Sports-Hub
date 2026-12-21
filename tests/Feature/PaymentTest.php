<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Customer;
use App\Models\Field;
use App\Models\Equipment;
use App\Models\Reservation;
use App\Models\Payment;
use App\Services\EquipmentStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Customer $customer;

    private Reservation $reservation;

    // Menyiapkan konfigurasi dan data pengujian
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Mencegah pengujian menghubungi API Midtrans yang sebenarnya
        Http::preventStrayRequests();

        // Menyiapkan konfigurasi Midtrans untuk pengujian
        config([
            'midtrans.server_key' => 'test-server-key',
            'midtrans.client_key' => 'test-client-key',
            'midtrans.signature_secret_key' => 'test-signature-secret-key',
            'midtrans.is_production' => false,
        ]);

        $this->user = User::factory()->create([
            'role' => 'pelanggan',
        ]);

        $this->customer = Customer::create([
            'user_id' => $this->user->id,
            'nama' => $this->user->name,
            'email' => $this->user->email,
            'no_hp' => '081234567890',
            'tipe' => 'umum',
        ]);

        $field = Field::create([
            'nama' => 'Lapangan A',
            'jenis' => 'Badminton',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
        ]);

        $this->reservation = Reservation::create([
            'customer_id' => $this->customer->id,
            'field_id' => $field->id,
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
    }

    // Membuat data pembayaran untuk pengujian
    private function createPayment(
        array $attributes = []
    ): Payment {

        return $this->reservation->payment()->create(
            array_merge([
                'provider' => 'midtrans',
                'order_id' => 'SH-TEST-' . $this->reservation->id,
                'jumlah' => 200000,
                'status' => 'menunggu',
                'snap_token' => 'test-token',
                'page_expires_at' => now()->addMinutes(15),
            ], $attributes)
        );
    }

    // Membuat simulasi respons status dari Midtrans
    private function gatewayStatus(
        Payment $payment,
        array $attributes = []
    ): array {

        return array_merge([
            'order_id' => $payment->order_id,
            'status_code' => '200',
            'gross_amount' => '200000.00',
            'transaction_id' => 'test-transaction',
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'fraud_status' => 'accept',
            'currency' => 'IDR',
        ], $attributes);
    }

    // Membuat notifikasi dengan signature pembayaran
    private function notification(array $data): array
    {
        $data['signature_key'] = hash(
            'sha512',
            $data['order_id']
                . $data['status_code']
                . $data['gross_amount']
                . config('midtrans.signature_secret_key')
        );

        return $data;
    }

    // Membentuk URL pemeriksaan status transaksi
    private function statusUrl(Payment $payment): string
    {
        return 'https://api.sandbox.midtrans.com/v2/'
            . $payment->order_id
            . '/status';
    }

    // Menguji pembuatan token dan penggunaan kembali token
    public function test_customer_can_create_and_reuse_snap_token(): void
    {
        // Membuat simulasi respons dari API Midtrans
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions'
            => Http::response([
                'token' => 'test-snap-token',
            ], 201),
        ]);

        // Mengambil URL pembayaran reservasi
        $url = route('booking.pay', $this->reservation);

        // Menguji pembuatan Snap Token
        $this->actingAs($this->user)
            ->postJson($url)
            ->assertOk()
            ->assertJsonPath('snap_token', 'test-snap-token');

        // Memastikan token sebelumnya digunakan kembali
        $this->postJson($url)
            ->assertOk()
            ->assertJsonPath('snap_token', 'test-snap-token');

        // Memastikan hanya ada satu data pembayaran
        $this->assertDatabaseCount('payments', 1);

        // Memeriksa kesesuaian data pembayaran pada database
        $this->assertDatabaseHas('payments', [
            'reservation_id' => $this->reservation->id,
            'jumlah' => 200000,
            'status' => 'menunggu',
        ]);

        // Memastikan nominal transaksi sesuai dengan biaya reservasi
        Http::assertSent(function ($request) {
            return $request['transaction_details']['gross_amount']
                === 200000;
        });

        // Memastikan API Midtrans hanya dipanggil satu kali
        Http::assertSentCount(1);
    }

    // Menguji notifikasi pembayaran berhasil
    public function test_valid_notification_confirms_reservation(): void
    {
        $payment = $this->createPayment();

        $data = $this->gatewayStatus($payment);

        Http::fake([
            $this->statusUrl($payment)
            => Http::response($data, 200),
        ]);

        $notification = $this->notification($data);

        $this->postJson(
            route('midtrans.notification'),
            $notification
        )->assertOk();

        // Notifikasi yang sama tidak boleh memproses pembayaran dua kali
        $this->postJson(
            route('midtrans.notification'),
            $notification
        )->assertOk();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'lunas',
        ]);

        $this->assertDatabaseHas('reservations', [
            'id' => $this->reservation->id,
            'status' => 'dipesan',
        ]);
    }

    // Menguji penolakan notifikasi dengan signature tidak valid
    public function test_invalid_signature_is_rejected(): void
    {
        $payment = $this->createPayment();

        $data = $this->notification(
            $this->gatewayStatus($payment)
        );

        $data['signature_key'] = str_repeat('0', 128);

        $this->postJson(
            route('midtrans.notification'),
            $data
        )->assertForbidden();

        $this->assertEquals(
            'menunggu',
            $payment->fresh()->status
        );

        Http::assertNothingSent();
    }

    // Menguji ketidaksesuaian nominal pembayaran
    public function test_incorrect_payment_amount_requires_review(): void
    {
        $payment = $this->createPayment();

        $data = $this->gatewayStatus($payment, [
            'gross_amount' => '1000.00',
        ]);

        Http::fake([
            $this->statusUrl($payment)
            => Http::response($data, 200),
        ]);

        $this->postJson(
            route('midtrans.notification'),
            $this->notification($data)
        )->assertOk();

        $this->assertEquals(
            'perlu_tinjau',
            $payment->fresh()->status
        );

        $this->assertEquals(
            'menunggu_pembayaran',
            $this->reservation->fresh()->status
        );
    }

    // Menguji pelanggan tidak dapat membayar reservasi milik orang lain
    public function test_customer_cannot_pay_another_customers_booking(): void
    {
        $otherUser = User::factory()->create([
            'role' => 'pelanggan',
        ]);

        Customer::create([
            'user_id' => $otherUser->id,
            'nama' => $otherUser->name,
            'email' => $otherUser->email,
            'no_hp' => '089876543210',
            'tipe' => 'umum',
        ]);

        $this->actingAs($otherUser)
            ->postJson(
                route('booking.pay', $this->reservation)
            )
            ->assertNotFound();

        Http::assertNothingSent();
    }

    // Menguji reservasi kedaluwarsa tanpa transaksi Midtrans
    public function test_unpaid_reservation_releases_equipment(): void
    {
        $equipment = Equipment::create([
            'nama' => 'Raket Badminton',
            'kategori' => 'Raket',
            'stok' => 10,
            'tarif' => 10000,
            'kondisi' => 'baik',
        ]);

        $stock = app(EquipmentStockService::class);

        $stock->reserve($this->reservation, [
            $equipment->id => 2,
        ]);

        $this->reservation->update([
            'batas_pembayaran' => now()->subMinute(),
        ]);

        $this->artisan('reservations:expire')
            ->assertExitCode(0);

        $this->assertEquals(
            'kedaluwarsa',
            $this->reservation->fresh()->status
        );

        $available = $stock->availableFor(
            $equipment,
            $this->reservation->tanggal->format('Y-m-d'),
            '09:00',
            '11:00'
        );

        $this->assertEquals(10, $available);
    }

    // Menguji penghentian transaksi yang melewati batas pembayaran
    public function test_expired_pending_payment_releases_reservation(): void
    {
        $this->reservation->update([
            'batas_pembayaran' => now()->subMinute(),
        ]);

        $payment = $this->createPayment();

        $pending = $this->gatewayStatus($payment, [
            'status_code' => '201',
            'transaction_status' => 'pending',
        ]);

        $expired = $this->gatewayStatus($payment, [
            'status_code' => '407',
            'transaction_status' => 'expire',
        ]);

        Http::fake([
            $this->statusUrl($payment)
            => Http::sequence()
                ->push($pending, 200)
                ->push($expired, 200),

            'https://api.sandbox.midtrans.com/v2/'
                . $payment->order_id
                . '/expire'
            => Http::response([
                'status_code' => '200',
            ], 200),
        ]);

        $this->artisan('reservations:expire')
            ->assertExitCode(0);

        $this->assertEquals(
            'kedaluwarsa',
            $payment->fresh()->status
        );

        $this->assertEquals(
            'kedaluwarsa',
            $this->reservation->fresh()->status
        );
    }

    // Menguji jadwal tetap ditahan saat transaksi belum dapat dipastikan
    public function test_unconfirmed_payment_temporarily_holds_schedule(): void
    {
        $this->reservation->update([
            'batas_pembayaran' => now()->subMinute(),
        ]);

        $payment = $this->createPayment([
            'page_expires_at' => now()->addMinute(),
        ]);

        Http::fake([
            $this->statusUrl($payment)
            => Http::response([
                'status_code' => '404',
            ], 404),
        ]);

        $this->artisan('reservations:expire')
            ->assertExitCode(0);

        $this->assertTrue(
            Reservation::query()
                ->blocking()
                ->whereKey($this->reservation->id)
                ->exists()
        );

        $payment->update([
            'page_expires_at' => now()->subMinutes(3),
        ]);

        $this->artisan('reservations:expire')
            ->assertExitCode(0);

        $this->assertEquals(
            'kedaluwarsa',
            $this->reservation->fresh()->status
        );
    }

    // Menguji pembayaran yang berhasil setelah reservasi ditutup
    public function test_late_payment_requires_manual_review(): void
    {
        $this->reservation->update([
            'status' => 'kedaluwarsa',
            'batas_pembayaran' => now()->subMinute(),
        ]);

        $payment = $this->createPayment([
            'status' => 'kedaluwarsa',
        ]);

        $data = $this->gatewayStatus($payment);

        Http::fake([
            $this->statusUrl($payment)
            => Http::response($data, 200),
        ]);

        $this->postJson(
            route('midtrans.notification'),
            $this->notification($data)
        )->assertOk();

        $this->assertEquals(
            'perlu_tinjau',
            $payment->fresh()->status
        );

        $this->assertEquals(
            'kedaluwarsa',
            $this->reservation->fresh()->status
        );
    }

    // Menguji pembayaran lunas tidak kembali menjadi menunggu
    public function test_paid_status_is_not_downgraded_to_pending(): void
    {
        $this->reservation->update([
            'status' => 'dipesan',
        ]);

        $payment = $this->createPayment([
            'status' => 'lunas',
            'paid_at' => now(),
        ]);

        $data = $this->gatewayStatus($payment, [
            'status_code' => '201',
            'transaction_status' => 'pending',
        ]);

        Http::fake([
            $this->statusUrl($payment)
            => Http::response($data, 200),
        ]);

        $this->postJson(
            route('midtrans.notification'),
            $this->notification($data)
        )->assertOk();

        $this->assertEquals(
            'lunas',
            $payment->fresh()->status
        );

        $this->assertEquals(
            'dipesan',
            $this->reservation->fresh()->status
        );
    }
}
