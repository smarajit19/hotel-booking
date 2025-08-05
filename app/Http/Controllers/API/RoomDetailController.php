<?php
// app/Http/Controllers/RoomDetailController.php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\HotelRoomImage;
use Illuminate\Http\Request;
use App\Models\RoomDetail;
use App\Models\UserBookingHistory;
use Illuminate\Support\Carbon;

class RoomDetailController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'rooms' => 'required|array|min:1',
            'rooms.*.bedType' => 'required|string',
            'rooms.*.roomNo' => 'required|integer',
            'rooms.*.maxGuests' => 'required|integer',
            'rooms.*.price' => 'required|integer',
            'rooms.*.available' => 'required|boolean',
        ]);

        foreach ($validated['rooms'] as $room) {
            RoomDetail::create([
                'hotel_id'    => $request->property_id, // or pass from frontend
                'bed_type'    => $room['bedType'],
                'room_no'     => $room['roomNo'],
                'max_guest'   => $room['maxGuests'],
                'price'   => $room['price'],
                'is_available' => $room['available'] ? 1 : 0,
            ]);
        }

        return response()->json(['message' => 'Rooms saved successfully!'], 201);
    }

    public function store_images(Request $request)
    {
        $request->validate([
            'bed_type'   => 'required|string|max:255',
            'hotel_id'   => 'nullable|integer',
            'images'     => 'required|array|min:1',
            'images.*'   => 'image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        // Save every uploaded file and collect the paths
        $paths = [];
        foreach ($request->file('images') as $file) {
            $paths[] = $file->store('hotel_room_images', 'public');
        }

        // Persist a single DB record containing JSON array of paths
        $record = HotelRoomImage::create([
            // 'hotel_id' => $request->hotel_id,
            'hotel_id' => rand(1, 9),
            'bed_type' => $request->bed_type,
            'images'   => $paths,          // will be auto‑json‑encoded
        ]);

        return response()->json([
            'message' => 'Images uploaded successfully',
            'data'    => $record,
        ], 201);
    }

    public function getRooms($property_id)
    {
        try {
            $rooms = RoomDetail::where('hotel_id', $property_id)->get();

            if ($rooms->isEmpty()) {
                return response()->json([], 200); // No rooms found
            }

            return response()->json($rooms, 200);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Something went wrong.', 'msg' => $e->getMessage()], 500);
        }
    }

    public function checkAvailability($roomId)
    {
        $today = Carbon::today();
        $end = $today->copy()->addMonths(4);

        $bookings = UserBookingHistory::where('room_id', $roomId)
            ->where('booking_status', 'confirmed')
            ->where(function ($q) use ($today, $end) {
                $q->whereBetween('check_in_date', [$today, $end])
                    ->orWhereBetween('check_out_date', [$today, $end])
                    ->orWhere(function ($query) use ($today, $end) {
                        $query->where('check_in_date', '<', $today)
                            ->where('check_out_date', '>', $end);
                    });
            })->get();

        $unavailableDates = [];

        foreach ($bookings as $booking) {
            $checkIn = Carbon::parse($booking->check_in_date);
            $checkOut = Carbon::parse($booking->check_out_date);

            // Loop from check-in to check-out inclusive
            $date = $checkIn->copy();
            while ($date->lte($checkOut)) {
                $unavailableDates[] = $date->toDateString();
                $date->addDay();
            }
        }

        return response()->json([
            'unavailable_dates' => array_values(array_unique($unavailableDates)),
        ]);
    }
}
