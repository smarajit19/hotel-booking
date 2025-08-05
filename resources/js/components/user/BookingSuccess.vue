<template>
  <div class="booking-success">
    <h2>🎉 Booking Confirmed!</h2>
    <p class="success">Thank you for booking with us.</p>

    <div class="details-box" v-if="booking && payment">
      <h3>Booking Details</h3>
      <p><strong>Name:</strong> {{ booking.name }}</p>
      <p><strong>Email:</strong> {{ booking.email }}</p>
      <p><strong>Phone:</strong> {{ booking.phone }}</p>
      <p><strong>Guests:</strong> {{ booking.guests }}</p>
      <p><strong>Check-in:</strong> {{ booking.check_in_date }}</p>
      <p><strong>Check-out:</strong> {{ booking.check_out_date }}</p>

      <h3>Payment Details</h3>
      <p><strong>Amount Paid:</strong> ₹{{ payment.amount }}</p>
      <p><strong>Status:</strong> {{ payment.status }}</p>
      <p><strong>Payment ID:</strong> {{ payment.stripe_payment_intent_id }}</p>
      <p><strong>Customer ID:</strong> {{ payment.stripe_customer_id }}</p>
    </div>

    <router-link to="/">🔙 Return to Home</router-link>
  </div>
</template>

<script setup>
import { ref, onMounted } from "vue";
import axios from "axios";
import { useRoute } from "vue-router";

const route = useRoute();
const booking = ref(null);
const payment = ref(null);
const successMsg = ref("");
const errorMsg = ref("");
const loading = ref(true);

onMounted(async () => {
  const sessionId = route.query.session_id;
  const data = localStorage.getItem("pendingBooking");
  console.log(data, ">>>>>>>>>>>");

  if (!sessionId || !data) {
    errorMsg.value = "Invalid payment session or missing booking data.";
    loading.value = false;
    return;
  }

  try {
    const token = localStorage.getItem("auth_token");

    const response = await axios.post(
      "/finalize-booking",
      {
        session_id: sessionId,
        booking_data: JSON.parse(data),
      },
      {
        headers: {
          Authorization: `Bearer ${token}`,
        },
      }
    );

    booking.value = response.data.booking;
    payment.value = response.data.payment;
    successMsg.value = response.data.message;
    localStorage.removeItem("pendingBooking");

    localStorage.removeItem("andaman30Offer"); // ✅ Remove the discount flag after successful booking
    localStorage.removeItem("kashmirWeekendOffer");
  } catch (err) {
    errorMsg.value =
      err.response?.data?.message || "Could not finalize booking.";
  } finally {
    loading.value = false;
  }
});
</script>

<style scoped>
.booking-success {
  max-width: 700px;
  margin: 60px auto;
  padding: 30px;
  background: #f9f9f9;
  border-radius: 12px;
  box-shadow: 0 0 10px rgba(0, 0, 0, 0.08);
  text-align: left;
}

.success {
  color: green;
  font-size: 18px;
  font-weight: bold;
  margin-bottom: 20px;
}

.details-box {
  background: white;
  padding: 20px;
  border-radius: 8px;
  border: 1px solid #ddd;
  margin-bottom: 20px;
}

.details-box h3 {
  margin-top: 10px;
}
</style>
