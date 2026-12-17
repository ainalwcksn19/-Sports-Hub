<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete();

            $table->unsignedBigInteger('field_id')->index();

            $table->date('tanggal');

            $table->time('jam_mulai');

            $table->time('jam_selesai');

            $table->decimal('total_biaya', 12, 2)->default(0);

            $table->enum('status', [
                'dipesan',
                'selesai',
                'batal'
            ])->default('dipesan');

            $table->timestamps();

            $table->index([
                'field_id',
                'tanggal',
                'status'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
