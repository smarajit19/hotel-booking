<?php

// app/Models/RoomDetail.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RoomDetail extends Model
{
    protected $fillable = [
        'hotel_id',
        'bed_type',
        'room_no',
        'max_guest',
        'is_available',
        'price'
    ];

    public function bookings()
    {
        return $this->hasMany(UserBookingHistory::class, 'room_id');
    }
    public function property()
    {
        return $this->belongsTo(Property::class, 'hotel_id');
    }
}
