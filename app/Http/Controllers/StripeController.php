<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\RoomDetail;
use App\Models\ThirdPartyPayment;
use App\Models\ThirdPartyRoom;
use App\Models\UserBookingHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Stripe\Stripe;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session as StripeSession;


class StripeController extends Controller
{
    // In your controller (e.g., StripeController.php)
    public function createSession(Request $req)
    {
        \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));

        // Fetch the room using room_id
        $room = RoomDetail::findOrFail($req->room_id);
        $price = $room->price;

        // Apply offers
        if ($req->has('goa_offer') && $req->goa_offer) {
            // Goa offer takes priority
            $price = $price * 0.7; // 30% discount
        } elseif ($req->has('kashmir_offer') && $req->kashmir_offer) {
            // Apply flat ₹1000 off, ensure price doesn't go negative
            $price = max(0, $price - 1000);
        }

        // Convert ₹ price to paise (Stripe uses the smallest currency unit)
        $amountPaise = intval($price * 100);

        $session = \Stripe\Checkout\Session::create([
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price_data' => [
                    'currency' => 'inr',
                    'product_data' => ['name' => 'Hotel Booking'],
                    'unit_amount'  => $amountPaise,
                ],
                'quantity' => 1,
            ]],
            'mode' => 'payment',
            'success_url' => env('FRONTEND_URL') . '/booking-success?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url'  => env('FRONTEND_URL') . '/booking-cancelled',

            // ✅ Required by Stripe for INR export transactions
            'customer_email' => $req->email ?? 'guest@example.com',
            'customer_creation' => 'always',
            'billing_address_collection' => 'required',

            'metadata' => $req->all(), // save all booking data
        ]);

        return response()->json(['url' => $session->url]);
    }


    public function finalizeBooking(Request $req)
    {
        try {
            $sessionId = $req->session_id;
            $bookingData = $req->booking_data;

            if (!$sessionId || !$bookingData) {
                return response()->json(['message' => 'Missing data.'], 422);
            }

            \Stripe\Stripe::setApiKey(env('STRIPE_SECRET'));
            $session = StripeSession::retrieve($sessionId);

            if ($session->payment_status !== 'paid') {
                return response()->json(['message' => 'Payment not completed.'], 400);
            }
            $guest = \App\Models\User::where('email', $bookingData['email'])->first();
            if (!$guest) {
                Log::error("Guest user not found for email: " . $bookingData['email']);
                return response()->json(['message' => 'Guest not found.'], 404);
            }

            // 1. Create booking
            $booking = \App\Models\UserBookingHistory::create([
                'user_id'       => $guest->id,
                'property_id'    => $bookingData['property_id'],
                'room_id'        => $bookingData['room_id'],
                'bed_type'       => $bookingData['bed_type'],
                'check_in_date'  => $bookingData['check_in'],
                'check_out_date' => $bookingData['check_out'],
                'guests'         => $bookingData['guests'],
                'email'          => $bookingData['email'],
                'phone'          => preg_replace('/\D/', '', $bookingData['phone']) ? substr(preg_replace('/\D/', '', $bookingData['phone']), -10) : '',
                'name'           => trim(($bookingData['first_name'] ?? '') . ' ' . ($bookingData['last_name'] ?? '')),
                'booking_status' => 'pending',
                'payment_status' => 'success',
            ]);

            // 2. Save payment
            $payment = \App\Models\Payment::create([
                'user_id'               => $guest->id,
                'booking_id'            => $booking->id,
                'stripe_payment_intent_id' => $session->payment_intent,
                'stripe_session_id'         => $sessionId,
                'stripe_customer_id'    => $session->customer ?? null,
                'amount'                => $session->amount_total / 100,
                'currency'              => $session->currency,
                'status'                => $session->payment_status,
            ]);

            $guest->is_guest  = 0;        // mark as non‑guest
            $guest->otp_token = null;     // clear the OTP so it can’t be reused
            $guest->save();

            return response()->json([
                'message' => 'Booking completed',
                'booking' => $booking,
                'payment' => $payment,
            ]);
        } catch (\Exception $e) {
            Log::error("Finalize booking error", ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Server error during booking.'], 500);
        }
    }

    // for user payment 3rd party 



    public function createCheckoutSession(Request $request, $roomId)
    {
        Stripe::setApiKey(env('STRIPE_SECRET')); // Use from .env

        $room = ThirdPartyRoom::with('booking')->findOrFail($roomId);

        // Prevent double payment or zero-amount transactions
        if ($room->is_paid || $room->price <= 0) {
            return response()->json(['message' => 'Payment not allowed.'], 400);
        }

        // Optional: get customer email if logged in
        $customerEmail = auth()->user()?->email;

        // Create Stripe Checkout Session
        $session = StripeSession::create([
            'payment_method_types' => ['card'],
            'mode' => 'payment',
            'line_items' => [[
                'price_data' => [
                    'currency' => 'inr',
                    'unit_amount' => (int)($room->price * 100), // ₹ to paisa
                    'product_data' => [
                        'name' => $room->booking->hotel_name . " - Bed: {$room->bed_type}",
                    ],
                ],
                'quantity' => $room->quantity,
            ]],
            'billing_address_collection' => 'required', // ✅ Required for India export
            'customer_email' => $customerEmail,         // ✅ Prefill email if available
            'success_url' => route('stripe.success', [], true) . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => url('/payment-cancelled'),
            'metadata' => [
                'room_id' => $room->id,
                'user_id' => auth()->id() ?? null,
            ],
        ]);

        return response()->json(['url' => $session->url]);
    }


    public function handleSuccess(Request $request)
    {
        Stripe::setApiKey(env('STRIPE_SECRET'));

        $sessionId = $request->query('session_id');

        if (!$sessionId) {
            return redirect('/')->with('error', 'Missing session.');
        }

        $session = StripeSession::retrieve($sessionId);

        $roomId = $session->metadata->room_id;

        $room = ThirdPartyRoom::find($roomId);
        if (!$room || $room->is_paid) {
            return redirect('/')->with('info', 'Already processed or not found.');
        }

        // Save payment record
        ThirdPartyPayment::create([
            'room_id' => $room->id,
            'user_id' => $session->metadata->user_id,
            'stripe_payment_intent_id' => $session->payment_intent,
            'stripe_checkout_session_id' => $session->id,
            'amount' => $session->amount_total / 100,
            'currency' => $session->currency,
            'status' => $session->payment_status,
            'stripe_response' => json_encode($session),
        ]);

        // Update room
        $room->update(['is_paid' => 1]);

        return redirect('/payment-confirmation')->with('success', 'Payment successful.');
    }
}
