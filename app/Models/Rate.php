<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rate extends Model
{
    public $timestamps = false;

    protected $fillable = ['id', 'discount', 'commission'];

    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1], ['commission' => 5, 'discount' => 0]);
    }

    public function calculate(int $price, int $months): array
    {
        $base = $price * $months;
        $discount = (int) round($base * $this->discount / 100);
        $total = $base - $discount;
        $commission = (int) round($total * $this->commission / 100);

        return compact('price', 'months', 'discount', 'total', 'commission');
    }
}
