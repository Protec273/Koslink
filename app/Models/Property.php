<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Property extends Model
{
    public const TYPES = ['Putri', 'Putra', 'Campur'];

    public const STATES = ['pending' => 'Menunggu verifikasi', 'approved' => 'Terverifikasi', 'rejected' => 'Ditolak', 'hidden' => 'Disembunyikan'];

    protected $fillable = ['name', 'area', 'address', 'type', 'distance', 'description', 'image', 'owner_id', 'revision', 'status', 'note'];

    protected function casts(): array
    {
        return ['revision' => 'array'];
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function rooms()
    {
        return $this->hasMany(Room::class);
    }

    public function facilities()
    {
        return $this->belongsToMany(Facility::class);
    }

    public function scopePublished($q)
    {
        return $q->where('status', 'approved')->whereHas('owner', fn ($q) => $q->where('active', true));
    }

    public function distanceText(): string
    {
        return $this->distance < 1000 ? $this->distance.' m' : str_replace('.', ',', (string) round($this->distance / 1000, 2)).' km';
    }
}
