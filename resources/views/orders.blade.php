@extends('layout')
@section('title','Pesanan saya')
@section('content')
<div class="wrap page order-list">
    <h1>Pesanan saya</h1>
    @forelse($orders as $order)
        <a class="panel order-card" href="/pesanan/{{$order->id}}">
            <img src="{{$order->room->property->image}}" alt="">
            <div>
                <small>{{$order->code}}</small>
                <h3>{{$order->room->property->name}} · {{$order->room->name}}</h3>
                <p>{{$order->period()}}</p>
                @if($order->status==='paid')<small>Masa sewa · {{$order->rental()}}</small>@endif
            </div>
            <div class="order-summary"><x-status :value="$order->state()"/><strong class="block mt-2"><x-rp :value="$order->total"/></strong></div>
            <x-icon name="chevron-right"/>
        </a>
    @empty
        <div class="empty"><x-icon name="calendar-days" size="38"/><h3>Belum ada pesanan</h3><p>Pesanan dan riwayat pembayaran kamu akan muncul di sini.</p><a href="/kos" class="btn">Cari kos</a></div>
    @endforelse
    {{$orders->links()}}
</div>
@endsection
