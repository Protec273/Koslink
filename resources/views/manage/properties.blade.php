@extends('layout')
@section('title','Kelola kos')
@section('content')
<div class="wrap page">
    <div class="section-title"><h1>Kelola kos</h1><a class="btn" href="/kelola/kos/baru"><x-icon name="plus" size="17"/>Tambah kos</a></div>
    @forelse($properties as $p)
        <div class="panel order-card">
            <img src="{{$p->image}}" alt="">
            <div><h3>{{$p->name}}</h3>
                <p>{{$p->area}} · {{$p->type}} · {{$p->rooms_count}} kamar</p><small>{{$p->owner->name}}</small>
            </div>
            <div class="order-summary"><x-status :value="$p->status"/>@if($p->revision)<small>Perubahan menunggu verifikasi</small>@endif</div>
            <div class="actions">
                <a href="/kelola/kos/{{$p->id}}" class="text-link">Kelola <x-icon name="chevron-right" size="16"/></a>
                <form action="/kelola/kos/{{$p->id}}" method="post">@csrf @method('delete')<button class="danger" aria-label="Hapus {{$p->name}}" data-confirm="Hapus kos dan semua kamarnya?"><x-icon name="trash-2" size="18"/></button></form>
            </div>
        </div>
    @empty<div class="empty"><h3>Belum ada kos</h3><p>Tambahkan kos pertama Anda dan ajukan verifikasi.</p></div>@endforelse
    {{$properties->links()}}
</div>
@endsection
