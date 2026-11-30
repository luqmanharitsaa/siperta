<?php

namespace Tests\Feature\Admin;

use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use App\Support\LaporanFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;
use ZipArchive;

/** UC-11: Laporan & Rekapitulasi (filter, ringkasan, PDF, Excel, RBAC). */
class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $elektro;

    private User $informatika;

    private Ruangan $lab;

    private Alat $kamera;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-10-15 09:00'));
        $this->admin = User::factory()->admin()->create(['nama' => 'Admin Lab FT']);
        $this->elektro = User::factory()->create(['nama' => 'Nadia Aulia', 'prodi_organisasi' => 'Pendidikan Teknik Elektro']);
        $this->informatika = User::factory()->create(['nama' => 'Rizky Pratama', 'prodi_organisasi' => 'Pendidikan Teknik Informatika']);
        $this->lab = Ruangan::create(['nama_ruang' => 'Lab Komputer Terpadu', 'gedung' => 'Gedung DSFD', 'lantai' => '3', 'kapasitas' => 40, 'status' => 'Tersedia']);
        $this->kamera = Alat::create(['nama_alat' => 'Kamera DSLR Kit', 'kategori' => 'Multimedia', 'jumlah_stok' => 4, 'kondisi' => 'Baik']);
    }

    private function ruangan(User $u, string $tanggal, string $status, array $attr = []): Peminjaman
    {
        return Peminjaman::factory()->ruangan($this->lab)->status($status)
            ->create(['user_id' => $u->id, 'tanggal_pinjam' => $tanggal, ...$attr]);
    }

    private function alat(User $u, string $tanggal, string $status, array $attr = []): Peminjaman
    {
        return Peminjaman::factory()->alat($this->kamera)->status($status)
            ->create(['user_id' => $u->id, 'tanggal_pinjam' => $tanggal, 'tanggal_kembali' => $tanggal, ...$attr]);
    }

    /** Data contoh: 3 transaksi Oktober + 1 September. */
    private function dataContoh(): array
    {
        return [
            'a' => $this->ruangan($this->elektro, '2026-10-02', Peminjaman::STATUS_DISETUJUI, ['keperluan' => 'Seminar HIMA Elektro', 'kategori_kegiatan' => 'acara_lain', 'verified_by' => $this->admin->id]),
            'b' => $this->alat($this->informatika, '2026-10-10', Peminjaman::STATUS_DITOLAK, ['keperluan' => 'Dokumentasi BEM', 'alasan_penolakan' => 'Surat belum lengkap.']),
            'c' => $this->alat($this->elektro, '2026-10-20', Peminjaman::STATUS_DIKEMBALIKAN, ['keperluan' => 'Praktikum Fotografi']),
            'sep' => $this->ruangan($this->informatika, '2026-09-25', Peminjaman::STATUS_DISETUJUI, ['keperluan' => 'Kegiatan September']),
        ];
    }

    // ---------- RBAC ----------

    public function test_only_admin_can_access_reports(): void
    {
        $this->dataContoh();
        foreach (['/admin/laporan', '/admin/laporan/pdf', '/admin/laporan/excel'] as $url) {
            $this->actingAs($this->elektro)->get($url)->assertForbidden();
        }
        auth()->logout();
        $this->get('/admin/laporan/excel')->assertRedirect('/login');
    }

    public function test_sidebar_menu_points_to_laporan(): void
    {
        $this->actingAs($this->admin)->get('/admin/laporan')->assertOk()
            ->assertSee('Laporan &amp; Rekapitulasi Peminjaman', false)
            ->assertSee('href="'.route('admin.laporan.index').'"', false);
    }

    // ---------- Filter & ringkasan ----------

    public function test_default_period_is_current_month_with_summary(): void
    {
        $d = $this->dataContoh();

        $this->actingAs($this->admin)->get('/admin/laporan')->assertOk()
            ->assertSee('01 Oktober 2026 – 31 Oktober 2026')
            ->assertSee($d['a']->kode_booking)->assertSee($d['b']->kode_booking)->assertSee($d['c']->kode_booking)
            ->assertDontSee($d['sep']->kode_booking)
            ->assertSee('data-ringkasan="total">3', false)
            ->assertSee('1 ruangan · 2 alat')
            ->assertSee('66,7%')                                   // 2 lolos dari 3 diputuskan
            ->assertSee('Pendidikan Teknik Elektro')
            ->assertSee('Acara Lain / Kegiatan di Luar Kelas')     // kolom kategori kegiatan
            ->assertSee('Keperluan Kelas / Perkuliahan')
            ->assertSee(e(route('admin.laporan.pdf', ['dari' => '2026-10-01', 'sampai' => '2026-10-31'])), false);
    }

    public function test_filters_date_range_jenis_status_and_prodi(): void
    {
        $d = $this->dataContoh();
        $get = fn (string $q) => $this->actingAs($this->admin)->get('/admin/laporan?'.$q)->assertOk();

        $get('dari=2026-09-01&sampai=2026-10-05')
            ->assertSee($d['sep']->kode_booking)->assertSee($d['a']->kode_booking)->assertDontSee($d['c']->kode_booking);

        $get('jenis=alat')->assertSee($d['b']->kode_booking)->assertSee($d['c']->kode_booking)->assertDontSee($d['a']->kode_booking);

        $get('status=ditolak')->assertSee($d['b']->kode_booking)->assertDontSee($d['a']->kode_booking)->assertDontSee($d['c']->kode_booking);

        // Prodi: pencarian ILIKE tidak peka huruf besar/kecil dan sebagian kata.
        $get('prodi=teknik+ELEKTRO')->assertSee($d['a']->kode_booking)->assertSee($d['c']->kode_booking)->assertDontSee($d['b']->kode_booking);

        $get('jenis=alat&status=dikembalikan&prodi=elektro')->assertSee($d['c']->kode_booking)->assertSee('data-ringkasan="total">1', false);
    }

    public function test_end_date_before_start_date_is_rejected(): void
    {
        $d = $this->dataContoh();

        $this->actingAs($this->admin)->get('/admin/laporan?dari=2026-10-20&sampai=2026-10-01')->assertOk()
            ->assertSee('Tanggal &quot;sampai&quot; harus sama dengan atau setelah tanggal &quot;dari&quot;.', false)
            ->assertSee($d['a']->kode_booking); // kembali ke bulan berjalan

        $this->actingAs($this->admin)->get('/admin/laporan/pdf?dari=2026-10-20&sampai=2026-10-01')
            ->assertRedirect()->assertSessionHasErrors('sampai');
        $this->actingAs($this->admin)->get('/admin/laporan/excel?jenis=kendaraan')
            ->assertRedirect()->assertSessionHasErrors('jenis');
    }

    public function test_empty_result_shows_message_and_disables_exports(): void
    {
        $this->dataContoh();

        $res = $this->actingAs($this->admin)->get('/admin/laporan?dari=2026-01-01&sampai=2026-01-31')->assertOk()
            ->assertSee('Tidak ada data pada filter yang dipilih')
            ->assertSee('aria-disabled="true"', false);
        $this->assertStringNotContainsString(route('admin.laporan.pdf'), $res->getContent());
        $this->assertStringNotContainsString(route('admin.laporan.excel'), $res->getContent());

        // Akses langsung ke URL ekspor juga ditolak.
        $this->actingAs($this->admin)->get('/admin/laporan/pdf?dari=2026-01-01&sampai=2026-01-31')
            ->assertRedirect(route('admin.laporan.index', ['dari' => '2026-01-01', 'sampai' => '2026-01-31']))
            ->assertSessionHas('error', 'Tidak ada data pada filter yang dipilih, sehingga laporan tidak dapat diunduh.');
        $this->actingAs($this->admin)->get('/admin/laporan/excel?dari=2026-01-01&sampai=2026-01-31')->assertRedirect()->assertSessionHas('error');
    }

    public function test_transactions_are_paginated_with_filters_kept(): void
    {
        for ($i = 1; $i <= 18; $i++) {
            $this->ruangan($this->elektro, '2026-10-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), Peminjaman::STATUS_DISETUJUI);
        }

        $this->actingAs($this->admin)->get('/admin/laporan?jenis=ruangan')->assertOk()
            ->assertSee('Menampilkan 1–15 dari 18 transaksi')
            ->assertSee('jenis=ruangan&amp;page=2', false);

        $this->actingAs($this->admin)->get('/admin/laporan?jenis=ruangan&page=2')->assertOk()
            ->assertSee('Menampilkan 16–18 dari 18 transaksi');
    }

    // ---------- PDF ----------

    public function test_pdf_download(): void
    {
        $this->dataContoh();

        $res = $this->actingAs($this->admin)->get('/admin/laporan/pdf?jenis=alat');

        $res->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $res->getContent());
        $this->assertStringContainsString('laporan-peminjaman-20261001-20261031.pdf', $res->headers->get('content-disposition'));
    }

    public function test_pdf_content_has_letterhead_filters_summary_and_rows(): void
    {
        $d = $this->dataContoh();
        $filter = LaporanFilter::dari(['jenis' => 'alat', 'prodi' => 'elektro']);

        $html = view('pdf.laporan', [
            'filter' => $filter, 'ringkasan' => $filter->ringkasan(), 'items' => $filter->transaksi()->get(),
            'logo' => null, 'dicetak' => now(), 'admin' => $this->admin,
        ])->render();

        foreach (['UNIVERSITAS NEGERI JAKARTA', 'FAKULTAS TEKNIK', 'LAPORAN REKAPITULASI PEMINJAMAN',
            '01 Oktober 2026 – 31 Oktober 2026', 'Alat', 'elektro', 'Ringkasan Statistik', 'Rekapitulasi per Prodi / Organisasi',
            $d['c']->kode_booking, 'Praktikum Fotografi', 'Kamera DSLR Kit', 'Admin Lab FT'] as $teks) {
            $this->assertStringContainsString($teks, $html, "PDF tidak memuat: {$teks}");
        }
        $this->assertStringNotContainsString($d['a']->kode_booking, $html);
        $this->assertStringNotContainsString($d['b']->kode_booking, $html);
    }

    // ---------- Excel ----------

    public function test_excel_export_is_real_xlsx_with_filtered_rows(): void
    {
        $d = $this->dataContoh();

        $res = $this->actingAs($this->admin)->get('/admin/laporan/excel?dari=2026-09-01&sampai=2026-10-31&jenis=ruangan');
        $res->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->assertDownload('laporan-peminjaman-20260901-20261031.xlsx');

        $path = $res->baseResponse->getFile()->getPathname();

        try {
            $reader = new Reader;
            $reader->open($path);
            $sheets = [];
            foreach ($reader->getSheetIterator() as $sheet) {
                $rows = [];
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = $row->toArray();
                }
                $sheets[$sheet->getName()] = $rows;
            }
            $reader->close();

            $this->assertSame(['Transaksi', 'Ringkasan'], array_keys($sheets));
            $trx = $sheets['Transaksi'];
            $headerIndex = array_search('No', array_column($trx, 0), true);
            $this->assertNotFalse($headerIndex);
            $this->assertSame(['No', 'Kode Booking', 'Tanggal Pinjam'], array_slice($trx[$headerIndex], 0, 3));
            $this->assertContains('Kategori Kegiatan', $trx[$headerIndex]);

            $data = array_slice($trx, $headerIndex + 1);
            $this->assertCount(2, $data); // hanya ruangan: a (Okt) + sep (Sep)
            $kode = array_column($data, 1);
            $this->assertEqualsCanonicalizing([$d['a']->kode_booking, $d['sep']->kode_booking], $kode);
            $this->assertSame('25/09/2026', $data[0][2]);
            $this->assertContains('Acara Lain / Kegiatan di Luar Kelas', $data[1]);
            $this->assertSame((string) $this->elektro->nim_nip, $data[1][9]); // NIM sebagai teks

            $metrik = array_column($sheets['Ringkasan'], 1, 0);
            $this->assertSame(2, $metrik['Total peminjaman']);

            // Header tebal & lebar kolom diatur.
            $zip = new ZipArchive;
            $zip->open($path);
            $this->assertStringContainsString('<b/>', $zip->getFromName('xl/styles.xml'));
            $this->assertStringContainsString('<cols>', $zip->getFromName('xl/worksheets/sheet1.xml'));
            $zip->close();
        } finally {
            @unlink($path);
        }
    }
}
