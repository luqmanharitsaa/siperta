@extends('layouts.app')

@section('title', 'Dashboard')
@section('area', 'Area Peminjam')

@section('content')
    <h1 class="text-2xl font-semibold text-slate-900">Dashboard Peminjam</h1>
    <p class="mt-1 text-slate-500">
        Selamat datang, {{ auth()->user()->nama }}
        @if (auth()->user()->prodi_organisasi)
            ({{ auth()->user()->prodi_organisasi }})
        @endif
    </p>

    <div class="mt-8 rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
        Halaman placeholder. Fitur pengajuan dan riwayat peminjaman akan dibuat di langkah berikutnya.
    </div>
@endsection
