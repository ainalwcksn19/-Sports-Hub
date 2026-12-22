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

class CustomerReservationTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Customer $customer;

    private Field $field;

    // Menyiapkan konfigurasi dan data pengujian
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

        $this->field = Field::create([
            'nama' => 'Lapangan Badminton A',
            'jenis' => 'Badminton',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
        ]);
    }

    // Membuat reservasi untuk kebutuhan pengujian
    private function createReservation(
        array $attributes = []
    ): Reservation {

        return Reservation::create(
            array_merge([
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
            ], $attributes)
        );
    }

    // Membuat pelanggan lain untuk menguji keamanan akses
    private function createOtherCustomer(): Customer
    {
        $user = User::factory()->create([
            'role' => 'pelanggan',
        ]);

        return Customer::create([
            'user_id' => $user->id,
            'nama' => $user->name,
            'email' => $user->email,
            'no_hp' => '089876543210',
            'tipe' => 'umum',
        ]);
    }

    // Membuat transaksi pembayaran untuk reservasi
    private function createPayment(
        Reservation $reservation,
        array $attributes = []
    ): Payment {

        return $reservation->payment()->create(
            array_merge([
                'provider' => 'midtrans',
                'order_id' => 'SH-TEST-' . $reservation->id,
                'jumlah' => 200000,
                'status' => 'menunggu',
                'snap_token' => 'test-token',
                'page_expires_at' => now()->addMinutes(15),
            ], $attributes)
        );
    }

    // Membentuk simulasi respons status Midtrans
    private function gatewayStatus(
        Payment $payment,
        string $status = 'pending'
    ): array {

        return [
            'order_id' => $payment->order_id,
            'gross_amount' => '200000.00',
            'transaction_id' => 'test-transaction',
            'transaction_status' => $status,
            'payment_type' => 'bank_transfer',
            'status_code' => $status === 'settlement'
                ? '200'
                : '201',
            'fraud_status' => 'accept',
            'currency' => 'IDR',
        ];
    }

    // Membentuk alamat API status pembayaran
    private function statusUrl(Payment $payment): string
    {
        return 'https://api.sandbox.midtrans.com/v2/'
            . $payment->order_id . '/status';
    }

    // Membentuk alamat API pembatalan pembayaran
    private function cancelUrl(Payment $payment): string
    {
        return 'https://api.sandbox.midtrans.com/v2/'
            . $payment->order_id . '/cancel';
    }

    // Membentuk alamat API pembatalan sesi Snap
    private function snapCancelUrl(Payment $payment): string
    {
        return 'https://app.sandbox.midtrans.com/snap/v1/transactions/'
            . $payment->snap_token . '/cancel';
    }

    // Menguji akses halaman Reservasi Saya
    public function test_guest_and_admin_cannot_access_customer_history(): void
    {
        $this->get(route('reservations.index'))
            ->assertRedirect(route('login'));

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get(route('reservations.index'))
            ->assertForbidden();
    }

    // Menguji pelanggan hanya melihat reservasi miliknya sendiri
    public function test_customer_can_only_view_own_reservations(): void
    {
        $online = $this->createReservation();

        $offline = $this->createReservation([
            'sumber' => 'offline',
            'status' => 'dipesan',
            'batas_pembayaran' => null,
        ]);

        $otherCustomer = $this->createOtherCustomer();

        $this->createReservation([
            'customer_id' => $otherCustomer->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('reservations.index'))
            ->assertOk()
            ->assertViewIs('reservations.index')
            ->assertViewHas('reservations', function ($reservations) use (
                $online,
                $offline
            ) {

                return $reservations->total() === 2

                    && $reservations->getCollection()
                    ->pluck('id')
                    ->all() === [$offline->id, $online->id];
            });
    }

    // Menguji pencarian nama lapangan, nomor, dan filter status
    public function test_customer_can_search_and_filter_reservations(): void
    {
        $first = $this->createReservation();

        $otherField = Field::create([
            'nama' => 'Lapangan Futsal B',
            'jenis' => 'Futsal',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
        ]);

        $second = $this->createReservation([
            'field_id' => $otherField->id,
            'status' => 'dipesan',
        ]);

        $this->actingAs($this->user)
            ->get(route('reservations.index', [
                'search' => 'Futsal',
            ]))
            ->assertOk()
            ->assertViewHas(
                'reservations',
                fn($data) =>
                $data->getCollection()->pluck('id')->all()
                    === [$second->id]
            );

        $this->get(route('reservations.index', [
            'search' => '#' . $first->id,
        ]))
            ->assertOk()
            ->assertViewHas(
                'reservations',
                fn($data) =>
                $data->getCollection()->pluck('id')->all()
                    === [$first->id]
            );

        $this->get(route('reservations.index', [
            'status' => 'dipesan',
        ]))
            ->assertOk()
            ->assertViewHas(
                'reservations',
                fn($data) =>
                $data->getCollection()->pluck('id')->all()
                    === [$second->id]
            );

        // Reservasi yang melewati batas waktu masuk filter kedaluwarsa
        $first->update([
            'batas_pembayaran' => now()->subMinute(),
        ]);

        $this->get(route('reservations.index', [
            'status' => 'kedaluwarsa',
        ]))
            ->assertOk()
            ->assertViewHas(
                'reservations',
                fn($data) =>
                $data->getCollection()->pluck('id')->all()
                    === [$first->id]
            );
    }

    // Menguji detail reservasi offline dapat dilihat tanpa pembayaran online
    public function test_customer_can_view_own_offline_reservation(): void
    {
        $reservation = $this->createReservation([
            'sumber' => 'offline',
            'status' => 'dipesan',
            'batas_pembayaran' => null,
        ]);

        $this->actingAs($this->user)
            ->get(route('booking.show', $reservation))
            ->assertOk()
            ->assertSee('Reservasi ini dibuat secara offline.')
            ->assertDontSee('Bayar Sekarang')
            ->assertDontSee('Batalkan Reservasi');
    }

    // Menguji keamanan pembatalan reservasi
    public function test_customer_cannot_cancel_other_or_offline_reservation(): void
    {
        $otherCustomer = $this->createOtherCustomer();

        $other = $this->createReservation([
            'customer_id' => $otherCustomer->id,
        ]);

        $offline = $this->createReservation([
            'sumber' => 'offline',
            'status' => 'dipesan',
            'batas_pembayaran' => null,
        ]);

        $this->actingAs($this->user)
            ->post(route('reservations.cancel', $other))
            ->assertNotFound();

        $this->post(route('reservations.cancel', $offline))
            ->assertNotFound();

        Http::assertNothingSent();
    }

    // Menguji pembatalan reservasi tanpa transaksi pembayaran
    public function test_cancelling_unpaid_reservation_releases_equipment(): void
    {
        $reservation = $this->createReservation();

        $equipment = Equipment::create([
            'nama' => 'Raket Badminton',
            'kategori' => 'Raket',
            'stok' => 10,
            'tarif' => 10000,
            'kondisi' => 'baik',
        ]);

        $stock = app(EquipmentStockService::class);

        $stock->reserve($reservation, [
            $equipment->id => 2,
        ]);

        $this->actingAs($this->user)
            ->post(route('reservations.cancel', $reservation))
            ->assertRedirect(route('booking.show', $reservation))
            ->assertSessionHas('success');

        $this->assertEquals(
            'batal',
            $reservation->fresh()->status
        );

        // Memastikan jadwal tidak lagi diblokir
        $this->assertFalse(
            Reservation::query()
                ->blocking()
                ->whereKey($reservation->id)
                ->exists()
        );

        // Memastikan peralatan tersedia kembali pada jadwal tersebut
        $this->assertEquals(
            10,
            $stock->availableFor(
                $equipment,
                $reservation->tanggal->format('Y-m-d'),
                '09:00',
                '11:00'
            )
        );

        $this->assertEquals(10, $equipment->fresh()->stok);

        Http::assertNothingSent();
    }

    // Menguji pembatalan transaksi Midtrans yang masih pending
    public function test_pending_payment_can_be_cancelled(): void
    {
        $reservation = $this->createReservation();

        $payment = $this->createPayment($reservation);

        Http::fake([
            $this->statusUrl($payment)
            => Http::sequence()
                ->push(
                    $this->gatewayStatus($payment, 'pending'),
                    200
                )
                ->push(
                    $this->gatewayStatus($payment, 'cancel'),
                    200
                ),

            $this->cancelUrl($payment)
            => Http::response([
                'status_code' => '200',
            ], 200),
        ]);

        $this->actingAs($this->user)
            ->post(route('reservations.cancel', $reservation))
            ->assertSessionHas('success');

        $this->assertEquals(
            'batal',
            $reservation->fresh()->status
        );

        $this->assertEquals(
            'gagal',
            $payment->fresh()->status
        );

        Http::assertSent(
            fn($request) =>
            $request->url() === $this->cancelUrl($payment)
                && $request->method() === 'POST'
        );
    }

    // Menguji pembatalan sesi Snap sebelum memilih metode pembayaran
    public function test_unused_snap_session_can_be_cancelled(): void
    {
        $reservation = $this->createReservation();

        $payment = $this->createPayment($reservation);

        Http::fake([
            $this->statusUrl($payment)
            => Http::response([
                'status_code' => '404',
            ], 404),

            $this->snapCancelUrl($payment)
            => Http::response([
                'canceled_at' => now()->toIso8601String(),
            ], 200),
        ]);

        $this->actingAs($this->user)
            ->post(route('reservations.cancel', $reservation))
            ->assertSessionHas('success');

        $this->assertEquals(
            'batal',
            $reservation->fresh()->status
        );

        $this->assertEquals(
            'snap_cancelled',
            $payment->fresh()->gateway_status
        );
    }

    // Menguji jadwal tetap diblokir jika pembatalan sesi belum pasti
    public function test_unconfirmed_snap_cancellation_holds_schedule(): void
    {
        $reservation = $this->createReservation();

        $payment = $this->createPayment($reservation);

        Http::fake([
            $this->statusUrl($payment)
            => Http::response([
                'status_code' => '404',
            ], 404),

            $this->snapCancelUrl($payment)
            => Http::response([
                'error_messages' => ['token not found'],
            ], 404),
        ]);

        $this->actingAs($this->user)
            ->post(route('reservations.cancel', $reservation))
            ->assertSessionHas('warning');

        $this->assertEquals(
            'menunggu_pembayaran',
            $reservation->fresh()->status
        );

        $this->assertEquals(
            'menunggu',
            $payment->fresh()->status
        );

        $this->assertTrue(
            Reservation::query()
                ->blocking()
                ->whereKey($reservation->id)
                ->exists()
        );
    }

    // Menguji pembayaran yang ternyata sudah berhasil
    public function test_successful_payment_is_not_cancelled(): void
    {
        $reservation = $this->createReservation();

        $payment = $this->createPayment($reservation);

        Http::fake([
            $this->statusUrl($payment)
            => Http::response(
                $this->gatewayStatus($payment, 'settlement'),
                200
            ),
        ]);

        $this->actingAs($this->user)
            ->post(route('reservations.cancel', $reservation))
            ->assertSessionHas('info');

        $this->assertEquals(
            'dipesan',
            $reservation->fresh()->status
        );

        $this->assertEquals(
            'lunas',
            $payment->fresh()->status
        );

        Http::assertNotSent(
            fn($request) =>
            $request->url() === $this->cancelUrl($payment)
        );
    }

    // Menguji penolakan pembatalan reservasi yang telah lunas
    public function test_paid_reservation_cannot_be_cancelled(): void
    {
        $reservation = $this->createReservation([
            'status' => 'dipesan',
        ]);

        $this->createPayment($reservation, [
            'status' => 'lunas',
            'paid_at' => now(),
        ]);

        $this->actingAs($this->user)
            ->post(route('reservations.cancel', $reservation))
            ->assertSessionHas('error');

        $this->assertEquals(
            'dipesan',
            $reservation->fresh()->status
        );

        Http::assertNothingSent();
    }

    // Menguji kegagalan pembatalan transaksi dari API Midtrans
    public function test_failed_gateway_cancellation_holds_schedule(): void
    {
        $reservation = $this->createReservation();

        $payment = $this->createPayment($reservation);

        Http::fake([
            $this->statusUrl($payment)
            => Http::response(
                $this->gatewayStatus($payment, 'pending'),
                200
            ),

            $this->cancelUrl($payment)
            => Http::response([
                'status_code' => '403',
            ], 403),
        ]);

        $this->actingAs($this->user)
            ->post(route('reservations.cancel', $reservation))
            ->assertSessionHas('warning');

        $this->assertEquals(
            'menunggu_pembayaran',
            $reservation->fresh()->status
        );

        $this->assertTrue(
            Reservation::query()
                ->blocking()
                ->whereKey($reservation->id)
                ->exists()
        );
    }

    // Menguji perbedaan label pembayaran gagal dan dibatalkan
    public function test_payment_labels_distinguish_cancelled_and_failed(): void
    {
        // Menyiapkan reservasi yang pembayarannya dibatalkan
        $cancelled = $this->createReservation([
            'status' => 'batal',
        ]);

        $this->createPayment($cancelled, [
            'status' => 'gagal',
            'gateway_status' => 'cancel',
        ]);

        // Menyiapkan reservasi dengan pembayaran gagal
        $failed = $this->createReservation([
            'status' => 'kedaluwarsa',
        ]);

        $this->createPayment($failed, [
            'status' => 'gagal',
            'gateway_status' => 'deny',
        ]);

        // Memeriksa label pembayaran yang dibatalkan
        $this->actingAs($this->user)
            ->get(route('reservations.index', [
                'search' => '#' . $cancelled->id,
            ]))
            ->assertOk()
            ->assertSee('Dibatalkan')
            ->assertDontSee('Tidak Berhasil');

        // Memeriksa label pembayaran yang gagal
        $this->get(route('reservations.index', [
            'search' => '#' . $failed->id,
        ]))
            ->assertOk()
            ->assertSee('Tidak Berhasil')
            ->assertDontSee('Dibatalkan');

        Http::assertNothingSent();
    }
}
