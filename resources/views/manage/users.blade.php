@extends('layout')
@section('title','Pengguna')
@section('content')
<div class="wrap page">
    <div class="section-title"><h1>Kelola pengguna</h1><a class="btn" href="/admin/pengguna/baru"><x-icon name="plus" size="17"/>Tambah pengguna</a></div>
    <div class="table-box">
        <table><thead><tr><th>Nama</th><th>Email</th><th>Telepon</th><th>Peran</th><th>Status</th><th>Tindakan</th></tr></thead><tbody>
            @foreach($users as $user)
            <tr>
                <td>{{$user->name}}</td><td>{{$user->email}}</td><td>{{$user->phone}}</td>
                <td>{{\App\Models\User::ROLES[$user->role]}}</td>
                <td><span class="tag {{$user->active?'approved':'pending'}}">{{$user->active?'Aktif':'Nonaktif'}}</span></td>
                <td><div class="actions">
                    <a class="text-link" href="/admin/pengguna/{{$user->id}}">{{$user->active?'Edit':'Edit & aktifkan'}}</a>
                    @unless($user->is(auth()->user()))
                        <form action="/admin/pengguna/{{$user->id}}" method="post">@csrf @method('delete')<button class="danger" data-confirm="Hapus akun ini?">Hapus</button></form>
                    @endunless
                </div></td>
            </tr>
            @endforeach
        </tbody></table>
    </div>
    {{$users->links()}}
</div>
@endsection
