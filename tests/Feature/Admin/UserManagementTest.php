<?php

namespace Tests\Feature\Admin;

use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create(['nama' => 'Admin Utama', 'nim_nip' => '198501012010']);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'nim_nip' => '1519625099',
            'nama' => 'Mahasiswa Baru',
            'email' => 'baru@mhs.unj.ac.id',
            'role' => 'peminjam',
            'prodi_organisasi' => 'Pendidikan Teknik Elektro',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ], $override);
    }

    public function test_peminjam_cannot_access_user_management(): void
    {
        $peminjam = User::factory()->create();

        $this->actingAs($peminjam)->get('/admin/users')->assertForbidden();
        $this->actingAs($peminjam)->post('/admin/users', $this->payload())->assertForbidden();
        $this->actingAs($peminjam)->delete("/admin/users/{$this->admin->id}")->assertForbidden();
        $this->assertDatabaseCount('users', 2);
    }

    public function test_index_lists_users(): void
    {
        User::factory()->create(['nama' => 'Budi Santoso']);

        $this->actingAs($this->admin)->get('/admin/users')
            ->assertOk()
            ->assertSee('Kelola Pengguna &amp; Hak Akses', false)
            ->assertSee('Budi Santoso')
            ->assertSee('Admin Utama');
    }

    public function test_search_is_case_insensitive_and_filter_role_works(): void
    {
        User::factory()->create(['nama' => 'Budi Santoso', 'nim_nip' => '1500000001']);
        User::factory()->create(['nama' => 'Citra Lestari', 'nim_nip' => '1500000002']);

        $this->actingAs($this->admin)->get('/admin/users?q=budi')
            ->assertOk()->assertSee('Budi Santoso')->assertDontSee('Citra Lestari');

        $this->actingAs($this->admin)->get('/admin/users?q=1500000002')
            ->assertOk()->assertSee('Citra Lestari')->assertDontSee('Budi Santoso');

        $this->actingAs($this->admin)->get('/admin/users?role=admin')
            ->assertOk()->assertSee('Admin Utama')->assertDontSee('Budi Santoso');

        $this->actingAs($this->admin)->get('/admin/users?role=superadmin')
            ->assertSessionHasErrors('role');
    }

    public function test_admin_can_create_user(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', $this->payload(['email' => 'BARU@MHS.UNJ.AC.ID']))
            ->assertRedirect('/admin/users');

        $user = User::where('nim_nip', '1519625099')->firstOrFail();
        $this->assertSame('peminjam', $user->role);
        $this->assertSame('baru@mhs.unj.ac.id', $user->email);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_admin_can_create_another_admin(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', $this->payload(['role' => 'admin']))->assertRedirect();

        $this->assertSame('admin', User::where('nim_nip', '1519625099')->value('role'));
    }

    public function test_create_validation(): void
    {
        User::factory()->create(['nim_nip' => '1519625099', 'email' => 'dipakai@unj.ac.id']);

        $this->actingAs($this->admin)->post('/admin/users', $this->payload(['email' => 'dipakai@unj.ac.id']))
            ->assertSessionHasErrors(['nim_nip' => 'NIM/NIP ini sudah terdaftar.', 'email' => 'Email ini sudah dipakai pengguna lain.']);

        $this->actingAs($this->admin)->post('/admin/users', $this->payload(['nim_nip' => '1', 'email' => 'bukan-email']))
            ->assertSessionHasErrors(['email' => 'Format email tidak valid.']);

        $this->actingAs($this->admin)->post('/admin/users', $this->payload(['nim_nip' => '2', 'email' => 'x@unj.ac.id', 'role' => 'superadmin']))
            ->assertSessionHasErrors(['role' => 'Role hanya boleh admin atau peminjam.']);

        $this->actingAs($this->admin)->post('/admin/users', $this->payload(['nim_nip' => '3', 'email' => 'y@unj.ac.id', 'password_confirmation' => 'beda']))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 2);
    }

    public function test_admin_can_update_user_and_unique_ignores_self(): void
    {
        $user = User::factory()->create(['nim_nip' => '1519625067', 'email' => 'a@unj.ac.id']);

        $this->actingAs($this->admin)->put("/admin/users/{$user->id}", [
            'nim_nip' => '1519625067',
            'nama' => 'Nama Diubah',
            'email' => 'a@unj.ac.id',
            'role' => 'admin',
            'prodi_organisasi' => '',
        ])->assertRedirect('/admin/users');

        $user->refresh();
        $this->assertSame('Nama Diubah', $user->nama);
        $this->assertSame('admin', $user->role);
        $this->assertNull($user->prodi_organisasi);
    }

    public function test_update_cannot_change_password_directly(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->put("/admin/users/{$user->id}", [
            'nim_nip' => $user->nim_nip, 'nama' => $user->nama, 'email' => $user->email,
            'role' => 'peminjam', 'password' => 'baru12345',
        ])->assertSessionHasErrors('password');
    }

    public function test_admin_cannot_demote_self(): void
    {
        $this->actingAs($this->admin)->put("/admin/users/{$this->admin->id}", [
            'nim_nip' => $this->admin->nim_nip, 'nama' => $this->admin->nama,
            'email' => $this->admin->email, 'role' => 'peminjam',
        ])->assertSessionHasErrors(['role' => 'Anda tidak dapat mengubah role akun Anda sendiri.']);

        $this->assertSame('admin', $this->admin->fresh()->role);
    }

    public function test_reset_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->put("/admin/users/{$user->id}/password", [
            'password' => 'passwordbaru',
            'password_confirmation' => 'passwordbaru',
        ])->assertRedirect("/admin/users/{$user->id}/edit")->assertSessionHas('success');

        $this->assertTrue(Hash::check('passwordbaru', $user->fresh()->password));

        $this->actingAs($this->admin)->put("/admin/users/{$user->id}/password", [
            'password' => 'pendek', 'password_confirmation' => 'pendek',
        ])->assertSessionHasErrorsIn('resetPassword', 'password');
    }

    public function test_admin_can_delete_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->delete("/admin/users/{$user->id}")->assertRedirect('/admin/users');

        $this->assertModelMissing($user);
    }

    public function test_admin_cannot_delete_self(): void
    {
        $this->actingAs($this->admin)->from('/admin/users')->delete("/admin/users/{$this->admin->id}")
            ->assertRedirect('/admin/users')
            ->assertSessionHas('error', 'Anda tidak dapat menghapus akun Anda sendiri.');

        $this->assertModelExists($this->admin);
    }

    public function test_cannot_delete_user_with_loan_history(): void
    {
        $user = User::factory()->create();
        $alat = Alat::create(['nama_alat' => 'Multimeter', 'kategori' => 'Elektronika', 'jumlah_stok' => 2, 'kondisi' => 'Baik']);
        $p = new Peminjaman(['jenis' => 'alat', 'alat_id' => $alat->id, 'jumlah_pinjam' => 1, 'tanggal_pinjam' => today(), 'keperluan' => 'Tes']);
        $p->kode_booking = 'SPR-20260101-0009';
        $p->user_id = $user->id;
        $p->save();

        $this->actingAs($this->admin)->from('/admin/users')->delete("/admin/users/{$user->id}")
            ->assertSessionHas('error');

        $this->assertModelExists($user);
    }
}
