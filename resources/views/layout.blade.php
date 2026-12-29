<!doctype html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title','Temukan kos di sekitar UMS') · KosLink</title>
    <link rel="icon" href="/mark.svg" type="image/svg+xml">
    <link rel="preload" href="/fonts/jakarta.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/css/app.css?v={{filemtime(public_path('css/app.css'))}}">
    <script defer src="/app.js"></script>
</head>
<body>
@php
    $me=auth()->user();
    $staff=$me && $me->role!=='student';
    $nav=$staff?['/'=>'Beranda','/kos'=>'Cari Kos','/dashboard'=>'Dashboard','/kelola/kos'=>'Kelola Kos']:['/'=>'Beranda','/kos'=>'Cari Kos','/favorit'=>'Favorit','/pesanan'=>'Pesanan Saya'];
@endphp
<header class="topbar">
    <div class="wrap flex items-center justify-between">
        <x-logo/>
        <nav id="navigation" aria-label="Navigasi utama">
            @foreach($nav as $link=>$label)
                @php($active=request()->is(ltrim($link,'/')?:'/')||($link!=='/'&&request()->is(ltrim($link,'/').'/*')))
                <a href="{{$link}}" @if($active) aria-current="page" @endif>{{$label}}</a>
            @endforeach
        </nav>
        <div class="flex items-center gap-3">
            @guest
                <a href="/masuk" class="btn outline-btn login">Masuk</a>
                <a href="/daftar" class="btn signup">Daftar</a>
            @else
                <a href="/notifikasi" aria-label="Notifikasi" class="bell"><x-icon name="bell" size="23"/>@if($me->alerts()->whereNull('read_at')->exists())<i></i>@endif</a>
                <details class="user-menu">
                    <summary class="flex items-center gap-2"><span class="avatar">{{mb_strtoupper(mb_substr($me->name,0,1))}}</span><span class="username">{{str($me->name)->before(' ')}}</span><x-icon name="chevron-down" size="16"/></summary>
                    <div class="dropdown">
                        <small>{{\App\Models\User::ROLES[$me->role]}}</small>
                        <a href="/profil"><x-icon name="user"/>Profil saya</a>
                        @if($staff)<a href="/dashboard"><x-icon name="layout-dashboard"/>Dashboard</a>@endif
                        <form method="post" action="/keluar">@csrf<button><x-icon name="log-out"/>Keluar</button></form>
                    </div>
                </details>
            @endguest
            <button class="hamburger" aria-label="Buka menu" aria-expanded="false" aria-controls="navigation"><x-icon name="menu" size="25"/></button>
        </div>
    </div>
</header>
@if(session('success')||$errors->any())
    <div class="wrap"><div role="alert" class="notice {{ $errors->any()?'error':'' }}">
        <x-icon :name="$errors->any()?'circle-alert':'circle-check'"/>
        <div>@if($errors->any())@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach @else {{ session('success') }} @endif</div>
        <button type="button" aria-label="Tutup" data-close><x-icon name="x" size="18"/></button>
    </div></div>
@endif
<main>
    @if($staff && request()->is('dashboard','kelola/*','admin/*'))
        <div class="wrap">
            <nav class="tabs">
                @foreach(['/dashboard'=>'Ringkasan','/kelola/kos'=>'Kelola kos','/kelola/transaksi'=>$me->admin()?'Transaksi':'Penyewa & pendapatan']+($me->admin()?['/admin/pengguna'=>'Pengguna','/admin/pengaturan'=>'Pengaturan']:[]) as $path=>$item)
                    <a href="{{$path}}" @class(['current'=>request()->is(substr($path,1).'*')])>{{$item}}</a>
                @endforeach
            </nav>
        </div>
    @endif
    @yield('content')
</main>
<footer><div class="wrap flex flex-wrap gap-5 justify-between items-center">
    <x-logo/>
    <span>@if(app()->isLocal())Mode demo · Data kos dan gambar adalah contoh. @endif &copy; {{ date('Y') }} KosLink</span>
    @guest<a class="text-link" href="/daftar?role=owner">Daftar sebagai pemilik kos <x-icon name="arrow-up-right" size="16"/></a>@endguest
</div></footer>
<div id="toast" role="status" hidden></div>
</body></html>
