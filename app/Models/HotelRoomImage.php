<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HotelRoomImage extends Model
{
    // Laravel will automatically use the table name "hotel_room_images"
    // but you can be explicit if you prefer:
    // protected $table = 'hotel_room_images';

    protected $fillable = [
        'hotel_id',
        'bed_type',
        'images',      // stored as JSON string
    ];

    /**  If you prefer automatic array / json casting  */
    protected $casts = [
        'images' => 'array',   // now $model->images returns an array
    ];

    /* Optional relationship to a Hotel model
    public function hotel()
    {
        return $this->belongsTo(Hotel::class, 'hotel_id');
    }
    */
    public function property()
    {
        return $this->belongsTo(Property::class, 'hotel_id');
    }
}
