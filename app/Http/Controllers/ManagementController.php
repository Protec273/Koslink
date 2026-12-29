<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ManagementController extends Controller
{
    private function properties(Request $r)
    {
        return Property::query()->when(! $r->user()->admin(), fn ($q) => $q->where('owner_id', $r->user()->id));
    }

    private function authorizeProperty(Request $r, Property $property): void
    {
        abort_unless($r->user()->admin() || $property->owner_id === $r->user()->id, 403);
    }

    public function index(Request $r)
    {
        $properties = $this->properties($r)->with('owner')->withCount('rooms')->orderByRaw("CASE WHEN revision IS NOT NULL OR status = 'pending' THEN 0 ELSE 1 END")->latest('id')->paginate(15);

        return view('manage.properties', compact('properties'));
    }

    public function edit(Request $r, ?Property $property = null)
    {
        $admin = $r->user()->admin();
        if ($property) {
            $this->authorizeProperty($r, $property);
        }
        $property ??= new Property;
        if ($r->isMethod('get')) {
            return view('manage.property', [
                'property' => $property, 'facilities' => Facility::all(),
                'owners' => $admin ? User::whereRole('owner')->where('active', true)->get() : collect(),
                'draft' => $property->revision ?? [],
            ]);
        }
        $data = $r->validate([
            'name' => 'required|string|max:90', 'area' => 'required|string|max:64', 'address' => 'required|string|max:220',
            'type' => ['required', Rule::in(Property::TYPES)], 'distance' => 'required|integer|between:1,50000',
            'description' => 'required|string|max:2400', 'facilities' => 'nullable|array',
            'facilities.*' => 'integer|distinct|exists:facilities,id',
            'image' => [($property->exists ? 'nullable' : 'required'), 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
        if (! $property->exists) {
            $data['owner_id'] = $admin ? $r->validate(['owner_id' => ['required', Rule::exists('users', 'id')->where('role', 'owner')->where('active', 1)]])['owner_id'] : $r->user()->id;
        }
        $data['facilities'] = $data['facilities'] ?? [];
        $data['image'] = $property->revision['image'] ?? $property->image;
        if ($r->hasFile('image')) {
            $file = $r->file('image');
            $filename = $file->hashName();
            $file->move(public_path('uploads'), $filename);
            $data['image'] = '/uploads/'.$filename;
        }
        DB::transaction(function () use ($property, $data, $admin) {
            if (! $admin && $property->status === 'approved') {
                $property->update(['revision' => $data, 'note' => null]);
            } else {
                $ids = $data['facilities'];
                unset($data['facilities']);
                $property->fill($data + ['status' => $admin ? 'approved' : 'pending', 'revision' => null, 'note' => null])->save();
                $property->facilities()->sync($ids);
            }
            if (! $admin) {
                foreach (User::whereRole('admin')->get() as $user) {
                    $user->inform('Verifikasi dibutuhkan untuk '.$data['name'].'.', '/kelola/kos/'.$property->id);
                }
            }
        });

        return redirect('/kelola/kos/'.$property->id)->with('success', $admin ? 'Kos telah disimpan.' : 'Pengajuan dikirim ke admin. Anda dapat mengelola kamar sekarang.');
    }

    public function review(Request $r, Property $property)
    {
        $data = $r->validate(['status' => 'required|in:approved,rejected,hidden', 'note' => 'nullable|string|max:150']);
        DB::transaction(function () use ($property, $data) {
            $p = Property::lockForUpdate()->findOrFail($property->id);
            $revision = $p->revision;
            $state = $data['status'];
            if ($revision && $state === 'approved') {
                $ids = Facility::whereIn('id', $revision['facilities'])->pluck('id');
                unset($revision['facilities']);
                $p->fill($revision);
                $p->facilities()->sync($ids);
            }
            if (! ($revision && $state === 'rejected')) {
                $p->status = $state;
            }
            $p->revision = null;
            $p->note = $data['note'] ?? null;
            $p->save();
            $p->owner->inform(($revision ? 'Perubahan ' : '').$p->name.' · '.Property::STATES[$state], '/kelola/kos/'.$p->id);
        });

        return redirect('/kelola/kos')->with('success', 'Hasil verifikasi telah disimpan.');
    }

    public function delete(Request $r, Property $property)
    {
        $this->authorizeProperty($r, $property);
        if ($property->rooms()->has('bookings')->exists()) {
            return back()->withErrors('Kos memiliki riwayat transaksi. Nonaktifkan kamar untuk menghentikan pemesanan.');
        }
        $property->delete();

        return redirect('/kelola/kos')->with('success', 'Kos dihapus.');
    }

    public function room(Request $r, Property $property, ?Room $room = null)
    {
        $this->authorizeProperty($r, $property);
        if ($room) {
            abort_unless($room->property_id === $property->id, 404);
        }
        if ($r->isMethod('delete')) {
            abort_unless($room, 404);
            if ($room->bookings()->exists()) {
                return back()->withErrors('Kamar memiliki riwayat pemesanan. Nonaktifkan kamar tersebut.');
            }
            $room->delete();

            return back()->with('success', 'Kamar dihapus.');
        }
        $data = $r->validate([
            'name' => ['required', 'string', 'max:64', Rule::unique('rooms')->where('property_id', $property->id)->ignore($room?->id)],
            'size' => 'required|string|max:36', 'price' => 'required|integer|between:10000,100000000',
        ]) + ['enabled' => $r->boolean('enabled')];
        if ($room) {
            $room->update($data);
        } else {
            $property->rooms()->create($data);
        }

        return redirect('/kelola/kos/'.$property->id.'#kamar')->with('success', 'Kamar disimpan.');
    }
}
