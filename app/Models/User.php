<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $attributes = ['active' => true, 'role' => 'student'];

    public const ROLES = ['student' => 'Mahasiswa', 'owner' => 'Pemilik kos', 'admin' => 'Admin'];

    protected $fillable = ['name', 'email', 'phone', 'password', 'role', 'active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'active' => 'boolean'];
    }

    public function properties()
    {
        return $this->hasMany(Property::class, 'owner_id');
    }

    public function favorites()
    {
        return $this->belongsToMany(Property::class, 'favorites');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }

    public function inform(string $message, string $link): void
    {
        $this->alerts()->create(compact('message', 'link'));
    }

    public function admin(): bool
    {
        return $this->role === 'admin';
    }
}
