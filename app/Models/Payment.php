<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'user_id',
        'booking_id',
        'stripe_payment_intent_id',
        'stripe_session_id',
        'stripe_customer_id',
        'amount',
        'currency',
        'status',
        'method',
        'response',
    ];

    protected $casts = [
        'response' => 'array',
    ];

    // Optional: Define relationship with user (if exists)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Optional: Define relationship with booking
    public function booking()
    {
        return $this->belongsTo(UserBookingHistory::class, 'booking_id');
    }
}
