@extends('layout')
@section('title','Transaksi')
@section('content')
<div class="wrap page">
    <h1>{{auth()->user()->admin()?'Laporan transaksi':'Penyewa dan pendapatan'}}</h1>
    <form class="toolbar mb-6">
        <label>Dari tanggal<input type="date" name="from" value="{{request('from')}}"></label>
        <label>Sampai tanggal<input type="date" name="until" value="{{request('until')}}"></label>
        <label>Status<select name="status"><option value="">Semua status</option>@foreach(\App\Models\Booking::STATES as $val=>$label)<option value="{{$val}}" @selected(request('status')===$val)>{{$label}}</option>@endforeach</select></label>
        <button class="btn">Terapkan</button>
        <button class="btn outline-btn" name="csv" value="1"><x-icon name="download" size="17"/>Unduh CSV</button>
    </form>
    <div class="stats three">
        @foreach(['Total lunas'=>$gross,'Komisi platform'=>$commission,'Pendapatan pemilik'=>$gross-$commission] as $key=>$value)
            <div class="panel"><small>{{$key}}</small><h2><x-rp :value="$value"/></h2></div>
        @endforeach
    </div>
    @include('manage.table')
    {{$orders->links()}}
</div>
@endsection
