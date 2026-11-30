<?php

namespace Tests\Feature\Peminjam;

use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** UC-06: Status & riwayat peminjaman, e-tiket PDF, dan akses surat izin (anti-IDOR). */
class RiwayatEtiketTest extends TestCase
{
    use RefreshDatabase;

    private User $saya;

    private User $orangLain;

    protected function setUp(): void
    {
        parent::setUp();
        $this->saya = User::factory()->create(['nama' => 'Farhan Nabil']);
        $this->orangLain = User::factory()->create();
    }

    private function milik(User $user, string $status, array $attr = []): Peminjaman
    {
        return Peminjaman::factory()->status($status)->create(['user_id' => $user->id, ...$attr]);
    }

    // ---------- Riwayat ----------

    public function test_navbar_links_to_riwayat(): void
    {
        $this->actingAs($this->saya)->get('/dashboard')->assertSee(route('riwayat.index'), false);
    }

    public function test_riwayat_shows_only_own_transactions_with_stats(): void
    {
        $a = $this->milik($this->saya, Peminjaman::STATUS_MENUNGGU);
        $b = $this->milik($this->saya, Peminjaman::STATUS_DISETUJUI);
        $c = $this->milik($this->orangLain, Peminjaman::STATUS_DISETUJUI);

        $this->actingAs($this->saya)->get('/riwayat')->assertOk()
            ->assertSee($a->kode_booking)->assertSee($b->kode_booking)->assertDontSee($c->kode_booking)
            ->assertSee('2 Peminjaman')->assertSee('1 Pengajuan')
            ->assertSee(route('riwayat.etiket', $b), false)
            ->assertDontSee(route('riwayat.etiket', $a), false);
    }

    public function test_riwayat_filters_by_status_and_search(): void
    {
        $tunggu = $this->milik($this->saya, Peminjaman::STATUS_MENUNGGU, ['keperluan' => 'Praktikum Sistem Operasi']);
        $setuju = $this->milik($this->saya, Peminjaman::STATUS_DISETUJUI, ['keperluan' => 'Seminar HIMA TI']);

        $this->actingAs($this->saya)->get('/riwayat?status=disetujui')
            ->assertSee($setuju->kode_booking)->assertDontSee($tunggu->kode_booking);

        $this->actingAs($this->saya)->get('/riwayat?q=SEMINAR')
            ->assertSee($setuju->kode_booking)->assertDontSee($tunggu->kode_booking);
    }

    public function test_rejection_reason_is_displayed(): void
    {
        $this->milik($this->saya, Peminjaman::STATUS_DITOLAK, ['alasan_penolakan' => 'Jadwal bentrok dengan Rapat Senat Fakultas.']);

        $this->actingAs($this->saya)->get('/riwayat')->assertOk()
            ->assertSee('Alasan ditolak:')
            ->assertSee('Jadwal bentrok dengan Rapat Senat Fakultas.')
            ->assertSee('Alasan Penolakan dari Admin')
            ->assertSee('Ajukan Ulang');
    }

    public function test_admin_cannot_open_riwayat(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/riwayat')->assertForbidden();
    }

    // ---------- E-tiket PDF ----------

    public function test_owner_can_download_pdf_ticket_when_approved(): void
    {
        $p = $this->milik($this->saya, Peminjaman::STATUS_DISETUJUI, ['verified_by' => User::factory()->admin()->create()->id]);

        $response = $this->actingAs($this->saya)->get("/riwayat/{$p->id}/etiket");

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString("e-tiket-{$p->kode_booking}.pdf", $response->headers->get('content-disposition'));
    }

    public function test_ticket_view_contains_required_data(): void
    {
        $admin = User::factory()->admin()->create(['nama' => 'Admin Lab']);
        $p = $this->milik($this->saya, Peminjaman::STATUS_DISETUJUI, ['verified_by' => $admin->id, 'keperluan' => 'Seminar HIMA TI']);
        $p->load(['user', 'ruangan', 'alat', 'verifikator']);

        $html = view('pdf.etiket', ['p' => $p, 'logo' => null, 'dicetak' => now()])->render();

        foreach ([$p->kode_booking, 'Farhan Nabil', $this->saya->nim_nip, $p->ruangan->nama_ruang, '08:00', '10:00', 'Seminar HIMA TI', 'Disetujui', 'Admin Lab'] as $teks) {
            $this->assertStringContainsString($teks, $html);
        }
    }

    public function test_ticket_of_other_user_is_forbidden(): void
    {
        $p = $this->milik($this->orangLain, Peminjaman::STATUS_DISETUJUI);

        $this->actingAs($this->saya)->get("/riwayat/{$p->id}/etiket")->assertForbidden();
    }

    public function test_ticket_forbidden_when_not_approved(): void
    {
        foreach ([Peminjaman::STATUS_MENUNGGU, Peminjaman::STATUS_DITOLAK, Peminjaman::STATUS_DIPINJAM, Peminjaman::STATUS_DIKEMBALIKAN] as $status) {
            $p = $this->milik($this->saya, $status);
            $this->actingAs($this->saya)->get("/riwayat/{$p->id}/etiket")->assertForbidden();
        }
    }

    // ---------- Surat izin (disk privat) ----------

    public function test_surat_izin_access_owner_admin_only(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('surat_izin/abc.pdf', '%PDF-1.4 test');
        $p = $this->milik($this->saya, Peminjaman::STATUS_MENUNGGU, ['surat_izin_path' => 'surat_izin/abc.pdf']);

        $this->actingAs($this->saya)->get("/surat-izin/{$p->id}")
            ->assertOk()->assertHeader('content-type', 'application/pdf')->assertHeader('x-content-type-options', 'nosniff');

        $this->actingAs(User::factory()->admin()->create())->get("/surat-izin/{$p->id}?unduh=1")
            ->assertOk()->assertDownload("surat-izin-{$p->kode_booking}.pdf");

        $this->actingAs($this->orangLain)->get("/surat-izin/{$p->id}")->assertForbidden();

        auth()->logout();
        $this->get("/surat-izin/{$p->id}")->assertRedirect('/login');
    }

    public function test_surat_izin_missing_file_returns_404(): void
    {
        Storage::fake('local');
        $p = $this->milik($this->saya, Peminjaman::STATUS_MENUNGGU, ['surat_izin_path' => 'surat_izin/hilang.pdf']);

        $this->actingAs($this->saya)->get("/surat-izin/{$p->id}")->assertNotFound();
    }

    public function test_private_disk_is_not_publicly_served(): void
    {
        $this->assertFalse(config('filesystems.disks.local.serve'));
        $this->assertSame(storage_path('app/private'), config('filesystems.disks.local.root'));
    }
}
