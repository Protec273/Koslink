<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    public const STATES = ['pending' => 'Menunggu pembayaran', 'paid' => 'Lunas', 'expired' => 'Kedaluwarsa', 'cancelled' => 'Dibatalkan', 'failed' => 'Gagal'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date', 'expires_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function scopeBlocking($q)
    {
        return $q->where(fn ($q) => $q->where('status', 'paid')->orWhere(fn ($q) => $q->where('status', 'pending')->where('expires_at', '>', now())));
    }

    public function state(): string
    {
        return $this->status === 'pending' && $this->expires_at->isPast() ? 'expired' : $this->status;
    }

    public function rental(): string
    {
        if ($this->status !== 'paid') {
            return 'Belum aktif';
        }
        if ($this->starts_at->isFuture()) {
            return 'Akan datang';
        }

        return today()->lt($this->ends_at) ? 'Aktif' : 'Selesai';
    }

    public function period(): string
    {
        return $this->starts_at->translatedFormat('j M Y').' – '.$this->ends_at->copy()->subDay()->translatedFormat('j M Y');
    }
}
