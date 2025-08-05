<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePropertiesTable extends Migration
{
    public function up()
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Owner of the property

            $table->string('name');
            $table->string('property_type'); // hotel, apartment, etc.
            $table->string('host_name');

            // Location
            $table->string('address');
            $table->string('city');
            $table->string('state');
            $table->string('pin_code');

            // Contact
            $table->string('phone');

            // Property details
            $table->integer('max_guests');
            $table->text('description')->nullable();
            $table->time('check_in_time');
            $table->time('check_out_time');
            $table->string('meals_provided'); // none, breakfast, all-meals

            // Optional fields
            $table->string('nearby_landmarks')->nullable();
            $table->string('cover_image')->nullable();

            // Multi-select JSON fields
            $table->json('amenities')->nullable(); // [wifi, ac, pool, etc.]
            $table->json('payment_options')->nullable(); // [upi, cash, card]
            $table->json('transport_options')->nullable(); // [taxi, bus, shuttle]

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('properties');
    }
}
