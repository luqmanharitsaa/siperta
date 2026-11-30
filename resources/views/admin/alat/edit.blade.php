@extends('layouts.admin')

@section('title', 'Edit Alat')
@section('nav', 'fasilitas')
@section('breadcrumb', 'Manajemen Ruangan & Alat / Edit Alat')

@section('content')
    <a href="{{ route('admin.fasilitas.index', ['tab' => 'alat']) }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-slate-500 hover:text-slate-900">
        <x-icon name="arrow-left" class="size-4" /> Kembali ke Manajemen Ruangan &amp; Alat
    </a>
    <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-[28px] leading-9 font-bold">Edit Alat</h1>
            <p class="mt-1 text-[13px] text-slate-500">{{ \App\Models\Alat::kodeDari($alat->id) }} · {{ $alat->nama_alat }}</p>
        </div>
        <button type="button" data-dialog-open="hapus-alat"
                data-dialog-action="{{ route('admin.alat.destroy', $alat) }}" data-dialog-text="{{ $alat->nama_alat }}"
                class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50">
            <x-icon name="trash" class="size-4" /> Hapus Alat
        </button>
    </div>

    <form method="POST" action="{{ route('admin.alat.update', $alat) }}" class="mt-6 max-w-3xl rounded-xl border border-slate-200 bg-white p-6" novalidate>
        @csrf
        @method('PUT')
        @include('admin.alat._form')

        <div class="mt-8 flex justify-end gap-3 border-t border-slate-100 pt-6">
            <a href="{{ route('admin.fasilitas.index', ['tab' => 'alat']) }}" class="rounded-lg border border-slate-200 px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-lg bg-admin-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-admin-700">Simpan Perubahan</button>
        </div>
    </form>

    @include('partials.dialog-hapus', [
        'id' => 'hapus-alat',
        'judul' => 'Hapus alat?',
        'pesanAwal' => 'Alat',
        'pesanAkhir' => 'akan dihapus permanen. Alat yang masih dipinjam atau memiliki riwayat peminjaman tidak dapat dihapus.',
    ])
@endsection
