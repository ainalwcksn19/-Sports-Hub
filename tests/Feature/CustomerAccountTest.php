<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Customer;
use App\Models\Field;
use App\Models\Reservation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    // Menyiapkan akun admin sebelum pengujian
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    // Membuat akun pelanggan terdaftar
    private function createCustomer(): Customer
    {
        $user = User::factory()->create([
            'role' => 'pelanggan',
            'password' => 'password123',
        ]);

        return Customer::create([
            'user_id' => $user->id,
            'nama' => $user->name,
            'email' => $user->email,
            'no_hp' => '081234567890',
            'tipe' => 'umum',
        ]);
    }

    // Menguji registrasi menghasilkan akun dan data pelanggan
    public function test_registration_creates_customer_account(): void
    {
        $this->post(route('register.post'), [
            'name' => 'Pelanggan Baru',
            'email' => 'pelanggan@example.com',
            'no_hp' => '081234567891',
            'alamat' => 'Alamat pelanggan',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('fields.index'));

        $user = User::where(
            'email',
            'pelanggan@example.com'
        )->firstOrFail();

        $this->assertDatabaseHas('customers', [
            'user_id' => $user->id,
            'email' => $user->email,
            'nama' => $user->name,
        ]);

        $this->assertAuthenticatedAs($user);
    }

    // Menguji pelanggan terdaftar dapat melakukan login
    public function test_registered_customer_can_login(): void
    {
        $customer = $this->createCustomer();

        $this->post(route('login.post'), [
            'email' => $customer->email,
            'password' => 'password123',
        ])
            ->assertRedirect(route('fields.index'));

        $this->assertAuthenticatedAs(
            $customer->user
        );
    }

    // Menguji admin tetap dapat login
    public function test_admin_can_login_without_customer_data(): void
    {
        $this->admin->update([
            'password' => 'password123',
        ]);

        $this->post(route('login.post'), [
            'email' => $this->admin->email,
            'password' => 'password123',
        ])
            ->assertRedirect(
                route('admin.dashboard')
            );

        $this->assertAuthenticatedAs(
            $this->admin
        );
    }

    // Menguji penghapusan pelanggan beserta akun pengguna
    public function test_customer_deletion_removes_user_account(): void
    {
        $customer = $this->createCustomer();

        $userId = $customer->user_id;

        $this->actingAs($this->admin)
            ->delete(
                route('admin.customers.destroy', $customer)
            )
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('customers', [
            'id' => $customer->id,
        ]);

        $this->assertDatabaseMissing('users', [
            'id' => $userId,
        ]);
    }

    // Menguji pelanggan dengan riwayat reservasi tidak dapat dihapus
    public function test_customer_with_reservations_cannot_be_deleted(): void
    {
        $customer = $this->createCustomer();

        $field = Field::create([
            'nama' => 'Lapangan A',
            'jenis' => 'Badminton',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
        ]);

        Reservation::create([
            'customer_id' => $customer->id,
            'field_id' => $field->id,
            'tanggal' => now(
                config('fields.timezone')
            )->addDay()->toDateString(),
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'total_biaya' => 100000,
            'status' => 'dipesan',
            'sumber' => 'offline',
        ]);

        $this->actingAs($this->admin)
            ->delete(
                route('admin.customers.destroy', $customer)
            )
            ->assertSessionHas('error');

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $customer->user_id,
        ]);
    }

    // Menguji pelanggan walk-in dapat dihapus
    public function test_walk_in_customer_can_be_deleted(): void
    {
        $customer = Customer::create([
            'nama' => 'Pelanggan Walk-In',
            'no_hp' => '089876543210',
            'tipe' => 'umum',
        ]);

        $this->actingAs($this->admin)
            ->delete(
                route('admin.customers.destroy', $customer)
            )
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('customers', [
            'id' => $customer->id,
        ]);
    }

    // Menguji akun tanpa data pelanggan tidak dapat login
    public function test_user_without_customer_data_cannot_login(): void
    {
        $user = User::factory()->create([
            'role' => 'pelanggan',
            'password' => 'password123',
        ]);

        $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'password123',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    // Menguji akses profil tanpa data pelanggan
    public function test_user_without_customer_data_cannot_access_profile(): void
    {
        $user = User::factory()->create([
            'role' => 'pelanggan',
        ]);

        $this->actingAs($user)
            ->get(route('customer.profile'))
            ->assertForbidden();
    }

    // Menguji pembaruan profil pada kedua tabel
    public function test_profile_update_synchronizes_user_and_customer(): void
    {
        $customer = $this->createCustomer();

        $this->actingAs($customer->user)
            ->put(route('customer.profile.update'), [
                'nama' => 'Nama Baru',
                'no_hp' => '081234567890',
                'email' => 'emailbaru@example.com',
                'alamat' => 'Alamat Baru',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'nama' => 'Nama Baru',
            'email' => 'emailbaru@example.com',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $customer->user_id,
            'name' => 'Nama Baru',
            'email' => 'emailbaru@example.com',
        ]);
    }
}
