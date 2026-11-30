<?php

namespace Tests\Feature\Admin;

use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UC-07: Verifikasi peminjaman (setujui, tolak, serahkan alat). */
class VerifikasiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Alat $alat;

    private Ruangan $lab;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->alat = Alat::create(['nama_alat' => 'Osiloskop Rigol', 'kategori' => 'Elektronika', 'jumlah_stok' => 5, 'kondisi' => 'Baik']);
        $this->lab = Ruangan::create(['nama_ruang' => 'Lab Komputer A', 'gedung' => 'Gedung DSFD', 'lantai' => '3', 'kapasitas' => 40, 'status' => 'Tersedia']);
    }

    private function alatMenunggu(int $jumlah = 2): Peminjaman
    {
        return Peminjaman::factory()->alat($this->alat, $jumlah)->create();
    }

    private function ruanganMenunggu(string $mulai = '08:00', string $selesai = '10:00'): Peminjaman
    {
        return Peminjaman::factory()->ruangan($this->lab, $mulai, $selesai)->create();
    }

    // ---------- Akses & daftar ----------

    public function test_peminjam_cannot_access_verification(): void
    {
        $peminjam = User::factory()->create();
        $p = $this->alatMenunggu();

        $this->actingAs($peminjam)->get('/admin/verifikasi')->assertForbidden();
        $this->actingAs($peminjam)->post("/admin/verifikasi/{$p->id}/setujui")->assertForbidden();
        $this->actingAs($peminjam)->post("/admin/verifikasi/{$p->id}/tolak", ['alasan_penolakan' => 'Coba-coba'])->assertForbidden();
        $this->assertSame(Peminjaman::STATUS_MENUNGGU, $p->fresh()->status);
    }

    public function test_sidebar_links_are_active(): void
    {
        $this->actingAs($this->admin)->get('/admin/dashboard')
            ->assertSee(route('admin.verifikasi.index'), false)
            ->assertSee(route('admin.pengembalian.index'), false)
            ->assertSee(route('admin.kalender.index'), false);
    }

    public function test_index_lists_and_filters_by_status_jenis_and_search(): void
    {
        $a = $this->alatMenunggu();
        $r = Peminjaman::factory()->ruangan($this->lab)->status(Peminjaman::STATUS_DITOLAK)->create(['keperluan' => 'Seminar Himpunan']);

        $this->actingAs($this->admin)->get('/admin/verifikasi')->assertOk()
            ->assertSee($a->kode_booking)->assertSee($r->kode_booking)
            ->assertDontSee(route('surat-izin.show', $a), false); // tidak ada file, tidak ada tautan

        $this->actingAs($this->admin)->get('/admin/verifikasi?status=menunggu')
            ->assertSee($a->kode_booking)->assertDontSee($r->kode_booking);

        $this->actingAs($this->admin)->get('/admin/verifikasi?jenis=ruangan')
            ->assertSee($r->kode_booking)->assertDontSee($a->kode_booking);

        $this->actingAs($this->admin)->get('/admin/verifikasi?q=SEMINAR+HIMPUNAN')
            ->assertSee($r->kode_booking)->assertDontSee($a->kode_booking);

        $this->actingAs($this->admin)->get('/admin/verifikasi?q=OSILOSKOP')
            ->assertSee($a->kode_booking)->assertDontSee($r->kode_booking);
    }

    public function test_index_shows_surat_link_when_file_exists(): void
    {
        $p = Peminjaman::factory()->alat($this->alat)->create(['surat_izin_path' => 'surat_izin/x.pdf']);

        $this->actingAs($this->admin)->get('/admin/verifikasi')->assertSee(route('surat-izin.show', $p), false);
    }

    // ---------- Setujui alat ----------

    public function test_approve_alat_decrements_stock_and_sets_verifier(): void
    {
        $p = $this->alatMenunggu(2);

        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/setujui")
            ->assertRedirect("/admin/verifikasi/{$p->id}")
            ->assertSessionHas('success');

        $p->refresh();
        $this->assertSame(Peminjaman::STATUS_DISETUJUI, $p->status);
        $this->assertSame($this->admin->id, $p->verified_by);
        $this->assertSame(3, $this->alat->fresh()->jumlah_stok);
    }

    public function test_approve_alat_rejected_when_stock_ran_out(): void
    {
        $p = $this->alatMenunggu(4);
        $this->alat->update(['jumlah_stok' => 3]); // stok berubah setelah pengajuan dibuat

        $this->actingAs($this->admin)->from("/admin/verifikasi/{$p->id}")->post("/admin/verifikasi/{$p->id}/setujui")
            ->assertRedirect("/admin/verifikasi/{$p->id}")
            ->assertSessionHasErrors(['aksi' => 'Stok baik Osiloskop Rigol tidak cukup: tersedia 3 unit, diajukan 4 unit.']);

        $this->assertSame(Peminjaman::STATUS_MENUNGGU, $p->fresh()->status);
        $this->assertNull($p->fresh()->verified_by);
        $this->assertSame(3, $this->alat->fresh()->jumlah_stok);
    }

    public function test_two_approvals_cannot_oversell_stock(): void
    {
        $this->alat->update(['jumlah_stok' => 3]);
        $p1 = $this->alatMenunggu(2);
        $p2 = $this->alatMenunggu(2);

        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p1->id}/setujui")->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p2->id}/setujui")->assertSessionHasErrors('aksi');

        $this->assertSame(1, $this->alat->fresh()->jumlah_stok);
        $this->assertSame(Peminjaman::STATUS_MENUNGGU, $p2->fresh()->status);
    }

    public function test_cannot_approve_twice(): void
    {
        $p = $this->alatMenunggu(1);

        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/setujui");
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/setujui")
            ->assertSessionHasErrors(['aksi' => 'Pengajuan ini sudah diproses sebelumnya (status: Disetujui).']);

        $this->assertSame(4, $this->alat->fresh()->jumlah_stok); // hanya berkurang sekali
    }

    // ---------- Setujui ruangan ----------

    public function test_approve_ruangan_without_conflict(): void
    {
        $p = $this->ruanganMenunggu();

        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/setujui")->assertSessionHasNoErrors();

        $this->assertSame(Peminjaman::STATUS_DISETUJUI, $p->fresh()->status);
        $this->assertSame($this->admin->id, $p->fresh()->verified_by);
    }

    public function test_approve_ruangan_rejected_when_overlapping_approved_or_dipinjam(): void
    {
        foreach ([Peminjaman::STATUS_DISETUJUI, Peminjaman::STATUS_DIPINJAM] as $status) {
            Peminjaman::query()->delete();
            Peminjaman::factory()->ruangan($this->lab, '09:00', '11:00')->status($status)->create();
            $p = $this->ruanganMenunggu('10:00', '12:00');

            $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/setujui")->assertSessionHasErrors('aksi');
            $this->assertStringContainsString('jadwal bentrok', session('errors')->first('aksi'));

            $this->assertSame(Peminjaman::STATUS_MENUNGGU, $p->fresh()->status);
        }
    }

    public function test_two_pending_overlapping_requests_only_first_can_be_approved(): void
    {
        $p1 = $this->ruanganMenunggu('08:00', '10:00');
        $p2 = $this->ruanganMenunggu('09:00', '11:00');

        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p1->id}/setujui")->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p2->id}/setujui")->assertSessionHasErrors('aksi');

        // Halaman detail p2 memberi peringatan bentrok dan tombol Setujui dinonaktifkan.
        $this->actingAs($this->admin)->get("/admin/verifikasi/{$p2->id}")->assertOk()->assertSee('Jadwal bentrok')->assertSee($p1->kode_booking);
    }

    public function test_cannot_approve_past_or_repair_room(): void
    {
        $lewat = Peminjaman::factory()->ruangan($this->lab)->create(['tanggal_pinjam' => today()->subDay()->toDateString()]);
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$lewat->id}/setujui")->assertSessionHasErrors('aksi');

        $p = $this->ruanganMenunggu();
        $this->lab->update(['status' => 'Perbaikan']);
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/setujui")->assertSessionHasErrors('aksi');
    }

    // ---------- Tolak ----------

    public function test_reject_requires_reason(): void
    {
        $p = $this->alatMenunggu();

        foreach (['', '   '] as $alasan) {
            $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/tolak", ['alasan_penolakan' => $alasan])
                ->assertSessionHasErrors(['alasan_penolakan' => 'Alasan penolakan wajib diisi.']);
        }

        $this->assertSame(Peminjaman::STATUS_MENUNGGU, $p->fresh()->status);
    }

    public function test_reject_sets_status_reason_and_verifier_without_touching_stock(): void
    {
        $p = $this->alatMenunggu(2);

        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/tolak", ['alasan_penolakan' => '  Surat izin belum ditandatangani pembina.  '])
            ->assertRedirect("/admin/verifikasi/{$p->id}")->assertSessionHas('success');

        $p->refresh();
        $this->assertSame(Peminjaman::STATUS_DITOLAK, $p->status);
        $this->assertSame('Surat izin belum ditandatangani pembina.', $p->alasan_penolakan);
        $this->assertSame($this->admin->id, $p->verified_by);
        $this->assertSame(5, $this->alat->fresh()->jumlah_stok);
    }

    // ---------- Serahkan alat ----------

    public function test_handover_changes_approved_alat_to_dipinjam(): void
    {
        $p = Peminjaman::factory()->alat($this->alat)->status(Peminjaman::STATUS_DISETUJUI)->create();

        $this->actingAs($this->admin)->get("/admin/verifikasi/{$p->id}")->assertSee('Serahkan Alat');
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/serahkan")->assertSessionHasNoErrors();

        $this->assertSame(Peminjaman::STATUS_DIPINJAM, $p->fresh()->status);
    }

    public function test_handover_only_for_approved_alat(): void
    {
        $menunggu = $this->alatMenunggu();
        $ruangan = Peminjaman::factory()->ruangan($this->lab)->status(Peminjaman::STATUS_DISETUJUI)->create();

        $this->actingAs($this->admin)->post("/admin/verifikasi/{$menunggu->id}/serahkan")->assertSessionHasErrors('aksi');
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$ruangan->id}/serahkan")->assertSessionHasErrors('aksi');

        $this->assertSame(Peminjaman::STATUS_MENUNGGU, $menunggu->fresh()->status);
        $this->assertSame(Peminjaman::STATUS_DISETUJUI, $ruangan->fresh()->status);
    }
}
