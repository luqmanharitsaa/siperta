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
 * Aturan bisnis FT UNJ: surat izin PDF hanya wajib untuk peminjaman RUANGAN
 * dengan kategori ACARA LAIN. Ruangan untuk kelas dan semua peminjaman alat tanpa surat.
 */
class KategoriSuratIzinTest extends TestCase
{
    use RefreshDatabase;

    private User $peminjam;

    private Alat $alat;

    private Ruangan $lab;

    private string $besok;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->peminjam = User::factory()->create();
        $this->besok = today()->addDay()->toDateString();
        $this->alat = Alat::create(['nama_alat' => 'Proyektor Epson', 'kategori' => 'Multimedia', 'jumlah_stok' => 4, 'kondisi' => 'Baik']);
        $this->lab = Ruangan::create(['nama_ruang' => 'Lab Komputer A', 'gedung' => 'Gedung DSFD', 'lantai' => '3', 'kapasitas' => 40, 'status' => 'Tersedia']);
    }

    private function ruangan(string $kategori, array $o = []): array
    {
        return array_merge([
            'jenis' => 'ruangan', 'ruangan_id' => $this->lab->id, 'tanggal_pinjam' => $this->besok,
            'jam_mulai' => '08:00', 'jam_selesai' => '10:00',
            'kategori_kegiatan' => $kategori, 'keperluan' => 'Perkuliahan Basis Data kelas A',
        ], $o);
    }

    private function alat(string $kategori, array $o = []): array
    {
        return array_merge([
            'jenis' => 'alat', 'alat_id' => $this->alat->id, 'jumlah_pinjam' => '1',
            'tanggal_pinjam' => $this->besok, 'tanggal_kembali' => $this->besok,
            'kategori_kegiatan' => $kategori, 'keperluan' => 'Presentasi tugas kelompok',
        ], $o);
    }

    private function kirim(array $payload)
    {
        return $this->actingAs($this->peminjam)->from('/peminjaman/create')->post('/peminjaman', $payload);
    }

    private function pdf(int $kb = 300): UploadedFile
    {
        return UploadedFile::fake()->create('surat.pdf', $kb, 'application/pdf');
    }

    // ---------- (a) Ruangan + kelas tanpa PDF: berhasil ----------

    public function test_a_ruangan_kelas_without_pdf_succeeds(): void
    {
        $this->kirim($this->ruangan('kelas'))
            ->assertRedirect('/riwayat')
            ->assertSessionHasNoErrors();

        $p = Peminjaman::sole();
        $this->assertSame(Peminjaman::KATEGORI_KELAS, $p->kategori_kegiatan);
        $this->assertSame('Perkuliahan Basis Data kelas A', $p->keperluan);
        $this->assertNull($p->surat_izin_path);
        $this->assertSame(Peminjaman::STATUS_DISETUJUI, $p->status); // ruang kelas: disetujui otomatis
        $this->assertNull($p->verified_by);
    }

    public function test_ruangan_kelas_ignores_uploaded_file(): void
    {
        $this->kirim($this->ruangan('kelas', ['surat_izin' => $this->pdf()]))->assertSessionHasNoErrors();

        $this->assertNull(Peminjaman::sole()->surat_izin_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    // ---------- (b) Ruangan + acara_lain tanpa PDF: ditolak ----------

    public function test_b_ruangan_acara_lain_without_pdf_is_rejected(): void
    {
        $this->kirim($this->ruangan('acara_lain'))
            ->assertRedirect('/peminjaman/create')
            ->assertSessionHasErrors(['surat_izin' => 'Surat izin (PDF) wajib diunggah untuk peminjaman ruangan kegiatan di luar kelas.']);

        $this->assertSame(0, Peminjaman::count());
    }

    // ---------- (c) Ruangan + acara_lain dengan PDF valid: berhasil; non-PDF / > 2 MB ditolak ----------

    public function test_c_ruangan_acara_lain_with_valid_pdf_succeeds(): void
    {
        $this->kirim($this->ruangan('acara_lain', ['surat_izin' => $this->pdf(2048)]))
            ->assertRedirect('/riwayat')
            ->assertSessionHasNoErrors();

        $p = Peminjaman::sole();
        $this->assertSame(Peminjaman::KATEGORI_ACARA_LAIN, $p->kategori_kegiatan);
        $this->assertSame(Peminjaman::STATUS_MENUNGGU, $p->status); // acara lain: tetap diverifikasi admin
        $this->assertStringStartsWith('surat_izin/', $p->surat_izin_path);
        Storage::disk('local')->assertExists($p->surat_izin_path);
    }

    public function test_c_ruangan_acara_lain_rejects_non_pdf_and_oversized_files(): void
    {
        $this->kirim($this->ruangan('acara_lain', ['surat_izin' => UploadedFile::fake()->create('surat.docx', 100, 'application/msword')]))
            ->assertSessionHasErrors(['surat_izin' => 'Surat izin harus berupa file PDF.']);

        $this->kirim($this->ruangan('acara_lain', ['surat_izin' => UploadedFile::fake()->image('surat.png')]))
            ->assertSessionHasErrors('surat_izin');

        $this->kirim($this->ruangan('acara_lain', ['surat_izin' => $this->pdf(2049)]))
            ->assertSessionHasErrors(['surat_izin' => 'Ukuran surat izin maksimal 2 MB (2048 KB).']);

        $this->assertSame(0, Peminjaman::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    // ---------- (d) Alat (kelas maupun acara_lain) tanpa PDF: berhasil ----------

    public function test_d_alat_without_pdf_succeeds_for_both_categories(): void
    {
        foreach (['kelas', 'acara_lain'] as $kategori) {
            $this->kirim($this->alat($kategori))->assertRedirect('/riwayat')->assertSessionHasNoErrors();
        }

        $this->assertSame(['acara_lain', 'kelas'], Peminjaman::orderBy('kategori_kegiatan')->pluck('kategori_kegiatan')->all());
        $this->assertSame(0, Peminjaman::whereNotNull('surat_izin_path')->count());
        $this->assertSame(2, Peminjaman::where('status', Peminjaman::STATUS_DISETUJUI)->whereNull('verified_by')->count());
        $this->assertSame(2, $this->alat->fresh()->jumlah_stok); // 4 - 1 - 1
    }

    public function test_alat_ignores_uploaded_file_even_if_invalid(): void
    {
        // File apa pun di tab Alat diabaikan, termasuk yang tidak valid.
        $this->kirim($this->alat('acara_lain', ['surat_izin' => UploadedFile::fake()->create('virus.exe', 5000)]))
            ->assertSessionHasNoErrors();

        $this->assertNull(Peminjaman::sole()->surat_izin_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    // ---------- Validasi kategori ----------

    public function test_kategori_is_required_and_restricted(): void
    {
        $this->kirim($this->ruangan('kelas', ['kategori_kegiatan' => null]))
            ->assertSessionHasErrors(['kategori_kegiatan' => 'Pilih jenis / kategori kegiatan.']);

        $this->kirim($this->alat('seminar'))
            ->assertSessionHasErrors(['kategori_kegiatan' => 'Kategori kegiatan hanya boleh Keperluan Kelas atau Acara Lain.']);

        $this->kirim($this->ruangan('kelas', ['keperluan' => '']))
            ->assertSessionHasErrors('keperluan');

        $this->assertSame(0, Peminjaman::count());
    }

    // ---------- Tampilan form ----------

    public function test_form_shows_category_dropdown_and_hides_upload_on_alat_tab(): void
    {
        $alat = $this->actingAs($this->peminjam)->get('/peminjaman/create?jenis=alat')->assertOk()
            ->assertSee('Jenis / Kategori Kegiatan')
            ->assertSee('Keperluan Kelas / Perkuliahan')
            ->assertSee('Acara Lain / Kegiatan di Luar Kelas')
            ->assertDontSee('name="surat_izin"', false);

        // Dropdown berada tepat di atas kotak "Nama Kegiatan / Keperluan".
        $html = $alat->getContent();
        $this->assertLessThan(strpos($html, 'name="keperluan"'), strpos($html, 'name="kategori_kegiatan"'));

        // Tab Ruangan: kotak upload ada tetapi tersembunyi & non-aktif sampai "Acara Lain" dipilih.
        $ruangan = $this->actingAs($this->peminjam)->get('/peminjaman/create?jenis=ruangan')->assertOk()
            ->assertSee('name="surat_izin"', false)->getContent();
        $this->assertMatchesRegularExpression('/data-surat-wrapper\s+class="hidden"/', $ruangan);
        $this->assertMatchesRegularExpression('/name="surat_izin"[^>]*disabled/s', $ruangan);
    }

    // ---------- Tampilan admin & riwayat ----------

    public function test_admin_and_riwayat_show_category_and_no_broken_surat_link(): void
    {
        $tanpaSurat = Peminjaman::factory()->ruangan($this->lab)->create(['user_id' => $this->peminjam->id]);
        $denganSurat = Peminjaman::factory()->ruangan($this->lab, '13:00', '15:00')->acaraLain('surat_izin/ada.pdf')->create(['user_id' => $this->peminjam->id]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get('/admin/verifikasi')->assertOk()
            ->assertSee('Keperluan Kelas / Perkuliahan')
            ->assertSee('Acara Lain / Kegiatan di Luar Kelas')
            ->assertSee('Tidak memerlukan surat')
            ->assertSee(route('surat-izin.show', $denganSurat), false)
            ->assertDontSee(route('surat-izin.show', $tanpaSurat), false);

        $this->actingAs($admin)->get("/admin/verifikasi/{$tanpaSurat->id}")->assertOk()
            ->assertSee('Kategori kegiatan')->assertSee('Keperluan Kelas / Perkuliahan')
            ->assertSee('Tidak memerlukan surat')
            ->assertDontSee(route('surat-izin.show', $tanpaSurat), false);

        $this->actingAs($this->peminjam)->get('/riwayat')->assertOk()
            ->assertSee('Keperluan Kelas / Perkuliahan')
            ->assertSee('Tidak memerlukan surat')
            ->assertDontSee(route('surat-izin.show', $tanpaSurat), false);
    }

    public function test_surat_route_returns_clean_404_without_file(): void
    {
        $p = Peminjaman::factory()->ruangan($this->lab)->create(['user_id' => $this->peminjam->id]);

        $this->actingAs($this->peminjam)->get("/surat-izin/{$p->id}")
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Pengajuan ini tidak memerlukan surat izin');

        // Pemeriksaan kepemilikan tetap didahulukan: user lain mendapat 403, bukan 404.
        $this->actingAs(User::factory()->create())->get("/surat-izin/{$p->id}")->assertForbidden()->assertSee('Akses Ditolak');
    }
}
