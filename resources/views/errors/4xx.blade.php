@extends('layout')
@section('title','Permintaan tidak dapat diproses')
@section('content')
@php
    $code=$exception->getStatusCode();
    $text=[
        403=>'Akun ini tidak memiliki akses ke halaman tersebut.',
        404=>'Halaman yang kamu cari tidak ditemukan.',
        409=>'Status data sudah berubah. Silakan periksa lagi.',
        419=>'Sesi berakhir. Silakan muat ulang halaman atau masuk kembali.',
        429=>'Terlalu banyak percobaan. Silakan coba lagi dalam satu menit.',
    ][$code]??'Permintaan tidak dapat diproses.';
@endphp
<div class="wrap page narrow">
    <div class="empty"><h1 class="blue">{{$code}}</h1><h3 class="mt-3">{{$text}}</h3>
        <a class="btn" href="/">Kembali ke beranda</a>
    </div>
</div>
@endsection
