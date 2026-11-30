@extends('layouts.admin')

@section('title', 'Tambah Ruangan')
@section('nav', 'fasilitas')
@section('breadcrumb', 'Manajemen Ruangan & Alat / Tambah Ruangan')

@section('content')
    <a href="{{ route('admin.fasilitas.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-slate-500 hover:text-slate-900">
        <x-icon name="arrow-left" class="size-4" /> Kembali ke Manajemen Ruangan &amp; Alat
    </a>
    <h1 class="mt-3 text-[28px] leading-9 font-bold">Tambah Ruangan</h1>
    <p class="mt-1 text-[13px] text-slate-500">Daftarkan ruangan baru yang dapat dipinjam peminjam.</p>

    <form method="POST" action="{{ route('admin.ruangan.store') }}" class="mt-6 max-w-3xl rounded-xl border border-slate-200 bg-white p-6" novalidate>
        @csrf
        @include('admin.ruangan._form')

        <div class="mt-8 flex justify-end gap-3 border-t border-slate-100 pt-6">
            <a href="{{ route('admin.fasilitas.index') }}" class="rounded-lg border border-slate-200 px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-admin-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-admin-700">Simpan Ruangan</button>
        </div>
    </form>
@endsection
