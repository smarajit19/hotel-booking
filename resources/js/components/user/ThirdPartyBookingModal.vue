<template>
  <div class="modal-overlay" @click.self="close">
    <div class="modal-content">
      <h3>Your Third-Party Bookings</h3>
      <table>
        <thead>
          <tr>
            <th>#</th>
            <th>Hotel</th>
            <th>Check-In</th>
            <th>Check-Out</th>
            <th>Bed Type</th>
            <th>Qty</th>
            <th>Price</th>
            <th>Paid</th>
            <th>Pay</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(room, i) in bookings" :key="room.id">
            <td>{{ i + 1 }}</td>
            <td>{{ room.booking?.hotel_name }}</td>
            <td>{{ room.booking?.check_in }}</td>
            <td>{{ room.booking?.check_out }}</td>
            <td>{{ room.bed_type }}</td>
            <td>{{ room.quantity }}</td>
            <td>{{ room.price ? "₹" + room.price : "--" }}</td>
            <td
              :style="{
                color:
                  room.is_paid === true || room.is_paid === 1
                    ? 'green'
                    : room.is_paid === 2
                    ? 'gray'
                    : 'red',
              }"
            >
              {{
                room.is_paid === true || room.is_paid === 1
                  ? "✔"
                  : room.is_paid === 2
                  ? "🕒"
                  : "✘"
              }}
            </td>

            <td>
              <!-- Show "Pay Now" button only if not paid, not expired, and price > 0 -->
              <button
                v-if="
                  room.is_paid !== true &&
                  room.is_paid !== 1 &&
                  room.is_paid !== 2 &&
                  room.price > 0
                "
                @click="goToStripe(room)"
                class="pay-btn"
                :disabled="processingRoomId === room.id"
              >
                {{ processingRoomId === room.id ? "Processing…" : "Pay Now" }}
              </button>

              <!-- Show "Paid" if room is paid -->
              <span v-else-if="room.is_paid === true || room.is_paid === 1"
                >Paid</span
              >

              <!-- Show "Expired" if marked as expired -->
              <span v-else-if="room.is_paid === 2">Expired</span>

              <!-- Otherwise show "--" -->
              <span v-else>--</span>
            </td>
          </tr>
        </tbody>
      </table>
      <button class="close-btn" @click="close">Close</button>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from "vue";
import axios from "axios";

const emit = defineEmits(["close"]);
const bookings = ref([]);
const processingRoomId = ref(null);

function close() {
  emit("close");
}

async function fetchBookings() {
  try {
    const res = await axios.get("/third-party-bookings");
    bookings.value = res.data;
  } catch (err) {
    console.error("Failed to load bookings", err);
  }
}

async function goToStripe(room) {
  processingRoomId.value = room.id;
  try {
    const res = await axios.post(`/pay/stripe/${room.id}`);
    if (res.data.url) {
      window.location.href = res.data.url;
    } else {
      alert("Failed to initiate payment session.");
    }
  } catch (error) {
    console.error("Stripe initiation failed", error);
    alert("Payment initiation failed.");
  } finally {
    processingRoomId.value = null;
  }
}

onMounted(fetchBookings);
</script>

<style scoped>
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.4);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
}

.modal-content {
  background: white;
  padding: 30px;
  border-radius: 10px;
  width: 90%;
  max-width: 900px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
  max-height: 80vh;
  overflow-y: auto;
}

table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 20px;
}

th,
td {
  padding: 10px;
  border: 1px solid #ddd;
  text-align: center;
}

.pay-btn {
  background-color: #d70000;
  color: white;
  padding: 6px 12px;
  border: none;
  border-radius: 5px;
  cursor: pointer;
}

.close-btn {
  margin-top: 20px;
  background-color: #888;
  color: white;
  padding: 8px 16px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
}
</style>
