<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Property;
use App\Models\Rate;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public const PRICES = ['low' => 'Di bawah Rp750.000', 'medium' => 'Rp750.000 – Rp1 juta', 'high' => 'Di atas Rp1 juta'];

    private function context(Request $r): array
    {
        return [
            'areas' => Property::published()->distinct()->orderBy('area')->pluck('area'),
            'saved' => $r->user()?->favorites()->pluck('properties.id')->all() ?? [],
            'prices' => self::PRICES,
            'rate' => Rate::current(),
        ];
    }

    public function index(Request $r)
    {
        $home = $r->routeIs('home');
        $favorites = $r->routeIs('favorites');
        $filters = $home || $favorites ? [] : $r->validate([
            'q' => 'nullable|string|max:80', 'area' => 'nullable|string|max:64', 'type' => 'nullable|in:Putra,Putri,Campur',
            'price' => 'nullable|in:low,medium,high', 'sort' => 'nullable|in:near,low,high',
            'facilities' => 'nullable|array|max:50', 'facilities.*' => 'integer', 'distance' => 'nullable|integer|min:1|max:50000',
        ]);
        $context = $this->context($r);
        $discount = $context['rate']->discount;
        $rooms = function ($q) use ($filters, $discount) {
            $q->available();
            // The price groups use the same monthly discount as the listing cards.
            $net = '(price - ROUND(price * ? / 100.0))';
            match ($filters['price'] ?? null) {
                'low' => $q->whereRaw($net.' < 750000', [$discount]),
                'medium' => $q->whereRaw($net.' BETWEEN 750000 AND 1000000', [$discount]),
                'high' => $q->whereRaw($net.' > 1000000', [$discount]),
                default => null,
            };
        };
        $query = Property::published()->with(['facilities', 'rooms' => $rooms]);
        if ($favorites) {
            $query->whereIn('id', $context['saved']);
        } else {
            $query->whereHas('rooms', $rooms);
        }
        foreach (['type', 'area'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }
        if ($search = $filters['q'] ?? null) {
            $query->where(fn ($q) => $q->where('name', 'like', "%$search%")->orWhere('area', 'like', "%$search%")->orWhere('address', 'like', "%$search%"));
        }
        if ($distance = $filters['distance'] ?? null) {
            $query->where('distance', '<=', $distance);
        }
        foreach ($filters['facilities'] ?? [] as $id) {
            $query->whereHas('facilities', fn ($q) => $q->where('facilities.id', $id));
        }
        if (in_array($filters['sort'] ?? '', ['low', 'high'])) {
            $query->withMin(['rooms' => $rooms], 'price')->orderBy('rooms_min_price', $filters['sort'] === 'high' ? 'desc' : 'asc');
        } elseif (($filters['sort'] ?? null) === 'near') {
            $query->orderBy('distance');
        }
        $query->orderBy('id');
        $properties = $home ? $query->take(8)->get() : $query->paginate(12)->withQueryString();

        return view('catalog', compact('properties', 'home', 'favorites', 'filters') + $context + ['facilities' => Facility::all()]);
    }

    public function show(Request $r, Property $property)
    {
        abort_unless(Property::published()->whereKey($property)->exists(), 404);
        $rooms = $property->rooms()->available()->orderBy('price')->get();

        return view('property', compact('property', 'rooms') + $this->context($r));
    }

    public function favorite(Request $r, Property $property)
    {
        abort_unless(Property::published()->whereKey($property)->exists(), 404);
        $saved = (bool) $r->user()->favorites()->toggle($property->id)['attached'];
        if ($r->expectsJson()) {
            return response()->json(compact('saved'));
        }

        return back()->with('success',$saved ? 'Kos ditambahkan ke favorit.' : 'Kos dihapus dari favorit.');
    }
}
