<?php

return [

    /*
    | Kontak dan tautan yang tampil di footer dan halaman Panduan.
    | Nilai yang null tidak ditampilkan sebagai tautan.
    */

    'kontak' => [
        // Format internasional tanpa "+" atau spasi, contoh: 6281234567890
        'whatsapp_admin' => env('SIPERTA_WA_ADMIN'),
        'lokasi_admin' => 'Sub Bagian Akademik & Kemahasiswaan Gedung SFD FT UNJ (Lantai 2)',
        'alamat' => 'Jl. Rawamangun Muka Raya No.1, RT.11/RW.14, Rawamangun, Kec. Pulo Gadung, Jakarta Timur, Daerah Khusus Ibukota Jakarta 13220',
    ],

    'tautan' => [
        'website' => env('SIPERTA_URL_WEBSITE', 'https://ft.unj.ac.id'),
        'instagram' => env('SIPERTA_URL_INSTAGRAM'),
        'youtube' => env('SIPERTA_URL_YOUTUBE'),
    ],

];
