@extends('layouts.peminjam')

{{-- Acuan Figma: TATA CARA (2003:8300), FAQ (2003:12156, 12158, 12162, 12160) --}}
@section('title', 'Panduan & Tata Cara Peminjaman')
@section('nav', 'panduan')

@php
    $faqs = [
        [
            'q' => 'Berapa hari sebelum acara surat peminjaman harus diajukan?',
            'a' => 'Pengajuan peminjaman fasilitas dilakukan maksimal H-3 kerja sebelum kegiatan berlangsung.',
        ],
        [
            'q' => 'Bagaimana jika kegiatan dibatalkan?',
            'a' => 'Segera informasikan pembatalan kepada Admin atau Subag Akademik Fakultas Teknik UNJ sebelum jadwal peminjaman dimulai agar slot ruangan atau alat dapat digunakan oleh peminjam lain dan status pengajuan dapat dibatalkan di sistem.',
        ],
        [
            'q' => 'Siapa yang berhak mengajukan peminjaman ruangan?',
            'a' => 'Mahasiswa, dosen, dan tenaga kependidikan Fakultas Teknik UNJ yang memiliki akun SIPERTA (login dengan NIM atau NIP). Pengajuan untuk kegiatan organisasi wajib melampirkan surat izin dari pembina atau pimpinan unit terkait.',
        ],
        [
            'q' => 'Apakah peminjaman fasilitas dikenakan biaya?',
            'a' => 'Peminjaman ruangan dan alat untuk kegiatan akademik dan kemahasiswaan di lingkungan FT UNJ tidak dikenakan biaya. Peminjam bertanggung jawab atas kerusakan atau kehilangan selama masa peminjaman.',
        ],
    ];
    $waAdmin = config('siperta.kontak.whatsapp_admin');
@endphp

@section('content')
    <div class="mx-auto max-w-[1440px] px-5 py-10 sm:px-10">
        {{-- Banner --}}
        <section class="rounded-2xl bg-gradient-to-r from-slate-900 to-slate-800 px-6 py-10 text-white sm:px-8 sm:pb-16">
            <h1 class="text-2xl leading-9 font-bold sm:text-[28px]">Panduan &amp; Tata Cara Peminjaman</h1>
            <p class="mt-1 text-base text-slate-200">Pelajari prosedur resmi peminjaman ruangan dan alat laboratorium di Fakultas Teknik UNJ.</p>
        </section>

        {{-- Proses --}}
        <section class="mt-14">
            <h2 class="mb-6 text-lg font-bold">Proses Peminjaman</h2>
            @include('partials.langkah-peminjaman')
        </section>

        {{-- FAQ --}}
        <section id="faq" class="mx-auto mt-14 max-w-[960px] scroll-mt-6">
            <h2 class="text-center text-lg font-bold">Pertanyaan Yang Sering Diajukan (FAQ)</h2>

            <div data-accordion class="mt-6 divide-y divide-slate-200 overflow-hidden rounded-xl border border-slate-200 bg-white">
                @foreach ($faqs as $i => $faq)
                    <div>
                        <h3>
                            <button type="button" id="faq-btn-{{ $i }}" data-accordion-trigger aria-expanded="false" aria-controls="faq-panel-{{ $i }}"
                                    class="group flex w-full items-center justify-between gap-4 px-6 py-6 text-left text-base font-semibold transition hover:bg-slate-50">
                                <span>{{ $faq['q'] }}</span>
                                <x-icon name="chevron-down" class="size-5 shrink-0 text-slate-500 transition-transform duration-200 group-aria-expanded:rotate-180" />
                            </button>
                        </h3>
                        <div id="faq-panel-{{ $i }}" role="region" aria-labelledby="faq-btn-{{ $i }}" hidden class="px-6 pb-6">
                            <div class="rounded-xl border border-slate-200 bg-white px-6 py-6 text-sm leading-[21px] text-slate-500 shadow-[0_1px_4px_rgba(15,23,42,0.08)]">
                                {{ $faq['a'] }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Bantuan --}}
        <section id="bantuan" class="mx-auto mt-12 flex max-w-[960px] scroll-mt-6 flex-col items-center rounded-2xl bg-slate-900 px-6 py-8 text-center text-white">
            <span class="flex size-14 items-center justify-center rounded-full bg-slate-800">
                <x-icon name="phone" class="size-6" />
            </span>
            <h2 class="mt-5 text-xl font-bold">Masih Butuh Bantuan Terkait Peminjaman?</h2>
            <p class="mt-2 text-sm text-slate-400">Hubungi {{ config('siperta.kontak.lokasi_admin') }}.</p>
            @if ($waAdmin)
                <a href="https://wa.me/{{ $waAdmin }}" target="_blank" rel="noopener"
                   class="mt-6 rounded-lg bg-brand-500 px-6 py-3 text-sm font-semibold text-white transition hover:bg-brand-600">Hubungi Admin via WA</a>
            @endif
        </section>
    </div>
@endsection
