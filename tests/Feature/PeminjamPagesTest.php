<?php

namespace Tests\Feature;

use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeminjamPagesTest extends TestCase
{
    use RefreshDatabase;

    private function buatPeminjaman(User $user, Alat $alat, string $status, string $kode): Peminjaman
    {
        $p = new Peminjaman([
            'jenis' => Peminjaman::JENIS_ALAT,
            'alat_id' => $alat->id,
            'jumlah_pinjam' => 1,
            'tanggal_pinjam' => today(),
            'keperluan' => 'Praktikum',
        ]);
        $p->kode_booking = $kode;
        $p->user_id = $user->id;
        $p->status = $status;
        $p->save();

        return $p;
    }

    public function test_dashboard_shows_only_own_loans(): void
    {
        $alat = Alat::create(['nama_alat' => 'Osiloskop', 'kategori' => 'Elektronika', 'jumlah_stok' => 3, 'kondisi' => 'Baik']);
        Ruangan::create(['nama_ruang' => 'Lab A', 'gedung' => 'Gedung L', 'lantai' => '1', 'kapasitas' => 20, 'status' => 'Tersedia']);

        $saya = User::factory()->create();
        $orangLain = User::factory()->create();

        $this->buatPeminjaman($saya, $alat, Peminjaman::STATUS_MENUNGGU, 'SPR-20260101-0001');
        $this->buatPeminjaman($orangLain, $alat, Peminjaman::STATUS_DITOLAK, 'SPR-20260101-0002');

        $this->actingAs($saya)->get('/dashboard')
            ->assertOk()
            ->assertSee('SPR-20260101-0001')
            ->assertDontSee('SPR-20260101-0002')
            ->assertSee('Ringkasan Peminjaman Saya')
            ->assertSee('Status Fasilitas Saat Ini')
            ->assertSee('Lab A')
            ->assertSee('3 Unit Ready');
    }

    public function test_dashboard_empty_state(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertOk()
            ->assertSee('Belum ada pengajuan peminjaman');
    }

    public function test_panduan_page_has_faq(): void
    {
        $this->actingAs(User::factory()->create())->get('/panduan')
            ->assertOk()
            ->assertSee('Panduan &amp; Tata Cara Peminjaman', false)
            ->assertSee('Berapa hari sebelum acara surat peminjaman harus diajukan?')
            ->assertSee('data-accordion-trigger', false);
    }

    public function test_admin_cannot_open_peminjam_pages(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/panduan')->assertForbidden();
    }
}
