<?php

namespace Tests\Feature\Admin;

use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FasilitasManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    private function ruangan(array $attr = []): Ruangan
    {
        return Ruangan::create(array_merge([
            'nama_ruang' => 'Lab Komputer DSFD 301', 'gedung' => 'Gedung DSFD', 'lantai' => '3',
            'kapasitas' => 40, 'fasilitas' => ['PC'], 'status' => 'Tersedia',
        ], $attr));
    }

    private function alat(array $attr = []): Alat
    {
        return Alat::create(array_merge([
            'nama_alat' => 'Osiloskop Rigol', 'kategori' => 'Elektronika', 'jumlah_stok' => 5, 'kondisi' => 'Baik',
        ], $attr));
    }

    private function pinjam(array $fk, string $status): Peminjaman
    {
        static $n = 0;
        $p = new Peminjaman(array_merge(['tanggal_pinjam' => today(), 'keperluan' => 'Praktikum'], $fk));
        $p->kode_booking = sprintf('SPR-20260101-%04d', ++$n);
        $p->user_id = User::factory()->create()->id;
        $p->status = $status;
        $p->save();

        return $p;
    }

    private function ruanganPayload(array $o = []): array
    {
        return array_merge([
            'nama_ruang' => 'Lab Baru', 'gedung' => 'Gedung L', 'lantai' => '2', 'kapasitas' => '30',
            'fasilitas' => "Proyektor\nAC\n\nAC\n  Whiteboard  ", 'status' => 'Tersedia',
        ], $o);
    }

    private function alatPayload(array $o = []): array
    {
        return array_merge([
            'nama_alat' => 'Multimeter Fluke', 'kategori' => 'Elektronika', 'spesifikasi' => 'True RMS',
            'jumlah_stok' => '10', 'stok_perlu_kalibrasi' => '0', 'stok_rusak' => '0', 'status_kalibrasi' => '',
        ], $o);
    }

    // ---------- Akses ----------

    public function test_peminjam_gets_403_on_all_fasilitas_routes(): void
    {
        $peminjam = User::factory()->create();
        $r = $this->ruangan();
        $a = $this->alat();

        $this->actingAs($peminjam)->get('/admin/fasilitas')->assertForbidden();
        $this->actingAs($peminjam)->post('/admin/ruangan', $this->ruanganPayload())->assertForbidden();
        $this->actingAs($peminjam)->put("/admin/alat/{$a->id}", $this->alatPayload())->assertForbidden();
        $this->actingAs($peminjam)->delete("/admin/ruangan/{$r->id}")->assertForbidden();
        $this->assertModelExists($r);
    }

    public function test_sidebar_links_to_fasilitas(): void
    {
        $this->actingAs($this->admin)->get('/admin/dashboard')
            ->assertSee(route('admin.fasilitas.index'), false);
    }

    // ---------- Daftar, tab, pencarian ----------

    public function test_index_tabs_and_counts(): void
    {
        $this->ruangan(['nama_ruang' => 'Ruang DSFD A']);
        $this->ruangan(['nama_ruang' => 'Ruang Gedung L B', 'gedung' => 'Gedung L']);
        $this->alat(['nama_alat' => 'Kamera Canon']);

        $this->actingAs($this->admin)->get('/admin/fasilitas')->assertOk()
            ->assertSee('Semua (3)')->assertSee('Ruangan Gedung DSFD (1)')
            ->assertSee('Ruangan Gedung L (1)')->assertSee('Alat Praktikum (1)')
            ->assertSee('Ruang DSFD A')->assertSee('Kamera Canon')
            ->assertSee('Ruangan · RNG-', false);

        $this->actingAs($this->admin)->get('/admin/fasilitas?tab=dsfd')->assertOk()
            ->assertSee('Ruang DSFD A')->assertDontSee('Ruang Gedung L B')->assertDontSee('Kamera Canon');

        $this->actingAs($this->admin)->get('/admin/fasilitas?tab=gedung-l')->assertOk()
            ->assertSee('Ruang Gedung L B')->assertDontSee('Ruang DSFD A');

        $this->actingAs($this->admin)->get('/admin/fasilitas?tab=alat')->assertOk()
            ->assertSee('Kamera Canon')->assertDontSee('Ruang DSFD A');

        $this->actingAs($this->admin)->get('/admin/fasilitas?tab=ngawur')->assertSessionHasErrors('tab');
    }

    public function test_search_is_case_insensitive_across_types(): void
    {
        $this->ruangan(['nama_ruang' => 'Lab Elektronika']);
        $this->ruangan(['nama_ruang' => 'Studio Musik']);
        $this->alat(['nama_alat' => 'Solder', 'kategori' => 'Elektronika']);

        $this->actingAs($this->admin)->get('/admin/fasilitas?q=ELEKTRONIKA')->assertOk()
            ->assertSee('Lab Elektronika')->assertSee('Solder')->assertDontSee('Studio Musik');

        $this->actingAs($this->admin)->get('/admin/fasilitas?tab=alat&q=elektronika')->assertOk()
            ->assertSee('Solder')->assertDontSee('Lab Elektronika');
    }

    // ---------- Ruangan (UC-10) ----------

    public function test_create_ruangan(): void
    {
        $this->actingAs($this->admin)->post('/admin/ruangan', $this->ruanganPayload())
            ->assertRedirect('/admin/fasilitas?tab=gedung-l')
            ->assertSessionHas('success', 'Ruangan Lab Baru berhasil ditambahkan.');

        $r = Ruangan::where('nama_ruang', 'Lab Baru')->firstOrFail();
        $this->assertSame(30, $r->kapasitas);
        $this->assertSame(['Proyektor', 'AC', 'Whiteboard'], $r->fasilitas);
    }

    public function test_ruangan_validation(): void
    {
        $this->ruangan(['nama_ruang' => 'Lab Komputer']);

        $this->actingAs($this->admin)->post('/admin/ruangan', $this->ruanganPayload(['nama_ruang' => 'lab komputer']))
            ->assertSessionHasErrors(['nama_ruang' => 'Nama ruangan ini sudah terdaftar.']);

        foreach (['0' => 'Kapasitas minimal 1 orang.', '-5' => 'Kapasitas minimal 1 orang.',
            'abc' => 'Kapasitas harus berupa bilangan bulat.', '2.5' => 'Kapasitas harus berupa bilangan bulat.'] as $value => $msg) {
            $this->actingAs($this->admin)->post('/admin/ruangan', $this->ruanganPayload(['kapasitas' => $value]))
                ->assertSessionHasErrors(['kapasitas' => $msg]);
        }

        $this->actingAs($this->admin)->post('/admin/ruangan', $this->ruanganPayload(['gedung' => 'Gedung X', 'status' => 'Rusak', 'nama_ruang' => '']))
            ->assertSessionHasErrors(['gedung', 'status', 'nama_ruang']);

        $this->assertSame(1, Ruangan::count());
    }

    public function test_update_ruangan_keeps_own_name_unique(): void
    {
        $r = $this->ruangan();

        $this->actingAs($this->admin)->put("/admin/ruangan/{$r->id}", $this->ruanganPayload([
            'nama_ruang' => 'Lab Komputer DSFD 301', 'gedung' => 'Gedung DSFD', 'kapasitas' => '45', 'status' => 'Perbaikan',
        ]))->assertRedirect('/admin/fasilitas?tab=dsfd')->assertSessionHas('success');

        $r->refresh();
        $this->assertSame(45, $r->kapasitas);
        $this->assertSame('Perbaikan', $r->status);
    }

    public function test_delete_ruangan(): void
    {
        $r = $this->ruangan();

        $this->actingAs($this->admin)->delete("/admin/ruangan/{$r->id}")
            ->assertRedirect()->assertSessionHas('success');
        $this->assertModelMissing($r);
    }

    public function test_cannot_delete_ruangan_with_active_or_past_loans(): void
    {
        $aktif = $this->ruangan(['nama_ruang' => 'Ruang Aktif']);
        $this->pinjam(['jenis' => 'ruangan', 'ruangan_id' => $aktif->id], Peminjaman::STATUS_DISETUJUI);

        $this->actingAs($this->admin)->from('/admin/fasilitas')->delete("/admin/ruangan/{$aktif->id}")
            ->assertRedirect('/admin/fasilitas')
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'peminjaman aktif'));
        $this->assertModelExists($aktif);

        $riwayat = $this->ruangan(['nama_ruang' => 'Ruang Riwayat']);
        $this->pinjam(['jenis' => 'ruangan', 'ruangan_id' => $riwayat->id], Peminjaman::STATUS_DIKEMBALIKAN);

        $this->actingAs($this->admin)->from('/admin/fasilitas')->delete("/admin/ruangan/{$riwayat->id}")
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'riwayat peminjaman'));
        $this->assertModelExists($riwayat);
    }

    // ---------- Alat (UC-09) ----------

    public function test_create_alat_including_zero_stock(): void
    {
        $this->actingAs($this->admin)->post('/admin/alat', $this->alatPayload(['jumlah_stok' => '0']))
            ->assertRedirect('/admin/fasilitas?tab=alat')
            ->assertSessionHas('success', 'Alat Multimeter Fluke berhasil ditambahkan.');

        $a = Alat::where('nama_alat', 'Multimeter Fluke')->firstOrFail();
        $this->assertSame(0, $a->jumlah_stok);
        $this->assertNull($a->status_kalibrasi);
    }

    public function test_alat_stock_validation_rejects_negative_text_and_decimal(): void
    {
        // UT-09: berlaku untuk ketiga kolom stok per kondisi.
        foreach (['jumlah_stok' => 'Stok baik', 'stok_perlu_kalibrasi' => 'Stok perlu kalibrasi', 'stok_rusak' => 'Stok rusak'] as $field => $label) {
            foreach (['-1' => "{$label} tidak boleh negatif.",
                'sepuluh' => "{$label} harus berupa bilangan bulat (tanpa huruf atau desimal).",
                '1.5' => "{$label} harus berupa bilangan bulat (tanpa huruf atau desimal)."] as $value => $msg) {
                $this->actingAs($this->admin)->post('/admin/alat', $this->alatPayload([$field => $value]))
                    ->assertSessionHasErrors([$field => $msg]);
            }
        }

        $this->actingAs($this->admin)->post('/admin/alat', $this->alatPayload(['jumlah_stok' => '']))
            ->assertSessionHasErrors(['jumlah_stok' => 'Stok baik wajib diisi.']);

        $this->assertSame(0, Alat::count());
    }

    public function test_create_alat_with_stock_per_condition_and_derived_kondisi(): void
    {
        $this->actingAs($this->admin)->post('/admin/alat', $this->alatPayload([
            'jumlah_stok' => '2', 'stok_perlu_kalibrasi' => '0', 'stok_rusak' => '3',
            'kondisi' => 'Rusak', // input kondisi manual diabaikan: kondisi dihitung otomatis
        ]))->assertRedirect('/admin/fasilitas?tab=alat');

        $a = Alat::sole();
        $this->assertSame([2, 0, 3], [$a->jumlah_stok, $a->stok_perlu_kalibrasi, $a->stok_rusak]);
        $this->assertSame(5, $a->totalUnit());
        $this->assertSame('Baik', $a->kondisi);
        $this->assertSame('2 Baik · 3 Rusak', $a->rincianStok());

        $this->actingAs($this->admin)->get('/admin/fasilitas?tab=alat')->assertOk()
            ->assertSee('5 unit')->assertSee('2 Baik · 3 Rusak');

        // Stok kalibrasi/rusak kosong dianggap 0.
        $this->actingAs($this->admin)->post('/admin/alat', $this->alatPayload(['nama_alat' => 'Solder', 'jumlah_stok' => '4', 'stok_perlu_kalibrasi' => '', 'stok_rusak' => '']))
            ->assertSessionHasNoErrors();
        $solder = Alat::where('nama_alat', 'Solder')->firstOrFail();
        $this->assertSame([4, 0, 0], [$solder->jumlah_stok, $solder->stok_perlu_kalibrasi, $solder->stok_rusak]);
    }

    public function test_kondisi_summary_is_synced_even_without_model_events(): void
    {
        // Seeder memakai WithoutModelEvents: ringkasan kondisi harus tetap benar.
        $alat = Alat::withoutEvents(fn () => Alat::create(['nama_alat' => 'Function Generator', 'kategori' => 'Elektronika', 'jumlah_stok' => 0, 'stok_rusak' => 2]));
        $this->assertSame('Rusak', $alat->fresh()->kondisi);

        Alat::withoutEvents(fn () => $alat->update(['stok_perlu_kalibrasi' => 1]));
        $this->assertSame('Perlu Kalibrasi', $alat->fresh()->kondisi);

        Alat::withoutEvents(fn () => $alat->update(['jumlah_stok' => 3]));
        $this->assertSame('Baik', $alat->fresh()->kondisi);
    }

    public function test_seeder_contains_mixed_stock_tool(): void
    {
        $this->seed();

        $multimeter = Alat::where('nama_alat', 'like', 'Multimeter%')->firstOrFail();
        $this->assertSame([12, 0, 3], [$multimeter->jumlah_stok, $multimeter->stok_perlu_kalibrasi, $multimeter->stok_rusak]);
        $this->assertSame('Baik', $multimeter->kondisi);
        $this->assertSame('Rusak', Alat::where('nama_alat', 'like', 'Function Generator%')->value('kondisi'));
        $this->assertSame('Baik', Alat::where('nama_alat', 'like', 'Jangka Sorong%')->value('kondisi'));
    }

    public function test_kondisi_summary_follows_stock_breakdown(): void
    {
        $this->assertSame('Baik', Alat::ringkasKondisi(1, 5, 5));
        $this->assertSame('Perlu Kalibrasi', Alat::ringkasKondisi(0, 2, 5));
        $this->assertSame('Rusak', Alat::ringkasKondisi(0, 0, 3));
        $this->assertSame('Baik', Alat::ringkasKondisi(0, 0, 0));
    }

    public function test_update_alat(): void
    {
        $a = $this->alat();

        $this->actingAs($this->admin)->put("/admin/alat/{$a->id}", $this->alatPayload([
            'nama_alat' => 'Osiloskop Rigol', 'jumlah_stok' => '0', 'stok_perlu_kalibrasi' => '7', 'stok_rusak' => '1', 'status_kalibrasi' => 'Jadwal Mar 2026',
        ]))->assertRedirect('/admin/fasilitas?tab=alat')->assertSessionHas('success');

        $a->refresh();
        $this->assertSame([0, 7, 1], [$a->jumlah_stok, $a->stok_perlu_kalibrasi, $a->stok_rusak]);
        $this->assertSame('Perlu Kalibrasi', $a->kondisi);
    }

    public function test_delete_alat(): void
    {
        $a = $this->alat();

        $this->actingAs($this->admin)->delete("/admin/alat/{$a->id}")->assertRedirect()->assertSessionHas('success');
        $this->assertModelMissing($a);
    }

    public function test_cannot_delete_alat_while_borrowed(): void
    {
        $a = $this->alat();
        $this->pinjam(['jenis' => 'alat', 'alat_id' => $a->id, 'jumlah_pinjam' => 1], Peminjaman::STATUS_DIPINJAM);

        $this->actingAs($this->admin)->from('/admin/fasilitas')->delete("/admin/alat/{$a->id}")
            ->assertRedirect('/admin/fasilitas')
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'masih sedang dipinjam'));
        $this->assertModelExists($a);
    }

    public function test_cannot_delete_alat_with_pending_request_or_loan_history(): void
    {
        $menunggu = $this->alat(['nama_alat' => 'Alat Menunggu']);
        $this->pinjam(['jenis' => 'alat', 'alat_id' => $menunggu->id, 'jumlah_pinjam' => 1], Peminjaman::STATUS_MENUNGGU);

        $this->actingAs($this->admin)->from('/admin/fasilitas')->delete("/admin/alat/{$menunggu->id}")
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'menunggu verifikasi atau sudah disetujui'));
        $this->assertModelExists($menunggu);

        $riwayat = $this->alat(['nama_alat' => 'Alat Riwayat']);
        $this->pinjam(['jenis' => 'alat', 'alat_id' => $riwayat->id, 'jumlah_pinjam' => 1], Peminjaman::STATUS_DIKEMBALIKAN);

        $this->actingAs($this->admin)->from('/admin/fasilitas')->delete("/admin/alat/{$riwayat->id}")
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'riwayat peminjaman'));
        $this->assertModelExists($riwayat);
    }

    public function test_cannot_delete_ruangan_with_pending_request(): void
    {
        $r = $this->ruangan(['nama_ruang' => 'Ruang Menunggu']);
        $this->pinjam(['jenis' => 'ruangan', 'ruangan_id' => $r->id], Peminjaman::STATUS_MENUNGGU);

        $this->actingAs($this->admin)->from('/admin/fasilitas')->delete("/admin/ruangan/{$r->id}")
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'peminjaman aktif'));
        $this->assertModelExists($r);
    }

    public function test_form_pages_render(): void
    {
        $r = $this->ruangan();
        $a = $this->alat();

        $this->actingAs($this->admin)->get('/admin/ruangan/create')->assertOk()->assertSee('Tambah Ruangan');
        $this->actingAs($this->admin)->get("/admin/ruangan/{$r->id}/edit")->assertOk()->assertSee('Lab Komputer DSFD 301');
        $this->actingAs($this->admin)->get('/admin/alat/create')->assertOk()->assertSee('Tambah Alat');
        $this->actingAs($this->admin)->get("/admin/alat/{$a->id}/edit")->assertOk()->assertSee('Osiloskop Rigol');
    }
}
