<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alats', function (Blueprint $table) {
            $table->id();
            $table->string('nama_alat');
            $table->string('kategori', 100)->index();
            $table->text('spesifikasi')->nullable();
            $table->unsignedInteger('jumlah_stok')->default(0);
            $table->string('kondisi', 30)->default('Baik')->index();
            $table->string('status_kalibrasi')->nullable();
            $table->string('foto')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE alats ADD CONSTRAINT alats_kondisi_check CHECK (kondisi IN ('Baik', 'Perlu Kalibrasi', 'Rusak'))");
            DB::statement('ALTER TABLE alats ADD CONSTRAINT alats_jumlah_stok_check CHECK (jumlah_stok >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('alats');
    }
};
