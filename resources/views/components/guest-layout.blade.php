{{-- Dipakai halaman auth bawaan Breeze (<x-guest-layout>), dibungkus layout TENO. --}}
@extends('layouts.auth')

@section('title', $title ?? 'Akun')
@section('judul', $judul ?? 'TENO')
@section('sub', $sub ?? 'Tempat Nongkrong Bogor')

@section('form')
    {{ $slot }}
@endsection
