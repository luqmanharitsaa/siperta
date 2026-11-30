{{-- Field bersama untuk tambah & edit pengguna. $user: User (baru atau existing). --}}
@php
    use App\Models\User;

    $isEdit = $user->exists;
    $isSelf = $isEdit && $user->is(auth()->user());
    $input = 'block h-11 w-full rounded-lg border bg-white px-4 text-sm outline-none transition placeholder:text-slate-400 focus:ring-4';
    $ok = 'border-slate-200 focus:border-admin-600 focus:ring-admin-100';
    $bad = 'border-red-400 focus:border-red-500 focus:ring-red-100';
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label for="nim_nip" class="mb-2 block text-[13px] font-medium">NIM / NIP <span class="text-red-500">*</span></label>
        <input id="nim_nip" name="nim_nip" type="text" required maxlength="30" value="{{ old('nim_nip', $user->nim_nip) }}"
               placeholder="Contoh: 1519625067" class="{{ $input }} {{ $errors->has('nim_nip') ? $bad : $ok }}">
        @error('nim_nip') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="nama" class="mb-2 block text-[13px] font-medium">Nama Lengkap <span class="text-red-500">*</span></label>
        <input id="nama" name="nama" type="text" required maxlength="255" value="{{ old('nama', $user->nama) }}"
               class="{{ $input }} {{ $errors->has('nama') ? $bad : $ok }}">
        @error('nama') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="email" class="mb-2 block text-[13px] font-medium">Email <span class="text-red-500">*</span></label>
        <input id="email" name="email" type="email" required maxlength="255" value="{{ old('email', $user->email) }}"
               placeholder="nama@unj.ac.id" class="{{ $input }} {{ $errors->has('email') ? $bad : $ok }}">
        @error('email') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="prodi_organisasi" class="mb-2 block text-[13px] font-medium">Prodi / Organisasi</label>
        <input id="prodi_organisasi" name="prodi_organisasi" type="text" maxlength="255" value="{{ old('prodi_organisasi', $user->prodi_organisasi) }}"
               placeholder="Contoh: Pendidikan Teknik Informatika" class="{{ $input }} {{ $errors->has('prodi_organisasi') ? $bad : $ok }}">
        @error('prodi_organisasi') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <fieldset class="sm:col-span-2">
        <legend class="mb-2 block text-[13px] font-medium">Role / Hak Akses <span class="text-red-500">*</span></legend>
        @php $currentRole = old('role', $user->role ?? User::ROLE_PEMINJAM); @endphp
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ([
                User::ROLE_PEMINJAM => ['Peminjam', 'Mengajukan peminjaman ruangan & alat, melihat status miliknya sendiri.', 'user'],
                User::ROLE_ADMIN => ['Admin', 'Verifikasi peminjaman, kelola fasilitas, jadwal, laporan, dan pengguna.', 'shield-check'],
            ] as $value => [$label, $desc, $icon])
                @php $disabled = $isSelf && $value !== User::ROLE_ADMIN; @endphp
                <label @class([
                    'flex gap-3 rounded-lg border p-4 transition has-checked:border-admin-600 has-checked:bg-admin-50',
                    'cursor-pointer border-slate-200 hover:bg-slate-50' => ! $disabled,
                    'cursor-not-allowed border-slate-100 opacity-50' => $disabled,
                ])>
                    <input type="radio" name="role" value="{{ $value }}" class="mt-0.5 accent-admin-600" @checked($currentRole === $value) @disabled($disabled)>
                    <span>
                        <span class="flex items-center gap-1.5 text-sm font-semibold"><x-icon :name="$icon" class="size-4" /> {{ $label }}</span>
                        <span class="mt-1 block text-xs text-slate-500">{{ $desc }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @if ($isSelf)
            <p class="mt-1.5 text-xs text-slate-500">Role akun Anda sendiri tidak dapat diubah.</p>
        @endif
        @error('role') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
    </fieldset>

    @unless ($isEdit)
        <div>
            <label for="password" class="mb-2 block text-[13px] font-medium">Password <span class="text-red-500">*</span></label>
            <div class="relative">
                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password"
                       class="{{ $input }} pr-12 {{ $errors->has('password') ? $bad : $ok }}">
                <button type="button" data-toggle-password="password" class="absolute inset-y-0 right-0 flex items-center px-4 text-slate-500" aria-label="Tampilkan password">
                    <svg data-icon="show" xmlns="http://www.w3.org/2000/svg" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                    <svg data-icon="hide" xmlns="http://www.w3.org/2000/svg" class="hidden size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
                </button>
            </div>
            <p class="mt-1.5 text-xs text-slate-500">Minimal 8 karakter.</p>
            @error('password') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="password_confirmation" class="mb-2 block text-[13px] font-medium">Konfirmasi Password <span class="text-red-500">*</span></label>
            <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"
                   class="{{ $input }} {{ $ok }}">
        </div>
    @endunless
</div>
