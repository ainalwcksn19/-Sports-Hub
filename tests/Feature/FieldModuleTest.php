<?php

namespace Tests\Feature;

use App\Models\Field;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FieldModuleTest extends TestCase
{
    use RefreshDatabase;

    // Persiapan sebelum setiap pengujian
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    // Membuat data contoh lapangan
    private function createField(array $attributes = []): Field
    {
        return Field::create(array_merge([
            'nama' => 'Futsal Court A',
            'jenis' => 'Futsal',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
        ], $attributes));
    }

    // Membuat akun admin untuk pengujian
    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
        ]);
    }

    // Menguji halaman katalog
    public function test_guest_can_view_field_catalog(): void
    {
        $this->createField();

        $response = $this->get(route('fields.index'));

        $response->assertOk();
        $response->assertViewIs('fields.index');
        $response->assertSee('Futsal Court A');
    }

    // Menguji lapangan nonaktif tidak ditampilkan
    public function test_inactive_field_is_hidden(): void
    {
        $this->createField([
            'nama' => 'Lapangan Nonaktif',
            'status' => 'nonaktif',
        ]);

        $response = $this->get(route('fields.index'));

        $response->assertOk();
        $response->assertDontSee('Lapangan Nonaktif');
    }

    // Menguji halaman detail lapangan
    public function test_guest_can_view_field_detail(): void
    {
        $field = $this->createField();

        $response = $this->get(
            route('fields.show', $field)
        );

        $response->assertOk();
        $response->assertViewIs('fields.show');
        $response->assertSee($field->nama);
    }

    // Menguji detail lapangan nonaktif
    public function test_inactive_field_detail_returns_404(): void
    {
        $field = $this->createField([
            'status' => 'nonaktif',
        ]);

        $this->get(route('fields.show', $field))
            ->assertNotFound();
    }

    // Menguji pencarian lapangan
    public function test_guest_can_search_fields(): void
    {
        $this->createField();

        $this->createField([
            'nama' => 'Basket Court A',
            'jenis' => 'Basket',
        ]);

        $response = $this->get(
            route('fields.index', ['search' => 'Futsal'])
        );

        $response->assertOk();
        $response->assertSee('Futsal Court A');
        $response->assertDontSee('Basket Court A');
    }

    // Menguji filter berdasarkan jenis olahraga
    public function test_guest_can_filter_field_type(): void
    {
        $this->createField();

        $this->createField([
            'nama' => 'Badminton Court A',
            'jenis' => 'Badminton',
        ]);

        $response = $this->get(
            route('fields.index', ['jenis' => 'Badminton'])
        );

        $response->assertOk();
        $response->assertSee('Badminton Court A');
        $response->assertDontSee('Futsal Court A');
    }

    // Menguji akses halaman admin
    public function test_admin_can_view_fields(): void
    {
        $admin = $this->createAdmin();

        $this->createField();

        $response = $this->actingAs($admin)
            ->get(route('admin.fields.index'));

        $response->assertOk();
        $response->assertSee('Futsal Court A');
    }

    // Menguji penambahan lapangan
    public function test_admin_can_create_field(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->post(route('admin.fields.store'), [
                'nama' => 'Voli Court A',
                'jenis' => 'Voli',
                'tarif_per_jam' => 75000,
                'status' => 'aktif',
            ]);

        $response->assertRedirect(
            route('admin.fields.index')
        );

        $this->assertDatabaseHas('fields', [
            'nama' => 'Voli Court A',
            'jenis' => 'Voli',
        ]);
    }

    // Menguji pembaruan lapangan
    public function test_admin_can_update_field(): void
    {
        $admin = $this->createAdmin();

        $field = $this->createField();

        $response = $this->actingAs($admin)
            ->put(route('admin.fields.update', $field), [
                'nama' => 'Futsal Court B',
                'jenis' => 'Futsal',
                'tarif_per_jam' => 120000,
                'status' => 'aktif',
            ]);

        $response->assertRedirect(
            route('admin.fields.index')
        );

        $this->assertDatabaseHas('fields', [
            'id' => $field->id,
            'nama' => 'Futsal Court B',
            'tarif_per_jam' => 120000,
        ]);
    }

    // Menguji penghapusan lapangan
    public function test_admin_can_delete_field(): void
    {
        $admin = $this->createAdmin();

        $field = $this->createField();

        $response = $this->actingAs($admin)
            ->delete(route('admin.fields.destroy', $field));

        $response->assertRedirect(
            route('admin.fields.index')
        );

        $this->assertDatabaseMissing('fields', [
            'id' => $field->id,
        ]);
    }

    // Menguji validasi input
    public function test_invalid_field_data_is_rejected(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)
            ->post(route('admin.fields.store'), [
                'nama' => '',
                'jenis' => 'Tidak Valid',
                'tarif_per_jam' => -10000,
                'status' => 'aktif',
            ]);

        $response->assertSessionHasErrors([
            'nama',
            'jenis',
            'tarif_per_jam',
        ]);
    }

    // Menguji pelanggan tidak dapat mengakses halaman admin
    public function test_customer_cannot_access_admin_fields(): void
    {
        $customer = User::factory()->create([
            'role' => 'pelanggan',
        ]);

        $this->actingAs($customer)
            ->get(route('admin.fields.index'))
            ->assertForbidden();
    }

    // Menguji API daftar lapangan
    public function test_api_returns_active_fields(): void
    {
        $this->createField();

        $this->createField([
            'nama' => 'Lapangan Nonaktif',
            'status' => 'nonaktif',
        ]);

        $response = $this->getJson(
            route('api.fields.index')
        );

        $response->assertOk();
        $response->assertJsonCount(1, 'data');

        $response->assertJsonPath(
            'data.0.nama',
            'Futsal Court A'
        );
    }

    // Menguji API menolak tanggal yang tidak valid
    public function test_api_rejects_invalid_date(): void
    {
        $field = $this->createField();

        $this->getJson(route('api.fields.slots', [
            'field' => $field,
            'date' => 'tanggal-salah',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date']);
    }

    // Menguji respons API sebelum modul reservasi tersedia
    public function test_slots_api_when_reservations_are_unavailable(): void
    {
        if (Schema::hasTable('reservations')) {
            $this->markTestSkipped(
                'Modul reservasi sudah tersedia.'
            );
        }

        $field = $this->createField();

        $date = CarbonImmutable::now('Asia/Jakarta')
            ->addDay()
            ->toDateString();

        $this->getJson(route('api.fields.slots', [
            'field' => $field,
            'date' => $date,
        ]))->assertStatus(503);
    }
}
