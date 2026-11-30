<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peminjamans', function (Blueprint $table) {
            $table->id();
            $table->string('kode_booking', 30)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('jenis', 10);
            $table->foreignId('alat_id')->nullable()->constrained('alats')->restrictOnDelete();
            $table->foreignId('ruangan_id')->nullable()->constrained('ruangans')->restrictOnDelete();
            $table->unsignedInteger('jumlah_pinjam')->nullable();
            $table->date('tanggal_pinjam');
            $table->date('tanggal_kembali')->nullable();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->text('keperluan');
            $table->string('surat_izin_path')->nullable();
            $table->string('status', 30)->default('Menunggu Verifikasi');
            $table->text('alasan_penolakan')->nullable();
            $table->text('catatan_pengembalian')->nullable();
            $table->timestamp('waktu_kembali_aktual')->nullable();
            $table->boolean('is_terlambat')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['ruangan_id', 'tanggal_pinjam']);
            $table->index(['alat_id', 'status']);
            $table->index('status');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE peminjamans ADD CONSTRAINT peminjamans_status_check CHECK (status IN ('Menunggu Verifikasi', 'Disetujui', 'Ditolak', 'Dipinjam', 'Dikembalikan', 'Bermasalah'))");
            DB::statement("ALTER TABLE peminjamans ADD CONSTRAINT peminjamans_jenis_check CHECK (
                (jenis = 'alat' AND alat_id IS NOT NULL AND ruangan_id IS NULL AND jumlah_pinjam IS NOT NULL AND jumlah_pinjam > 0)
                OR (jenis = 'ruangan' AND ruangan_id IS NOT NULL AND alat_id IS NULL)
            )");
            DB::statement('ALTER TABLE peminjamans ADD CONSTRAINT peminjamans_tanggal_check CHECK (tanggal_kembali IS NULL OR tanggal_kembali >= tanggal_pinjam)');
            DB::statement('ALTER TABLE peminjamans ADD CONSTRAINT peminjamans_jam_check CHECK (jam_mulai IS NULL OR jam_selesai IS NULL OR jam_selesai > jam_mulai)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjamans');
    }
};
