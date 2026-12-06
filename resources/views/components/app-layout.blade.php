{{-- Dipakai halaman bawaan Breeze (<x-app-layout>), dibungkus layout TENO. --}}
@extends('layouts.app')

@section('title', ($title ?? 'Profil') . ' - TENO')

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8">
        @isset($header)
            <div class="mb-6">{{ $header }}</div>
        @endisset
        {{ $slot }}
    </div>
@endsection
