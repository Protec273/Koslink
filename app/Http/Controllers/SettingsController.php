<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Rate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function settings(Request $r)
    {
        $rate = Rate::current();
        if ($r->isMethod('post')) {
            $rate->update($r->validate(['discount' => 'required|integer|between:0,99', 'commission' => 'required|integer|between:0,100']));

            return back()->with('success', 'Tarif berlaku untuk pesanan baru.');
        }

        return view('manage.settings', ['rate' => $rate, 'facilities' => Facility::all()]);
    }

    public function facility(Request $r, ?Facility $facility = null)
    {
        if ($r->isMethod('delete')) {
            abort_unless($facility, 404);
            $facility->delete();
        } else {
            $data = $r->validate(['name' => ['required', 'string', 'max:48', Rule::unique('facilities')->ignore($facility?->id)]]);
            ($facility ?? new Facility)->fill($data)->save();
        }

        return back()->with('success', 'Daftar fasilitas diperbarui.');
    }
}
