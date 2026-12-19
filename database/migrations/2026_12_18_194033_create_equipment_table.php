<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table) {
    $table->id();
    $table->string('nama', 100)->unique();
    $table->string('kategori', 50);
    $table->unsignedInteger('stok')->default(0);
    $table->decimal('tarif', 12, 2)->default(0);
    $table->string('kondisi', 20)->default('baik');
    $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};
