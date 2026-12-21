<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Memastikan setiap reservasi memiliki data lapangan yang valid
        $invalidField = DB::table('reservations')
            ->whereNotIn(
                'field_id',
                DB::table('fields')->select('id')
            )
            ->exists();

        if ($invalidField) {
            throw new \RuntimeException(
                'Terdapat reservasi dengan data lapangan yang tidak valid.'
            );
        }

        Schema::table('reservations', function (Blueprint $table) {

            // Menentukan apakah reservasi dibuat secara online atau offline
            $table->string('sumber', 20)
                ->default('offline');

            // Menyimpan status dalam bentuk string agar mudah dikembangkan
            $table->string('status', 30)
                ->default('dipesan')
                ->change();

            // Menyimpan batas waktu pembayaran reservasi online
            $table->timestamp('batas_pembayaran')
                ->nullable();

            // Menghubungkan data reservasi dengan tabel fields
            $table->foreign('field_id')
                ->references('id')
                ->on('fields')
                ->restrictOnDelete();

            // Mempercepat pencarian reservasi yang belum dibayar
            $table->index([
                'status',
                'batas_pembayaran',
            ]);
        });
    }

    public function down(): void
    {
        // Mencegah hilangnya informasi reservasi online ketika rollback
        $hasOnlineReservation = DB::table('reservations')
            ->where('sumber', 'online')
            ->orWhereNotNull('batas_pembayaran')
            ->orWhereNotIn('status', [
                'dipesan',
                'selesai',
                'batal',
            ])
            ->exists();

        if ($hasOnlineReservation) {
            throw new \RuntimeException(
                'Rollback tidak dapat dilakukan karena data reservasi online sudah tersedia.'
            );
        }

        Schema::table('reservations', function (Blueprint $table) {

            // Menghapus foreign key dan index
            $table->dropForeign(['field_id']);

            $table->dropIndex([
                'status',
                'batas_pembayaran',
            ]);

            // Menghapus kolom sumber dan batas pembayaran
            $table->dropColumn([
                'sumber',
                'batas_pembayaran',
            ]);

            // Mengembalikan pilihan status reservasi sebelumnya
            $table->enum('status', [
                'dipesan',
                'selesai',
                'batal',
            ])->default('dipesan')->change();
        });
    }
};
