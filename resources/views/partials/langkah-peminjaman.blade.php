{{-- 3 langkah peminjaman. Dipakai di Beranda (2003:6427) dan Tata Cara (2003:8300). --}}
@php
    $langkah = [
        ['judul' => 'Pilih Fasilitas', 'isi' => 'Cari dan pilih ruangan atau peralatan yang dibutuhkan sesuai dengan kebutuhan akademik Anda.'],
        ['judul' => 'Isi Kategori & Surat Izin', 'isi' => 'Pilih kategori kegiatan. Khusus peminjaman ruangan untuk acara di luar kelas, unggah surat izin atau proposal (PDF, maks. 2 MB).'],
        ['judul' => 'Persetujuan & Ambil Kunci/Alat', 'isi' => 'Alat dan ruangan untuk kelas langsung disetujui otomatis jika tersedia. Acara di luar kelas menunggu verifikasi admin. Tunjukkan E-Tiket saat mengambil kunci atau alat.'],
    ];
@endphp
<ol class="grid gap-6 md:grid-cols-3">
    @foreach ($langkah as $i => $step)
        <li class="flex flex-col gap-6 rounded-2xl bg-slate-50 p-8 shadow-[0_2px_4px_rgba(0,0,0,0.25)]">
            <span class="flex size-12 items-center justify-center rounded-full bg-brand-500 text-xl font-bold text-white">{{ $i + 1 }}</span>
            <div class="flex flex-col gap-3">
                <h3 class="text-xl leading-6 font-bold">{{ $step['judul'] }}</h3>
                <p class="text-[15px] leading-[23px] text-slate-500">{{ $step['isi'] }}</p>
            </div>
        </li>
    @endforeach
</ol>
