<?php

namespace Tests\Feature\Admin;

use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Dashboard statistik admin (Figma 2003:8961 / 2003:9290). */
class DashboardStatistikTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Ruangan $lab;

    private Ruangan $seminar;

    private Alat $kamera;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-10-15 09:00'));
        $this->admin = User::factory()->admin()->create();
        $this->lab = Ruangan::create(['nama_ruang' => 'Lab Komputer Terpadu', 'gedung' => 'Gedung DSFD', 'lantai' => '3', 'kapasitas' => 40, 'status' => 'Tersedia']);
        $this->seminar = Ruangan::create(['nama_ruang' => 'Ruang Seminar 1', 'gedung' => 'Gedung L', 'lantai' => '2', 'kapasitas' => 100, 'status' => 'Tersedia']);
        Ruangan::create(['nama_ruang' => 'Ruang Kosong', 'gedung' => 'Gedung L', 'lantai' => '1', 'kapasitas' => 20, 'status' => 'Tersedia']);
        // Stok 3 di rak; 2 unit sedang dipinjam (lihat setUp data) => total 5 unit dikelola.
        $this->kamera = Alat::create(['nama_alat' => 'Kamera DSLR Kit', 'kategori' => 'Multimedia', 'jumlah_stok' => 3, 'kondisi' => 'Baik']);
    }

    private function ruangan(Ruangan $r, string $tanggal, string $status, string $mulai = '08:00', string $selesai = '10:00'): Peminjaman
    {
        return Peminjaman::factory()->ruangan($r, $mulai, $selesai)->status($status)->create(['tanggal_pinjam' => $tanggal]);
    }

    private function metrik(TestResponse $res, string $nama): string
    {
        preg_match('/data-metrik="'.$nama.'">([^<]+)</', $res->getContent(), $m);

        return trim($m[1] ?? '');
    }

    private function grafik(TestResponse $res): array
    {
        preg_match('/<script type="application\/json" id="data-tren">(.*?)<\/script>/s', $res->getContent(), $m);

        return json_decode($m[1] ?? 'null', true) ?? [];
    }

    public function test_peminjam_and_guest_cannot_open_admin_dashboard(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/dashboard')->assertForbidden();
        auth()->logout();
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_metric_cards_use_real_data(): void
    {
        // Oktober: 3 dihitung + 1 ditolak (tidak dihitung). September: 2.
        $this->ruangan($this->lab, '2026-10-15', Peminjaman::STATUS_DISETUJUI);
        $this->ruangan($this->seminar, '2026-10-15', Peminjaman::STATUS_MENUNGGU);
        Peminjaman::factory()->alat($this->kamera, 2)->status(Peminjaman::STATUS_DIPINJAM)
            ->create(['tanggal_pinjam' => '2026-10-14', 'tanggal_kembali' => '2026-10-16']);
        $this->ruangan($this->lab, '2026-10-20', Peminjaman::STATUS_DITOLAK);
        $this->ruangan($this->lab, '2026-09-10', Peminjaman::STATUS_DIKEMBALIKAN);
        $this->ruangan($this->lab, '2026-09-11', Peminjaman::STATUS_DIKEMBALIKAN);

        $res = $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk();

        $this->assertSame('3', $this->metrik($res, 'total'));
        $res->assertSee('50,0%');                                     // 3 vs 2 bulan lalu
        $this->assertSame('1 / 3', $this->metrik($res, 'ruangan'));   // hanya Disetujui/Dipinjam hari ini
        $this->assertSame('2 / 5', $this->metrik($res, 'alat'));      // 2 dipinjam dari 5 unit
        $this->assertSame('1', $this->metrik($res, 'menunggu'));
        $res->assertSee('33% okupansi')->assertSee('40% terpakai');
    }

    public function test_weekly_trend_chart_data(): void
    {
        $this->ruangan($this->lab, '2026-10-02', Peminjaman::STATUS_DISETUJUI);
        $this->ruangan($this->lab, '2026-10-16', Peminjaman::STATUS_DISETUJUI);
        $this->ruangan($this->seminar, '2026-10-17', Peminjaman::STATUS_MENUNGGU);
        $this->ruangan($this->lab, '2026-10-18', Peminjaman::STATUS_DITOLAK); // tidak dihitung
        Peminjaman::factory()->alat($this->kamera)->status(Peminjaman::STATUS_DISETUJUI)->create(['tanggal_pinjam' => '2026-10-30', 'tanggal_kembali' => '2026-10-31']);

        $data = $this->grafik($this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()->assertSee('data-chart="data-tren"', false));

        $this->assertSame(['01–07 Okt', '08–14 Okt', '15–21 Okt', '22–28 Okt', '29–31 Okt'], $data['labels']);
        $this->assertSame([1, 0, 2, 0, 0], $data['ruangan']);
        $this->assertSame([0, 0, 0, 0, 1], $data['alat']);
    }

    public function test_monthly_trend_chart_data(): void
    {
        $this->ruangan($this->lab, '2026-05-10', Peminjaman::STATUS_DIKEMBALIKAN);
        $this->ruangan($this->lab, '2026-08-03', Peminjaman::STATUS_DIKEMBALIKAN);
        $this->ruangan($this->lab, '2026-10-03', Peminjaman::STATUS_DISETUJUI);
        $this->ruangan($this->lab, '2026-04-10', Peminjaman::STATUS_DIKEMBALIKAN); // di luar 6 bulan

        $data = $this->grafik($this->actingAs($this->admin)->get('/admin/dashboard?tren=bulanan')->assertOk()->assertSee('Tren Peminjaman Bulanan'));

        $this->assertSame(['Mei 2026', 'Jun 2026', 'Jul 2026', 'Agt 2026', 'Sep 2026', 'Okt 2026'], $data['labels']);
        $this->assertSame([1, 0, 0, 1, 0, 1], $data['ruangan']);
    }

    public function test_top_facilities_and_today_schedule(): void
    {
        foreach (['2026-10-02', '2026-10-05', '2026-10-15'] as $t) {
            $this->ruangan($this->lab, $t, Peminjaman::STATUS_DISETUJUI);
        }
        $seminarHariIni = $this->ruangan($this->seminar, '2026-10-15', Peminjaman::STATUS_MENUNGGU, '13:00', '15:00');
        $kamera = Peminjaman::factory()->alat($this->kamera)->status(Peminjaman::STATUS_DIPINJAM)->create(['tanggal_pinjam' => '2026-10-14', 'tanggal_kembali' => '2026-10-16']);
        $besok = $this->ruangan($this->seminar, '2026-10-16', Peminjaman::STATUS_DISETUJUI);
        $ditolak = $this->ruangan($this->lab, '2026-10-15', Peminjaman::STATUS_DITOLAK, '15:00', '16:00');

        $res = $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()
            ->assertSee('Fasilitas Paling Sering Dipinjam')
            ->assertSeeInOrder(['Lab Komputer Terpadu', '3×', 'Ruang Seminar 1', '2×']);

        $res->assertSee('Jadwal Penggunaan Hari Ini')
            ->assertSee(route('admin.verifikasi.show', $seminarHariIni), false)
            ->assertSee(route('admin.verifikasi.show', $kamera), false)
            ->assertDontSee(route('admin.verifikasi.show', $besok), false)
            ->assertDontSee(route('admin.verifikasi.show', $ditolak), false)
            ->assertSee('13:00 – 15:00 WIB');
    }

    public function test_empty_state_and_shortcuts(): void
    {
        $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()
            ->assertSee('Belum ada peminjaman pada periode ini')
            ->assertSee('Tidak ada jadwal penggunaan hari ini.')
            ->assertSee(route('admin.laporan.index'), false)
            ->assertSee(route('admin.verifikasi.index', ['status' => 'menunggu']), false)
            ->assertDontSee('data-chart=', false);
    }
}
