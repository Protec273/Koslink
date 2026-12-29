@extends('layout')
@section('title','Detail pesanan')
@section('content')
@php($b=$booking)
<div class="wrap page narrow">
    <a class="text-link back" href="/pesanan"><x-icon name="arrow-left" size="18"/>Pesanan saya</a>
    <div class="panel stack">
        <div class="pair"><h2>Detail pesanan</h2><x-status :value="$b->state()"/></div>
        <div class="flex items-center gap-4">
            <img class="thumb" src="{{$b->room->property->image}}" alt="">
            <div><small>{{$b->code}}</small><h3>{{$b->room->property->name}}</h3><p>Kamar {{$b->room->name}} · {{$b->room->size}}</p></div>
        </div>
        <div class="pair"><span>Masa sewa</span><b>{{$b->period()}}</b></div>
        @if($b->paid_at)
            <div class="pair"><span>Status sewa</span><b>{{$b->rental()}}</b></div>
            <div class="pair"><span>Pemilik kos</span><b>{{$b->room->property->owner->name}} · {{$b->room->property->owner->phone}}</b></div>
        @endif
        <hr>
        <div class="pair"><span><x-rp :value="$b->price"/> × {{$b->months}} bulan</span><b><x-rp :value="$b->price*$b->months"/></b></div>
        @if($b->discount)<div class="pair"><span>Diskon</span><b>– <x-rp :value="$b->discount"/></b></div>@endif
        <div class="pair"><strong>Total pembayaran</strong><h3 class="blue"><x-rp :value="$b->total"/></h3></div>
        @if($b->state()==='pending')
            <div class="demo">Bayar sebelum <b>{{$b->expires_at->translatedFormat('j M Y, H:i')}} WIB</b>. Setelah itu, kamar akan tersedia kembali.</div>
            <form method="post" class="stack">
                @csrf
                @if($b->driver==='local')
                    <label>Metode pembayaran uji<select name="method"><option>QRIS</option><option>Transfer bank</option><option>Dompet digital</option></select></label>
                    <small>Simulasi lokal tanpa transfer uang.</small>
                    <button class="btn" name="action" value="pay"><x-icon name="credit-card"/>Simulasikan pembayaran</button>
                    <button class="text-link self-center" name="action" value="fail" data-confirm="Tandai pembayaran uji gagal dan lepaskan kamar?">Simulasikan gagal</button>
                @else
                    <button class="btn" name="action" value="pay">Bayar di Midtrans Sandbox</button>
                    <button class="btn outline-btn" name="action" value="check">Periksa status pembayaran</button>
                @endif
                @unless($b->payment_url)<button name="action" value="cancel" class="danger" data-confirm="Batalkan pesanan ini?">Batalkan pesanan</button>@endunless
            </form>
        @elseif($b->status==='paid')
            <div class="pair"><span>Metode</span><b>{{$b->method}} · {{$b->driver==='local'?'Simulasi':'Midtrans Sandbox'}}</b></div>
            <div class="pair"><span>Dibayar pada</span><b>{{$b->paid_at->translatedFormat('j M Y, H:i')}} WIB</b></div>
            <button class="btn outline-btn" onclick="window.print()">Cetak bukti pembayaran</button>
        @else<a class="btn" href="/kos">Cari kos lagi</a>@endif
    </div>
</div>
@endsection
