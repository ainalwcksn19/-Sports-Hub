<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_reservation', function (Blueprint $table) {
            $table->id();

            // Reservasi dihapus -> baris peralatannya ikut terhapus
            $table->foreignId('reservation_id')
                ->constrained('reservations')
                ->cascadeOnDelete();

            // Peralatan yang pernah dipakai tidak boleh terhapus
            $table->foreignId('equipment_id')
                ->constrained('equipment')
                ->restrictOnDelete();

            $table->unsignedInteger('jumlah');

            // Tarif saat dipesan, agar perubahan tarif tidak mengubah riwayat
            $table->decimal('tarif', 12, 2)->default(0);

            // Terisi saat stok dikembalikan. Mencegah stok dikembalikan dua kali.
            $table->timestamp('dikembalikan_pada')->nullable();

            $table->timestamps();

            // Satu peralatan hanya satu baris per reservasi
            $table->unique(['reservation_id', 'equipment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_reservation');
    }
};