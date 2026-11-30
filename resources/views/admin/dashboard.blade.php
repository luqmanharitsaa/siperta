@extends('layouts.admin')

@section('title', 'Overview')
@section('nav', 'overview')
@section('breadcrumb', 'Overview')

@section('content')
    <div class="flex flex-col gap-1">
        <h1 class="text-[28px] leading-9 font-bold">Overview &amp; Statistik Peminjaman</h1>
        <p class="text-[13px] text-slate-500">Ringkasan aktivitas peminjaman ruangan dan peralatan praktikum FT UNJ.</p>
    </div>

    <div class="mt-8 rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
        Statistik dan jadwal penggunaan akan dibuat di langkah berikutnya.
        <a href="{{ route('admin.users.index') }}" class="mt-3 block font-semibold text-admin-600 hover:underline">Buka Kelola Pengguna &amp; Hak Akses</a>
    </div>
@endsection
