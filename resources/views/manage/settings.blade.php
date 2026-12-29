@extends('layout')
@section('title','Pengaturan')
@section('content')
<div class="wrap page">
    <h1>Pengaturan platform</h1>
    <div class="two items-start">
        <form class="panel stack" method="post">@csrf
            <h2>Diskon dan komisi</h2>
            <label>Diskon semua kos (%)<input name="discount" type="number" min="0" max="99" required value="{{$rate->discount}}"></label>
            <label>Komisi platform (%)<input name="commission" type="number" min="0" max="100" required value="{{$rate->commission}}"></label>
            <small>Komisi dihitung dari total setelah diskon. Tarif baru hanya berlaku untuk pesanan berikutnya.</small>
            <button class="btn">Simpan tarif</button>
        </form>
        <section class="panel stack">
            <h2>Fasilitas</h2>
            <form action="/admin/fasilitas" method="post" class="actions">@csrf<input name="name" placeholder="Nama fasilitas" aria-label="Nama fasilitas" required><button class="btn">Tambah</button></form>
            @foreach($facilities as $f)
                <div class="actions">
                    <form action="/admin/fasilitas/{{$f->id}}" class="actions grow" method="post">@csrf<input name="name" aria-label="Fasilitas {{$f->name}}" value="{{$f->name}}" required><button class="text-link">Simpan</button></form>
                    <form action="/admin/fasilitas/{{$f->id}}" method="post">@csrf @method('delete')<button class="danger" aria-label="Hapus {{$f->name}}" data-confirm="Hapus fasilitas ini dari semua kos?"><x-icon name="trash-2" size="18"/></button></form>
                </div>
            @endforeach
        </section>
    </div>
</div>
@endsection
