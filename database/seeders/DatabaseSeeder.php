<?php

namespace Database\Seeders;

use App\Models\Alat;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->seedUsers();
        $this->seedRuangans();
        $this->seedAlats();
    }

    private function seedUsers(): void
    {
        User::factory()->admin()->create([
            'nim_nip' => '198501012010',
            'nama' => 'Admin Laboratorium FT UNJ',
            'email' => 'admin.lab@unj.ac.id',
            'prodi_organisasi' => 'Laboratorium Fakultas Teknik',
        ]);

        User::factory()->create([
            'nim_nip' => '1519625067',
            'nama' => 'Peminjam Satu',
            'email' => '1519625067@mhs.unj.ac.id',
            'prodi_organisasi' => 'Pendidikan Teknik Informatika dan Komputer',
        ]);

        User::factory()->create([
            'nim_nip' => '1519625072',
            'nama' => 'Peminjam Dua',
            'email' => '1519625072@mhs.unj.ac.id',
            'prodi_organisasi' => 'Pendidikan Teknik Elektronika',
        ]);
    }

    private function seedRuangans(): void
    {
        $ruangans = [
            ['nama_ruang' => 'Lab Komputer DSFD 301', 'gedung' => 'Gedung DSFD', 'lantai' => '3', 'kapasitas' => 40,
                'fasilitas' => ['40 unit PC', 'Proyektor', 'AC', 'Whiteboard'], 'status' => Ruangan::STATUS_TERSEDIA],
            ['nama_ruang' => 'Lab Jaringan DSFD 302', 'gedung' => 'Gedung DSFD', 'lantai' => '3', 'kapasitas' => 30,
                'fasilitas' => ['Rak server', 'Switch & router', 'Proyektor', 'AC'], 'status' => Ruangan::STATUS_TERSEDIA],
            ['nama_ruang' => 'Ruang Seminar DSFD 501', 'gedung' => 'Gedung DSFD', 'lantai' => '5', 'kapasitas' => 120,
                'fasilitas' => ['Sound system', 'Proyektor ganda', 'AC', 'Podium'], 'status' => Ruangan::STATUS_TERSEDIA],
            ['nama_ruang' => 'Lab Elektronika L-201', 'gedung' => 'Gedung L', 'lantai' => '2', 'kapasitas' => 25,
                'fasilitas' => ['Meja praktikum', 'Osiloskop', 'Power supply', 'AC'], 'status' => Ruangan::STATUS_TERSEDIA],
            ['nama_ruang' => 'Lab Mesin L-102', 'gedung' => 'Gedung L', 'lantai' => '1', 'kapasitas' => 20,
                'fasilitas' => ['Mesin bubut', 'Mesin frais', 'APD', 'Exhaust fan'], 'status' => Ruangan::STATUS_PERBAIKAN],
            ['nama_ruang' => 'Studio Multimedia L-305', 'gedung' => 'Gedung L', 'lantai' => '3', 'kapasitas' => 15,
                'fasilitas' => ['Green screen', 'Lighting kit', 'PC editing', 'AC'], 'status' => Ruangan::STATUS_TERSEDIA],
        ];

        foreach ($ruangans as $ruangan) {
            Ruangan::create($ruangan);
        }
    }

    private function seedAlats(): void
    {
        $alats = [
            ['nama_alat' => 'Osiloskop Digital Rigol DS1054Z', 'kategori' => 'Elektronika',
                'spesifikasi' => '4 kanal, 50 MHz, 1 GSa/s', 'jumlah_stok' => 8,
                'kondisi' => Alat::KONDISI_BAIK, 'status_kalibrasi' => 'Terkalibrasi (Jan 2026)'],
            ['nama_alat' => 'Multimeter Digital Fluke 87V', 'kategori' => 'Elektronika',
                'spesifikasi' => 'True-RMS, 1000 V, 10 A', 'jumlah_stok' => 15,
                'kondisi' => Alat::KONDISI_BAIK, 'status_kalibrasi' => 'Terkalibrasi (Feb 2026)'],
            ['nama_alat' => 'Proyektor Epson EB-X51', 'kategori' => 'Multimedia',
                'spesifikasi' => '3800 lumen, XGA, HDMI', 'jumlah_stok' => 5,
                'kondisi' => Alat::KONDISI_BAIK, 'status_kalibrasi' => null],
            ['nama_alat' => 'Kamera DSLR Canon EOS 90D', 'kategori' => 'Multimedia',
                'spesifikasi' => '32.5 MP, lensa 18-135 mm', 'jumlah_stok' => 2,
                'kondisi' => Alat::KONDISI_BAIK, 'status_kalibrasi' => null],
            ['nama_alat' => 'Jangka Sorong Digital Mitutoyo', 'kategori' => 'Alat Ukur Mekanik',
                'spesifikasi' => 'Rentang 0-150 mm, resolusi 0.01 mm', 'jumlah_stok' => 10,
                'kondisi' => Alat::KONDISI_PERLU_KALIBRASI, 'status_kalibrasi' => 'Jadwal kalibrasi Mar 2026'],
            // Stok 0 untuk pengujian validasi stok habis.
            ['nama_alat' => 'Function Generator GW Instek AFG-2225', 'kategori' => 'Elektronika',
                'spesifikasi' => '2 kanal, 25 MHz', 'jumlah_stok' => 0,
                'kondisi' => Alat::KONDISI_RUSAK, 'status_kalibrasi' => 'Menunggu perbaikan'],
        ];

        foreach ($alats as $alat) {
            Alat::create($alat);
        }
    }
}
