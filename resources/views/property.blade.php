@extends('layout')
@section('title',$property->name)
@section('content')
<div class="wrap page">
    <a href="/kos" class="text-link back"><x-icon name="arrow-left" size="17"/>Cari kos</a>
    <div class="split">
        <section class="property-detail">
            <div class="photo">
                <img src="{{$property->image}}" alt="Kamar di {{$property->name}}">
                <span class="gender {{$property->type}}">{{$property->type}}</span>
                @include('favorite')
            </div>
            <h1>{{$property->name}} <x-icon name="badge-check" class="verified" size="24"/></h1>
            <p class="pin"><x-icon name="map-pin" size="18"/>{{$property->address}}, {{$property->area}} · {{$property->distanceText()}} dari UMS</p>
            <h3>Tentang kos</h3><p class="preline">{{$property->description}}</p>
            <h3>Fasilitas kos</h3>
            <div class="facilities">@forelse($property->facilities as $feature)<span><x-icon :name="$feature->icon()" size="19"/>{{$feature->name}}</span>@empty Belum ada fasilitas tercatat. @endforelse</div>
            <h3>Pengelola</h3><p>{{$property->owner->name}}</p>
        </section>
        <aside>
            <form class="panel stack sticky-panel" method="post" action="/pesanan" data-booking data-discount="{{$rate->discount}}">
                @csrf
                <h2>Pilih kamar</h2>
                @forelse($rooms as $room)
                    <label class="room-option">
                        <input type="radio" name="room_id" value="{{$room->id}}" data-price="{{$room->price}}" @checked(old('room_id',$rooms->first()->id)==$room->id) required>
                        <span><strong>Kamar {{$room->name}}</strong><small>{{$room->size}}</small></span>
                        <b><x-rp :value="$room->price"/><small>/ bulan</small></b>
                    </label>
                @empty <p>Belum ada kamar yang tersedia.</p><a class="btn" href="/kos">Cari kos lain</a>@endforelse
                @if($rooms->isNotEmpty())
                    <div class="two">
                        <label>Tanggal masuk<input required name="starts_at" type="date" min="{{today()->toDateString()}}" max="{{today()->addDays(90)->toDateString()}}" value="{{old('starts_at',today()->toDateString())}}"></label>
                        <label>Durasi sewa<select name="months">@foreach(range(1,12) as $m)<option value="{{$m}}" @selected(old('months')==$m)>{{$m}} bulan</option>@endforeach</select></label>
                    </div>
                    @if($rate->discount)<div class="sale">Diskon {{$rate->discount}}% sudah diterapkan.</div>@endif
                    <div class="pair"><strong>Total sewa</strong><strong class="blue" data-total></strong></div>
                    @guest<a class="btn" href="/masuk?kos={{$property->id}}">Masuk untuk memesan</a>
                    @elseif(auth()->user()->role==='student')<button class="btn">Pesan kamar <x-icon name="arrow-right"/></button>
                    @else<small>Pemesanan tersedia untuk akun mahasiswa.</small>@endguest
                @endif
            </form>
        </aside>
    </div>
</div>
@endsection
