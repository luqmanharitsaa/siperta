<?php

namespace Tests\Feature\Admin;

use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** UC-08: Pencatatan pengembalian alat parsial (baik / rusak / hilang per unit). */
class PengembalianTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Alat $alat;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        // Stok baik 3 = sisa setelah 4 unit dipinjam (dikurangi saat disetujui). 1 unit sudah rusak sebelumnya.
        $this->alat = Alat::create(['nama_alat' => 'Multimeter Fluke', 'kategori' => 'Elektronika', 'jumlah_stok' => 3, 'stok_rusak' => 1]);
    }

    private function dipinjam(array $attr = [], int $jumlah = 4): Peminjaman
    {
        return Peminjaman::factory()->alat($this->alat, $jumlah)->status(Peminjaman::STATUS_DIPINJAM)->create(array_merge([
            'tanggal_pinjam' => today()->subDays(2)->toDateString(),
            'tanggal_kembali' => today()->addDay()->toDateString(),
        ], $attr));
    }

    private function kembalikan(Peminjaman $p, int $baik, int $rusak = 0, int $hilang = 0, ?string $catatan = null)
    {
        return $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", [
            'jumlah_baik' => (string) $baik, 'jumlah_rusak' => (string) $rusak, 'jumlah_hilang' => (string) $hilang,
            'catatan_pengembalian' => $catatan,
        ]);
    }

    private function stok(): array
    {
        $a = $this->alat->fresh();

        return [$a->jumlah_stok, $a->stok_perlu_kalibrasi, $a->stok_rusak];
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

    public function test_form_shows_three_quantity_inputs_defaulting_to_all_good(): void
    {
        $p = $this->dipinjam();

        $html = $this->actingAs($this->admin)->get("/admin/pengembalian/{$p->id}")->assertOk()
            ->assertSee('name="jumlah_baik"', false)->assertSee('name="jumlah_rusak"', false)->assertSee('name="jumlah_hilang"', false)
            ->assertSee('3 Baik · 1 Rusak')
            ->getContent();
        $this->assertMatchesRegularExpression('/name="jumlah_baik"[^>]*value="4"/s', $html);
    }

    public function test_peminjam_cannot_record_return(): void
    {
        $p = $this->dipinjam();

        $this->actingAs(User::factory()->create())->post("/admin/pengembalian/{$p->id}", ['jumlah_baik' => '4', 'jumlah_rusak' => '0', 'jumlah_hilang' => '0'])->assertForbidden();
        $this->assertSame(Peminjaman::STATUS_DIPINJAM, $p->fresh()->status);
    }

    public function test_all_good_return_restores_good_stock(): void
    {
        $p = $this->dipinjam();

        $this->kembalikan($p, 4)
            ->assertRedirect('/admin/pengembalian')
            ->assertSessionHas('success', fn ($m) => str_contains($m, '4 unit kembali ke stok baik'));

        $p->refresh();
        $this->assertSame(Peminjaman::STATUS_DIKEMBALIKAN, $p->status);
        $this->assertNotNull($p->waktu_kembali_aktual);
        $this->assertFalse($p->is_terlambat);
        $this->assertNull($p->catatan_pengembalian);
        $this->assertSame([7, 0, 1], $this->stok());
    }

    public function test_partial_return_splits_stock_by_condition(): void
    {
        $p = $this->dipinjam();

        // 2 baik → stok baik, 1 rusak → stok rusak, 1 hilang → tidak ke mana pun.
        $this->kembalikan($p, 2, 1, 1, 'Satu probe patah, satu unit hilang di lab.')
            ->assertRedirect('/admin/pengembalian')
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'Bermasalah') && str_contains($m, '2 baik') && str_contains($m, '1 rusak') && str_contains($m, '1 hilang'));

        $p->refresh();
        $this->assertSame(Peminjaman::STATUS_BERMASALAH, $p->status);
        $this->assertSame('Baik: 2, Rusak: 1, Hilang: 1. Satu probe patah, satu unit hilang di lab.', $p->catatan_pengembalian);
        $this->assertSame([5, 0, 2], $this->stok());
        $this->assertSame('Baik', $this->alat->fresh()->kondisi);
    }

    public function test_all_damaged_moves_units_to_rusak_and_updates_summary(): void
    {
        $this->alat->update(['jumlah_stok' => 0]);
        $p = $this->dipinjam([], 2);

        $this->kembalikan($p, 0, 2, 0, 'Layar retak keduanya.')->assertSessionHasNoErrors();

        $this->assertSame(Peminjaman::STATUS_BERMASALAH, $p->fresh()->status);
        $this->assertSame([0, 0, 3], $this->stok());
        $this->assertSame('Rusak', $this->alat->fresh()->kondisi);
    }

    public function test_all_lost_does_not_add_to_any_stock(): void
    {
        $p = $this->dipinjam([], 2);

        $this->kembalikan($p, 0, 0, 2, 'Hilang saat acara di luar kampus.')->assertSessionHasNoErrors();

        $this->assertSame(Peminjaman::STATUS_BERMASALAH, $p->fresh()->status);
        $this->assertSame([3, 0, 1], $this->stok());
    }

    public function test_quantities_must_sum_to_borrowed_amount(): void
    {
        $p = $this->dipinjam();

        $this->kembalikan($p, 2, 1, 0, 'Kurang satu')
            ->assertSessionHasErrors(['jumlah_baik' => 'Total unit (baik + rusak + hilang = 3) harus sama dengan jumlah dipinjam (4 unit).']);
        $this->kembalikan($p, 4, 1, 0, 'Kelebihan')->assertSessionHasErrors('jumlah_baik');
        $this->kembalikan($p, -1, 5, 0, 'Negatif')->assertSessionHasErrors(['jumlah_baik' => 'Jumlah unit baik tidak boleh negatif.']);
        $this->actingAs($this->admin)->post("/admin/pengembalian/{$p->id}", ['jumlah_baik' => 'empat'])
            ->assertSessionHasErrors(['jumlah_baik', 'jumlah_rusak', 'jumlah_hilang']);

        $this->assertSame(Peminjaman::STATUS_DIPINJAM, $p->fresh()->status);
        $this->assertSame([3, 0, 1], $this->stok());
    }

    public function test_note_required_when_any_unit_damaged_or_lost(): void
    {
        $p = $this->dipinjam();

        $this->kembalikan($p, 3, 1)->assertSessionHasErrors(['catatan_pengembalian' => 'Catatan wajib diisi jika ada unit yang rusak atau hilang.']);
        $this->kembalikan($p, 3, 0, 1, '   ')->assertSessionHasErrors('catatan_pengembalian');
        $this->assertSame(Peminjaman::STATUS_DIPINJAM, $p->fresh()->status);

        // Semua baik: catatan opsional tetapi disimpan apa adanya.
        $this->kembalikan($p, 4, 0, 0, 'Dikembalikan lengkap dengan tas.')->assertSessionHasNoErrors();
        $this->assertSame('Dikembalikan lengkap dengan tas.', $p->fresh()->catatan_pengembalian);
    }

    public function test_late_return_is_flagged(): void
    {
        $p = $this->dipinjam(['tanggal_kembali' => today()->subDay()->toDateString()]);

        $this->kembalikan($p, 4)->assertSessionHas('success', fn ($m) => str_contains($m, 'terlambat'));

        $this->assertTrue($p->fresh()->is_terlambat);
    }

    public function test_return_on_due_date_is_not_late(): void
    {
        $p = $this->dipinjam(['tanggal_kembali' => today()->toDateString()]);
        $this->travelTo(today()->setTime(23, 30));

        $this->kembalikan($p, 4);

        $this->assertFalse($p->fresh()->is_terlambat);
    }

    public function test_cannot_return_twice_or_non_borrowed(): void
    {
        $p = $this->dipinjam();
        $this->kembalikan($p, 4);
        $this->kembalikan($p, 4)->assertSessionHasErrors('aksi');
        $this->assertSame([7, 0, 1], $this->stok()); // hanya bertambah sekali

        $disetujui = Peminjaman::factory()->alat($this->alat, 1)->status(Peminjaman::STATUS_DISETUJUI)->create();
        $this->kembalikan($disetujui, 1)->assertSessionHasErrors('aksi');
        $this->actingAs($this->admin)->get("/admin/pengembalian/{$disetujui->id}")->assertNotFound();
    }

    public function test_full_cycle_approve_handover_return(): void
    {
        $this->alat->update(['jumlah_stok' => 5, 'stok_rusak' => 0]);
        $p = Peminjaman::factory()->alat($this->alat, 2)->create(); // pengajuan lama berstatus Menunggu

        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/setujui");
        $this->assertSame([3, 0, 0], $this->stok());

        $this->actingAs($this->admin)->post("/admin/verifikasi/{$p->id}/serahkan");
        $this->actingAs($this->admin)->get("/admin/pengembalian/{$p->id}")->assertOk()->assertSee('Catat Pengembalian Alat');
        $this->kembalikan($p, 1, 1, 0, 'Satu unit layar retak.');

        $this->assertSame(Peminjaman::STATUS_BERMASALAH, $p->fresh()->status);
        $this->assertSame([4, 0, 1], $this->stok());
    }
}
