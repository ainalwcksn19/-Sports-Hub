<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {

            $table->id();

            // Menghubungkan pembayaran dengan reservasi
            $table->foreignId('reservation_id')
                ->unique()
                ->constrained('reservations')
                ->restrictOnDelete();

            // Penyedia dan identitas transaksi pembayaran
            $table->string('provider', 20)
                ->default('midtrans');

            $table->string('order_id', 50)
                ->nullable()
                ->unique();

            $table->string('transaction_id', 100)
                ->nullable();

            // Menyimpan token dan batas penggunaan halaman Snap
            $table->text('snap_token')
                ->nullable();

            $table->timestamp('page_expires_at')
                ->nullable();

            // Menyimpan nominal dan metode pembayaran
            $table->decimal('jumlah', 12, 2);

            $table->string('metode', 50)
                ->nullable();

            // Status pembayaran di dalam SportHub
            $table->string('status', 30)
                ->default('menunggu');

            // Status transaksi yang diterima dari Midtrans
            $table->string('gateway_status', 50)
                ->nullable();

            // Waktu pembayaran berhasil diverifikasi
            $table->timestamp('paid_at')
                ->nullable();

            // Catatan transaksi yang memerlukan pemeriksaan admin
            $table->text('review_reason')
                ->nullable();

            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
