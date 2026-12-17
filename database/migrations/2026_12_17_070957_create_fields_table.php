<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fields', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100);
            $table->string('jenis', 50);
            $table->decimal('tarif_per_jam', 12, 2);
            $table->string('foto')->nullable();
            $table->string('status', 20)->default('aktif');
            $table->timestamps();
            $table->index(['status', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fields');
    }
};
