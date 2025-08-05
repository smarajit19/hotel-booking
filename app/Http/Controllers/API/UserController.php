<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ThirdPartyBooking;
use App\Models\User;
use App\Models\UserBookingHistory;
use Illuminate\Http\Request;

class UserController extends Controller
{
    // 1. Get all users
    public function index()
    {
        return response()->json(User::all());
    }

    // 2. Approve user
    public function approve($id)
    {
        $user = User::findOrFail($id);
        $user->is_approved = true;
        $user->save();

        return response()->json(['message' => 'User approved']);
    }

    // 3. Decline user
    public function decline($id)
    {
        $user = User::findOrFail($id);
        $user->is_approved = false;
        $user->save();

        return response()->json(['message' => 'User declined']);
    }

    public function thirdPartyBookingStore(Request $request)
    {
        $request->validate([
            'first_name' => 'required|string',
            'last_name' => 'required|string',
            'email' => 'required|email',
            'phone' => 'nullable|string',
            'guest_token' => 'nullable|string',
            'check_in' => 'required|date',
            'check_out' => 'required|date|after:check_in',
            'rooms' => 'required|array|min:1',
            'rooms.*.bed_type' => 'required|string',
            'rooms.*.quantity' => 'required|integer|min:1',
        ]);

        // 1. Try to get user by email (if registered)
        $user = User::where('email', $request->email)->first();

        // 2. (Optional) Prevent duplicate booking on same dates by same email
        $duplicate = ThirdPartyBooking::where('email', $request->email)
            ->whereDate('check_in', $request->check_in)
            ->whereDate('check_out', $request->check_out)
            ->first();

        if ($duplicate) {
            return response()->json([
                'success' => false,
                'message' => 'You already submitted a booking for these dates. Please wait for admin approval.',
            ], 409);
        }

        // 3. Create main booking record
        $booking = ThirdPartyBooking::create([
            'user_id'     => $user ? $user->id : null,
            'first_name'  => $request->first_name,
            'last_name'   => $request->last_name,
            'email'       => $request->email,
            'phone'       => $request->phone,
            'guest_token' => $request->guest_token,
            'check_in'    => $request->check_in,
            'check_out'   => $request->check_out,
            'status'      => 'pending', // set default status if not in model
            // ✅ New hotel-related fields
            'hotel_name'  => $request->hotel_name,
            'hotel_address' => $request->hotel_address,
            'hotel_lat'   => $request->hotel_lat,
            'hotel_lon'   => $request->hotel_lon,
        ]);

        // 4. Create each room row linked to booking
        foreach ($request->rooms as $room) {
            $booking->rooms()->create([
                'bed_type' => $room['bed_type'],
                'quantity' => $room['quantity'],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Booking submitted successfully. Await admin approval.',
            'booking_id' => $booking->id,
        ]);
    }

    // app/Http/Controllers/UserBookingController.php
    public function listThirdParty()
    {
        $user = auth()->user();

        $rooms = \App\Models\ThirdPartyRoom::with('booking')
            ->whereHas('booking', fn($q) => $q->where('user_id', $user->id))
            ->get();

        return response()->json($rooms);
    }
}
