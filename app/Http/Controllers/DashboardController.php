<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Property;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    private function properties(Request $r)
    {
        return Property::query()->when(! $r->user()->admin(), fn ($q) => $q->where('owner_id', $r->user()->id));
    }

    private function orders(Request $r)
    {
        return Booking::with(['room.property.owner', 'user'])->when(! $r->user()->admin(), fn ($q) => $q->whereHas('room.property', fn ($p) => $p->where('owner_id', $r->user()->id)))->latest('id');
    }

    public function dashboard(Request $r)
    {
        if ($r->user()->role === 'student') {
            return redirect('/');
        }
        $properties = $this->properties($r);
        $orders = $this->orders($r);
        $paid = (clone $orders)->whereStatus('paid');
        $total = (clone $paid)->sum('total');
        $fees = (clone $paid)->sum('commission');
        $stats = [
            'Total kos' => (clone $properties)->count(),
            'Kamar tersedia' => Room::whereIn('property_id', (clone $properties)->select('id'))->available()->count(),
            'Transaksi lunas' => (clone $paid)->count(),
            ($r->user()->admin() ? 'Komisi platform' : 'Pendapatan bersih') => 'Rp'.number_format($r->user()->admin() ? $fees : $total - $fees, 0, ',', '.'),
        ];

        return view('manage.dashboard', ['stats' => $stats, 'orders' => $orders->take(6)->get(), 'pending' => $properties->where(fn ($q) => $q->whereStatus('pending')->orWhereNotNull('revision'))->count(), 'inactive' => User::whereRole('owner')->where('active', false)->count()]);
    }

    public function transactions(Request $r)
    {
        $filters = $r->validate(['from' => 'nullable|date_format:Y-m-d', 'until' => 'nullable|date_format:Y-m-d', 'status' => 'nullable|in:pending,paid,expired,cancelled,failed']);
        $query = $this->orders($r);
        if ($r->from) {
            $query->whereDate('created_at', '>=', $r->from);
        }
        if ($r->until) {
            $query->whereDate('created_at', '<=', $r->until);
        }
        if ($r->status === 'expired') {
            $query->where(fn ($q) => $q->whereStatus('expired')->orWhere(fn ($q) => $q->whereStatus('pending')->where('expires_at', '<=', now())));
        } elseif ($r->status) {
            $query->whereStatus($r->status)->when($r->status === 'pending', fn ($q) => $q->where('expires_at', '>', now()));
        }
        if ($r->boolean('csv')) {
            return response()->streamDownload(function () use ($query) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Kode', 'Tanggal', 'Penyewa', 'Kos', 'Kamar', 'Masa sewa', 'Status', 'Metode', 'Total', 'Komisi', 'Neto'], ',', '"', '');
                foreach ($query->lazy() as $b) {
                    $row = [$b->code, $b->created_at->toDateString(), $b->user->name, $b->room->property->name, $b->room->name, $b->period(), Booking::STATES[$b->state()], $b->method ?? '-', $b->total, $b->paid_at ? $b->commission : 0, $b->paid_at ? $b->total - $b->commission : 0];
                    fputcsv($out, array_map(fn ($v) => preg_match('/^\s*[=+\-@]/u', $v) ? "'".$v : $v, $row), ',', '"', '');
                }
                fclose($out);
            }, 'koslink-transaksi.csv', ['Content-Type' => 'text/csv']);
        }
        $paid = (clone $query)->where('status','paid');
        $gross = (clone $paid)->sum('total');
        $commission = $paid->sum('commission');
        $orders = $query->paginate(20)->withQueryString();

        return view('manage.transactions',compact('orders','gross','commission'));
    }
}
