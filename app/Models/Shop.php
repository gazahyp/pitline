<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shop extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['tags' => 'array', 'rating' => 'float', 'distance_km' => 'float', 'is_active' => 'boolean'];
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }
}
