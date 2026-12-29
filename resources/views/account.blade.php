@extends('layout')
@php($adminEdit=$adminEdit??false)
@section('title',$adminEdit?'Kelola pengguna':'Profil saya')
@section('content')
<div class="wrap page narrow">
<h1>{{$adminEdit?($user->exists?'Edit pengguna':'Tambah pengguna'):'Profil saya'}}</h1>
<form method="post" class="panel stack">
    @csrf
    @if($adminEdit)
        <label>Peran<select name="role">@foreach(\App\Models\User::ROLES as $key=>$label)<option value="{{$key}}" @selected(old('role',$user->role)===$key)>{{$label}}</option>@endforeach</select></label>
        <label class="check"><input type="checkbox" name="active" value="1" @checked($user->active)>Akun aktif</label>
    @else
        <span class="tag approved self-start">{{\App\Models\User::ROLES[$user->role]}}</span>
    @endif
    <label>Nama lengkap<input name="name" value="{{old('name',$user->name)}}" required></label>
    <label>Email<input type="email" name="email" value="{{old('email',$user->email)}}" required></label>
    <label>Nomor telepon<input type="tel" name="phone" value="{{old('phone',$user->phone)}}" required></label>
    @if(!$adminEdit)<label>Kata sandi saat ini <small>Wajib diisi saat mengganti email atau kata sandi.</small><input name="current_password" type="password" autocomplete="current-password"></label>@endif
    <div class="two">
        <label>{{$user->exists?'Kata sandi baru':'Kata sandi'}}<input type="password" name="password" @required(!$user->exists) placeholder="{{$user->exists?'Opsional':'Minimal 8 karakter'}}" autocomplete="new-password"></label>
        <label>Konfirmasi kata sandi<input type="password" name="password_confirmation" @required(!$user->exists) autocomplete="new-password"></label>
    </div>
    <button class="btn">Simpan perubahan</button>
</form>
</div>
@endsection
