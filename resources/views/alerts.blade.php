@extends('layout')
@section('title','Notifikasi')
@section('content')
<div class="wrap page narrow">
<h1>Notifikasi</h1>
@forelse($alerts as $alert)
    <a class="panel flex items-center gap-4 mb-3" href="{{$alert->link}}">
        <x-icon name="bell" :class="$alert->read_at?'':'blue'"/>
        <span>{{$alert->message}}<small>{{$alert->created_at->diffForHumans()}}</small></span>
    </a>
@empty <div class="empty"><x-icon name="bell" size="36"/><h3>Belum ada notifikasi</h3><p>Perubahan status akun dan transaksi akan tampil di sini.</p></div>@endforelse
{{$alerts->links()}}
</div>
@endsection
