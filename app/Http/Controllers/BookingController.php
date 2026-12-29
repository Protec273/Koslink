<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Rate;
use App\Models\Room;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function store(Request $r)
    {
        $data = $r->validate(['room_id' => 'required|integer|exists:rooms,id', 'starts_at' => 'required|date_format:Y-m-d|after_or_equal:today|before_or_equal:+90 days', 'months' => 'required|integer|between:1,12']);
        $data['months'] = (int) $data['months'];
        $booking = DB::transaction(function () use ($data, $r) {
            $room = Room::lockForUpdate()->findOrFail($data['room_id']);
            if (! Room::available()->whereKey($room)->whereHas('property', fn ($p) => $p->published())->exists()) {
                throw ValidationException::withMessages(['room_id' => 'Kamar sudah dipesan atau tidak tersedia. Silakan pilih kamar lain.']);
            }
            $start = Carbon::parse($data['starts_at']);
            $bill = Rate::current()->calculate($room->price, $data['months']);
            $booking = $r->user()->bookings()->create($bill + [
                'room_id' => $room->id, 'code' => 'KL-'.Str::upper(Str::random(10)),
                'starts_at' => $start, 'ends_at' => $start->copy()->addMonthsNoOverflow($data['months']),
                'expires_at' => now()->addHour(), 'driver' => config('koslink.gateway'), 'status' => 'pending',
            ]);
            $r->user()->inform('Pesanan '.$booking->code.' dibuat. Selesaikan pembayaran dalam satu jam.', '/pesanan/'.$booking->id);

            return $booking;
        });

        return redirect('/pesanan/'.$booking->id);
    }

    public function index(Request $r)
    {
        return view('orders', ['orders' => $r->user()->bookings()->with('room.property')->latest('id')->paginate(12)]);
    }

    private function check(Request $r, Booking $booking): void
    {
        abort_unless($booking->user_id === $r->user()->id, 403);
    }

    public function show(Request $r, Booking $booking, Payments $payments)
    {
        $this->check($r, $booking);
        if ($booking->status === 'pending' && $booking->payment_url && $r->has('order_id')) {
            $payments->synchronize($booking);
            $booking->refresh();
        }

        return view('order', compact('booking'));
    }

    public function pay(Request $r, Booking $booking, Payments $payments)
    {
        $this->check($r, $booking);
        if ($booking->state() !== 'pending') {
            return back()->withErrors('Pesanan ini sudah ditutup.');
        }
        $r->validate(['action' => 'required|in:pay,cancel,check,fail']);
        if ($r->action === 'cancel') {
            abort_if($booking->payment_url, 409);
            $payments->finish($booking, 'cancelled');

            return back()->with('success', 'Pesanan dibatalkan.');
        }
        if ($booking->driver === 'midtrans') {
            if ($r->action === 'check') {
                $changed = $payments->synchronize($booking);

                return back()->with('success', $changed ? 'Status pembayaran diperbarui.' : 'Pembayaran belum terkonfirmasi. Silakan periksa lagi nanti.');
            }

            return redirect()->away($payments->checkout($booking));
        }
        abort_unless($booking->driver === 'local' && app()->environment('local', 'testing'), 403);
        $r->validate(['method' => 'required|in:QRIS,Transfer bank,Dompet digital', 'action' => 'in:pay,fail']);
        $payments->finish($booking, $r->action === 'pay' ? 'paid' : 'failed', $r->method);

        return redirect('/pesanan/'.$booking->id)->with('success','Simulasi pembayaran selesai.');
    }
}
