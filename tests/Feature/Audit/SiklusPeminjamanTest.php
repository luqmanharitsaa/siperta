<?php

namespace Tests\Feature\Audit;

use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * IT-01 & IT-02: integrasi siklus hidup penuh lewat HTTP, dimulai dari pengajuan peminjam
 * sampai pengembalian, termasuk efek ke stok per kondisi, e-tiket, kalender, riwayat, dan laporan.
 */
class SiklusPeminjamanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $peminjam;

    private Alat $osiloskop;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->admin = User::factory()->admin()->create();
        $this->peminjam = User::factory()->create(['prodi_organisasi' => 'Pendidikan Teknik Elektro']);
        $this->osiloskop = Alat::create(['nama_alat' => 'Osiloskop Rigol', 'kategori' => 'Elektronika', 'jumlah_stok' => 5, 'stok_rusak' => 1]);
    }

    private function ajukanAlat(int $jumlah, string $kembali, string $kategori = 'kelas'): Peminjaman
    {
        $this->actingAs($this->peminjam)->post('/peminjaman', [
            'jenis' => 'alat', 'alat_id' => $this->osiloskop->id, 'jumlah_pinjam' => (string) $jumlah,
            'tanggal_pinjam' => today()->toDateString(), 'tanggal_kembali' => $kembali,
            'kategori_kegiatan' => $kategori, 'keperluan' => 'Praktikum Elektronika Dasar',
        ])->assertRedirect('/riwayat')->assertSessionHasNoErrors();

        return Peminjaman::latest('id')->first();
    }

    /** @return array{0: int, 1: int, 2: int} [baik, kalibrasi, rusak] */
    private function stok(): array
    {
        $a = $this->osiloskop->fresh();

        return [$a->jumlah_stok, $a->stok_perlu_kalibrasi, $a->stok_rusak];
    }

    private function kembalikan(Peminjaman $p, int $baik, int $rusak = 0, int $hilang = 0, ?string $catatan = null)
    {
        return $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", [
            'jumlah_baik' => $baik, 'jumlah_rusak' => $rusak, 'jumlah_hilang' => $hilang, 'catatan_pengembalian' => $catatan,
        ]);
    }

    /** IT-01: Pengajuan alat → Disetujui otomatis (stok baik berkurang) → Dipinjam → Dikembalikan semua baik (stok pulih). */
    public function test_it01_full_cycle_with_auto_approval_and_good_return(): void
    {
        $p = $this->ajukanAlat(2, today()->addDays(2)->toDateString());

        // Langsung disetujui otomatis & stok baik berkurang di transaksi yang sama.
        $this->assertSame(Peminjaman::STATUS_DISETUJUI, $p->status);
        $this->assertNull($p->verified_by);
        $this->assertSame([3, 0, 1], $this->stok());

        // Peminjam langsung melihat statusnya di /riwayat dan bisa mencetak e-tiket.
        $this->actingAs($this->peminjam)->get('/riwayat')->assertSee($p->kode_booking)->assertSee('Disetujui Otomatis oleh Sistem');
        $this->actingAs($this->peminjam)->get("/riwayat/{$p->id}/etiket")->assertOk()->assertHeader('content-type', 'application/pdf');

        // Admin: tampil di tab Alat Siap Diambil, kalender, dan detail berlabel otomatis.
        $this->actingAs($this->admin)->get('/admin/verifikasi?jenis=alat&status=disetujui')
            ->assertSee($p->kode_booking)->assertSee(route('admin.verifikasi.serahkan', $p), false);
        $this->actingAs($this->admin)->get('/admin/kalender?view=hari')->assertSee(route('admin.verifikasi.show', $p), false);
        $this->actingAs($this->admin)->get("/admin/verifikasi/{$p->id}")->assertSee('Disetujui Otomatis oleh Sistem')->assertSee('Serahkan Alat');

        // Diserahkan saat barang diambil fisik.
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/serahkan")->assertSessionHasNoErrors();
        $this->assertSame(Peminjaman::STATUS_DIPINJAM, $p->fresh()->status);
        $this->assertSame([3, 0, 1], $this->stok());
        $this->actingAs($this->peminjam)->get("/riwayat/{$p->id}/etiket")->assertForbidden(); // bukan Disetujui lagi
        $this->actingAs($this->admin)->get('/admin/pengembalian')->assertSee($p->kode_booking);

        // Dikembalikan semua baik, tepat waktu.
        $this->kembalikan($p, 2)->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame(Peminjaman::STATUS_DIKEMBALIKAN, $p->status);
        $this->assertFalse($p->is_terlambat);
        $this->assertNotNull($p->waktu_kembali_aktual);
        $this->assertSame([5, 0, 1], $this->stok());

        // Tercermin di riwayat & laporan (verifikator tercatat sebagai sistem).
        $this->actingAs($this->peminjam)->get('/riwayat?status=selesai')->assertSee($p->kode_booking)->assertSee('Dikembalikan');
        $this->actingAs($this->admin)->get('/admin/laporan?status=dikembalikan')->assertSee($p->kode_booking)->assertSee('Disetujui Otomatis oleh Sistem');
    }

    /** IT-02: Pengembalian parsial terlambat → Bermasalah, unit rusak ke stok rusak, hilang tidak kembali, keterlambatan tercatat. */
    public function test_it02_partial_late_return_marks_problem_and_splits_stock(): void
    {
        $p = $this->ajukanAlat(3, today()->toDateString(), 'acara_lain');
        $this->assertSame(Peminjaman::STATUS_DISETUJUI, $p->status); // alat acara lain juga otomatis
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/serahkan");
        $this->assertSame([2, 0, 1], $this->stok());

        // Dua hari setelah tanggal kembali rencana.
        $this->travel(2)->days();

        $this->kembalikan($p, 1, 1, 1)->assertSessionHasErrors('catatan_pengembalian');   // catatan wajib
        $this->kembalikan($p, 1, 1, 0, 'Kurang')->assertSessionHasErrors('jumlah_baik');   // total harus 3
        $this->kembalikan($p, 1, 1, 1, 'Layar retak satu, satu hilang.')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'terlambat'));

        $p->refresh();
        $this->assertSame(Peminjaman::STATUS_BERMASALAH, $p->status);
        $this->assertTrue($p->is_terlambat);
        $this->assertSame('Baik: 1, Rusak: 1, Hilang: 1. Layar retak satu, satu hilang.', $p->catatan_pengembalian);
        $this->assertSame([3, 0, 2], $this->stok());                       // +1 baik, +1 rusak, hilang tidak kembali

        $this->actingAs($this->peminjam)->get('/riwayat')->assertSee('Terlambat dikembalikan')->assertSee('Layar retak satu, satu hilang.');
        $this->actingAs($this->admin)->get('/admin/laporan?status=bermasalah')->assertSee($p->kode_booking)->assertSee('Terlambat');
        $this->actingAs($this->admin)->get('/admin/fasilitas?tab=alat')->assertSee('5 unit')->assertSee('3 Baik · 2 Rusak');
    }

    public function test_it02_all_lost_keeps_stock_unchanged(): void
    {
        $p = $this->ajukanAlat(1, today()->addDay()->toDateString());
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/serahkan");

        $this->kembalikan($p, 0, 0, 1, 'Hilang di ruang praktikum.');

        $this->assertSame(Peminjaman::STATUS_BERMASALAH, $p->fresh()->status);
        $this->assertFalse($p->fresh()->is_terlambat);
        $this->assertSame([4, 0, 1], $this->stok());
    }

    public function test_tool_with_only_damaged_units_cannot_be_borrowed(): void
    {
        $this->osiloskop->update(['jumlah_stok' => 0, 'stok_rusak' => 6]);

        $this->actingAs($this->peminjam)->get('/alat')->assertSee('Habis / Tidak Tersedia');
        $this->actingAs($this->peminjam)->post('/peminjaman', [
            'jenis' => 'alat', 'alat_id' => $this->osiloskop->id, 'jumlah_pinjam' => '1',
            'tanggal_pinjam' => today()->toDateString(), 'tanggal_kembali' => today()->toDateString(),
            'kategori_kegiatan' => 'kelas', 'keperluan' => 'Coba pinjam unit rusak',
        ])->assertSessionHasErrors('alat_id');

        $this->assertSame(0, Peminjaman::count());
    }

    public function test_room_cycle_class_auto_approval_vs_event_verification(): void
    {
        $aula = Ruangan::create(['nama_ruang' => 'Aula FT', 'gedung' => 'Gedung L', 'lantai' => '1', 'kapasitas' => 200, 'status' => 'Tersedia']);
        $lain = User::factory()->create();
        $tanggal = today()->addDays(3)->toDateString();
        $slot = fn (string $mulai, string $selesai) => ['jenis' => 'ruangan', 'ruangan_id' => $aula->id, 'tanggal_pinjam' => $tanggal, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai];

        // Acara lain: wajib surat, tetap Menunggu Verifikasi.
        $this->actingAs($this->peminjam)->post('/peminjaman', $slot('09:00', '12:00') + ['kategori_kegiatan' => 'acara_lain', 'keperluan' => 'Seminar Nasional'])
            ->assertSessionHasErrors('surat_izin');
        $this->actingAs($this->peminjam)->post('/peminjaman', $slot('09:00', '12:00') + ['kategori_kegiatan' => 'acara_lain', 'keperluan' => 'Seminar Nasional',
            'surat_izin' => UploadedFile::fake()->create('surat.pdf', 500, 'application/pdf')])->assertRedirect('/riwayat');
        $seminar = Peminjaman::where('keperluan', 'Seminar Nasional')->sole();
        $this->assertSame(Peminjaman::STATUS_MENUNGGU, $seminar->status);
        $this->actingAs($this->peminjam)->get("/riwayat/{$seminar->id}/etiket")->assertForbidden();

        // Kelas di slot lain: langsung Disetujui otomatis, e-tiket bisa dicetak, muncul di kalender.
        $this->actingAs($lain)->post('/peminjaman', $slot('13:00', '15:00') + ['kategori_kegiatan' => 'kelas', 'keperluan' => 'Kuliah pengganti'])
            ->assertRedirect('/riwayat')->assertSessionHas('success', fn ($m) => str_contains($m, 'Disetujui Otomatis'));
        $kuliah = Peminjaman::where('keperluan', 'Kuliah pengganti')->sole();
        $this->assertSame([Peminjaman::STATUS_DISETUJUI, null], [$kuliah->status, $kuliah->verified_by]);
        $this->actingAs($lain)->get("/riwayat/{$kuliah->id}/etiket")->assertOk();
        $this->actingAs($this->admin)->get("/admin/kalender?view=hari&tanggal={$tanggal}")->assertSee(route('admin.verifikasi.show', $kuliah), false);

        // Kelas yang bentrok dengan jadwal otomatis tadi langsung ditolak sistem.
        $this->actingAs($lain)->post('/peminjaman', $slot('14:00', '16:00') + ['kategori_kegiatan' => 'kelas', 'keperluan' => 'Kuliah bentrok'])
            ->assertSessionHasErrors('jam_mulai');

        // Admin menyetujui seminar (tidak bentrok dengan kuliah 13:00–15:00).
        $this->actingAs($this->admin)->get("/surat-izin/{$seminar->id}")->assertOk();
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$seminar->id}/setujui")->assertSessionHasNoErrors();
        $this->assertSame($this->admin->id, $seminar->fresh()->verified_by);
        $this->actingAs($this->peminjam)->get("/riwayat/{$seminar->id}/etiket")->assertOk();

        // Setelah seminar disetujui, slot 09:00–12:00 tertutup untuk pengajuan kelas.
        $this->actingAs($lain)->post('/peminjaman', $slot('10:00', '11:00') + ['kategori_kegiatan' => 'kelas', 'keperluan' => 'Kuliah pagi'])
            ->assertSessionHasErrors('jam_mulai');
    }

    public function test_class_auto_approval_preempts_pending_event_in_same_slot(): void
    {
        $aula = Ruangan::create(['nama_ruang' => 'Aula FT', 'gedung' => 'Gedung L', 'lantai' => '1', 'kapasitas' => 200, 'status' => 'Tersedia']);
        $slot = ['jenis' => 'ruangan', 'ruangan_id' => $aula->id, 'tanggal_pinjam' => today()->addDays(3)->toDateString(), 'jam_mulai' => '09:00', 'jam_selesai' => '12:00'];

        $this->actingAs($this->peminjam)->post('/peminjaman', $slot + ['kategori_kegiatan' => 'acara_lain', 'keperluan' => 'Seminar',
            'surat_izin' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf')]);
        // Pengajuan menunggu belum mengunci slot, jadi kelas di slot yang sama tetap disetujui otomatis...
        $this->actingAs(User::factory()->create())->post('/peminjaman', $slot + ['kategori_kegiatan' => 'kelas', 'keperluan' => 'Kuliah'])
            ->assertSessionHasNoErrors();

        // ...dan admin tidak bisa lagi menyetujui seminar yang bentrok.
        $seminar = Peminjaman::where('keperluan', 'Seminar')->sole();
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$seminar->id}/setujui")->assertSessionHasErrors('aksi');
        $this->assertSame(Peminjaman::STATUS_MENUNGGU, $seminar->fresh()->status);
    }
}
