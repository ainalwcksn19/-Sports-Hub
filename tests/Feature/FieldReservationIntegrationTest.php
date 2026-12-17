<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Field;
use App\Models\Reservation;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FieldReservationIntegrationTest extends TestCase
{
    use RefreshDatabase;

    // Membuat data lapangan, pelanggan, dan reservasi
    private function createReservation(
        string $status = 'dipesan'
    ): Reservation {

        // Membuat data lapangan
        $field = new Field([
            'nama' => 'Futsal Court A',
            'jenis' => 'Futsal',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
        ]);

        $field->save();

        // Membuat data pelanggan
        $customer = new Customer([
            'nama' => 'Pelanggan Test',
            'no_hp' => '081234567890',
            'email' => 'pelanggan@example.com',
            'tipe' => 'umum',
        ]);

        $customer->save();

        // Membuat data reservasi
        $reservation = new Reservation([
            'customer_id' => $customer->id,
            'field_id' => $field->id,

            'tanggal' => CarbonImmutable::now(
                config('fields.timezone')
            )->addDay()->toDateString(),

            'jam_mulai' => '10:00:00',
            'jam_selesai' => '12:00:00',
            'total_biaya' => 200000,
            'status' => $status,
        ]);

        $reservation->save();

        return $reservation;
    }


    /*
    |--------------------------------------------------------------------------
    | Pengujian Ketersediaan Jadwal
    |--------------------------------------------------------------------------
    */

    // Menguji slot yang sudah dipesan tidak dapat dipilih
    public function test_booked_slots_are_unavailable(): void
    {
        $reservation = $this->createReservation('dipesan');

        $response = $this->getJson(
            route('api.fields.slots', [
                'field' => $reservation->field_id,
                'date' => $reservation->tanggal->format('Y-m-d'),
            ])
        );

        $response->assertOk();

        // Terdapat 14 slot dari pukul 08.00 sampai 22.00
        $response->assertJsonCount(14, 'slots');

        // Slot 09.00 - 10.00 tersedia
        $response->assertJsonPath(
            'slots.1.status',
            'tersedia'
        );

        // Slot 10.00 - 11.00 terisi
        $response->assertJsonPath(
            'slots.2.status',
            'terisi'
        );

        // Slot 11.00 - 12.00 terisi
        $response->assertJsonPath(
            'slots.3.status',
            'terisi'
        );

        // Slot 12.00 - 13.00 tersedia
        $response->assertJsonPath(
            'slots.4.status',
            'tersedia'
        );
    }


    // Menguji pembatalan reservasi membuka kembali slot
    public function test_cancelled_reservation_releases_slots(): void
    {
        $reservation = $this->createReservation('batal');

        $response = $this->getJson(
            route('api.fields.slots', [
                'field' => $reservation->field_id,
                'date' => $reservation->tanggal->format('Y-m-d'),
            ])
        );

        $response->assertOk();

        $response->assertJsonPath(
            'slots.2.status',
            'tersedia'
        );

        $response->assertJsonPath(
            'slots.3.status',
            'tersedia'
        );
    }


    // Menguji reservasi selesai tetap memblokir jadwal
    public function test_completed_reservation_blocks_slots(): void
    {
        $reservation = $this->createReservation('selesai');

        $response = $this->getJson(
            route('api.fields.slots', [
                'field' => $reservation->field_id,
                'date' => $reservation->tanggal->format('Y-m-d'),
            ])
        );

        $response->assertOk();

        $response->assertJsonPath(
            'slots.2.status',
            'terisi'
        );

        $response->assertJsonPath(
            'slots.3.status',
            'terisi'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Pengujian Relasi Database
    |--------------------------------------------------------------------------
    */

    // Menguji relasi antara lapangan dan reservasi
    public function test_field_has_reservation_relationship(): void
    {
        $reservation = $this->createReservation();

        $field = Field::findOrFail(
            $reservation->field_id
        );

        // Memastikan lapangan memiliki data reservasi
        $this->assertTrue(
            $field->reservations()
                ->where('id', $reservation->id)
                ->exists()
        );

        // Memastikan reservasi terhubung dengan lapangan
        $this->assertEquals(
            $field->id,
            $reservation->field->id
        );
    }
}
