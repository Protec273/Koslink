@extends('layout')
@section('title',$property->exists?'Kelola properti':'Tambah kos')
@section('content')
@php
    $admin=auth()->user()->admin();
    $value=fn($key)=>old($key,$draft[$key]??$property->$key);
@endphp
<div class="wrap page">
    <a href="/kelola/kos" class="text-link back"><x-icon name="arrow-left" size="18"/>Daftar kos</a>
    <div class="section-title"><h1>{{$property->name??'Tambah kos'}}</h1>@if($property->exists)<x-status :value="$property->status"/>@endif</div>
    @if($property->note)<div class="demo mb-4">Catatan admin · {{$property->note}}</div>@endif
    @if($draft)<div class="demo mb-4">Formulir menampilkan usulan perubahan. Data yang sudah disetujui tetap tampil sampai admin menyetujui usulan ini.</div>@endif
    <div class="manage-split">
        <form class="panel stack" method="post" enctype="multipart/form-data">
            @csrf
            <h2>Informasi kos</h2>
            @if($admin && !$property->exists)
                <label>Pemilik<select name="owner_id" required><option value="">Pilih pemilik aktif</option>@foreach($owners as $owner)<option value="{{$owner->id}}" @selected(old('owner_id')==$owner->id)>{{$owner->name}} · {{$owner->email}}</option>@endforeach</select></label>
            @endif
            <label>Nama kos<input name="name" required value="{{$value('name')}}"></label>
            <div class="two">
                <label>Lokasi / kelurahan<input name="area" required value="{{$value('area')}}"></label>
                <label>Tipe kos<select name="type">@foreach(\App\Models\Property::TYPES as $type)<option @selected($value('type')===$type)>{{$type}}</option>@endforeach</select></label>
            </div>
            <label>Alamat lengkap<input name="address" required value="{{$value('address')}}"></label>
            <label>Jarak dari UMS (meter)<input name="distance" type="number" min="1" max="50000" required value="{{$value('distance')}}"></label>
            <label>Deskripsi<textarea name="description" rows="4" required>{{$value('description')}}</textarea></label>
            <fieldset class="chips"><legend>Fasilitas</legend>
                @foreach($facilities as $f)
                <label><input type="checkbox" name="facilities[]" value="{{$f->id}}" @checked(in_array($f->id,old('facilities',$draft['facilities']??$property->facilities->modelKeys())))>{{$f->name}}</label>
                @endforeach
            </fieldset>
            @if($property->exists)<img src="{{$value('image')}}" class="cover" alt="Foto kos">@endif
            <label>Foto kos (JPG, PNG, WebP hingga 4 MB)<input type="file" name="image" accept="image/png,image/jpeg,image/webp" @required(!$property->exists)></label>
            <button class="btn">{{$admin?'Simpan dan terbitkan':'Ajukan verifikasi'}}</button>
        </form>
        <div class="stack">
            @if($admin && $property->exists)
                <form class="panel stack" method="post" action="/admin/verifikasi/{{$property->id}}">@csrf
                    <h2>Verifikasi admin</h2>
                    <small>Pemilik · {{$property->owner->name}} · {{$property->owner->phone}}</small>
                    <label>Catatan<input name="note" placeholder="Alasan atau saran perbaikan"></label>
                    <div class="actions flex-wrap">
                        @if($property->status!=='approved'||$draft)
                            <button name="status" value="approved" class="btn">Setujui</button>
                            <button name="status" value="rejected" class="danger">Tolak</button>
                        @else
                            <button name="status" value="hidden" class="danger" data-confirm="Sembunyikan kos dari pencarian?">Sembunyikan kos</button>
                        @endif
                    </div>
                </form>
            @endif
            <section id="kamar" class="panel stack">
                <h2>Daftar kamar</h2>
                @if($property->exists)
                    @foreach($property->rooms()->withCount(['bookings'=>fn($q)=>$q->blocking()->whereDate('ends_at','>',today())])->get() as $room)
                        <details class="room-edit">
                            <summary class="pair">
                                <span><b>{{$room->name}}</b> · <x-rp :value="$room->price"/><small>{{$room->size}} · {{$room->bookings_count?'Dipesan':($room->enabled?'Tersedia':'Nonaktif')}}</small></span>
                                <x-icon name="chevron-down"/>
                            </summary>
                            @include('manage.room')
                        </details>
                    @endforeach
                    <h3>Tambah kamar</h3>
                    @include('manage.room',['room'=>null])
                @else
                    <p class="muted">Simpan informasi kos terlebih dahulu, lalu tambahkan kamar dan tarif bulanannya.</p>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
