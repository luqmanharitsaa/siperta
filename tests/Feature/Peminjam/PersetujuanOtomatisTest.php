<?php

namespace Tests\Feature\Peminjam;

use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Revisi alur: redirect ke /riwayat, auto-approve alat & ruang kelas, label "Disetujui Otomatis oleh Sistem",
 * dan ketersediaan alat murni dari stok kondisi baik.
 */
class PersetujuanOtomatisTest extends TestCase
{
    use RefreshDatabase;

    private User $peminjam;

    private User $admin;

    private Alat $kamera;

    private Ruangan $lab;

    private string $besok;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->peminjam = User::factory()->create(['nama' => 'Farhan Nabil']);
        $this->admin = User::factory()->admin()->create(['nama' => 'Admin Lab']);
        $this->kamera = Alat::create(['nama_alat' => 'Kamera DSLR', 'kategori' => 'Multimedia', 'jumlah_stok' => 2, 'stok_rusak' => 3]);
        $this->lab = Ruangan::create(['nama_ruang' => 'Lab Komputer A', 'gedung' => 'Gedung DSFD', 'lantai' => '3', 'kapasitas' => 40, 'status' => 'Tersedia']);
        $this->besok = today()->addDay()->toDateString();
    }

    private function alat(int $jumlah, string $kategori = 'kelas'): array
    {
        return ['jenis' => 'alat', 'alat_id' => $this->kamera->id, 'jumlah_pinjam' => (string) $jumlah,
            'tanggal_pinjam' => $this->besok, 'tanggal_kembali' => $this->besok, 'kategori_kegiatan' => $kategori, 'keperluan' => 'Dokumentasi kelas'];
    }

    private function ruangan(string $kategori, array $o = []): array
    {
        return array_merge(['jenis' => 'ruangan', 'ruangan_id' => $this->lab->id, 'tanggal_pinjam' => $this->besok,
            'jam_mulai' => '08:00', 'jam_selesai' => '10:00', 'kategori_kegiatan' => $kategori, 'keperluan' => 'Kuliah Basis Data'], $o);
    }

    // ---------- Redirect ke /riwayat ----------

    public function test_every_successful_submission_redirects_to_riwayat_with_flash(): void
    {
        $this->actingAs($this->peminjam)->post('/peminjaman', $this->alat(1))
            ->assertRedirect('/riwayat')->assertSessionHas('success', fn ($m) => str_contains($m, 'Disetujui Otomatis oleh Sistem'));

        $this->actingAs($this->peminjam)->post('/peminjaman', $this->ruangan('kelas'))
            ->assertRedirect('/riwayat')->assertSessionHas('success', fn ($m) => str_contains($m, 'Disetujui Otomatis oleh Sistem'));

        $this->actingAs($this->peminjam)->post('/peminjaman', $this->ruangan('acara_lain', ['jam_mulai' => '13:00', 'jam_selesai' => '15:00',
            'surat_izin' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf')]))
            ->assertRedirect('/riwayat')->assertSessionHas('success', fn ($m) => str_contains($m, 'Menunggu Verifikasi'));

        // Flash tampil di halaman riwayat.
        $this->actingAs($this->peminjam)->withSession(['success' => 'Peminjaman SPR-X langsung Disetujui Otomatis oleh Sistem.'])
            ->get('/riwayat')->assertSee('Peminjaman SPR-X langsung Disetujui Otomatis oleh Sistem.');
    }

    public function test_failed_submission_stays_on_form(): void
    {
        $this->actingAs($this->peminjam)->from('/peminjaman/create')->post('/peminjaman', $this->alat(9))
            ->assertRedirect('/peminjaman/create')->assertSessionHasErrors('jumlah_pinjam');
    }

    // ---------- Auto-approve & stok ----------

    public function test_consecutive_tool_requests_cannot_make_good_stock_negative(): void
    {
        $this->actingAs($this->peminjam)->post('/peminjaman', $this->alat(2))->assertSessionHasNoErrors();
        $this->actingAs(User::factory()->create())->post('/peminjaman', $this->alat(1))
            ->assertSessionHasErrors(['alat_id' => 'Alat Kamera DSLR sedang habis atau tidak tersedia.']);

        $k = $this->kamera->fresh();
        $this->assertSame([0, 0, 3], [$k->jumlah_stok, $k->stok_perlu_kalibrasi, $k->stok_rusak]);
        $this->assertSame('Rusak', $k->kondisi); // ringkasan: hanya tersisa unit rusak
        $this->assertSame(1, Peminjaman::count());
    }

    public function test_class_room_is_approved_only_when_slot_is_free(): void
    {
        Peminjaman::factory()->ruangan($this->lab, '09:00', '11:00')->status(Peminjaman::STATUS_DISETUJUI)->create(['tanggal_pinjam' => $this->besok]);

        $this->actingAs($this->peminjam)->post('/peminjaman', $this->ruangan('kelas'))->assertSessionHasErrors('jam_mulai');
        $this->actingAs($this->peminjam)->post('/peminjaman', $this->ruangan('kelas', ['jam_mulai' => '11:00', 'jam_selesai' => '12:00']))
            ->assertSessionHasNoErrors();

        $this->assertSame(Peminjaman::STATUS_DISETUJUI, Peminjaman::where('keperluan', 'Kuliah Basis Data')->sole()->status);
    }

    // ---------- Label otomatis ----------

    public function test_auto_approval_label_in_ticket_detail_and_riwayat(): void
    {
        $this->actingAs($this->peminjam)->post('/peminjaman', $this->ruangan('kelas'));
        $p = Peminjaman::sole()->load(['user', 'ruangan', 'alat', 'verifikator']);

        $this->assertTrue($p->isOtomatis());
        $this->assertSame('Disetujui Otomatis oleh Sistem', $p->labelVerifikator());

        $html = view('pdf.etiket', ['p' => $p, 'logo' => null, 'dicetak' => now()])->render();
        $this->assertStringContainsString('Disetujui Otomatis oleh Sistem', $html);
        $this->actingAs($this->peminjam)->get("/riwayat/{$p->id}/etiket")->assertOk();

        $this->actingAs($this->peminjam)->get('/riwayat')->assertSee('Disetujui Otomatis oleh Sistem');
        $this->actingAs($this->admin)->get("/admin/verifikasi/{$p->id}")->assertSee('Disetujui Otomatis oleh Sistem');
    }

    public function test_manual_approval_still_shows_admin_name(): void
    {
        $p = Peminjaman::factory()->ruangan($this->lab)->acaraLain()->create(['user_id' => $this->peminjam->id]);
        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/setujui");

        $p = $p->fresh()->load(['user', 'ruangan', 'alat', 'verifikator']);
        $this->assertFalse($p->isOtomatis());
        $html = view('pdf.etiket', ['p' => $p, 'logo' => null, 'dicetak' => now()])->render();
        $this->assertStringContainsString('oleh Admin Lab', $html);
        $this->assertStringNotContainsString('Disetujui Otomatis oleh Sistem', $html);
    }

    // ---------- Admin: Alat Siap Diambil ----------

    public function test_auto_approved_tools_appear_in_ready_for_pickup_tab_with_handover_button(): void
    {
        $this->actingAs($this->peminjam)->post('/peminjaman', $this->alat(1));
        $alat = Peminjaman::sole();
        $ruangKelas = Peminjaman::factory()->ruangan($this->lab, '13:00', '15:00')->status(Peminjaman::STATUS_DISETUJUI)->create();

        $this->actingAs($this->admin)->get('/admin/verifikasi')->assertOk()
            ->assertSee('Alat Siap Diambil')
            ->assertSee(route('admin.verifikasi.serahkan', $alat), false)
            ->assertDontSee(route('admin.verifikasi.serahkan', $ruangKelas), false)
            ->assertSee('Otomatis oleh sistem');

        $this->actingAs($this->admin)->get('/admin/verifikasi?jenis=alat&status=disetujui')->assertOk()
            ->assertSee($alat->kode_booking)->assertDontSee($ruangKelas->kode_booking);

        $this->actingAs($this->admin)->post("/admin/verifikasi/{$alat->id}/serahkan")->assertSessionHasNoErrors();
        $this->assertSame([Peminjaman::STATUS_DIPINJAM, null], [$alat->fresh()->status, $alat->fresh()->verified_by]);
    }

    // ---------- Ketersediaan dari stok baik ----------

    public function test_catalog_counts_only_good_stock_but_shows_damaged_info(): void
    {
        $this->actingAs($this->peminjam)->get('/alat')->assertOk()
            ->assertSee('Kamera DSLR')
            ->assertSee('Pinjam Alat Ini')
            ->assertDontSee('Tidak Dapat Dipinjam') // tombol nonaktif hanya muncul jika stok baik 0
            ->assertSee('+3 unit sedang rusak (tidak dapat dipinjam)');

        $this->actingAs($this->peminjam)->get("/peminjaman/create?jenis=alat&alat_id={$this->kamera->id}")
            ->assertSee('Kamera DSLR — stok baik 2 unit')
            ->assertSee('data-stok="2"', false);
    }

    public function test_admin_dashboard_counts_all_units_in_total(): void
    {
        Peminjaman::factory()->alat($this->kamera, 1)->status(Peminjaman::STATUS_DIPINJAM)
            ->create(['tanggal_pinjam' => today()->toDateString(), 'tanggal_kembali' => today()->toDateString()]);

        // 1 dipinjam / (1 dipinjam + 2 baik + 3 rusak)
        $html = $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/data-metrik="alat">\s*1 \/ 6\s*</', $html);
    }
}
