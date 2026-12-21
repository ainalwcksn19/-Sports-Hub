<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Customer;
use App\Models\Field;
use App\Models\Equipment;
use App\Models\Reservation;
use App\Services\ReservationScheduleService;
use App\Services\EquipmentStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Customer $customer;

    private Field $field;

    private Equipment $equipment;

    private string $date;

    // Menyiapkan data untuk pengujian integrasi
    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->customer = Customer::create([
            'nama' => 'Pelanggan Test',
            'no_hp' => '081234567890',
            'email' => 'pelanggan@example.com',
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

    // Menyiapkan data reservasi
    private function reservationData(
        array $attributes = []
    ): array {

        return array_merge([
            'customer_id' => $this->customer->id,
            'field_id' => $this->field->id,
            'tanggal' => $this->date,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'status' => 'dipesan',
        ], $attributes);
    }

    // Membuat reservasi untuk kebutuhan pengujian
    private function createReservation(
        array $attributes = []
    ): Reservation {

        return Reservation::create(
            $this->reservationData(
                array_merge([
                    'sumber' => 'offline',
                    'total_biaya' => 100000,
                ], $attributes)
            )
        );
    }

    // Memastikan jadwal berurutan tidak dianggap bertabrakan
    public function test_adjacent_reservation_is_allowed(): void
    {
        $this->createReservation([
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '10:00:00',
        ]);

        $response = $this->actingAs($this->admin)
            ->post(
                route('admin.reservations.store'),
                $this->reservationData([
                    'jam_mulai' => '10:00',
                    'jam_selesai' => '11:00',
                ])
            );

        $response->assertRedirect(
            route('admin.reservations.index')
        );

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('reservations', 2);
    }

    // Memastikan reservasi aktif tetap memblokir jadwal
    public function test_overlapping_reservation_is_rejected(): void
    {
        $this->createReservation();

        $this->actingAs($this->admin)
            ->post(
                route('admin.reservations.store'),
                $this->reservationData()
            )
            ->assertSessionHasErrors('jam_mulai');

        $this->assertDatabaseCount('reservations', 1);
    }

    // Memastikan pembayaran yang belum kedaluwarsa menahan jadwal
    public function test_pending_payment_blocks_schedule(): void
    {
        $this->createReservation([
            'sumber' => 'online',
            'status' => 'menunggu_pembayaran',
            'batas_pembayaran' => now()->addMinutes(15),
        ]);

        $schedule = app(
            ReservationScheduleService::class
        );

        $reservations = $schedule->reservationsForDate(
            $this->field,
            $this->date
        );

        $this->assertTrue(
            $schedule->isOccupied(
                $reservations,
                '09:00',
                '10:00'
            )
        );
    }

    // Memastikan batas pembayaran yang lewat membebaskan jadwal
    public function test_expired_payment_releases_schedule(): void
    {
        $reservation = $this->createReservation([
            'sumber' => 'online',
            'status' => 'menunggu_pembayaran',
            'batas_pembayaran' => now()->addMinutes(15),
        ]);

        $stock = app(EquipmentStockService::class);

        $stock->reserve($reservation, [
            $this->equipment->id => 8,
        ]);

        $reservation->update([
            'batas_pembayaran' => now()->subMinute(),
        ]);

        $schedule = app(
            ReservationScheduleService::class
        );

        $reservations = $schedule->reservationsForDate(
            $this->field,
            $this->date
        );

        $this->assertFalse(
            $schedule->isOccupied(
                $reservations,
                '09:00',
                '10:00'
            )
        );

        // Peralatan juga harus tersedia kembali
        $this->assertEquals(
            10,
            $stock->availableFor(
                $this->equipment,
                $this->date,
                '09:00',
                '10:00'
            )
        );
    }

    // Memastikan admin tidak mengurangi stok di bawah pemesanan aktif
    public function test_stock_cannot_be_reduced_below_reservations(): void
    {
        $reservation = $this->createReservation();

        app(EquipmentStockService::class)->reserve(
            $reservation,
            [$this->equipment->id => 8]
        );

        $this->actingAs($this->admin)
            ->put(
                route(
                    'admin.equipments.update',
                    $this->equipment
                ),
                [
                    'nama' => $this->equipment->nama,
                    'kategori' => 'Raket',
                    'stok' => 5,
                    'tarif' => 10000,
                    'kondisi' => 'baik',
                ]
            )
            ->assertSessionHasErrors('stok');

        $this->assertEquals(
            10,
            $this->equipment->fresh()->stok
        );
    }

    // Memastikan reservasi masa depan belum dapat diselesaikan
    public function test_future_reservation_cannot_be_completed(): void
    {
        $this->actingAs($this->admin)
            ->post(
                route('admin.reservations.store'),
                $this->reservationData([
                    'status' => 'selesai',
                ])
            )
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('reservations', 0);
    }

    // Memastikan reservasi batal tidak dapat diaktifkan kembali
    public function test_cancelled_reservation_cannot_be_reopened(): void
    {
        $reservation = $this->createReservation([
            'status' => 'batal',
        ]);

        $this->actingAs($this->admin)
            ->put(
                route(
                    'admin.reservations.update',
                    $reservation
                ),
                $this->reservationData()
            )
            ->assertSessionHasErrors('status');

        $this->assertEquals(
            'batal',
            $reservation->fresh()->status
        );
    }

    // Memastikan perubahan jadwal dibatalkan jika stok tidak cukup
    public function test_failed_reschedule_preserves_previous_data(): void
    {
        $otherField = Field::create([
            'nama' => 'Lapangan B',
            'jenis' => 'Badminton',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
        ]);

        $first = $this->createReservation();

        $second = $this->createReservation([
            'field_id' => $otherField->id,
            'jam_mulai' => '13:00',
            'jam_selesai' => '14:00',
            'total_biaya' => 150000,
        ]);

        $stock = app(EquipmentStockService::class);

        $stock->reserve($first, [
            $this->equipment->id => 8,
        ]);

        $stock->reserve($second, [
            $this->equipment->id => 5,
        ]);

        $this->actingAs($this->admin)
            ->put(
                route(
                    'admin.reservations.update',
                    $second
                ),
                $this->reservationData([
                    'field_id' => $otherField->id,
                    'equipment' => [
                        $this->equipment->id => 5,
                    ],
                ])
            )
            ->assertSessionHasErrors(
                'equipment.' . $this->equipment->id
            );

        // Jadwal dan peralatan sebelumnya tetap tersimpan
        $this->assertEquals(
            '13:00',
            substr($second->fresh()->jam_mulai, 0, 5)
        );

        $this->assertDatabaseHas(
            'equipment_reservation',
            [
                'reservation_id' => $second->id,
                'equipment_id' => $this->equipment->id,
                'jumlah' => 5,
            ]
        );
    }
}
