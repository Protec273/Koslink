<div class="table-box">
<table>
    <thead><tr><th>Pesanan</th><th>Penyewa</th><th>Kos & kamar</th><th>Masa sewa</th><th>Status</th><th>Pembayaran</th><th>Komisi</th><th>Neto</th></tr></thead>
    <tbody>
    @forelse($orders as $b)
        <tr>
            <td>{{$b->code}}<small>{{$b->created_at->translatedFormat('j M Y')}}</small></td>
            <td>{{$b->user->name}}<small>{{$b->user->phone}}</small></td>
            <td>{{$b->room->property->name}}<small>{{$b->room->name}} · {{$b->room->property->owner->name}}</small></td>
            <td>{{$b->period()}}<small>{{$b->rental()}}</small></td>
            <td><x-status :value="$b->state()"/><small>{{$b->method}}</small></td>
            <td><x-rp :value="$b->total"/></td>
            <td><x-rp :value="$b->paid_at?$b->commission:0"/></td>
            <td><x-rp :value="$b->paid_at?$b->total-$b->commission:0"/></td>
        </tr>
    @empty<tr><td colspan="8" class="muted text-center">Belum ada transaksi.</td></tr>@endforelse
    </tbody>
</table>
</div>
