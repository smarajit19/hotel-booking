<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PropertyTransactionDetail extends Model
{
    use HasFactory;

    protected $fillable = ['property_id', 'transaction_id', 'session_payment_intent', 'payment_status', 'payment_method', 'amount'];

    public function property()
    {
        return $this->belongsTo(Property::class);
    }
}
