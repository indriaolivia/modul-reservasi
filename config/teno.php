<?php

return [
    // Titik awal peta dan lokasi uji (pusat Kota Bogor).
    'pusat_kota' => [-6.595038, 106.816635],

    // Bobot bawaan Weighted Scoring bila pengguna belum memilih tujuan kunjungan.
    // Jumlah harus 1. Kunci sama dengan kolom Kriteria di tabel bobot_kriteria.
    'bobot_default' => [
        'preferensi' => 0.35,
        'rating'     => 0.30,
        'jarak'      => 0.20,
        'meja'       => 0.15,
    ],

    // Batas jarak minimum (meter) sebagai pembagi normalisasi jarak.
    'jarak_ref_min' => 1000,

    'per_halaman' => 9,
];
