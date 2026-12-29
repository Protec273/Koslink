<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable = ['name', 'size', 'price', 'enabled'];

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeAvailable($q)
    {
        return $q->where('enabled', true)->whereDoesntHave('bookings', fn ($b) => $b->blocking()->whereDate('ends_at', '>', today()));
    }
}
