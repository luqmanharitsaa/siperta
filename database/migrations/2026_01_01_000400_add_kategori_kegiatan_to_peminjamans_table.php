<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kategori kegiatan menentukan apakah surat izin wajib:
 * hanya peminjaman ruangan untuk 'acara_lain' yang wajib melampirkan surat izin PDF.
 * Nullable agar data lama (sebelum aturan ini) tetap valid.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjamans', function (Blueprint $table) {
            $table->string('kategori_kegiatan', 20)->nullable()->after('keperluan');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE peminjamans ADD CONSTRAINT peminjamans_kategori_kegiatan_check CHECK (kategori_kegiatan IS NULL OR kategori_kegiatan IN ('kelas', 'acara_lain'))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE peminjamans DROP CONSTRAINT IF EXISTS peminjamans_kategori_kegiatan_check');
        }

        Schema::table('peminjamans', function (Blueprint $table) {
            $table->dropColumn('kategori_kegiatan');
        });
    }
};
