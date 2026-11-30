<?php

namespace Tests\Feature\Admin;

use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Jadwal & Kalender Penggunaan admin. */
class KalenderTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Ruangan $lab;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-10-15 09:00')); // Kamis
        $this->admin = User::factory()->admin()->create();
        $this->lab = Ruangan::create(['nama_ruang' => 'Lab Komputer A', 'gedung' => 'Gedung DSFD', 'lantai' => '3', 'kapasitas' => 40, 'status' => 'Tersedia']);
    }

    private function jadwal(string $tanggal, string $status, string $keperluan, string $mulai = '08:00', string $selesai = '10:00'): Peminjaman
    {
        return Peminjaman::factory()->ruangan($this->lab, $mulai, $selesai)->status($status)
            ->create(['tanggal_pinjam' => $tanggal, 'keperluan' => $keperluan]);
    }

    public function test_peminjam_forbidden(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/kalender')->assertForbidden();
    }

    public function test_month_view_shows_only_approved_and_borrowed(): void
    {
        $setuju = $this->jadwal('2026-10-15', Peminjaman::STATUS_DISETUJUI, 'Pelatihan desain UI');
        $pakai = $this->jadwal('2026-10-20', Peminjaman::STATUS_DIPINJAM, 'Praktikum jaringan');
        $tunggu = $this->jadwal('2026-10-16', Peminjaman::STATUS_MENUNGGU, 'Rapat belum disetujui');
        $tolak = $this->jadwal('2026-10-17', Peminjaman::STATUS_DITOLAK, 'Acara ditolak');
        $bulanLain = $this->jadwal('2026-11-03', Peminjaman::STATUS_DISETUJUI, 'Kegiatan November');

        $this->actingAs($this->admin)->get('/admin/kalender?view=bulan&tanggal=2026-10-15')->assertOk()
            ->assertSee('Oktober 2026')
            ->assertSee(route('admin.verifikasi.show', $setuju), false)
            ->assertSee(route('admin.verifikasi.show', $pakai), false)
            ->assertDontSee(route('admin.verifikasi.show', $tunggu), false)
            ->assertDontSee(route('admin.verifikasi.show', $tolak), false)
            ->assertDontSee(route('admin.verifikasi.show', $bulanLain), false);
    }

    public function test_week_and_day_views(): void
    {
        $kamis = $this->jadwal('2026-10-15', Peminjaman::STATUS_DISETUJUI, 'Agenda Kamis');
        $senin = $this->jadwal('2026-10-12', Peminjaman::STATUS_DISETUJUI, 'Agenda Senin', '13:00', '15:00');
        $mingguDepan = $this->jadwal('2026-10-19', Peminjaman::STATUS_DISETUJUI, 'Agenda minggu depan');

        $this->actingAs($this->admin)->get('/admin/kalender?view=minggu&tanggal=2026-10-15')->assertOk()
            ->assertSee(route('admin.verifikasi.show', $kamis), false)
            ->assertSee(route('admin.verifikasi.show', $senin), false)
            ->assertDontSee(route('admin.verifikasi.show', $mingguDepan), false);

        $this->actingAs($this->admin)->get('/admin/kalender?view=hari&tanggal=2026-10-12')->assertOk()
            ->assertSee('Senin, 12 Oktober 2026')
            ->assertSee('Agenda Senin')
            ->assertSee('13:00')
            ->assertDontSee('Agenda Kamis');
    }

    public function test_multi_day_tool_loan_appears_on_each_day(): void
    {
        $alat = Alat::create(['nama_alat' => 'Kamera Canon', 'kategori' => 'Multimedia', 'jumlah_stok' => 2, 'kondisi' => 'Baik']);
        $p = Peminjaman::factory()->alat($alat)->status(Peminjaman::STATUS_DIPINJAM)
            ->create(['tanggal_pinjam' => '2026-10-13', 'tanggal_kembali' => '2026-10-16']);

        foreach (['2026-10-13', '2026-10-14', '2026-10-16'] as $hari) {
            $this->actingAs($this->admin)->get("/admin/kalender?view=hari&tanggal={$hari}")->assertSee('Kamera Canon');
        }
        $this->actingAs($this->admin)->get('/admin/kalender?view=hari&tanggal=2026-10-17')->assertDontSee(route('admin.verifikasi.show', $p), false);
    }

    public function test_filter_jenis_and_invalid_params_fall_back(): void
    {
        $ruang = $this->jadwal('2026-10-15', Peminjaman::STATUS_DISETUJUI, 'Agenda ruangan');
        $alat = Peminjaman::factory()->alat()->status(Peminjaman::STATUS_DISETUJUI)->create(['tanggal_pinjam' => '2026-10-15', 'tanggal_kembali' => '2026-10-15']);

        $this->actingAs($this->admin)->get('/admin/kalender?jenis=alat')
            ->assertSee(route('admin.verifikasi.show', $alat), false)
            ->assertDontSee(route('admin.verifikasi.show', $ruang), false);

        $this->actingAs($this->admin)->get('/admin/kalender?view=tahun&tanggal=bukan-tanggal')->assertOk()->assertSee('Oktober 2026');
    }

    public function test_navigation_links(): void
    {
        $this->actingAs($this->admin)->get('/admin/kalender?view=bulan&tanggal=2026-10-15')
            ->assertSee('tanggal=2026-09-01', false)
            ->assertSee('tanggal=2026-11-01', false);
    }
}
