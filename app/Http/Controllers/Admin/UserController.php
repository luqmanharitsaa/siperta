<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** UC-12: Kelola Pengguna & Hak Akses. Seluruh rute dilindungi middleware role:admin. */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::in(User::ROLES)],
        ]);

        $term = trim($filters['q'] ?? '');
        $role = $filters['role'] ?? null;

        $users = User::query()
            ->withCount('peminjamans')
            ->when($term !== '', function ($query) use ($term) {
                // whereLike(..., caseSensitive: false) dikompilasi menjadi ILIKE di PostgreSQL.
                $pattern = '%'.addcslashes($term, '\\%_').'%';
                $query->where(fn ($q) => $q
                    ->whereLike('nama', $pattern)
                    ->orWhereLike('nim_nip', $pattern)
                    ->orWhereLike('email', $pattern)
                    ->orWhereLike('prodi_organisasi', $pattern));
            })
            ->when($role, fn ($query) => $query->where('role', $role))
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $roleCounts = User::query()
            ->selectRaw('role, COUNT(*) AS total')
            ->groupBy('role')
            ->pluck('total', 'role');

        return view('admin.users.index', [
            'users' => $users,
            'term' => $term,
            'role' => $role,
            'roleCounts' => $roleCounts,
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', ['user' => new User]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = new User;
        $user->fill($data);
        $user->role = $data['role']; // role tidak mass-assignable, set eksplisit.
        $user->save();

        return redirect()->route('admin.users.index')
            ->with('success', "Pengguna {$user->nama} ({$user->nim_nip}) berhasil ditambahkan.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', ['user' => $user]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        // Admin yang sedang login tidak bisa menurunkan role-nya sendiri (lihat UserRequest),
        // jadi selalu tersisa minimal satu admin.
        $user->fill($data);
        $user->role = $data['role'];
        $user->save();

        return redirect()->route('admin.users.index')
            ->with('success', "Data pengguna {$user->nama} berhasil diperbarui.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $request->validateWithBag('resetPassword', [
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.max' => 'Password maksimal 72 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $user->password = $request->input('password');
        $user->setRememberToken(null);
        $user->save();

        // Paksa user tersebut login ulang di semua perangkat (sesi di tabel sessions).
        if (config('session.driver') === 'database' && ! $user->is($request->user())) {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        return redirect()->route('admin.users.edit', $user)
            ->with('success', "Password {$user->nama} berhasil direset.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->peminjamans()->exists() || $user->verifikasiPeminjamans()->exists()) {
            return back()->with('error', "Pengguna {$user->nama} tidak dapat dihapus karena memiliki riwayat peminjaman/verifikasi.");
        }

        $nama = $user->nama;
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "Pengguna {$nama} berhasil dihapus.");
    }
}
