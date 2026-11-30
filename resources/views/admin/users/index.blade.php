@extends('layouts.admin')

{{-- UC-12. Gaya mengikuti Admin Portal (2003:9290 tabel, 2003:9640 tab filter & pencarian) --}}
@section('title', 'Kelola Pengguna')
@section('nav', 'pengguna')
@section('breadcrumb', 'Kelola Pengguna & Hak Akses')

@php
    use App\Models\User;

    $total = $roleCounts->sum();
    $tabs = [
        '' => ['label' => 'Semua', 'count' => $total],
        User::ROLE_ADMIN => ['label' => 'Admin', 'count' => (int) $roleCounts->get(User::ROLE_ADMIN, 0)],
        User::ROLE_PEMINJAM => ['label' => 'Peminjam', 'count' => (int) $roleCounts->get(User::ROLE_PEMINJAM, 0)],
    ];
    $avatarTone = ['bg-admin-50 text-admin-600', 'bg-emerald-50 text-emerald-600', 'bg-amber-50 text-amber-600', 'bg-violet-50 text-violet-600'];
    $btn = 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-md border px-2.5 py-1.5 text-xs font-medium';
@endphp

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1">
            <h1 class="text-[28px] leading-9 font-bold">Kelola Pengguna &amp; Hak Akses</h1>
            <p class="text-[13px] text-slate-500">Kelola akun peminjam dan admin, atur role, serta reset password.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-admin-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-admin-700">
            <x-icon name="plus" class="size-4" /> Tambah Pengguna
        </a>
    </div>

    {{-- Tab filter role --}}
    <div class="mt-6 flex flex-wrap gap-3">
        @foreach ($tabs as $key => $tab)
            @php $isActive = ($role ?? '') === $key; @endphp
            <a href="{{ route('admin.users.index', array_filter(['role' => $key, 'q' => $term])) }}"
               @if ($isActive) aria-current="page" @endif
               @class([
                   'rounded-lg border px-5 py-2 text-sm transition',
                   'border-admin-100 bg-admin-50 font-semibold text-admin-600' => $isActive,
                   'border-slate-200 bg-white font-medium text-slate-600 hover:bg-slate-50' => ! $isActive,
               ])>{{ $tab['label'] }} ({{ $tab['count'] }})</a>
        @endforeach
    </div>

    {{-- Pencarian --}}
    <form method="GET" action="{{ route('admin.users.index') }}" class="mt-4 flex flex-wrap items-center gap-3" role="search">
        @if ($role)
            <input type="hidden" name="role" value="{{ $role }}">
        @endif
        <div class="relative w-full max-w-[475px]">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $term }}" placeholder="Cari nama, NIM/NIP, email, atau prodi..." aria-label="Cari pengguna"
                   class="h-10 w-full rounded-lg border border-slate-200 bg-white pr-4 pl-10 text-[13px] outline-none placeholder:text-slate-400 focus:border-admin-600 focus:ring-4 focus:ring-admin-100">
        </div>
        <button type="submit" class="h-10 rounded-lg border border-slate-200 bg-white px-4 text-[13px] font-medium text-slate-700 hover:bg-slate-50">Cari</button>
        @if ($term !== '')
            <a href="{{ route('admin.users.index', array_filter(['role' => $role])) }}" class="text-[13px] font-medium text-slate-500 hover:text-slate-900">Hapus pencarian</a>
        @endif
        <p class="ml-auto text-xs text-slate-500">Menampilkan {{ $users->count() }} dari {{ $users->total() }} pengguna</p>
    </form>

    {{-- Tabel --}}
    <div class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-[13px]">
                <thead class="bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Pengguna</th>
                        <th class="px-5 py-3 font-medium">Email</th>
                        <th class="px-5 py-3 font-medium">Role</th>
                        <th class="px-5 py-3 font-medium">Transaksi</th>
                        <th class="px-5 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $u)
                        @php
                            $initials = collect(preg_split('/\s+/', trim($u->nama)))->filter()->take(2)
                                ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
                            $isSelf = $u->is(auth()->user());
                        @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-[26px] shrink-0 items-center justify-center rounded-full text-[10px] font-bold {{ $avatarTone[$u->id % 4] }}">{{ $initials }}</span>
                                    <div class="min-w-0 max-w-[320px]">
                                        <p class="truncate font-medium">
                                            {{ $u->nama }}
                                            @if ($isSelf)
                                                <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500">Anda</span>
                                            @endif
                                        </p>
                                        <p class="truncate text-[11px] text-slate-400" title="{{ $u->prodi_organisasi }}">
                                            {{ $u->nim_nip }}@if ($u->prodi_organisasi) · {{ $u->prodi_organisasi }}@endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $u->email }}</td>
                            <td class="px-5 py-3">
                                @if ($u->isAdmin())
                                    <span class="inline-flex items-center gap-1 rounded-md bg-admin-50 px-2 py-1 text-[11px] font-semibold text-admin-700">
                                        <x-icon name="shield-check" class="size-3.5" /> Admin
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-600">
                                        <x-icon name="user" class="size-3.5" /> Peminjam
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-slate-600">{{ $u->peminjamans_count }}</td>
                            <td class="px-5 py-3">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.users.edit', $u) }}" class="{{ $btn }} border-slate-200 text-slate-700 hover:bg-slate-50">
                                        <x-icon name="pencil" class="size-3.5" /> Edit
                                    </a>
                                    <a href="{{ route('admin.users.edit', $u) }}#reset-password" title="Reset password" class="{{ $btn }} border-slate-200 text-slate-700 hover:bg-slate-50">
                                        <x-icon name="key-round" class="size-3.5" /> Reset
                                    </a>
                                    @if ($isSelf)
                                        <span class="{{ $btn }} cursor-not-allowed border-slate-100 text-slate-300" title="Anda tidak dapat menghapus akun sendiri">
                                            <x-icon name="trash" class="size-3.5" /> Hapus
                                        </span>
                                    @else
                                        <button type="button" data-dialog-open="hapus-user"
                                                data-dialog-action="{{ route('admin.users.destroy', $u) }}"
                                                data-dialog-text="{{ $u->nama }} ({{ $u->nim_nip }})"
                                                class="{{ $btn }} border-red-200 text-red-600 hover:bg-red-50">
                                            <x-icon name="trash" class="size-3.5" /> Hapus
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-14 text-center">
                                <p class="text-sm font-semibold">Tidak ada pengguna ditemukan</p>
                                <p class="mt-1 text-[13px] text-slate-500">
                                    @if ($term !== '')
                                        Tidak ada hasil untuk "{{ $term }}". Coba kata kunci lain.
                                    @else
                                        Belum ada pengguna dengan role ini.
                                    @endif
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="flex justify-end border-t border-slate-100 px-5 py-3">
                {{ $users->onEachSide(1)->links('partials.pagination') }}
            </div>
        @endif
    </div>

    {{-- Dialog konfirmasi hapus --}}
    <dialog id="hapus-user" aria-labelledby="hapus-user-title"
            class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
        <div class="p-6">
            <div class="flex items-start gap-4">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600">
                    <x-icon name="triangle-alert" class="size-5" />
                </span>
                <div>
                    <h2 id="hapus-user-title" class="text-base font-bold">Hapus pengguna?</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Akun <strong data-dialog-text-target></strong> akan dihapus permanen dan tidak dapat dipulihkan.
                    </p>
                </div>
            </div>
            <form method="POST" data-dialog-form class="mt-6 flex justify-end gap-3">
                @csrf
                @method('DELETE')
                <button type="button" data-dialog-close class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
                <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Ya, hapus</button>
            </form>
        </div>
    </dialog>
@endsection
