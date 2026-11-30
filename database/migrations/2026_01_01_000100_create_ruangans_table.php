<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ruangans', function (Blueprint $table) {
            $table->id();
            $table->string('nama_ruang')->unique();
            $table->string('gedung', 100);
            $table->string('lantai', 20);
            $table->unsignedInteger('kapasitas')->default(0);
            $table->json('fasilitas')->nullable();
            $table->string('status', 20)->default('Tersedia')->index();
            $table->string('foto')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE ruangans ADD CONSTRAINT ruangans_status_check CHECK (status IN ('Tersedia', 'Perbaikan'))");
            DB::statement('ALTER TABLE ruangans ADD CONSTRAINT ruangans_kapasitas_check CHECK (kapasitas >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ruangans');
    }
};
