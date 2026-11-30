<?php

namespace Tests\Feature\Admin;

use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UC-08: Pencatatan pengembalian alat. */
class PengembalianTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Alat $alat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        // Stok 3 = sisa setelah 2 unit dipinjam (dikurangi saat disetujui).
        $this->alat = Alat::create(['nama_alat' => 'Multimeter Fluke', 'kategori' => 'Elektronika', 'jumlah_stok' => 3, 'kondisi' => 'Baik']);
    }

    private function dipinjam(array $attr = []): Peminjaman
    {
        return Peminjaman::factory()->alat($this->alat, 2)->status(Peminjaman::STATUS_DIPINJAM)->create(array_merge([
            'tanggal_pinjam' => today()->subDays(2)->toDateString(),
            'tanggal_kembali' => today()->addDay()->toDateString(),
        ], $attr));
    }

    public function test_index_lists_only_borrowed_tools(): void
    {
        $dipinjam = $this->dipinjam();
        $disetujui = Peminjaman::factory()->alat($this->alat)->status(Peminjaman::STATUS_DISETUJUI)->create();
        $ruangan = Peminjaman::factory()->status(Peminjaman::STATUS_DIPINJAM)->create();

        $this->actingAs($this->admin)->get('/admin/pengembalian')->assertOk()
            ->assertSee($dipinjam->kode_booking)
            ->assertDontSee($disetujui->kode_booking)
            ->assertDontSee($ruangan->kode_booking);
    }

    public function test_peminjam_cannot_record_return(): void
    {
        $p = $this->dipinjam();

        $this->actingAs(User::factory()->create())->post("/admin/pengembalian/{$p->id}", ['kondisi' => 'baik'])->assertForbidden();
        $this->assertSame(Peminjaman::STATUS_DIPINJAM, $p->fresh()->status);
    }

    public function test_good_return_restores_stock(): void
    {
        $p = $this->dipinjam();

        $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", ['kondisi' => 'baik'])
            ->assertRedirect('/admin/pengembalian')
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'Stok alat bertambah 2 unit'));

        $p->refresh();
        $this->assertSame(Peminjaman::STATUS_DIKEMBALIKAN, $p->status);
        $this->assertNotNull($p->waktu_kembali_aktual);
        $this->assertFalse($p->is_terlambat);
        $this->assertSame(5, $this->alat->fresh()->jumlah_stok);
    }

    public function test_damaged_or_lost_requires_note_and_does_not_restore_stock(): void
    {
        $p = $this->dipinjam();

        $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", ['kondisi' => 'rusak', 'catatan_pengembalian' => ''])
            ->assertSessionHasErrors(['catatan_pengembalian' => 'Catatan wajib diisi jika alat rusak atau hilang.']);
        $this->assertSame(Peminjaman::STATUS_DIPINJAM, $p->fresh()->status);

        $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", ['kondisi' => 'hilang', 'catatan_pengembalian' => 'Satu unit hilang di lab.'])
            ->assertRedirect('/admin/pengembalian');

        $p->refresh();
        $this->assertSame(Peminjaman::STATUS_BERMASALAH, $p->status);
        $this->assertSame('[Hilang] Satu unit hilang di lab.', $p->catatan_pengembalian);
        $this->assertNotNull($p->waktu_kembali_aktual);
        $this->assertSame(3, $this->alat->fresh()->jumlah_stok);
    }

    public function test_late_return_is_flagged(): void
    {
        $p = $this->dipinjam(['tanggal_kembali' => today()->subDay()->toDateString()]);

        $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", ['kondisi' => 'baik'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'terlambat'));

        $this->assertTrue($p->fresh()->is_terlambat);
    }

    public function test_return_on_due_date_is_not_late(): void
    {
        $p = $this->dipinjam(['tanggal_kembali' => today()->toDateString()]);
        $this->travelTo(today()->setTime(23, 30));

        $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", ['kondisi' => 'baik']);

        $this->assertFalse($p->fresh()->is_terlambat);
    }

    public function test_cannot_return_twice_or_non_borrowed(): void
    {
        $p = $this->dipinjam();
        $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", ['kondisi' => 'baik']);
        $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", ['kondisi' => 'baik'])->assertSessionHasErrors('aksi');
        $this->assertSame(5, $this->alat->fresh()->jumlah_stok); // hanya bertambah sekali

        $disetujui = Peminjaman::factory()->alat($this->alat)->status(Peminjaman::STATUS_DISETUJUI)->create();
        $this->actingAs($this->admin)->post("/admin/pengembalian/{$disetujui->id}", ['kondisi' => 'baik'])->assertSessionHasErrors('aksi');
        $this->actingAs($this->admin)->get("/admin/pengembalian/{$disetujui->id}")->assertNotFound();
    }

    public function test_invalid_condition_rejected(): void
    {
        $p = $this->dipinjam();

        $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", ['kondisi' => 'lumayan'])->assertSessionHasErrors('kondisi');
    }

    public function test_full_cycle_approve_handover_return(): void
    {
        $this->alat->update(['jumlah_stok' => 5]);
        $p = Peminjaman::factory()->alat($this->alat, 2)->create();

        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/setujui");
        $this->assertSame(3, $this->alat->fresh()->jumlah_stok);

        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/serahkan");
        $this->actingAs($this->admin)->get("/admin/pengembalian/{$p->id}")->assertOk()->assertSee('Catat Pengembalian Alat');
        $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", ['kondisi' => 'baik']);

        $this->assertSame(Peminjaman::STATUS_DIKEMBALIKAN, $p->fresh()->status);
        $this->assertSame(5, $this->alat->fresh()->jumlah_stok);
    }
}
