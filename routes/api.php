<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\API\PropertyController;
use App\Http\Controllers\API\RoomDetailController;
use App\Http\Controllers\API\UserController;
use App\Http\Controllers\StripeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/register/' . config('services.privileged_register_slug'), [AuthController::class, 'vendor_admin_store']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/properties', [PropertyController::class, 'index']);
Route::get('/properties/{id}', [PropertyController::class, 'show']);
Route::get('/hotels/search', [PropertyController::class, 'search']);
Route::get('/hotels/{id}', [PropertyController::class, 'fetch_hotel_details']);
Route::post('/check-email', [AuthController::class, 'checkEmail']);
Route::get('/rooms/available', [PropertyController::class, 'availableRooms']);
Route::get('/related-hotel-search', [PropertyController::class, 'related_hotel_search']);

// Create the Stripe session (initiates the checkout)
Route::post('/create-stripe-session-property', [PropertyController::class, 'createStripeSession'])->name('stripe.create');

// Handle the success callback after Stripe payment
Route::get('/stripe-success', [PropertyController::class, 'handleStripeSuccess'])->name('stripepayment.success');

// Handle the cancellation callback if payment is cancelled
Route::get('/stripe-cancel', [PropertyController::class, 'handleStripeCancel'])->name('stripepayment.cancel');

Route::get('/room-details/{property_id}', [RoomDetailController::class, 'getRooms']);
Route::get('/rooms/{room}/availability', [RoomDetailController::class, 'checkAvailability']);
// Guest booking
Route::post('/guest-booking', [PropertyController::class, 'guest_booking']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/users', [UserController::class, 'index']);
    Route::patch('/users/{id}/approve', [UserController::class, 'approve']);
    Route::patch('/users/{id}/decline', [UserController::class, 'decline']);

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/properties', [PropertyController::class, 'store']);
    Route::post('/room', [RoomDetailController::class, 'store']);
    Route::post('/room/images', [RoomDetailController::class, 'store_images']);

    Route::post('/bookings', [PropertyController::class, 'user_booking']);
    Route::post('/bookings/guest', [UserController::class, 'thirdPartyBookingStore']);
    Route::post('/create-stripe-session', [StripeController::class, 'createSession']);
    Route::post('/finalize-booking', [StripeController::class, 'finalizeBooking']);

    Route::get('/fetch-third-party-bookings', [PropertyController::class, 'fetch_third_party_booking']);
    Route::patch('/third-party-booking-room/{roomId}/payment', [PropertyController::class, 'updateRoomPayment']);
    // routes/api.php
    Route::get('/third-party-bookings', [UserController::class, 'listThirdParty']);

    // Stripe Checkout initiation (called when user clicks "Pay Now")
    Route::post('/pay/stripe/{roomId}', [StripeController::class, 'createCheckoutSession'])->name('stripe.checkout');

    // Stripe success redirect (Stripe will redirect here after successful payment)
    Route::get('/payment-success', [StripeController::class, 'handleSuccess'])->name('stripe.success');
    Route::post('/properties/{id}/approve', [PropertyController::class, 'approve']);
    

    // Stripe cancel (optional redirect for canceled payments)
    Route::get('/payment-cancelled', function () {
        return view('payment-cancelled');
    })->name('stripe.cancel');

    // property registration 

});
Route::middleware('api')->post('/verify-otp', [AuthController::class, 'verifyOtp']);
