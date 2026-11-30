<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('NIM / NIP');
    }

    public function test_admin_login_redirects_to_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create(['nim_nip' => '198501012010']);

        $this->post('/login', ['nim_nip' => '198501012010', 'password' => 'password'])
            ->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($admin);
        $this->get('/admin/dashboard')->assertOk();
    }

    public function test_peminjam_login_redirects_to_dashboard(): void
    {
        $user = User::factory()->create(['nim_nip' => '1519625067']);

        $this->post('/login', ['nim_nip' => '1519625067', 'password' => 'password'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk();
    }

    public function test_wrong_credentials_show_error(): void
    {
        User::factory()->create(['nim_nip' => '1519625067']);

        $this->from('/login')
            ->post('/login', ['nim_nip' => '1519625067', 'password' => 'salah'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['nim_nip' => 'NIM/NIP atau password yang Anda masukkan salah.']);

        $this->assertGuest();
    }

    /** UT-01: kredensial tidak valid untuk admin, NIM tidak terdaftar, dan field kosong. */
    public function test_invalid_admin_password_unknown_nim_and_empty_fields_are_rejected(): void
    {
        User::factory()->admin()->create(['nim_nip' => '198501012010']);

        $this->from('/login')->post('/login', ['nim_nip' => '198501012010', 'password' => 'PASSWORD'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['nim_nip' => 'NIM/NIP atau password yang Anda masukkan salah.']);

        $this->from('/login')->post('/login', ['nim_nip' => '9999999999', 'password' => 'password'])
            ->assertSessionHasErrors(['nim_nip' => 'NIM/NIP atau password yang Anda masukkan salah.']);

        $this->from('/login')->post('/login', ['nim_nip' => '', 'password' => ''])
            ->assertSessionHasErrors(['nim_nip' => 'NIM/NIP wajib diisi.', 'password' => 'Password wajib diisi.']);

        $this->assertGuest();
    }

    /** UT-01: login berbasis nim_nip, bukan email; NIM dengan spasi di tepi tetap dikenali. */
    public function test_login_uses_nim_nip_not_email(): void
    {
        $user = User::factory()->create(['nim_nip' => '1519625067', 'email' => 'mhs@unj.ac.id']);

        $this->post('/login', ['nim_nip' => 'mhs@unj.ac.id', 'password' => 'password'])->assertSessionHasErrors('nim_nip');
        $this->assertGuest();

        $this->post('/login', ['nim_nip' => '  1519625067 ', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        User::factory()->create(['nim_nip' => '1519625067']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['nim_nip' => '1519625067', 'password' => 'salah']);
        }

        $this->post('/login', ['nim_nip' => '1519625067', 'password' => 'password'])
            ->assertSessionHasErrors('nim_nip');
        $this->assertGuest();
    }

    public function test_peminjam_gets_403_on_admin_routes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($user)->get('/admin/apa-saja/123')->assertForbidden();
    }

    public function test_admin_gets_404_on_unknown_admin_url(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/apa-saja')->assertNotFound();
    }

    public function test_admin_gets_403_on_peminjam_dashboard(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
    }

    public function test_logged_in_user_visiting_login_is_sent_home(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/login')->assertRedirect('/admin/dashboard');
    }

    public function test_logout(): void
    {
        $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_role_is_not_mass_assignable(): void
    {
        $user = new User(['nim_nip' => 'x', 'nama' => 'x', 'email' => 'x@x.id', 'password' => 'p', 'role' => 'admin']);

        $this->assertSame(User::ROLE_PEMINJAM, $user->role);
    }
}
