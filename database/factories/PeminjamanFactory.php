<?php

namespace Database\Factories;

use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Peminjaman>
 */
class PeminjamanFactory extends Factory
{
    protected $model = Peminjaman::class;

    /**
     * Default: peminjaman ruangan besok 08:00–10:00 berstatus Menunggu Verifikasi.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_booking' => fn () => Peminjaman::buatKodeBooking(),
            'user_id' => User::factory(),
            'jenis' => Peminjaman::JENIS_RUANGAN,
            'ruangan_id' => fn () => Ruangan::create([
                'nama_ruang' => 'Ruang '.fake()->unique()->bothify('??-###'),
                'gedung' => 'Gedung DSFD', 'lantai' => '3', 'kapasitas' => 30, 'status' => Ruangan::STATUS_TERSEDIA,
            ])->id,
            'alat_id' => null,
            'jumlah_pinjam' => null,
            'tanggal_pinjam' => today()->addDay()->toDateString(),
            'tanggal_kembali' => null,
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '10:00:00',
            'keperluan' => fake()->sentence(4),
            'kategori_kegiatan' => Peminjaman::KATEGORI_KELAS,
            'surat_izin_path' => null,
            'status' => Peminjaman::STATUS_MENUNGGU,
        ];
    }

    public function alat(?Alat $alat = null, int $jumlah = 1): static
    {
        return $this->state(fn () => [
            'jenis' => Peminjaman::JENIS_ALAT,
            'ruangan_id' => null,
            'alat_id' => $alat?->id ?? Alat::create([
                'nama_alat' => 'Alat '.fake()->unique()->bothify('??-###'),
                'kategori' => 'Elektronika', 'jumlah_stok' => 5, 'kondisi' => Alat::KONDISI_BAIK,
            ])->id,
            'jumlah_pinjam' => $jumlah,
            'tanggal_kembali' => today()->addDays(3)->toDateString(),
            'jam_mulai' => null,
            'jam_selesai' => null,
        ]);
    }

    public function ruangan(Ruangan $ruangan, string $mulai = '08:00', string $selesai = '10:00'): static
    {
        return $this->state(fn () => [
            'ruangan_id' => $ruangan->id,
            'jam_mulai' => Peminjaman::normalisasiJam($mulai),
            'jam_selesai' => Peminjaman::normalisasiJam($selesai),
        ]);
    }

    public function acaraLain(?string $suratPath = 'surat_izin/contoh.pdf'): static
    {
        return $this->state(fn () => ['kategori_kegiatan' => Peminjaman::KATEGORI_ACARA_LAIN, 'surat_izin_path' => $suratPath]);
    }

    public function status(string $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
