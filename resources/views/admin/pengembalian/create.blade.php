@extends('layouts.admin')

@section('title', 'Catat Pengembalian')
@section('nav', 'pengembalian')
@section('breadcrumb', 'Pengembalian Alat / '.$p->kode_booking)

@php
    $lewat = $p->tanggal_kembali && today()->gt($p->tanggal_kembali);
    $input = 'block h-11 w-full rounded-lg border bg-white px-4 text-sm outline-none focus:ring-4';
    $ok = 'border-slate-200 focus:border-admin-600 focus:ring-admin-100';
    $bad = 'border-red-400 focus:ring-red-100';
    $kolom = [
        'jumlah_baik' => ['Baik', 'Kembali ke stok baik (bisa dipinjam lagi)', 'text-emerald-700', (int) $p->jumlah_pinjam],
        'jumlah_rusak' => ['Rusak', 'Masuk ke stok rusak (tidak bisa dipinjam)', 'text-red-600', 0],
        'jumlah_hilang' => ['Hilang', 'Tidak ditambahkan ke stok mana pun', 'text-slate-700', 0],
    ];
@endphp

@section('content')
    <a href="{{ route('admin.pengembalian.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-slate-500 hover:text-slate-900">
        <x-icon name="arrow-left" class="size-4" /> Kembali ke daftar pengembalian
    </a>
    <h1 class="mt-3 text-[28px] leading-9 font-bold">Catat Pengembalian Alat</h1>
    <p class="mt-1 text-[13px] text-slate-500">{{ $p->kode_booking }} · {{ $p->user?->nama }} ({{ $p->user?->nim_nip }})</p>

    <div class="mt-6 grid max-w-4xl gap-6 lg:grid-cols-[1fr_1.4fr]">
        <section class="h-fit rounded-xl border border-slate-200 bg-white p-5 text-sm">
            <p class="text-xs font-medium text-slate-500">Alat</p>
            <p class="mt-1 font-semibold">{{ $p->alat?->nama_alat }} × {{ $p->jumlah_pinjam }} unit</p>
            <p class="mt-4 text-xs font-medium text-slate-500">Periode pinjam</p>
            <p class="mt-1 font-semibold">{{ $p->labelJadwal('d F Y') }}</p>
            <p class="mt-4 text-xs font-medium text-slate-500">Stok alat saat ini</p>
            <p class="mt-1 font-semibold">{{ $p->alat?->totalUnit() }} unit di gudang <span class="font-normal text-slate-500">({{ $p->alat?->rincianStok() }})</span></p>
            @if ($lewat)
                <p class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-700">
                    Melewati tanggal kembali {{ (int) $p->tanggal_kembali->diffInDays(today()) }} hari. Akan ditandai terlambat.
                </p>
            @endif
        </section>

        <form method="POST" action="{{ route('admin.pengembalian.store', $p) }}" class="rounded-xl border border-slate-200 bg-white p-5" novalidate data-pengembalian data-total="{{ $p->jumlah_pinjam }}">
            @csrf
            <p class="text-sm font-bold">Kondisi unit saat diterima <span class="text-red-500">*</span></p>
            <p class="mt-1 text-xs text-slate-500">Jumlah baik + rusak + hilang harus sama dengan {{ $p->jumlah_pinjam }} unit yang dipinjam.</p>

            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                @foreach ($kolom as $field => [$label, $hint, $tone, $default])
                    <div>
                        <label for="{{ $field }}" class="mb-1.5 block text-[13px] font-semibold {{ $tone }}">{{ $label }}</label>
                        <input id="{{ $field }}" name="{{ $field }}" type="number" min="0" max="{{ $p->jumlah_pinjam }}" step="1" inputmode="numeric" required
                               value="{{ old($field, $default) }}" data-jumlah
                               class="{{ $input }} {{ $errors->has($field) ? $bad : $ok }}">
                        <p class="mt-1 text-[11px] text-slate-500">{{ $hint }}</p>
                    </div>
                @endforeach
            </div>
            <p class="mt-2 text-xs font-medium" data-total-info aria-live="polite"></p>
            @foreach (array_keys($kolom) as $field)
                @error($field) <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            @endforeach

            <p class="mt-4 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                Semua <strong>baik</strong>: status menjadi Dikembalikan.
                Ada yang <strong>rusak/hilang</strong>: status menjadi Bermasalah dan catatan wajib diisi (rincian jumlah dicatat otomatis).
            </p>

            <label for="catatan_pengembalian" class="mt-5 block text-sm font-bold">Catatan pengembalian</label>
            <textarea id="catatan_pengembalian" name="catatan_pengembalian" rows="4" maxlength="1000"
                      placeholder="Contoh: 1 probe osiloskop patah, peminjam bersedia mengganti."
                      @class(['mt-2 block w-full rounded-lg border px-3 py-2.5 text-sm outline-none focus:ring-4',
                          $bad => $errors->has('catatan_pengembalian'), $ok => ! $errors->has('catatan_pengembalian')])>{{ old('catatan_pengembalian') }}</textarea>
            @error('catatan_pengembalian') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror

            <div class="mt-6 flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('admin.pengembalian.index') }}" class="rounded-lg border border-slate-200 px-5 py-2.5 text-sm font-medium hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-lg bg-admin-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-admin-700">Simpan Pengembalian</button>
            </div>
        </form>
    </div>
@endsection
