<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ThirdPartyPayment extends Model
{
    protected $fillable = [
        'room_id', 'user_id', 'stripe_payment_intent_id',
        'stripe_checkout_session_id', 'amount', 'currency',
        'status', 'stripe_response',
    ];

    protected $casts = [
        'stripe_response' => 'array',
    ];

    public function room()
    {
        return $this->belongsTo(ThirdPartyRoom::class, 'room_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
