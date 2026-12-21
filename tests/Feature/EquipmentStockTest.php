<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Equipment;
use App\Models\Field;
use App\Models\Reservation;
use App\Services\EquipmentStockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Tests\TestCase;

class EquipmentStockTest extends TestCase
{
    use RefreshDatabase;

    private Equipment $equipment;

    private Customer $customer;

    private EquipmentStockService $stock;

    // Menyiapkan data yang digunakan pada setiap pengujian
    protected function setUp(): void
    {
        parent::setUp();

        $this->stock = app(
            EquipmentStockService::class
        );

        $this->equipment = Equipment::create([
            'nama' => 'Raket Badminton',
            'kategori' => 'Raket',
            'stok' => 10,
            'tarif' => 10000,
            'kondisi' => 'baik',
        ]);

        $this->customer = Customer::create([
            'nama' => 'Pelanggan Test',
            'no_hp' => '081234567890',
            'email' => 'pelanggan@example.com',
            'tipe' => 'umum',
        ]);
    }

    // Membuat reservasi menggunakan lapangan yang berbeda
    private function makeReservation(
        string $start,
        string $end
    ): Reservation {

        $field = Field::create([
            'nama' => 'Lapangan ' . Str::uuid(),
            'jenis' => 'Badminton',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
        ]);

        return Reservation::create([
            'customer_id' => $this->customer->id,
            'field_id' => $field->id,
            'tanggal' => now(
                config('fields.timezone')
            )->addDay()->toDateString(),
            'jam_mulai' => $start,
            'jam_selesai' => $end,
            'total_biaya' => 100000,
            'sumber' => 'offline',
            'status' => 'dipesan',
        ]);
    }

    // Menguji penyewaan tidak mengurangi stok fisik
    public function test_reservation_does_not_reduce_physical_stock(): void
    {
        $reservation = $this->makeReservation(
            '09:00',
            '11:00'
        );

        $this->stock->reserve($reservation, [
            $this->equipment->id => 8,
        ]);

        $this->assertEquals(
            10,
            $this->equipment->fresh()->stok
        );

        $this->assertDatabaseHas(
            'equipment_reservation',
            [
                'reservation_id' => $reservation->id,
                'equipment_id' => $this->equipment->id,
                'jumlah' => 8,
            ]
        );
    }

    // Menguji peralatan dapat disewa pada jadwal berbeda
    public function test_equipment_can_be_reserved_at_different_times(): void
    {
        $first = $this->makeReservation(
            '09:00',
            '11:00'
        );

        $second = $this->makeReservation(
            '13:00',
            '15:00'
        );

        $this->stock->reserve($first, [
            $this->equipment->id => 8,
        ]);

        $this->stock->reserve($second, [
            $this->equipment->id => 5,
        ]);

        $this->assertDatabaseCount(
            'equipment_reservation',
            2
        );

        $this->assertEquals(
            10,
            $this->equipment->fresh()->stok
        );
    }

    // Menguji penyewaan ditolak ketika stok tidak mencukupi
    public function test_overlapping_equipment_reservation_is_rejected(): void
    {
        $first = $this->makeReservation(
            '09:00',
            '11:00'
        );

        $second = $this->makeReservation(
            '10:00',
            '12:00'
        );

        $this->stock->reserve($first, [
            $this->equipment->id => 8,
        ]);

        $this->expectException(
            ValidationException::class
        );

        $this->stock->reserve($second, [
            $this->equipment->id => 5,
        ]);
    }

    // Menguji penggunaan tertinggi pada beberapa jadwal berurutan
    public function test_availability_uses_peak_concurrent_usage(): void
    {
        $first = $this->makeReservation(
            '09:00',
            '10:00'
        );

        $second = $this->makeReservation(
            '10:00',
            '11:00'
        );

        $this->stock->reserve($first, [
            $this->equipment->id => 5,
        ]);

        $this->stock->reserve($second, [
            $this->equipment->id => 5,
        ]);

        $available = $this->stock->availableFor(
            $this->equipment,
            $first->tanggal->format('Y-m-d'),
            '09:00',
            '11:00'
        );

        $this->assertEquals(
            5,
            $available
        );
    }

    // Menguji pembatalan reservasi membebaskan peralatan
    public function test_cancelled_reservation_releases_equipment(): void
    {
        $reservation = $this->makeReservation(
            '09:00',
            '11:00'
        );

        $this->stock->reserve($reservation, [
            $this->equipment->id => 8,
        ]);

        $reservation->update([
            'status' => 'batal',
        ]);

        $this->stock->release($reservation);

        $available = $this->stock->availableFor(
            $this->equipment,
            $reservation->tanggal->format('Y-m-d'),
            '09:00',
            '11:00'
        );

        $this->assertEquals(
            10,
            $available
        );

        $this->assertEquals(
            10,
            $this->equipment->fresh()->stok
        );
    }

    // Menguji reservasi selesai membebaskan peralatan
    public function test_completed_reservation_releases_equipment(): void
    {
        $reservation = $this->makeReservation(
            '09:00',
            '11:00'
        );

        $this->stock->reserve($reservation, [
            $this->equipment->id => 8,
        ]);

        $reservation->update([
            'status' => 'selesai',
        ]);

        $this->stock->release($reservation);

        $available = $this->stock->availableFor(
            $this->equipment,
            $reservation->tanggal->format('Y-m-d'),
            '09:00',
            '11:00'
        );

        $this->assertEquals(
            10,
            $available
        );

        $this->assertEquals(
            10,
            $this->equipment->fresh()->stok
        );
    }
}
