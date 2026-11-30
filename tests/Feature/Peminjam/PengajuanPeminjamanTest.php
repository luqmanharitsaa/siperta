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

/** UC-04 Pengajuan Alat & UC-05 Pengajuan Ruangan. */
class PengajuanPeminjamanTest extends TestCase
{
    use RefreshDatabase;

    private User $peminjam;

    private Alat $osiloskop;

    private Ruangan $lab;

    private string $besok;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');

        $this->peminjam = User::factory()->create();
        $this->besok = today()->addDay()->toDateString();
        $this->osiloskop = Alat::create(['nama_alat' => 'Osiloskop Rigol', 'kategori' => 'Elektronika', 'jumlah_stok' => 3, 'kondisi' => 'Baik']);
        $this->lab = Ruangan::create(['nama_ruang' => 'Lab Komputer A', 'gedung' => 'Gedung DSFD', 'lantai' => '3', 'kapasitas' => 40, 'status' => 'Tersedia']);
    }

    private function pdf(int $kb = 200, string $name = 'surat-izin.pdf'): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kb, 'application/pdf');
    }

    private function alatPayload(array $o = []): array
    {
        return array_merge([
            'jenis' => 'alat', 'alat_id' => $this->osiloskop->id, 'jumlah_pinjam' => '2',
            'tanggal_pinjam' => $this->besok, 'tanggal_kembali' => today()->addDays(3)->toDateString(),
            'kategori_kegiatan' => 'kelas', 'keperluan' => 'Praktikum Elektronika Dasar',
        ], $o);
    }

    private function ruanganPayload(array $o = []): array
    {
        return array_merge([
            'jenis' => 'ruangan', 'ruangan_id' => $this->lab->id, 'tanggal_pinjam' => $this->besok,
            'jam_mulai' => '08:00', 'jam_selesai' => '10:00',
            // Default ruangan + acara_lain (wajib surat) agar jalur upload tetap teruji.
            'kategori_kegiatan' => 'acara_lain', 'keperluan' => 'Workshop Pemrograman Web', 'surat_izin' => $this->pdf(),
        ], $o);
    }

    private function disetujui(Ruangan $r, string $mulai, string $selesai, string $status = Peminjaman::STATUS_DISETUJUI): void
    {
        static $n = 0;
        $p = new Peminjaman([
            'jenis' => 'ruangan', 'ruangan_id' => $r->id, 'tanggal_pinjam' => $this->besok,
            'jam_mulai' => "{$mulai}:00", 'jam_selesai' => "{$selesai}:00", 'keperluan' => 'Kegiatan lain',
        ]);
        $p->kode_booking = sprintf('SPR-20260101-X%03d', ++$n);
        $p->user_id = User::factory()->create()->id;
        $p->status = $status;
        $p->save();
    }

    private function kirim(array $payload)
    {
        return $this->actingAs($this->peminjam)->from('/peminjaman/create')->post('/peminjaman', $payload);
    }

    // ---------- Halaman form ----------

    public function test_form_preselects_alat_from_catalog(): void
    {
        $this->actingAs($this->peminjam)->get("/peminjaman/create?jenis=alat&alat_id={$this->osiloskop->id}")
            ->assertOk()
            ->assertSee('Formulir Peminjaman Ruangan &amp; Alat', false)
            ->assertSee('name="jumlah_pinjam"', false)
            ->assertSee('name="tanggal_kembali"', false)
            ->assertDontSee('name="jam_mulai"', false)
            ->assertSee('data-stok="3"', false);

        $this->assertMatchesRegularExpression(
            '/<option value="'.$this->osiloskop->id.'" data-stok="3"\s+selected/',
            $this->actingAs($this->peminjam)->get("/peminjaman/create?jenis=alat&alat_id={$this->osiloskop->id}")->getContent()
        );
    }

    public function test_form_ruangan_mode_prefills_slot(): void
    {
        $this->actingAs($this->peminjam)
            ->get("/peminjaman/create?jenis=ruangan&ruangan_id={$this->lab->id}&tanggal={$this->besok}&jam_mulai=13:00&jam_selesai=15:00")
            ->assertOk()
            ->assertSee('name="jam_mulai"', false)
            ->assertSee('value="13:00"', false)
            ->assertSee('value="15:00"', false)
            ->assertSee('value="'.$this->besok.'"', false);
    }

    // ---------- UC-04 Alat ----------

    public function test_submit_alat_success(): void
    {
        $this->kirim($this->alatPayload(['user_id' => 999, 'status' => 'Dipinjam', 'verified_by' => 1]))
            ->assertRedirect('/riwayat')
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'Disetujui Otomatis oleh Sistem'));

        $p = Peminjaman::sole();
        $this->assertSame($this->peminjam->id, $p->user_id);               // tidak bisa dipalsukan
        $this->assertSame(Peminjaman::STATUS_DISETUJUI, $p->status);      // alat: disetujui otomatis, bukan nilai dari form
        $this->assertNull($p->verified_by);                               // tidak bisa dipalsukan
        $this->assertSame(1, $this->osiloskop->fresh()->jumlah_stok);     // stok baik 3 - 2
        $this->assertSame('alat', $p->jenis);
        $this->assertSame(2, $p->jumlah_pinjam);
        $this->assertNull($p->ruangan_id);
        $this->assertNull($p->jam_mulai);
        $this->assertMatchesRegularExpression('/^SPR-'.now()->format('Ymd').'-[A-Z2-9]{4}$/', $p->kode_booking);
        $this->assertSame('kelas', $p->kategori_kegiatan);
        $this->assertNull($p->surat_izin_path); // alat tidak memerlukan surat
    }

    public function test_alat_quantity_must_be_between_1_and_stock(): void
    {
        foreach (['4' => 'Jumlah pinjam melebihi stok tersedia (3 unit).', '0' => 'Jumlah pinjam minimal 1 unit.',
            '-1' => 'Jumlah pinjam minimal 1 unit.', 'dua' => 'Jumlah pinjam harus berupa bilangan bulat.',
            '1.5' => 'Jumlah pinjam harus berupa bilangan bulat.'] as $jumlah => $msg) {
            $this->kirim($this->alatPayload(['jumlah_pinjam' => $jumlah]))->assertSessionHasErrors(['jumlah_pinjam' => $msg]);
        }

        $this->kirim($this->alatPayload(['jumlah_pinjam' => '3']))->assertSessionHasNoErrors();
        $this->assertSame(1, Peminjaman::count());
        $this->assertSame(0, $this->osiloskop->fresh()->jumlah_stok);

        // Stok baik habis setelah auto-approve: pengajuan berikutnya ditolak.
        $this->kirim($this->alatPayload(['jumlah_pinjam' => '1']))->assertSessionHasErrors('alat_id');
    }

    public function test_alat_return_date_and_purpose_rules(): void
    {
        $this->kirim($this->alatPayload(['tanggal_kembali' => today()->toDateString()]))
            ->assertSessionHasErrors(['tanggal_kembali' => 'Tanggal kembali harus sama dengan atau setelah tanggal pinjam.']);

        $this->kirim($this->alatPayload(['keperluan' => '   ']))
            ->assertSessionHasErrors(['keperluan' => 'Keperluan / nama kegiatan wajib diisi.']);

        $this->kirim($this->alatPayload(['tanggal_pinjam' => today()->subDay()->toDateString()]))
            ->assertSessionHasErrors(['tanggal_pinjam' => 'Tanggal pinjam tidak boleh sebelum hari ini.']);

        // Tanggal kembali = tanggal pinjam diperbolehkan.
        $this->kirim($this->alatPayload(['tanggal_kembali' => $this->besok]))->assertSessionHasNoErrors();
    }

    public function test_cannot_borrow_out_of_stock_or_broken_alat(): void
    {
        $habis = Alat::create(['nama_alat' => 'Function Generator', 'kategori' => 'Elektronika', 'jumlah_stok' => 0, 'kondisi' => 'Baik']);
        // Unit rusak / kalibrasi tidak bisa dipinjam; hanya stok baik yang dihitung.
        $rusak = Alat::create(['nama_alat' => 'Solder', 'kategori' => 'Elektronika', 'jumlah_stok' => 0, 'stok_rusak' => 4, 'stok_perlu_kalibrasi' => 2]);

        $this->kirim($this->alatPayload(['alat_id' => $habis->id, 'jumlah_pinjam' => '1']))
            ->assertSessionHasErrors(['alat_id' => 'Alat Function Generator sedang habis atau tidak tersedia.']);
        $this->kirim($this->alatPayload(['alat_id' => $rusak->id, 'jumlah_pinjam' => '1']))
            ->assertSessionHasErrors('alat_id');

        $this->assertSame(0, Peminjaman::count());
    }

    // ---------- Surat izin ----------

    public function test_surat_izin_must_be_pdf_max_2mb(): void
    {
        $this->kirim($this->ruanganPayload(['surat_izin' => null]))
            ->assertSessionHasErrors(['surat_izin' => 'Surat izin (PDF) wajib diunggah untuk peminjaman ruangan kegiatan di luar kelas.']);

        $this->kirim($this->ruanganPayload(['surat_izin' => UploadedFile::fake()->create('surat.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')]))
            ->assertSessionHasErrors(['surat_izin' => 'Surat izin harus berupa file PDF.']);

        $this->kirim($this->ruanganPayload(['surat_izin' => UploadedFile::fake()->image('surat.jpg')]))
            ->assertSessionHasErrors('surat_izin');

        // Isi bukan PDF walau namanya .pdf
        $this->kirim($this->ruanganPayload(['surat_izin' => UploadedFile::fake()->create('palsu.pdf', 50, 'image/png')]))
            ->assertSessionHasErrors(['surat_izin' => 'Surat izin harus berupa file PDF.']);

        $this->kirim($this->ruanganPayload(['surat_izin' => $this->pdf(2049)]))
            ->assertSessionHasErrors(['surat_izin' => 'Ukuran surat izin maksimal 2 MB (2048 KB).']);

        $this->kirim($this->ruanganPayload(['surat_izin' => $this->pdf(2048)]))->assertSessionHasNoErrors();

        $this->assertSame(1, Peminjaman::count());
        $this->assertCount(1, Storage::disk('local')->allFiles('surat_izin'));
    }

    // ---------- UC-05 Ruangan ----------

    public function test_submit_ruangan_success(): void
    {
        $this->kirim($this->ruanganPayload())->assertRedirect('/riwayat')
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'Menunggu Verifikasi'));

        $p = Peminjaman::sole();
        $this->assertSame('ruangan', $p->jenis);
        $this->assertSame($this->lab->id, $p->ruangan_id);
        $this->assertSame('08:00:00', substr($p->jam_mulai, 0, 8));
        $this->assertSame('10:00:00', substr($p->jam_selesai, 0, 8));
        $this->assertNull($p->alat_id);
        $this->assertSame(Peminjaman::STATUS_MENUNGGU, $p->status);
    }

    public function test_ruangan_time_order_validation(): void
    {
        foreach ([['10:00', '09:00'], ['10:00', '10:00']] as [$mulai, $selesai]) {
            $this->kirim($this->ruanganPayload(['jam_mulai' => $mulai, 'jam_selesai' => $selesai]))
                ->assertSessionHasErrors(['jam_selesai' => 'Jam selesai harus lebih besar dari jam mulai.']);
        }

        $this->kirim($this->ruanganPayload(['jam_mulai' => '25:00']))->assertSessionHasErrors('jam_mulai');
        $this->assertSame(0, Peminjaman::count());
    }

    public function test_ruangan_conflict_rejected_with_alternative_suggestions(): void
    {
        $lain = Ruangan::create(['nama_ruang' => 'Lab Jaringan B', 'gedung' => 'Gedung DSFD', 'lantai' => '3', 'kapasitas' => 35, 'status' => 'Tersedia']);
        $terpakai = Ruangan::create(['nama_ruang' => 'Lab Terpakai C', 'gedung' => 'Gedung DSFD', 'lantai' => '2', 'kapasitas' => 40, 'status' => 'Tersedia']);
        Ruangan::create(['nama_ruang' => 'Lab Rusak D', 'gedung' => 'Gedung DSFD', 'lantai' => '2', 'kapasitas' => 40, 'status' => 'Perbaikan']);

        $this->disetujui($this->lab, '09:00', '11:00');
        $this->disetujui($terpakai, '07:00', '09:30');

        $this->kirim($this->ruanganPayload(['jam_mulai' => '08:00', 'jam_selesai' => '10:00']))
            ->assertRedirect('/peminjaman/create')
            ->assertSessionHasErrors(['jam_mulai' => 'Jadwal bentrok: Lab Komputer A sudah terisi pada 09:00–11:00 WIB di tanggal tersebut. Lihat saran ruangan lain di bawah.'])
            ->assertSessionHas('saran_ruangan', fn ($saran) => collect($saran)->pluck('id')->all() === [$lain->id]);

        $this->assertSame(2, Peminjaman::count()); // tidak ada pengajuan baru
        $this->assertCount(0, Storage::disk('local')->allFiles('surat_izin')); // file tidak tersimpan

        // Saran tampil di form setelah redirect.
        $this->actingAs($this->peminjam)->get('/peminjaman/create?jenis=ruangan')
            ->assertSee('Ruangan lain yang kosong pada jam tersebut')
            ->assertSee('Lab Jaringan B');
    }

    public function test_conflict_check_covers_all_overlap_shapes(): void
    {
        $this->disetujui($this->lab, '09:00', '11:00');

        // Sebagian di depan, sebagian di belakang, di dalam, dan membungkus.
        foreach ([['08:00', '09:30'], ['10:30', '12:00'], ['09:30', '10:30'], ['08:00', '12:00'], ['09:00', '11:00']] as [$mulai, $selesai]) {
            $this->kirim($this->ruanganPayload(['jam_mulai' => $mulai, 'jam_selesai' => $selesai]))
                ->assertSessionHasErrors('jam_mulai');
        }

        $this->assertSame(1, Peminjaman::count());
    }

    public function test_adjacent_pending_or_other_room_is_not_a_conflict(): void
    {
        $this->disetujui($this->lab, '10:00', '12:00');
        $this->disetujui($this->lab, '08:00', '10:00', Peminjaman::STATUS_MENUNGGU);
        $this->disetujui($this->lab, '08:00', '10:00', Peminjaman::STATUS_DITOLAK);

        $this->kirim($this->ruanganPayload(['jam_mulai' => '08:00', 'jam_selesai' => '10:00']))->assertSessionHasNoErrors();
        $this->kirim($this->ruanganPayload(['jam_mulai' => '12:00', 'jam_selesai' => '13:00']))->assertSessionHasNoErrors();

        $this->assertSame(5, Peminjaman::count());
    }

    public function test_dipinjam_status_also_blocks_slot(): void
    {
        $this->disetujui($this->lab, '08:00', '10:00', Peminjaman::STATUS_DIPINJAM);

        $this->kirim($this->ruanganPayload())->assertSessionHasErrors('jam_mulai');
    }

    public function test_cannot_book_room_under_repair(): void
    {
        $this->lab->update(['status' => 'Perbaikan']);

        $this->kirim($this->ruanganPayload())
            ->assertSessionHasErrors(['ruangan_id' => 'Ruangan ini sedang dalam perbaikan dan tidak dapat dipinjam.']);
    }

    public function test_today_start_time_must_be_in_the_future(): void
    {
        $this->travelTo(today()->setTime(14, 0));

        $this->kirim($this->ruanganPayload(['tanggal_pinjam' => today()->toDateString(), 'jam_mulai' => '13:00', 'jam_selesai' => '15:00']))
            ->assertSessionHasErrors('jam_mulai');

        $this->kirim($this->ruanganPayload(['tanggal_pinjam' => today()->toDateString(), 'jam_mulai' => '15:00', 'jam_selesai' => '16:00']))
            ->assertSessionHasNoErrors();
    }

    // ---------- Umum ----------

    public function test_booking_codes_are_unique(): void
    {
        $this->osiloskop->update(['jumlah_stok' => 10]);
        for ($i = 0; $i < 5; $i++) {
            $this->kirim($this->alatPayload(['jumlah_pinjam' => '1']))->assertSessionHasNoErrors();
        }

        $this->assertSame(5, Peminjaman::distinct()->count('kode_booking'));
    }

    public function test_invalid_jenis_rejected(): void
    {
        $this->kirim($this->alatPayload(['jenis' => 'kendaraan']))->assertSessionHasErrors('jenis');
    }

    public function test_admin_cannot_submit_loans(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post('/peminjaman', $this->alatPayload())->assertForbidden();
        $this->assertSame(0, Peminjaman::count());
    }

    public function test_new_loan_appears_on_owner_dashboard(): void
    {
        $this->kirim($this->ruanganPayload());
        $kode = Peminjaman::sole()->kode_booking;

        $this->actingAs($this->peminjam)->get('/dashboard')->assertSee($kode)->assertSee('Menunggu Verifikasi');
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertDontSee($kode);
    }
}
