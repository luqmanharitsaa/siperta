<?php

namespace Tests\Feature\Audit;

use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * ST-01: audit RBAC & anti-IDOR menyeluruh.
 * Daftar rute diambil langsung dari router, sehingga rute admin/peminjam baru otomatis ikut teruji.
 */
class KeamananAksesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $peminjamA;

    private User $peminjamB;

    /** @var array<string, int> nilai parameter rute => id model yang ada */
    private array $parameter;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->admin = User::factory()->admin()->create();
        $this->peminjamA = User::factory()->create(['nama' => 'Peminjam A']);
        $this->peminjamB = User::factory()->create(['nama' => 'Peminjam B']);

        $ruangan = Ruangan::create(['nama_ruang' => 'Lab Audit', 'gedung' => 'Gedung DSFD', 'lantai' => '1', 'kapasitas' => 10, 'status' => 'Tersedia']);
        $alat = Alat::create(['nama_alat' => 'Alat Audit', 'kategori' => 'Uji', 'jumlah_stok' => 5, 'kondisi' => 'Baik']);
        $milikB = Peminjaman::factory()->ruangan($ruangan)->acaraLain('surat_izin/milik-b.pdf')
            ->status(Peminjaman::STATUS_DISETUJUI)->create(['user_id' => $this->peminjamB->id]);
        Storage::disk('local')->put('surat_izin/milik-b.pdf', '%PDF-1.4 rahasia');

        $this->parameter = [
            'user' => $this->peminjamB->id,
            'ruangan' => $ruangan->id,
            'alat' => $alat->id,
            'peminjaman' => $milikB->id,
            'any' => 'tidak-ada',
        ];
    }

    /** @return array<int, RouteDefinition> */
    private function rute(string $middlewareRole): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RouteDefinition $r) => in_array("role:{$middlewareRole}", $r->gatherMiddleware(), true))
            ->values()
            ->all();
    }

    private function url(RouteDefinition $r): string
    {
        return preg_replace_callback('/\{(\w+)\??\}/', fn ($m) => (string) $this->parameter[$m[1]], '/'.ltrim($r->uri(), '/'));
    }

    private function method(RouteDefinition $r): string
    {
        return collect($r->methods())->reject(fn ($m) => $m === 'HEAD')->first();
    }

    // ---------- RBAC ----------

    public function test_every_admin_route_returns_403_for_peminjam(): void
    {
        $rute = $this->rute(User::ROLE_ADMIN);
        $this->assertGreaterThan(25, count($rute), 'Daftar rute admin tidak terbaca.');

        $stokAwal = Alat::sum('jumlah_stok');
        foreach ($rute as $r) {
            $this->actingAs($this->peminjamA)
                ->call($this->method($r), $this->url($r), ['alasan_penolakan' => 'x', 'kondisi' => 'baik', 'role' => 'admin'])
                ->assertForbidden();
        }

        // Tidak ada efek samping dari percobaan akses.
        $this->assertSame(User::ROLE_PEMINJAM, $this->peminjamA->fresh()->role);
        $this->assertSame(Peminjaman::STATUS_DISETUJUI, Peminjaman::find($this->parameter['peminjaman'])->status);
        $this->assertSame($stokAwal, Alat::sum('jumlah_stok'));
        $this->assertModelExists($this->peminjamB);
    }

    public function test_every_admin_route_redirects_guest_to_login(): void
    {
        foreach ($this->rute(User::ROLE_ADMIN) as $r) {
            $this->call($this->method($r), $this->url($r))->assertRedirect('/login');
        }
    }

    public function test_every_peminjam_route_returns_403_for_admin(): void
    {
        $rute = $this->rute(User::ROLE_PEMINJAM);
        $this->assertGreaterThan(8, count($rute));

        foreach ($rute as $r) {
            $this->actingAs($this->admin)->call($this->method($r), $this->url($r))->assertForbidden();
        }
    }

    public function test_unknown_admin_url_is_403_for_peminjam_and_404_for_admin(): void
    {
        $this->actingAs($this->peminjamA)->get('/admin/rahasia/123')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/rahasia/123')->assertNotFound();
    }

    // ---------- Anti-IDOR: Peminjam A vs milik Peminjam B ----------

    public function test_peminjam_a_cannot_access_documents_of_peminjam_b(): void
    {
        $id = $this->parameter['peminjaman'];

        $this->actingAs($this->peminjamA)->get("/riwayat/{$id}/etiket")->assertForbidden();
        $this->actingAs($this->peminjamA)->get("/surat-izin/{$id}")->assertForbidden();
        $this->actingAs($this->peminjamA)->get("/surat-izin/{$id}?unduh=1")->assertForbidden();

        $kode = Peminjaman::find($id)->kode_booking;
        $this->actingAs($this->peminjamA)->get('/riwayat')->assertOk()->assertDontSee($kode);
        $this->actingAs($this->peminjamA)->get('/dashboard')->assertOk()->assertDontSee($kode);

        // Pemilik sah tetap bisa.
        $this->actingAs($this->peminjamB)->get("/riwayat/{$id}/etiket")->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->peminjamB)->get("/surat-izin/{$id}")->assertOk();
    }

    public function test_admin_can_read_surat_but_cannot_print_borrower_ticket(): void
    {
        $id = $this->parameter['peminjaman'];

        $this->actingAs($this->admin)->get("/surat-izin/{$id}")->assertOk();
        // E-tiket adalah dokumen milik peminjam; admin tidak punya akses ke rute peminjam.
        $this->actingAs($this->admin)->get("/riwayat/{$id}/etiket")->assertForbidden();
    }

    public function test_submission_cannot_spoof_owner_status_or_verifier(): void
    {
        $ruangan = Ruangan::where('nama_ruang', 'Lab Audit')->first();
        $palsu = [
            'user_id' => $this->peminjamB->id, 'status' => 'Disetujui', 'verified_by' => $this->admin->id,
            'kode_booking' => 'SPR-PALSU-0001', 'surat_izin_path' => 'surat_izin/milik-b.pdf',
        ];

        // Ruangan acara lain wajib diverifikasi admin: status "Disetujui" dari form harus diabaikan.
        $this->actingAs($this->peminjamA)->post('/peminjaman', [
            'jenis' => 'ruangan', 'ruangan_id' => $ruangan->id, 'tanggal_pinjam' => today()->addDays(5)->toDateString(),
            'jam_mulai' => '13:00', 'jam_selesai' => '15:00', 'kategori_kegiatan' => 'acara_lain', 'keperluan' => 'Uji pemalsuan data',
            'surat_izin' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ] + $palsu)->assertRedirect('/riwayat')->assertSessionHasNoErrors();

        $p = Peminjaman::where('keperluan', 'Uji pemalsuan data')->sole();
        $this->assertSame($this->peminjamA->id, $p->user_id);
        $this->assertSame(Peminjaman::STATUS_MENUNGGU, $p->status);
        $this->assertNull($p->verified_by);
        $this->assertNotSame('surat_izin/milik-b.pdf', $p->surat_izin_path);
        $this->assertNotSame('SPR-PALSU-0001', $p->kode_booking);

        // Alat (disetujui otomatis): verified_by tetap null & surat tetap null walau dipalsukan.
        $alat = Alat::where('nama_alat', 'Alat Audit')->first();
        $this->actingAs($this->peminjamA)->post('/peminjaman', [
            'jenis' => 'alat', 'alat_id' => $alat->id, 'jumlah_pinjam' => '1',
            'tanggal_pinjam' => today()->addDay()->toDateString(), 'tanggal_kembali' => today()->addDay()->toDateString(),
            'kategori_kegiatan' => 'kelas', 'keperluan' => 'Uji pemalsuan alat', 'status' => 'Dipinjam',
        ] + $palsu)->assertSessionHasNoErrors();

        $a = Peminjaman::where('keperluan', 'Uji pemalsuan alat')->sole();
        $this->assertSame([$this->peminjamA->id, Peminjaman::STATUS_DISETUJUI, null, null], [$a->user_id, $a->status, $a->verified_by, $a->surat_izin_path]);
    }

    public function test_uploaded_permits_are_never_publicly_reachable(): void
    {
        $this->get('/storage/surat_izin/milik-b.pdf')->assertNotFound();
        $this->assertFalse(config('filesystems.disks.local.serve'));
    }
}
