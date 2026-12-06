{{--
    Layout untuk halaman modul reservasi (reservasi, waiting list, pembayaran,
    notifikasi, halaman pemilik). View-view tersebut memakai kelas Bootstrap,
    jadi Bootstrap dimuat di sini, sementara navbar & footer tetap dari layouts.app.
--}}
@extends('layouts.app')

@push('head')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .btn-teno { background: #115e59; border-color: #115e59; color: #fff; }
        .btn-teno:hover, .btn-teno:focus { background: #134e4a; border-color: #134e4a; color: #fff; }
        /* Tailwind punya kelas .collapse (visibility: collapse) yang bentrok dengan Bootstrap */
        .collapse.show { visibility: visible; }
    </style>
@endpush

{{-- Ambil isi section 'content' dari halaman anak, lalu bungkus dengan container. --}}
@php($isiHalaman = $__env->yieldContent('content'))
@section('content')
    <div class="container py-4">
        {!! $isiHalaman !!}
    </div>
@overwrite

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@endpush
