<?php

namespace Tests\Feature\Peminjam;

use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UC-02 Katalog Alat & UC-03 Daftar Ruangan. */
class KatalogTest extends TestCase
{
    use RefreshDatabase;

    private User $peminjam;

    private string $besok;

    protected function setUp(): void
    {
        parent::setUp();
        $this->peminjam = User::factory()->create();
        $this->besok = today()->addDay()->toDateString();
    }

    private function ruangan(string $nama, array $attr = []): Ruangan
    {
        return Ruangan::create(array_merge([
            'nama_ruang' => $nama, 'gedung' => 'Gedung DSFD', 'lantai' => '3', 'kapasitas' => 30,
            'fasilitas' => ['30 unit PC', 'AC'], 'status' => 'Tersedia',
        ], $attr));
    }

    private function alat(string $nama, array $attr = []): Alat
    {
        return Alat::create(array_merge([
            'nama_alat' => $nama, 'kategori' => 'Elektronika', 'jumlah_stok' => 5, 'kondisi' => 'Baik',
        ], $attr));
    }

    private function booking(Ruangan $r, string $mulai, string $selesai, string $status = Peminjaman::STATUS_DISETUJUI, ?string $tanggal = null, string $keperluan = 'Rapat Himpunan'): Peminjaman
    {
        static $n = 0;
        $p = new Peminjaman([
            'jenis' => 'ruangan', 'ruangan_id' => $r->id, 'tanggal_pinjam' => $tanggal ?? $this->besok,
            'jam_mulai' => "{$mulai}:00", 'jam_selesai' => "{$selesai}:00", 'keperluan' => $keperluan,
        ]);
        $p->kode_booking = sprintf('SPR-20260101-K%03d', ++$n);
        $p->user_id = User::factory()->create()->id;
        $p->status = $status;
        $p->save();

        return $p;
    }

    private function slot(string $mulai, string $selesai): string
    {
        return "tanggal={$this->besok}&jam_mulai={$mulai}&jam_selesai={$selesai}";
    }

    // ---------- Navigasi & akses ----------

    public function test_navbar_links_to_catalogs(): void
    {
        $this->actingAs($this->peminjam)->get('/dashboard')
            ->assertSee(route('katalog.ruangan'), false)
            ->assertSee(route('katalog.alat'), false);
    }

    public function test_admin_cannot_open_catalogs(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/ruangan')->assertForbidden();
        $this->actingAs($admin)->get('/alat')->assertForbidden();
        $this->actingAs($admin)->get('/peminjaman/create')->assertForbidden();
    }

    public function test_guest_redirected_to_login(): void
    {
        $this->get('/ruangan')->assertRedirect('/login');
        $this->get('/alat')->assertRedirect('/login');
    }

    // ---------- UC-03 Daftar Ruangan ----------

    public function test_room_is_dipakai_when_approved_booking_overlaps_and_shows_schedule(): void
    {
        $lab = $this->ruangan('Lab Komputer A');
        $this->ruangan('Lab Jaringan B');
        $this->booking($lab, '09:00', '11:00', keperluan: 'Praktikum Basis Data');

        $this->actingAs($this->peminjam)->get('/ruangan?'.$this->slot('08:00', '10:00'))
            ->assertOk()
            ->assertSeeInOrder(['Lab Jaringan B', 'Tersedia'])
            ->assertSeeInOrder(['Lab Komputer A', 'Dipakai', 'Jadwal sudah terisi', '09:00–11:00', 'Praktikum Basis Data']);
    }

    public function test_adjacent_and_pending_bookings_do_not_block(): void
    {
        $lab = $this->ruangan('Lab Komputer A');
        $this->booking($lab, '10:00', '12:00');                                  // bersentuhan di 10:00
        $this->booking($lab, '08:00', '10:00', Peminjaman::STATUS_MENUNGGU);     // belum disetujui
        $this->booking($lab, '08:00', '10:00', Peminjaman::STATUS_DITOLAK);      // ditolak
        $this->booking($lab, '08:00', '10:00', tanggal: today()->addDays(2)->toDateString()); // tanggal lain

        $this->actingAs($this->peminjam)->get('/ruangan?'.$this->slot('08:00', '10:00'))
            ->assertOk()
            ->assertSee('Tersedia')
            ->assertDontSee('Jadwal sudah terisi');
    }

    public function test_room_under_repair_is_labelled(): void
    {
        $this->ruangan('Lab Mesin', ['status' => 'Perbaikan']);

        $this->actingAs($this->peminjam)->get('/ruangan?'.$this->slot('08:00', '10:00'))
            ->assertOk()->assertSeeInOrder(['Lab Mesin', 'Perbaikan'])->assertSee('Lihat Detail');
    }

    public function test_room_filters_gedung_lantai_and_case_insensitive_search(): void
    {
        $this->ruangan('Lab Komputer DSFD', ['gedung' => 'Gedung DSFD', 'lantai' => '3']);
        $this->ruangan('Lab Elektro L', ['gedung' => 'Gedung L', 'lantai' => '2']);
        $this->ruangan('Ruang Seminar L', ['gedung' => 'Gedung L', 'lantai' => '4']);

        $this->actingAs($this->peminjam)->get('/ruangan?gedung=Gedung+L')
            ->assertSee('Lab Elektro L')->assertSee('Ruang Seminar L')->assertDontSee('Lab Komputer DSFD');

        $this->actingAs($this->peminjam)->get('/ruangan?gedung=Gedung+L&lantai=4')
            ->assertSee('Ruang Seminar L')->assertDontSee('Lab Elektro L');

        $this->actingAs($this->peminjam)->get('/ruangan?q=LAB+KOMPUTER')
            ->assertSee('Lab Komputer DSFD')->assertDontSee('Ruang Seminar L');
    }

    public function test_room_filter_rejects_end_time_not_after_start(): void
    {
        $this->ruangan('Lab Komputer A');

        $this->actingAs($this->peminjam)->get('/ruangan?'.$this->slot('10:00', '09:00'))
            ->assertOk()->assertSee('Jam selesai harus lebih besar dari jam mulai.');

        $this->actingAs($this->peminjam)->get('/ruangan?'.$this->slot('10:00', '10:00'))
            ->assertOk()->assertSee('Jam selesai harus lebih besar dari jam mulai.');
    }

    public function test_room_detail_shows_schedule_and_booking_link(): void
    {
        $lab = $this->ruangan('Lab Komputer A');
        $this->booking($lab, '13:00', '15:00', keperluan: 'Seminar Kerja Praktik');

        $this->actingAs($this->peminjam)->get("/ruangan/{$lab->id}?".$this->slot('08:00', '10:00'))
            ->assertOk()
            ->assertSee('Lab Komputer A')
            ->assertSee('30 unit PC')
            ->assertSee('Seminar Kerja Praktik')
            ->assertSee('Tersedia untuk dipinjam')
            ->assertSee(e(route('peminjaman.create', ['jenis' => 'ruangan', 'ruangan_id' => $lab->id, 'tanggal' => $this->besok, 'jam_mulai' => '08:00', 'jam_selesai' => '10:00'])), false);
    }

    // ---------- UC-02 Katalog Alat ----------

    public function test_alat_catalog_search_kategori_and_availability_filters(): void
    {
        $this->alat('Osiloskop Rigol', ['kategori' => 'Elektronika']);
        $this->alat('Kamera Canon', ['kategori' => 'Multimedia']);
        $this->alat('Function Generator', ['kategori' => 'Elektronika', 'jumlah_stok' => 0]);
        $this->alat('Solder Rusak', ['kategori' => 'Elektronika', 'jumlah_stok' => 0, 'stok_rusak' => 5]);
        $this->alat('Multimeter Campuran', ['kategori' => 'Elektronika', 'jumlah_stok' => 2, 'stok_rusak' => 3]);

        $this->actingAs($this->peminjam)->get('/alat?q=OSILOSKOP')
            ->assertOk()->assertSee('Osiloskop Rigol')->assertDontSee('Kamera Canon');

        $this->actingAs($this->peminjam)->get('/alat?kategori=Multimedia')
            ->assertOk()->assertSee('Kamera Canon')->assertDontSee('Osiloskop Rigol');

        $this->actingAs($this->peminjam)->get('/alat?ketersediaan=tersedia')
            ->assertOk()->assertSee('Osiloskop Rigol')->assertSee('Multimeter Campuran')->assertDontSee('Function Generator')->assertDontSee('Solder Rusak');

        $this->actingAs($this->peminjam)->get('/alat?ketersediaan=habis')
            ->assertOk()->assertSee('Function Generator')->assertSee('Solder Rusak')->assertDontSee('Osiloskop Rigol')->assertDontSee('Multimeter Campuran');
    }

    public function test_zero_stock_shows_badge_and_disables_borrow_button(): void
    {
        $habis = $this->alat('Function Generator', ['jumlah_stok' => 0]);
        $ada = $this->alat('Osiloskop Rigol');

        $this->actingAs($this->peminjam)->get('/alat')
            ->assertOk()
            ->assertSee('Habis / Tidak Tersedia')
            ->assertSee('Tidak Dapat Dipinjam')
            ->assertSee(e(route('peminjaman.create', ['jenis' => 'alat', 'alat_id' => $ada->id])), false)
            ->assertDontSee(e(route('peminjaman.create', ['jenis' => 'alat', 'alat_id' => $habis->id])), false);
    }
}
