<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ThirdPartyBooking extends Model
{
    use HasFactory;
    protected $table = 'third_party_bookings_history';

    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'guest_token',
        'check_in',
        'check_out',
        'status',
        'hotel_name',
        'hotel_address',
        'hotel_lat',
        'hotel_lon'
    ];

    public function rooms()
    {
        return $this->hasMany(ThirdPartyRoom::class, 'third_party_booking_id');
    }
}
