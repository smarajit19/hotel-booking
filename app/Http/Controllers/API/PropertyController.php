<?php

// app/Http/Controllers/API/PropertyController.php
namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\PropertyTransactionDetail;
use App\Models\RoomDetail;
use App\Models\ThirdPartyBooking;
use App\Models\ThirdPartyRoom;
use App\Models\UserBookingHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Stripe\Stripe;
use Illuminate\Support\Facades\DB;

class PropertyController extends Controller
{
    // List properties for authenticated user
    public function index()
    {
        $user = auth()->user();

        // If role is 1 or 4, return all properties
        if (in_array($user->role, [1, 4])) {
            $properties = Property::all();
        }
        // If role is 2, return only user-specific properties
        elseif ($user->role == 2) {
            $properties = Property::where('user_id', $user->id)->get();
        } else {
            // Default: return nothing or handle unauthorized access
            return response()->json(['error' => 'Unauthorized access.'], 403);
        }

        return response()->json($properties);
    }


    // Store new property
    // public function store(Request $request)
    // {
    //     $request->validate([
    //         'name' => 'required|string|max:255',
    //         'property_type' => 'required|string|max:100',
    //         'host_name' => 'required|string|max:255',
    //         'address' => 'required|string|max:255',
    //         'city' => 'required|string|max:100',
    //         'state' => 'required|string|max:100',
    //         'pin_code' => 'required|string|max:20',
    //         'phone' => 'required|string|max:20',
    //         'max_guests' => 'required|integer|min:1',
    //         'description' => 'required|string',
    //         'check_in_time' => 'required|date_format:H:i',
    //         'check_out_time' => 'required|date_format:H:i',
    //         'meals_provided' => 'required|string|in:none,breakfast,all-meals',
    //         'cover_image' => 'nullable|url',
    //         'nearby_landmarks' => 'nullable|string',
    //         'lat' => 'required',
    //         'lon' => 'required',

    //         // JSON arrays
    //         'amenities' => 'nullable|array',
    //         'amenities.*' => 'string',
    //         'payment_options' => 'nullable|array',
    //         'payment_options.*' => 'string',
    //         'transport_options' => 'nullable|array',
    //         'transport_options.*' => 'string',
    //     ]);

    //     $property = Property::create([
    //         'user_id' => $request->user()->id,
    //         'name' => $request->name,
    //         'property_type' => $request->property_type,
    //         'host_name' => $request->host_name,
    //         'address' => $request->address,
    //         'city' => $request->city,
    //         'state' => $request->state,
    //         'pin_code' => $request->pin_code,
    //         'phone' => $request->phone,
    //         'max_guests' => $request->max_guests,
    //         'description' => $request->description,
    //         'check_in_time' => $request->check_in_time,
    //         'check_out_time' => $request->check_out_time,
    //         'lat' => $request->lat,
    //         'lon' => $request->lon,
    //         'meals_provided' => $request->meals_provided,
    //         'cover_image' => $request->cover_image,
    //         'nearby_landmarks' => $request->nearby_landmarks,
    //         'amenities' => $request->amenities ?? [],
    //         'payment_options' => $request->payment_options ?? [],
    //         'transport_options' => $request->transport_options ?? [],
    //     ]);

    //     return response()->json([
    //         'message' => 'Property created successfully',
    //         'property' => $property
    //     ], 201);
    // }

    public function createStripeSession(Request $request)
    {
        // Step 1: Log entry into the function
        Log::info('🔄 Entered createStripeSession()', [
            'request_payload' => $request->all()
        ]);

        try {
            // Step 2: Set Stripe Secret Key
            Stripe::setApiKey(env('STRIPE_SECRET'));
            Log::info('🔑 Stripe secret key set successfully');

            // Step 3: Create checkout session
            $checkoutSession = \Stripe\Checkout\Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [
                    [
                        'price_data' => [
                            'currency' => 'usd',
                            'product_data' => [
                                'name' => 'Property Submission Fee',
                            ],
                            'unit_amount' => 100, // $1.00 in cents
                        ],
                        'quantity' => 1,
                    ],
                ],
                'mode' => 'payment',
                'success_url' => route('stripepayment.success') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('stripepayment.cancel'),
                'metadata' => [
                    'user_id' => $request->user_id,
                    'name' => $request->name,
                    'property_type' => $request->property_type,
                    'host_name' => $request->host_name,
                    'address' => $request->address,
                    'city' => $request->city,
                    'state' => $request->state,
                    'pin_code' => $request->pin_code,
                    'phone' => $request->phone,
                    'max_guests' => $request->max_guests,
                    'description' => $request->description,
                    'check_in_time' => $request->check_in_time,
                    'check_out_time' => $request->check_out_time,
                    'lat' => $request->lat,
                    'lon' => $request->lon,
                    'meals_provided' => $request->meals_provided,
                    'cover_image' => $request->cover_image,
                    'nearby_landmarks' => $request->nearby_landmarks,
                    'amenities' => json_encode($request->amenities),
                    'payment_options' => json_encode($request->payment_options),
                    'transport_options' => json_encode($request->transport_options),
                    'average_price' => $request->average_price,
                ],
            ]);

            // Step 4: Log success and return session URL
            Log::info('✅ Stripe checkout session created', [
                'session_id' => $checkoutSession->id,
                'session_url' => $checkoutSession->url
            ]);

            return response()->json(['url' => $checkoutSession->url]);
        } catch (\Exception $e) {
            // Step 5: Catch any errors and log details
            Log::error('❌ Stripe session creation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request' => $request->all(),
            ]);

            return response()->json([
                'error' => 'Failed to create Stripe session',
                'details' => $e->getMessage(),
            ], 500);
        }
    }



    public function handleStripeSuccess(Request $request)
    {
        Log::info('📥 Received Stripe success callback', ['query' => $request->query()]);

        $sessionId = $request->query('session_id');

        if (!$sessionId) {
            Log::error('❌ Stripe session_id is missing from query parameters');
            return response()->json(['error' => 'Session ID is missing'], 400);
        }

        try {
            \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
            Log::info('🔑 Stripe secret key set successfully');

            $session = \Stripe\Checkout\Session::retrieve($sessionId);
            Log::info('✅ Stripe session retrieved', ['session' => $session]);

            if ($session->payment_status === 'paid') {
                DB::beginTransaction();
                Log::info('💰 Payment is successful, starting property creation');

                $property = Property::create([
                    'user_id' => $session->metadata->user_id ?? null,
                    'name' => $session->metadata->name ?? null,
                    'property_type' => $session->metadata->property_type ?? null,
                    'host_name' => $session->metadata->host_name ?? null,
                    'address' => $session->metadata->address ?? null,
                    'average_price' => $session->metadata->average_price ?? null,
                    'city' => $session->metadata->city ?? null,
                    'state' => $session->metadata->state ?? null,
                    'pin_code' => $session->metadata->pin_code ?? null,
                    'phone' => $session->metadata->phone ?? null,
                    'max_guests' => $session->metadata->max_guests ?? null,
                    'description' => $session->metadata->description ?? null,
                    'check_in_time' => $session->metadata->check_in_time ?? null,
                    'check_out_time' => $session->metadata->check_out_time ?? null,
                    'lat' => $session->metadata->lat ?? null,
                    'lon' => $session->metadata->lon ?? null,
                    'meals_provided' => $session->metadata->meals_provided ?? null,
                    'cover_image' => $session->metadata->cover_image ?? null,
                    'nearby_landmarks' => $session->metadata->nearby_landmarks ?? null,
                    'amenities' => isset($session->metadata->amenities) ? json_decode($session->metadata->amenities, true) : [],
                    'payment_options' => isset($session->metadata->payment_options) ? json_decode($session->metadata->payment_options, true) : [],
                    'transport_options' => isset($session->metadata->transport_options) ? json_decode($session->metadata->transport_options, true) : [],
                ]);

                Log::info('🏡 Property created', ['property_id' => $property->id]);

                PropertyTransactionDetail::create([
                    'property_id' => $property->id,
                    'transaction_id' => $session->id,
                    'session_payment_intent' => $session->payment_intent,
                    'payment_status' => $session->payment_status,
                    'payment_method' => $session->payment_method_types[0] ?? 'unknown',
                    'amount' => $session->amount_total / 100,
                ]);

                Log::info('💾 PropertyTransactionDetail created for session', ['session_id' => $session->id]);

                DB::commit();

                // return response()->json([
                //     'message' => 'Property created and payment successful!',
                //     'property' => 1
                // ], 201);
                return redirect('/login')->with('success', 'Payment successful.');
            }

            DB::rollBack();
            Log::warning('⚠️ Payment not completed for session', ['session_id' => $session->id]);
            return response()->json(['error' => 'Payment failed or not completed.'], 400);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('🔥 Exception during Stripe success handling', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['error' => 'Something went wrong. Please try again.'], 500);
        }
    }


    public function handleStripeCancel()
    {
        return response()->json(['error' => 'Payment was canceled.']);
    }


    // Show single property
    public function show($id)
    {
        $property = Property::find($id);

        if (!$property) {
            return response()->json(['message' => 'Property not found'], 404);
        }

        return response()->json($property);
    }

    // Update property
    public function update(Request $request, Property $property)
    {
        $this->authorize('update', $property);

        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'property_type' => 'sometimes|required|string|max:100',
            'host_name' => 'sometimes|required|string|max:255',
            'address' => 'sometimes|required|string|max:255',
            'city' => 'sometimes|required|string|max:100',
            'state' => 'sometimes|required|string|max:100',
            'pin_code' => 'sometimes|required|string|max:20',
            'phone' => 'sometimes|required|string|max:20',
            'max_guests' => 'sometimes|required|integer|min:1',
            'description' => 'nullable|string',
            'check_in_time' => 'sometimes|required|date_format:H:i',
            'check_out_time' => 'sometimes|required|date_format:H:i',
            'meals_provided' => 'sometimes|required|string|in:none,breakfast,all-meals',
            'cover_image' => 'nullable|url',
            'nearby_landmarks' => 'nullable|string',
            'amenities' => 'nullable|array',
            'amenities.*' => 'string',
            'payment_options' => 'nullable|array',
            'payment_options.*' => 'string',
            'transport_options' => 'nullable|array',
            'transport_options.*' => 'string',
        ]);

        $property->update([
            'name' => $request->get('name', $property->name),
            'property_type' => $request->get('property_type', $property->property_type),
            'host_name' => $request->get('host_name', $property->host_name),
            'address' => $request->get('address', $property->address),
            'city' => $request->get('city', $property->city),
            'state' => $request->get('state', $property->state),
            'pin_code' => $request->get('pin_code', $property->pin_code),
            'phone' => $request->get('phone', $property->phone),
            'max_guests' => $request->get('max_guests', $property->max_guests),
            'description' => $request->get('description', $property->description),
            'check_in_time' => $request->get('check_in_time', $property->check_in_time),
            'check_out_time' => $request->get('check_out_time', $property->check_out_time),
            'meals_provided' => $request->get('meals_provided', $property->meals_provided),
            'cover_image' => $request->get('cover_image', $property->cover_image),
            'nearby_landmarks' => $request->get('nearby_landmarks', $property->nearby_landmarks),
            'amenities' => $request->get('amenities', $property->amenities),
            'payment_options' => $request->get('payment_options', $property->payment_options),
            'transport_options' => $request->get('transport_options', $property->transport_options),
        ]);

        return response()->json([
            'message' => 'Property updated successfully',
            'property' => $property
        ]);
    }

    // Delete property
    public function destroy(Property $property)
    {
        $this->authorize('delete', $property);

        foreach ($property->images ?? [] as $image) {
            Storage::disk('public')->delete($image);
        }

        $property->delete();

        return response()->json(['message' => 'Property deleted successfully']);
    }

    public function search(Request $request)
    {
        try {
            $data = $request->validate([
                'check_in'   => 'required|date',
                'check_out'  => 'required|date|after:check_in',
                'guests'     => 'required|integer|min:1',
                'lat'        => 'required|numeric',
                'lon'        => 'required|numeric',
            ]);

            $checkIn  = $data['check_in'];
            $checkOut = $data['check_out'];
            $guests   = $data['guests'];
            $lat      = $data['lat'];
            $lon      = $data['lon'];

            // Haversine distance calculation
            $distanceFormula = "(6371 * acos(cos(radians($lat)) * cos(radians(lat)) * cos(radians(lon) - radians($lon)) + sin(radians($lat)) * sin(radians(lat))))";

            $properties = Property::query()
                ->selectRaw("properties.*, $distanceFormula AS distance")
                ->whereHas('rooms', function ($roomQ) use ($guests, $checkIn, $checkOut) {
                    $roomQ->where('max_guest', '>=', $guests)
                        ->where('is_available', 1)
                        ->whereDoesntHave('bookings', function ($bookQ) use ($checkIn, $checkOut) {
                            $bookQ->where('booking_status', 'booked')
                                ->where('check_in_date', '<',  $checkOut)
                                ->where('check_out_date', '>', $checkIn);
                        });
                })
                ->having('distance', '<=', 20) // only within 30km
                ->orderBy('distance')
                ->orderByDesc('created_at')
                ->get();

            return response()->json([
                'success'    => true,
                'count'      => $properties->count(),
                'properties' => $properties,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'error' => 'Server error',
                'msg'   => $e->getMessage(),
            ], 500);
        }
    }


    public function fetch_hotel_details($id)
    {
        try {
            $hotel = Property::with(['rooms.images']) // eager load rooms and their images
                ->findOrFail($id);

            return response()->json($hotel);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Hotel not found',
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    /* ============  AUTH USER  ============ */
    public function user_booking(Request $req)
    {
        // ──────────────────────────── 1) Validate ────────────────────────────
        $v = Validator::make($req->all(), [
            'property_id' => 'required|exists:properties,id',
            'bed_type'    => 'required|string',
            'room_id'     => 'required|exists:room_details,id',
            'check_in'    => 'required|date|after_or_equal:today',
            'check_out'   => 'required|date|after:check_in',
            'guests'      => 'required|integer|min:1',
            'first_name'  => 'required|string|max:60',
            'last_name'   => 'required|string|max:60',
        ]);

        if ($v->fails()) {
            return response()->json(['message' => $v->errors()->first()], 422);
        }

        // ──────────────────────────── 2) Room availability ───────────────────
        $roomOk = RoomDetail::where('id', $req->room_id)
            ->where('hotel_id', $req->property_id)
            ->where('bed_type', $req->bed_type)
            ->where('max_guest', '>=', $req->guests)
            ->whereDoesntHave('bookings', function ($q) use ($req) {
                $q->whereIn('booking_status', ['pending', 'confirmed'])
                    ->where('check_in_date', '<',  $req->check_out)
                    ->where('check_out_date', '>', $req->check_in);
            })
            ->exists();

        if (!$roomOk) {
            return response()->json(['message' => 'Room unavailable'], 404);
        }

        // ──────────────────────────── 3) Update user name ────────────────────
        $fullName = trim($req->first_name . ' ' . $req->last_name);
        $user = $req->user();
        if ($user->name !== $fullName) {
            $user->name = $fullName;
            $user->save();
        }

        // ──────────────────────────── 4) Create booking  ─────────────────────
        $booking = UserBookingHistory::create([
            'user_id'        => $user->id,
            'property_id'    => $req->property_id,
            'room_id'        => $req->room_id,
            'bed_type'       => $req->bed_type,
            'check_in_date'  => $req->check_in,
            'check_out_date' => $req->check_out,
            'guests'         => $req->guests,
            'booking_status' => 'pending',
            'payment_status' => 'pending',
        ]);

        return response()->json(['booking' => $booking], 201);
    }


    // Guest booking
    // public function guest_booking(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'property_id' => 'required|exists:properties,id',
    //         'bed_type'    => 'required|string',
    //         'check_in'    => 'required|date|after_or_equal:today',
    //         'check_out'   => 'required|date|after:check_in',
    //         'guests'      => 'required|integer|min:1',
    //         'name'        => 'required|string|max:100',
    //         'email'       => 'required|email',
    //         'phone'       => 'required|string|max:20',
    //         'guest_token' => 'required|string',
    //     ]);

    //     if ($validator->fails()) {
    //         return response()->json(['message' => $validator->errors()->first()], 422);
    //     }

    //     // Verify guest token matches user
    //     $user = \App\Models\User::where('email', $request->email)
    //         ->where('otp_token', $request->guest_token)
    //         ->where('is_guest', true)
    //         ->first();

    //     if (!$user) {
    //         return response()->json(['message' => 'Invalid guest token or email.'], 401);
    //     }

    //     // Find available room matching bed type
    //     $room = RoomDetail::where('hotel_id', $request->property_id)
    //         ->where('bed_type', $request->bed_type)
    //         ->where('max_guest', '>=', $request->guests)
    //         ->where('is_available', 1)
    //         ->whereDoesntHave('bookings', function($q) use ($request) {
    //             $q->whereIn('booking_status', ['pending', 'confirmed'])
    //               ->where(function($q2) use ($request) {
    //                 $q2->where('check_in_date', '<', $request->check_out)
    //                    ->where('check_out_date', '>', $request->check_in);
    //               });
    //         })
    //         ->first();

    //     if (!$room) {
    //         return response()->json(['message' => 'No available room found for selected bed type and dates.'], 404);
    //     }

    //     // Create booking for guest user
    //     $booking = UserBookingHistory::create([
    //         'user_id'        => $user->id,
    //         'property_id'    => $request->property_id,
    //         'room_id'        => $room->id,
    //         'bed_type'       => $request->bed_type,
    //         'check_in_date'  => $request->check_in,
    //         'check_out_date' => $request->check_out,
    //         'guests'         => $request->guests,
    //         'booking_status' => 'pending',
    //         'payment_status' => 'pending',
    //     ]);

    //     return response()->json(['message' => 'Booking confirmed (guest)', 'booking' => $booking], 201);
    // }

    public function guest_booking(Request $req)
    {
        // ──────────────────────────── 1) Validate ────────────────────────────
        $v = Validator::make($req->all(), [
            'property_id' => 'required|exists:properties,id',
            'bed_type'    => 'required|string',
            'room_id'     => 'required|exists:room_details,id',
            'check_in'    => 'required|date|after_or_equal:today',
            'check_out'   => 'required|date|after:check_in',
            'guests'      => 'required|integer|min:1',
            'first_name'  => 'required|string|max:60',
            'last_name'   => 'required|string|max:60',
            // 'phone'       => 'required|string|max:20',
            'guest_token' => 'required|string',
            'email'       => 'required|email',
        ]);
        if ($v->fails()) {
            return response()->json(['message' => $v->errors()->first()], 422);
        }

        // ──────────────────── 2) Verify guest token/email ────────────────────
        $guest = \App\Models\User::where('email', $req->email)
            ->where('otp_token', $req->guest_token)
            ->where('is_guest', 1)
            ->first();

        if (!$guest) {
            return response()->json(['message' => 'Invalid guest token.'], 401);
        }

        /*-------------------------------------------------
      ✅ Upgrade guest → regular user
    -------------------------------------------------*/
        $guest->is_guest  = 0;        // mark as non‑guest
        $guest->otp_token = null;     // clear the OTP so it can’t be reused
        $guest->save();

        // ───────────────────── 3) Check room availability ─────────────────────
        $roomOk = RoomDetail::where('id', $req->room_id)
            ->where('hotel_id', $req->property_id)
            ->where('bed_type', $req->bed_type)
            ->where('max_guest', '>=', $req->guests)
            ->whereDoesntHave('bookings', function ($q) use ($req) {
                $q->whereIn('booking_status', ['pending', 'confirmed'])
                    ->where('check_in_date', '<',  $req->check_out)
                    ->where('check_out_date', '>', $req->check_in);
            })
            ->exists();

        if (!$roomOk) {
            return response()->json(['message' => 'Room unavailable'], 404);
        }

        // ───────────────────── 4) Update guest info (optional) ─────────────────────
        $fullName = trim($req->first_name . ' ' . $req->last_name);
        $guest->name = $fullName;
        // $guest->phone = $req->phone;
        $guest->save();

        // ───────────────────── 5) Create booking ─────────────────────
        $booking = UserBookingHistory::create([
            'user_id'        => $guest->id,
            'property_id'    => $req->property_id,
            'room_id'        => $req->room_id,
            'bed_type'       => $req->bed_type,
            'check_in_date'  => $req->check_in,
            'check_out_date' => $req->check_out,
            'guests'         => $req->guests,
            'booking_status' => 'pending',
            'payment_status' => 'pending',
        ]);

        return response()->json(['booking' => $booking], 201);
    }


    public function availableRooms(Request $req)
    {
        try {
            $req->validate([
                'property_id' => 'required|exists:properties,id',
                'bed_type'    => 'required|string',
                'check_in'    => 'required|date',
                'check_out'   => 'required|date|after:check_in',
                'guests'      => 'required|integer|min:1',
            ]);

            $rooms = RoomDetail::where('hotel_id', $req->property_id)
                ->where('bed_type', $req->bed_type)
                ->where('max_guest', '>=', $req->guests)
                ->where('is_available', 1)
                ->whereDoesntHave('bookings', function ($q) use ($req) {
                    $q->whereIn('booking_status', ['pending', 'confirmed'])
                        ->where('check_in_date', '<',  $req->check_out)
                        ->where('check_out_date', '>', $req->check_in);
                })
                ->get();

            return response()->json($rooms);
        } catch (\Throwable $e) {
            Log::error('Room availability error', [
                'msg' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json(['message' => 'Server error'], 500);
        }
    }

    public function related_hotel_search(Request $request)
    {
        $query = Property::query();

        // Filter by city if provided
        if ($request->has('city')) {
            $query->where('city', $request->city);
        }

        // Exclude current hotel if ID is provided
        if ($request->has('exclude_id')) {
            $query->where('id', '!=', $request->exclude_id);
        }

        // Limit to 5 results (optional on backend too)
        $hotels = $query->limit(5)->get();

        return response()->json($hotels);
    }

    public function fetch_third_party_booking()
    {
        try {
            $rooms = ThirdPartyRoom::with('booking')->get();

            Log::info('Fetched third-party room bookings', ['count' => $rooms->count()]);

            return response()->json($rooms, 200);
        } catch (\Throwable $e) {
            Log::error('Failed to fetch third-party room bookings', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'Unable to fetch room bookings at the moment.',
            ], 500);
        }
    }

    public function updateRoomPayment(Request $request, $roomId)
    {
        $request->validate([
            'price' => 'required|numeric|min:0',
            // Remove is_paid validation here, since admin might not send it
        ]);

        try {
            // Find the room by ID
            $room = ThirdPartyRoom::findOrFail($roomId);

            // Update price only
            $room->price = $request->price;

            // Optionally update is_paid ONLY if the request includes it,
            // but don't allow admin to set it to false if already true
            if ($request->has('is_paid')) {
                if (!$room->is_paid && $request->is_paid) {
                    $room->is_paid = $request->is_paid;
                }
                // If admin sends is_paid = false, ignore it
            }

            $room->save();

            return response()->json($room, 200);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Room not found'], 404);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function approve($id)
    {
        $property = Property::findOrFail($id);
        $property->is_approved = 1;
        $property->save();

        return response()->json(['message' => 'Property approved']);
    }
}
