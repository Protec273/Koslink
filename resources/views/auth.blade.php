@extends('layout')
@section('title',$register?'Daftar':'Masuk')
@section('content')
<div class="auth-wrap">
    <div class="auth-image"><h2>Selangkah lebih dekat<br>ke kos <span class="blue">pilihanmu.</span></h2></div>
    <form action="{{ $register?'/daftar':'/masuk' }}" method="post" class="stack">
        @csrf
        <div><h1>{{$register?'Daftar KosLink':'Selamat datang!'}}</h1>
        <p class="muted mt-2">{{$register?'Buat akun untuk mulai menggunakan KosLink.':'Masuk ke akun KosLink kamu.'}}</p></div>
        @if($register)
            <div class="roles">
                @foreach(['student'=>'Mahasiswa','owner'=>'Pemilik kos'] as $key=>$label)
                    <label><input type="radio" name="role" value="{{$key}}" @checked(old('role',request('role')==='owner'?'owner':'student')===$key)>{{$label}}</label>
                @endforeach
            </div>
            <label>Nama lengkap<input name="name" value="{{old('name')}}" autocomplete="name" required></label>
            <label>Nomor telepon<input name="phone" type="tel" placeholder="08xxxxxxxxxx" value="{{old('phone')}}" autocomplete="tel" required></label>
        @endif
        <label>Email<input type="email" name="email" placeholder="nama@email.com" value="{{old('email')}}" autocomplete="email" required></label>
        <label>Kata sandi<input type="password" name="password" placeholder="{{$register?'Minimal 8 karakter':'Masukkan kata sandi'}}" autocomplete="{{$register?'new-password':'current-password'}}" required></label>
        @if($register)
            <label>Konfirmasi kata sandi<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
            <small class="owner-note">Akun pemilik perlu diaktifkan admin setelah pendaftaran.</small>
        @endif
        <button class="btn">{{$register?'Daftar':'Masuk'}} <x-icon name="arrow-right" size="18"/></button>
        <p class="text-center muted text-sm">{{$register?'Sudah punya akun?':'Belum punya akun?'}} <a class="text-link" href="{{$register?'/masuk':'/daftar'}}">{{$register?'Masuk':'Daftar sekarang'}}</a></p>
        @if(!$register && app()->isLocal())
            <details class="demo"><summary>Akun demo</summary>
                @foreach(['mahasiswa','owner','admin'] as $role)<div>{{$role}}@koslink.test</div>@endforeach
                <p>Kata sandi untuk ketiganya <b>KosLink123!</b></p>
            </details>
        @endif
    </form>
</div>
@endsection
