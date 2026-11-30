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
 * sampai pengembalian, termasuk efek ke stok, e-tiket, kalender, riwayat, dan laporan.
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
        $this->osiloskop = Alat::create(['nama_alat' => 'Osiloskop Rigol', 'kategori' => 'Elektronika', 'jumlah_stok' => 5, 'kondisi' => 'Baik']);
    }

    private function ajukanAlat(int $jumlah, string $kembali): Peminjaman
    {
        $this->actingAs($this->peminjam)->post('/peminjaman', [
            'jenis' => 'alat', 'alat_id' => $this->osiloskop->id, 'jumlah_pinjam' => (string) $jumlah,
            'tanggal_pinjam' => today()->toDateString(), 'tanggal_kembali' => $kembali,
            'kategori_kegiatan' => 'kelas', 'keperluan' => 'Praktikum Elektronika Dasar',
        ])->assertRedirect('/dashboard')->assertSessionHasNoErrors();

        return Peminjaman::latest('id')->first();
    }

    private function stok(): int
    {
        return $this->osiloskop->fresh()->jumlah_stok;
    }

    /** IT-01: Pengajuan → Disetujui (stok berkurang) → Dipinjam → Dikembalikan Baik (stok pulih). */
    public function test_it01_full_cycle_with_good_return_restores_stock(): void
    {
        $p = $this->ajukanAlat(2, today()->addDays(2)->toDateString());
        $this->assertSame(Peminjaman::STATUS_MENUNGGU, $p->status);
        $this->assertSame(5, $this->stok());                                   // belum berkurang saat diajukan
        $this->actingAs($this->peminjam)->get("/riwayat/{$p->id}/etiket")->assertForbidden(); // belum disetujui

        // Admin menyetujui.
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/setujui")->assertSessionHasNoErrors();
        $this->assertSame(Peminjaman::STATUS_DISETUJUI, $p->fresh()->status);
        $this->assertSame($this->admin->id, $p->fresh()->verified_by);
        $this->assertSame(3, $this->stok());

        // E-tiket tersedia saat Disetujui.
        $this->actingAs($this->peminjam)->get("/riwayat/{$p->id}/etiket")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->admin)->get('/admin/kalender?view=hari')->assertSee(route('admin.verifikasi.show', $p), false);

        // Diserahkan.
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/serahkan")->assertSessionHasNoErrors();
        $this->assertSame(Peminjaman::STATUS_DIPINJAM, $p->fresh()->status);
        $this->assertSame(3, $this->stok());
        $this->actingAs($this->peminjam)->get("/riwayat/{$p->id}/etiket")->assertForbidden(); // bukan Disetujui lagi
        $this->actingAs($this->admin)->get('/admin/pengembalian')->assertSee($p->kode_booking);

        // Dikembalikan dalam kondisi baik, tepat waktu.
        $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", ['kondisi' => 'baik'])->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame(Peminjaman::STATUS_DIKEMBALIKAN, $p->status);
        $this->assertFalse($p->is_terlambat);
        $this->assertNotNull($p->waktu_kembali_aktual);
        $this->assertSame(5, $this->stok());

        // Tercermin di riwayat & laporan.
        $this->actingAs($this->peminjam)->get('/riwayat?status=selesai')->assertSee($p->kode_booking)->assertSee('Dikembalikan');
        $this->actingAs($this->admin)->get('/admin/laporan?status=dikembalikan')->assertSee($p->kode_booking);
    }

    /** IT-02: Pengembalian Rusak/Hilang terlambat → Bermasalah, stok tidak kembali, keterlambatan tercatat. */
    public function test_it02_damaged_late_return_marks_problem_and_keeps_stock(): void
    {
        $p = $this->ajukanAlat(2, today()->toDateString());
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/setujui");
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/serahkan");
        $this->assertSame(3, $this->stok());

        // Dua hari setelah tanggal kembali rencana.
        $this->travel(2)->days();

        $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", ['kondisi' => 'rusak'])
            ->assertSessionHasErrors('catatan_pengembalian');                 // catatan wajib
        $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", ['kondisi' => 'rusak', 'catatan_pengembalian' => 'Layar retak saat praktikum.'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'terlambat'));

        $p->refresh();
        $this->assertSame(Peminjaman::STATUS_BERMASALAH, $p->status);
        $this->assertTrue($p->is_terlambat);
        $this->assertSame('[Rusak] Layar retak saat praktikum.', $p->catatan_pengembalian);
        $this->assertSame(3, $this->stok());                                    // stok tidak dipulihkan

        $this->actingAs($this->peminjam)->get('/riwayat')->assertSee('Terlambat dikembalikan')->assertSee('Layar retak saat praktikum.');
        $this->actingAs($this->admin)->get('/admin/laporan?status=bermasalah')->assertSee($p->kode_booking)->assertSee('Terlambat');
    }

    public function test_it02_lost_item_also_keeps_stock(): void
    {
        $p = $this->ajukanAlat(1, today()->addDay()->toDateString());
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/setujui");
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/serahkan");

        $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", ['kondisi' => 'hilang', 'catatan_pengembalian' => 'Hilang di ruang praktikum.']);

        $this->assertSame(Peminjaman::STATUS_BERMASALAH, $p->fresh()->status);
        $this->assertFalse($p->fresh()->is_terlambat);
        $this->assertSame(4, $this->stok());
    }

    public function test_room_cycle_with_permit_approval_and_conflict_guard(): void
    {
        $lab = Ruangan::create(['nama_ruang' => 'Aula FT', 'gedung' => 'Gedung L', 'lantai' => '1', 'kapasitas' => 200, 'status' => 'Tersedia']);
        $lain = User::factory()->create();
        $slot = ['jenis' => 'ruangan', 'ruangan_id' => $lab->id, 'tanggal_pinjam' => today()->addDays(3)->toDateString(), 'jam_mulai' => '09:00', 'jam_selesai' => '12:00'];

        // Acara lain wajib surat; kelas tidak.
        $this->actingAs($this->peminjam)->post('/peminjaman', $slot + ['kategori_kegiatan' => 'acara_lain', 'keperluan' => 'Seminar Nasional'])
            ->assertSessionHasErrors('surat_izin');
        $this->actingAs($this->peminjam)->post('/peminjaman', $slot + ['kategori_kegiatan' => 'acara_lain', 'keperluan' => 'Seminar Nasional',
            'surat_izin' => UploadedFile::fake()->create('surat.pdf', 500, 'application/pdf')])->assertSessionHasNoErrors();
        $this->actingAs($lain)->post('/peminjaman', ['jam_mulai' => '10:00', 'jam_selesai' => '11:00'] + $slot + ['kategori_kegiatan' => 'kelas', 'keperluan' => 'Kuliah pengganti'])
            ->assertSessionHasNoErrors();                                        // pengajuan menunggu belum mengunci slot

        [$seminar, $kuliah] = Peminjaman::orderBy('id')->get()->all();

        // Admin bisa membuka surat, lalu menyetujui seminar; kuliah yang bentrok tidak bisa disetujui.
        $this->actingAs($this->admin)->get("/surat-izin/{$seminar->id}")->assertOk();
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$seminar->id}/setujui")->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$kuliah->id}/setujui")->assertSessionHasErrors('aksi');
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$kuliah->id}/tolak", ['alasan_penolakan' => 'Bentrok dengan Seminar Nasional.']);

        // Pengajuan baru di slot yang sama sekarang langsung ditolak sistem.
        $this->actingAs($lain)->post('/peminjaman', $slot + ['kategori_kegiatan' => 'kelas', 'keperluan' => 'Kuliah lagi'])
            ->assertSessionHasErrors('jam_mulai');

        $this->actingAs($this->peminjam)->get("/riwayat/{$seminar->id}/etiket")->assertOk();
        $this->actingAs($lain)->get('/riwayat')->assertSee('Bentrok dengan Seminar Nasional.');
        $this->actingAs($lain)->get("/riwayat/{$kuliah->id}/etiket")->assertForbidden();
    }
}
