<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ThirdPartyRoom extends Model
{
    use HasFactory;
    protected $table = 'third_party_booking_rooms';

    protected $fillable = [
        'third_party_booking_id',
        'bed_type',
        'quantity',
        'price',
        'is_paid',
    ];

    public function booking()
    {
        return $this->belongsTo(ThirdPartyBooking::class, 'third_party_booking_id');
    }

    public function payment()
    {
        return $this->hasOne(ThirdPartyPayment::class, 'room_id');
    }
}
