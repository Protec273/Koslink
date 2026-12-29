<form class="stack mt-3" method="post" action="/kelola/kos/{{$property->id}}/kamar{{$room?'/'.$room->id:''}}">
    @csrf
    <div class="two">
        <label>Nama kamar<input name="name" value="{{$room?->name}}" placeholder="A01" required></label>
        <label>Ukuran<input name="size" value="{{$room?->size}}" placeholder="3 × 3 m" required></label>
    </div>
    <label>Tarif per bulan (Rp)<input type="number" name="price" value="{{$room?->price}}" required min="10000" max="100000000"></label>
    <label class="check"><input type="checkbox" name="enabled" value="1" @checked($room?->enabled??true)>Aktifkan pemesanan</label>
    <div class="actions"><button class="btn">{{$room?'Simpan':'Tambah kamar'}}</button>
    @if($room)<button name="_method" value="DELETE" formnovalidate class="danger" data-confirm="Hapus kamar ini?">Hapus</button>@endif</div>
</form>
