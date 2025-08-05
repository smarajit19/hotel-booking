<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class UserBookingHistory extends Model
{
    use HasFactory;

    protected $table = 'user_booking_history';

    protected $fillable = [
        'user_id',           // Optional if guest
        'property_id',
        'room_id',
        'check_in_date',
        'check_out_date',
        'guests',
        'name',              // For guest bookings
        'email',
        'phone',
        'special_requests',
        'booking_status',    // pending / confirmed / cancelled
        'payment_status',    // pending / paid / failed
    ];

    protected $casts = [
        'check_in_date' => 'date',
        'check_out_date' => 'date',
    ];

    // === Relationships ===

    public function user()
    {
        return $this->belongsTo(User::class)->withDefault();
    }

    public function property()
    {
        return $this->belongsTo(Property::class)->withDefault();
    }

    public function room()
    {
        return $this->belongsTo(RoomDetail::class, 'room_id')->withDefault();
    }
}
