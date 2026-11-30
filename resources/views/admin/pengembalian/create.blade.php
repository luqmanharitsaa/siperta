@extends('layouts.admin')

@section('title', 'Catat Pengembalian')
@section('nav', 'pengembalian')
@section('breadcrumb', 'Pengembalian Alat / '.$p->kode_booking)

@php
    use App\Http\Controllers\Admin\PengembalianController;

    $lewat = $p->tanggal_kembali && today()->gt($p->tanggal_kembali);
    $kondisiLama = old('kondisi', 'baik');
@endphp

@section('content')
    <a href="{{ route('admin.pengembalian.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-slate-500 hover:text-slate-900">
        <x-icon name="arrow-left" class="size-4" /> Kembali ke daftar pengembalian
    </a>
    <h1 class="mt-3 text-[28px] leading-9 font-bold">Catat Pengembalian Alat</h1>
    <p class="mt-1 text-[13px] text-slate-500">{{ $p->kode_booking }} · {{ $p->user?->nama }} ({{ $p->user?->nim_nip }})</p>

    <div class="mt-6 grid max-w-4xl gap-6 lg:grid-cols-[1fr_1.3fr]">
        <section class="h-fit rounded-xl border border-slate-200 bg-white p-5 text-sm">
            <p class="text-xs font-medium text-slate-500">Alat</p>
            <p class="mt-1 font-semibold">{{ $p->alat?->nama_alat }} × {{ $p->jumlah_pinjam }} unit</p>
            <p class="mt-4 text-xs font-medium text-slate-500">Periode pinjam</p>
            <p class="mt-1 font-semibold">{{ $p->labelJadwal('d F Y') }}</p>
            <p class="mt-4 text-xs font-medium text-slate-500">Stok saat ini</p>
            <p class="mt-1 font-semibold">{{ $p->alat?->jumlah_stok }} unit</p>
            @if ($lewat)
                <p class="mt-4 rounded-lg bg-red-50 px-3 py-2 text-xs font-semibold text-red-700">
                    Melewati tanggal kembali {{ (int) $p->tanggal_kembali->diffInDays(today()) }} hari. Akan ditandai terlambat.
                </p>
            @endif
        </section>

        <form method="POST" action="{{ route('admin.pengembalian.store', $p) }}" class="rounded-xl border border-slate-200 bg-white p-5" novalidate>
            @csrf
            <fieldset>
                <legend class="text-sm font-bold">Kondisi alat saat diterima <span class="text-red-500">*</span></legend>
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    @foreach (PengembalianController::KONDISI as $value => $label)
                        <label @class([
                            'flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 p-3 text-sm font-medium transition hover:bg-slate-50',
                            'has-checked:border-emerald-500 has-checked:bg-emerald-50' => $value === 'baik',
                            'has-checked:border-red-400 has-checked:bg-red-50' => $value !== 'baik',
                        ])>
                            <input type="radio" name="kondisi" value="{{ $value }}" class="accent-admin-600" @checked($kondisiLama === $value)> {{ $label }}
                        </label>
                    @endforeach
                </div>
                @error('kondisi') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </fieldset>

            <p class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600">
                <strong>Baik</strong>: status menjadi Dikembalikan dan stok bertambah {{ $p->jumlah_pinjam }} unit.
                <strong>Rusak/Hilang</strong>: status menjadi Bermasalah, stok tidak bertambah, dan catatan wajib diisi.
            </p>

            <label for="catatan_pengembalian" class="mt-5 block text-sm font-bold">Catatan pengembalian</label>
            <textarea id="catatan_pengembalian" name="catatan_pengembalian" rows="4" maxlength="1000"
                      placeholder="Contoh: Probe osiloskop patah, peminjam bersedia mengganti."
                      @class(['mt-2 block w-full rounded-lg border px-3 py-2.5 text-sm outline-none focus:ring-4',
                          'border-red-400 focus:ring-red-100' => $errors->has('catatan_pengembalian'),
                          'border-slate-200 focus:border-admin-600 focus:ring-admin-100' => ! $errors->has('catatan_pengembalian')])>{{ old('catatan_pengembalian') }}</textarea>
            @error('catatan_pengembalian') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror

            <div class="mt-6 flex justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('admin.pengembalian.index') }}" class="rounded-lg border border-slate-200 px-5 py-2.5 text-sm font-medium hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-lg bg-admin-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-admin-700">Simpan Pengembalian</button>
            </div>
        </form>
    </div>
@endsection
