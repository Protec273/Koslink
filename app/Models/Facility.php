<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Facility extends Model
{
    public $timestamps = false;

    protected $fillable = ['name'];

    public function icon(): string
    {
        return ['WiFi' => 'wifi', 'AC' => 'air-vent', 'Kamar mandi dalam' => 'shower-head', 'Kasur' => 'bed-double', 'Dapur' => 'utensils', 'Parkir motor' => 'bike', 'CCTV' => 'cctv', 'Kipas angin' => 'fan', 'Meja belajar' => 'armchair'][$this->name] ?? 'circle-check';
    }
}
