<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rincian stok alat per kondisi.
 * - jumlah_stok          = unit kondisi BAIK yang tersedia untuk dipinjam (nama kolom dipertahankan).
 * - stok_perlu_kalibrasi = unit yang menunggu kalibrasi (tidak bisa dipinjam).
 * - stok_rusak           = unit rusak (tidak bisa dipinjam).
 * Kolom `kondisi` menjadi ringkasan yang dihitung otomatis oleh model Alat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alats', function (Blueprint $table) {
            $table->unsignedInteger('stok_perlu_kalibrasi')->default(0)->after('jumlah_stok');
            $table->unsignedInteger('stok_rusak')->default(0)->after('stok_perlu_kalibrasi');
        });

        // Data lama: kondisi dulu berlaku untuk seluruh stok. Pindahkan unitnya ke kolom kondisi yang sesuai.
        DB::table('alats')->where('kondisi', 'Perlu Kalibrasi')->update([
            'stok_perlu_kalibrasi' => DB::raw('jumlah_stok'),
            'jumlah_stok' => 0,
        ]);
        DB::table('alats')->where('kondisi', 'Rusak')->update([
            'stok_rusak' => DB::raw('jumlah_stok'),
            'jumlah_stok' => 0,
        ]);

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE alats ADD CONSTRAINT alats_stok_perlu_kalibrasi_check CHECK (stok_perlu_kalibrasi >= 0)');
            DB::statement('ALTER TABLE alats ADD CONSTRAINT alats_stok_rusak_check CHECK (stok_rusak >= 0)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE alats DROP CONSTRAINT IF EXISTS alats_stok_perlu_kalibrasi_check');
            DB::statement('ALTER TABLE alats DROP CONSTRAINT IF EXISTS alats_stok_rusak_check');
        }

        // Kembalikan unit non-baik ke jumlah_stok untuk alat yang tidak punya stok baik (kebalikan up()).
        DB::table('alats')->where('jumlah_stok', 0)->update([
            'jumlah_stok' => DB::raw('stok_perlu_kalibrasi + stok_rusak'),
        ]);

        Schema::table('alats', function (Blueprint $table) {
            $table->dropColumn(['stok_perlu_kalibrasi', 'stok_rusak']);
        });
    }
};
