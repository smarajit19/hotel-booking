<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Property extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'property_type',
        'host_name',
        'address',
        'city',
        'state',
        'pin_code',
        'phone',
        'max_guests',
        'description',
        'check_in_time',
        'check_out_time',
        'meals_provided',
        'cover_image',
        'nearby_landmarks',
        'amenities',
        'payment_options',
        'transport_options',
        'lat',
        'lon',
        'is_approved',
        'average_price',
    ];

    protected $casts = [
        'amenities' => 'array',
        'payment_options' => 'array',
        'transport_options' => 'array',
        'check_in_time' => 'datetime:H:i',
        'check_out_time' => 'datetime:H:i',
    ];

    /**
     * Example relation if you later add room or image models:
     * 
     * public function images() {
     *     return $this->hasMany(PropertyImage::class);
     * }
     */
    public function bookings()
    {
        return $this->hasMany(UserBookingHistory::class);
    }

    public function rooms()
    {
        return $this->hasMany(RoomDetail::class, 'hotel_id');
    }

    // Define the relationship with property transaction details
    public function transactionDetails()
    {
        return $this->hasOne(PropertyTransactionDetail::class);
    }
}
