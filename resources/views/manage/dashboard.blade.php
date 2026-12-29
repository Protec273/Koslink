@extends('layout')
@section('title','Dashboard')
@section('content')
<div class="wrap page">
    <div class="section-title"><div><h1>Dashboard {{auth()->user()->admin()?'admin':'pemilik'}}</h1><p class="muted mt-1">Selamat datang, {{auth()->user()->name}}.</p></div><a class="btn" href="/kelola/kos/baru"><x-icon name="plus" size="18"/>Tambah kos</a></div>
    <div class="stats">
        @foreach($stats as $label=>$value)
            <div class="panel"><small>{{$label}}</small><h2>{{$value}}</h2></div>
        @endforeach
    </div>
    @if($pending)<a class="demo block mb-4" href="/kelola/kos">{{$pending}} pengajuan kos menunggu verifikasi. <b>Lihat kos →</b></a>@endif
    @if(auth()->user()->admin()&&$inactive)<a class="demo block mb-4" href="/admin/pengguna">{{$inactive}} akun pemilik belum aktif. <b>Kelola pengguna →</b></a>@endif
    <div class="section-title mt-8"><h2>Transaksi terbaru</h2><a href="/kelola/transaksi" class="text-link">Lihat semua <x-icon name="arrow-right" size="16"/></a></div>
    @include('manage.table')
</div>
@endsection
