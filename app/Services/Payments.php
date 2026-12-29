<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class Payments
{
    private function client()
    {
        $key = config('koslink.server_key');
        if (! $key) {
            throw ValidationException::withMessages(['payment' => 'Kunci Midtrans Sandbox belum dikonfigurasi.']);
        }

        return Http::acceptJson()->timeout(10)->withBasicAuth($key, '');
    }

    public function checkout(Booking $booking): string
    {
        return DB::transaction(function () use ($booking) {
            $b = Booking::lockForUpdate()->findOrFail($booking->id);
            abort_unless($b->driver === 'midtrans' && $b->state() === 'pending', 409);
            if ($b->payment_url) {
                return $b->payment_url;
            }
            try {
                $response = $this->client()->post('https://app.sandbox.midtrans.com/snap/v1/transactions', [
                    'transaction_details' => ['order_id' => $b->code, 'gross_amount' => $b->total],
                    'customer_details' => ['first_name' => $b->user->name, 'email' => $b->user->email],
                    'credit_card' => ['secure' => true],
                    'callbacks' => ['finish' => url('/pesanan/'.$b->id)],
                    'expiry' => ['start_time' => $b->created_at->format('Y-m-d H:i:s O'), 'unit' => 'minutes', 'duration' => 60],
                ]);
                $url = $response->json('redirect_url');
                if ($response->successful() && is_string($url) && str_starts_with($url, 'https://app.sandbox.midtrans.com/')) {
                    $b->update(['payment_url' => $url]);

                    return $url;
                }
            } catch (ConnectionException) {
            }
            throw ValidationException::withMessages(['payment' => 'Tidak dapat membuka Midtrans Sandbox. Periksa koneksi dan kunci uji.']);
        });
    }

    public function synchronize(Booking $b): bool
    {
        if ($b->driver !== 'midtrans' || $b->status !== 'pending') {
            return false;
        }
        try {
            $response = $this->client()->get('https://api.sandbox.midtrans.com/v2/'.$b->code.'/status');
        } catch (ConnectionException) {
            return false;
        }
        $data = $response->json();
        if (! $response->successful() || ($data['order_id'] ?? null) !== $b->code || ! is_numeric($data['gross_amount'] ?? null) || (float) $data['gross_amount'] !== (float) $b->total) {
            return false;
        }
        $state = $data['transaction_status'] ?? '';
        if (in_array($state, ['settlement', 'capture']) && ($data['fraud_status'] ?? ($state === 'settlement' ? 'accept' : '')) === 'accept') {
            return $this->finish($b, 'paid', $data['payment_type'] ?? 'Midtrans');
        }
        if (in_array($state, ['deny', 'cancel', 'expire'])) {
            return $this->finish($b, $state === 'expire' ? 'expired' : 'failed');
        }

        return false;
    }

    public function finish(Booking $booking, string $status, ?string $method = null): bool
    {
        return DB::transaction(function () use ($booking, $status, $method) {
            $b = Booking::lockForUpdate()->findOrFail($booking->id);
            if ($b->status !== 'pending') {
                return false;
            }
            if ($b->expires_at->isPast()) {
                $status = 'expired';
            }
            $b->update(['status' => $status, 'paid_at' => $status === 'paid' ? now() : null, 'method' => $method]);
            $p = $b->room->property;
            $message = $b->code.' · '.$p->name.' · '.Booking::STATES[$status];
            $b->user->inform($message, '/pesanan/'.$b->id);
            if ($status === 'paid') {
                $p->owner->inform($message, '/kelola/transaksi');
            }

            return true;
        });
    }
}
