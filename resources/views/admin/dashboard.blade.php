@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('area', 'Panel Admin Laboratorium')

@section('content')
    <h1 class="text-2xl font-semibold text-slate-900">Dashboard Admin</h1>
    <p class="mt-1 text-slate-500">Selamat datang, {{ auth()->user()->nama }}.</p>

    <div class="mt-8 rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
        Halaman placeholder. Fitur verifikasi peminjaman, manajemen alat, dan ruangan akan dibuat di langkah berikutnya.
    </div>
@endsection
