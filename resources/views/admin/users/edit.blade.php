@extends('layouts.admin')

@section('title', 'Edit Pengguna')
@section('nav', 'pengguna')
@section('breadcrumb', 'Kelola Pengguna / Edit')

@php
    $resetErrors = $errors->getBag('resetPassword');
    $input = 'block h-11 w-full rounded-lg border bg-white px-4 text-sm outline-none transition focus:ring-4';
    $ok = 'border-slate-200 focus:border-admin-600 focus:ring-admin-100';
    $bad = 'border-red-400 focus:border-red-500 focus:ring-red-100';
@endphp

@section('content')
    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-slate-500 hover:text-slate-900">
        <x-icon name="arrow-left" class="size-4" /> Kembali ke daftar pengguna
    </a>
    <h1 class="mt-3 text-[28px] leading-9 font-bold">Edit Pengguna</h1>
    <p class="mt-1 text-[13px] text-slate-500">{{ $user->nama }} · {{ $user->nim_nip }}</p>

    <div class="mt-6 grid max-w-3xl gap-6">
        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="rounded-xl border border-slate-200 bg-white p-6" novalidate>
            @csrf
            @method('PUT')
            <h2 class="mb-5 text-base font-bold">Data Pengguna</h2>
            @include('admin.users._form')

            <div class="mt-8 flex justify-end gap-3 border-t border-slate-100 pt-6">
                <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-slate-200 px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-lg bg-admin-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-admin-700">Simpan Perubahan</button>
            </div>
        </form>

        <form id="reset-password" method="POST" action="{{ route('admin.users.password', $user) }}" class="scroll-mt-6 rounded-xl border border-slate-200 bg-white p-6" novalidate>
            @csrf
            @method('PUT')
            <div class="flex items-start gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                    <x-icon name="key-round" class="size-5" />
                </span>
                <div>
                    <h2 class="text-base font-bold">Reset Password</h2>
                    <p class="mt-0.5 text-[13px] text-slate-500">Tetapkan password baru lalu sampaikan ke pengguna. Sesi login pengguna di perangkat lain akan diakhiri.</p>
                </div>
            </div>

            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="reset_password" class="mb-2 block text-[13px] font-medium">Password Baru</label>
                    <input id="reset_password" name="password" type="password" required minlength="8" autocomplete="new-password"
                           class="{{ $input }} {{ $resetErrors->has('password') ? $bad : $ok }}">
                    <p class="mt-1.5 text-xs text-slate-500">Minimal 8 karakter.</p>
                    @if ($resetErrors->has('password'))
                        <p class="mt-1.5 text-xs text-red-600">{{ $resetErrors->first('password') }}</p>
                    @endif
                </div>
                <div>
                    <label for="reset_password_confirmation" class="mb-2 block text-[13px] font-medium">Konfirmasi Password Baru</label>
                    <input id="reset_password_confirmation" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"
                           class="{{ $input }} {{ $ok }}">
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <button type="submit" class="rounded-lg border border-amber-300 bg-amber-50 px-5 py-2.5 text-sm font-semibold text-amber-700 hover:bg-amber-100">Reset Password</button>
            </div>
        </form>
    </div>
@endsection
