<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Customer;
use App\Models\Field;
use App\Models\Equipment;
use App\Models\Reservation;
use App\Services\EquipmentStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Customer $customer;

    private Field $field;

    private Equipment $equipment;

    private string $date;

    // Menyiapkan data untuk pengujian booking
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->user = User::factory()->create([
            'role' => 'pelanggan',
            'password' => 'password123',
        ]);

        $this->customer = Customer::create([
            'user_id' => $this->user->id,
            'nama' => $this->user->name,
            'email' => $this->user->email,
            'no_hp' => '081234567890',
            'tipe' => 'umum',
        ]);

        $this->field = Field::create([
            'nama' => 'Lapangan A',
            'jenis' => 'Badminton',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
        ]);

        $this->equipment = Equipment::create([
            'nama' => 'Raket Badminton',
            'kategori' => 'Raket',
            'stok' => 10,
            'tarif' => 10000,
            'kondisi' => 'baik',
        ]);

        $this->date = now(
            config('fields.timezone')
        )->addDay()->toDateString();
    }

    // Menyiapkan data form booking
    private function bookingData(
        array $attributes = []
    ): array {

        return array_merge([
            'tanggal' => $this->date,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
        ], $attributes);
    }

    // Membuat data reservasi yang telah tersimpan
    private function createReservation(
        array $attributes = []
    ): Reservation {

        return Reservation::create(
            array_merge([
                'customer_id' => $this->customer->id,
                'field_id' => $this->field->id,
                'tanggal' => $this->date,
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'total_biaya' => 200000,
                'sumber' => 'online',
                'status' => 'menunggu_pembayaran',
                'batas_pembayaran' => now()->addMinutes(15),
            ], $attributes)
        );
    }

    // Menguji tamu diarahkan ke login sebelum booking
    public function test_guest_must_login_before_booking(): void
    {
        $url = route(
            'booking.create',
            array_merge([
                'field' => $this->field->id,
            ], $this->bookingData())
        );

        $this->get($url)
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended');

        $intended = session('url.intended');

        $this->post(route('login.post'), [
            'email' => $this->user->email,
            'password' => 'password123',
        ])
            ->assertRedirect($intended);
    }

    // Menguji admin tidak dapat melakukan booking online pelanggan
    public function test_admin_cannot_access_customer_booking(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->get(
                route(
                    'booking.create',
                    array_merge([
                        'field' => $this->field->id,
                    ], $this->bookingData())
                )
            )
            ->assertForbidden();

        $this->post(
            route('booking.store', $this->field),
            $this->bookingData()
        )->assertForbidden();
    }

    // Menguji pelanggan dapat membuka form booking
    public function test_customer_can_view_booking_form(): void
    {
        $this->actingAs($this->user)
            ->get(
                route(
                    'booking.create',
                    array_merge([
                        'field' => $this->field->id,
                    ], $this->bookingData())
                )
            )
            ->assertOk()
            ->assertViewIs('booking.create')
            ->assertSee('Raket Badminton')
            ->assertViewHas('fieldCost', 200000.0);
    }

    // Menguji booking dan perhitungan biaya dilakukan oleh server
    public function test_customer_can_create_booking_with_equipment(): void
    {
        $response = $this->actingAs($this->user)
            ->post(
                route('booking.store', $this->field),
                $this->bookingData([
                    'equipment' => [
                        $this->equipment->id => 2,
                    ],

                    // Data ini tidak boleh menentukan hasil perhitungan
                    'total_biaya' => 1,
                    'status' => 'dipesan',
                    'sumber' => 'offline',
                    'customer_id' => 999,
                ])
            );

        $response->assertSessionHasNoErrors();

        $reservation = Reservation::firstOrFail();

        $response->assertRedirect(
            route('booking.show', $reservation)
        );

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'customer_id' => $this->customer->id,
            'field_id' => $this->field->id,
            'status' => 'menunggu_pembayaran',
            'sumber' => 'online',
            'total_biaya' => 220000,
        ]);

        $this->assertNotNull(
            $reservation->batas_pembayaran
        );

        $this->assertTrue(
            $reservation->batas_pembayaran->between(
                now()->addMinutes(14),
                now()->addMinutes(16)
            )
        );

        $this->assertDatabaseHas('equipment_reservation', [
            'reservation_id' => $reservation->id,
            'equipment_id' => $this->equipment->id,
            'jumlah' => 2,
            'tarif' => 10000,
        ]);

        $this->assertEquals(
            10,
            $this->equipment->fresh()->stok
        );
    }

    // Menguji booking pada jadwal yang sudah terisi
    public function test_overlapping_booking_is_rejected(): void
    {
        $this->createReservation();

        $this->actingAs($this->user)
            ->post(
                route('booking.store', $this->field),
                $this->bookingData()
            )
            ->assertSessionHasErrors('jam_mulai');

        $this->assertDatabaseCount('reservations', 1);
    }

    // Menguji booking dibatalkan apabila stok peralatan tidak mencukupi
    public function test_insufficient_equipment_stock_rolls_back_booking(): void
    {
        $otherField = Field::create([
            'nama' => 'Lapangan B',
            'jenis' => 'Badminton',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
        ]);

        $existing = $this->createReservation([
            'field_id' => $otherField->id,
        ]);

        app(EquipmentStockService::class)->reserve(
            $existing,
            [$this->equipment->id => 8]
        );

        $this->actingAs($this->user)
            ->post(
                route('booking.store', $this->field),
                $this->bookingData([
                    'equipment' => [
                        $this->equipment->id => 3,
                    ],
                ])
            )
            ->assertSessionHasErrors(
                'equipment.' . $this->equipment->id
            );

        $this->assertDatabaseCount('reservations', 1);

        $this->assertDatabaseCount(
            'equipment_reservation',
            1
        );
    }

    // Menguji jadwal yang tidak mengikuti interval satu jam
    public function test_invalid_booking_hours_are_rejected(): void
    {
        $this->actingAs($this->user)
            ->post(
                route('booking.store', $this->field),
                $this->bookingData([
                    'jam_mulai' => '09:30',
                    'jam_selesai' => '10:30',
                ])
            )
            ->assertSessionHasErrors('jam_mulai');

        $this->assertDatabaseCount('reservations', 0);
    }

    // Menguji lapangan nonaktif tidak dapat dipesan
    public function test_inactive_field_cannot_be_booked(): void
    {
        $this->field->update([
            'status' => 'nonaktif',
        ]);

        $this->actingAs($this->user)
            ->post(
                route('booking.store', $this->field),
                $this->bookingData()
            )
            ->assertSessionHasErrors('field_id');

        $this->assertDatabaseCount('reservations', 0);
    }

    // Menguji reservasi yang terlalu dekat dengan jam mulai
    public function test_booking_requires_sufficient_payment_time(): void
    {
        $this->travelTo(
            \Carbon\Carbon::parse(
                '2030-01-01 08:50:00',
                'Asia/Jakarta'
            )
        );

        $this->actingAs($this->user)
            ->post(
                route('booking.store', $this->field),
                $this->bookingData([
                    'tanggal' => '2030-01-01',
                    'jam_mulai' => '09:00',
                    'jam_selesai' => '11:00',
                ])
            )
            ->assertSessionHasErrors('jam_mulai');

        $this->assertDatabaseCount('reservations', 0);

        $this->travelBack();
    }

    // Menguji pelanggan hanya dapat melihat booking miliknya
    public function test_customer_cannot_view_another_customers_booking(): void
    {
        $otherUser = User::factory()->create([
            'role' => 'pelanggan',
        ]);

        $otherCustomer = Customer::create([
            'user_id' => $otherUser->id,
            'nama' => $otherUser->name,
            'email' => $otherUser->email,
            'no_hp' => '089876543210',
            'tipe' => 'umum',
        ]);

        $reservation = $this->createReservation([
            'customer_id' => $otherCustomer->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('booking.show', $reservation))
            ->assertNotFound();
    }

    // Menguji booking yang melewati batas pembayaran
    public function test_expired_booking_releases_schedule(): void
    {
        $reservation = $this->createReservation([
            'batas_pembayaran' => now()->subMinute(),
        ]);

        $this->actingAs($this->user)
            ->get(route('booking.show', $reservation))
            ->assertOk()
            ->assertSee('Kedaluwarsa');

        $this->post(
            route('booking.store', $this->field),
            $this->bookingData()
        )->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reservations', 2);
    }
}
