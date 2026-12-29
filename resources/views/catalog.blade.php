@extends('layout')
@section('title',$home?'Temukan kos di sekitar UMS':($favorites?'Favorit saya':'Cari kos'))
@section('content')
@if($home)
    <section class="hero">
        <div class="wrap">
            <h1>Temukan kos ideal<br>di sekitar <span>UMS<svg viewBox="0 0 160 20" aria-hidden="true"><path d="M4 16Q58 -3 155 10Q157 12 152 14Q80 7 7 20Z" fill="#ffb820"/></svg></span></h1>
            <p>Cari, bandingkan, dan pesan kos dekat kampus<br class="wide-br"> sesuai kebutuhan dan bujetmu.</p>
        </div>
    </section>
@endif
<div class="wrap {{ $home?'home':'page' }}">
    @if(!$home)<h1>{{ $favorites?'Kos favorit':'Cari kos di sekitar UMS' }}</h1>@endif
    @unless($favorites)
        <form action="/kos" class="search-form">
            <div class="finder">
                @foreach([
                    ['area','Lokasi','map-pin','Semua lokasi',$areas->mapWithKeys(fn($a)=>[$a=>$a])],
                    ['type','Tipe Kos','users','Semua tipe',array_combine(\App\Models\Property::TYPES,\App\Models\Property::TYPES)],
                    ['price','Harga per Bulan','wallet','Semua harga',$prices]
                ] as [$key,$label,$icon,$placeholder,$values])
                    <label class="search-item">
                        <x-icon :name="$icon" size="25"/>
                        <span><strong>{{$label}}</strong>
                            <select name="{{$key}}" aria-label="{{$label}}">
                                <option value="">{{$placeholder}}</option>
                                @foreach($values as $val=>$name)<option value="{{$val}}" @selected(($filters[$key]??null)==$val)>{{$name}}</option>@endforeach
                            </select>
                        </span>
                        <x-icon name="chevron-down" size="18"/>
                    </label>
                @endforeach
                <button class="btn search-btn"><x-icon name="search" size="21"/>Cari Kos</button>
            </div>
            @unless($home)
                <div class="secondary">
                    <label class="input-icon"><x-icon name="search" size="18"/><input type="search" name="q" placeholder="Nama kos atau alamat" value="{{$filters['q']??''}}" aria-label="Nama kos atau alamat"></label>
                    <select name="distance" aria-label="Jarak ke UMS">
                        <option value="">Jarak ke UMS</option>
                        @foreach([500=>'500 m',1000=>'1 km',1500=>'1,5 km',2000=>'2 km',3000=>'3 km'] as $limit=>$text)
                            <option value="{{$limit}}" @selected(($filters['distance']??null)==$limit)>Maks. {{$text}}</option>
                        @endforeach
                    </select>
                    <select name="sort" aria-label="Urutkan" onchange="this.form.requestSubmit()">
                        @foreach([''=>'Rekomendasi','near'=>'Terdekat','low'=>'Harga terendah','high'=>'Harga tertinggi'] as $val=>$name)<option value="{{$val}}" @selected(($filters['sort']??null)==$val)>{{$name}}</option>@endforeach
                    </select>
                    <a href="/kos" class="text-link">Atur ulang</a>
                </div>
                <fieldset class="chips"><legend class="sr-only">Fasilitas</legend>
                    @foreach($facilities as $feature)
                        <label><input type="checkbox" name="facilities[]" value="{{$feature->id}}" @checked(in_array($feature->id,$filters['facilities']??[]))><x-icon :name="$feature->icon()" size="16"/>{{$feature->name}}</label>
                    @endforeach
                </fieldset>
            @endunless
        </form>
    @endunless
    <section class="results">
        @unless($favorites)
            <div class="section-title">
                @if($home)<h2>Rekomendasi Kos</h2><a class="text-link" href="/kos">Lihat semua <x-icon name="arrow-right" size="18"/></a>
                @else<h2>{{ $properties->total() }} kos ditemukan</h2>@endif
            </div>
        @endunless
        <div class="listings">
            @forelse($properties as $p)
                <article class="listing">
                    <div class="photo">
                        <a href="/kos/{{$p->id}}" tabindex="-1" aria-hidden="true">
                            <img src="{{$p->image}}" alt="" width="506" height="335" @if($loop->index>3) loading="lazy" @endif>
                        </a>
                        <span class="gender {{$p->type}}">{{$p->type}}</span>
                        @include('favorite',['property'=>$p])
                    </div>
                    <div class="listing-body">
                        <h3><a href="/kos/{{$p->id}}">{{$p->name}}</a><x-icon name="badge-check" class="verified" size="18"/></h3>
                        <p class="pin"><x-icon name="map-pin" size="15"/>{{$p->area}} <span>•</span> {{$p->distanceText()}} dari UMS</p>
                        <p class="amenities">{{ $p->facilities->take(3)->pluck('name')->join(' · ') }}</p>
                        @if($p->rooms->isNotEmpty())
                            @php($min=$p->rooms->min('price'))
                            @if($rate->discount)<div class="sale"><del><x-rp :value="$min"/></del> Hemat {{$rate->discount}}%</div>@endif
                            <p class="cost"><strong><x-rp :value="$rate->calculate($min,1)['total']"/></strong> / bulan</p>
                        @else<p class="muted">Kamar penuh</p>@endif
                    </div>
                </article>
            @empty
                <div class="empty col-span-full">
                    <x-icon :name="$favorites?'heart':'search'" size="38"/>
                    <h3>{{$favorites?'Belum ada kos favorit':'Belum ada kos yang sesuai'}}</h3>
                    <p>{{$favorites?'Tekan ikon hati pada kos yang kamu suka.':'Coba pilih lokasi lain atau kurangi filter pencarian.'}}</p>
                    <a class="btn" href="/kos">{{$favorites?'Cari kos':'Lihat semua kos'}}</a>
                </div>
            @endforelse
        </div>
        @if(!$home){{$properties->links()}}@endif
    </section>
</div>
@endsection
