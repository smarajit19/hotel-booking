<template>
  <div class="layout-wrapper">
    <!-- Header -->
    <Header />

    <!-- Sidebar Navigation -->
    <Nav />

    <!-- Main Content -->
    <main class="dashboard-container">
      <h2>Third-Party Booking List</h2>

      <table class="booking-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Email</th>
            <th>Check-In</th>
            <th>Check-Out</th>
            <th>Room Type</th>
            <th>Quantity</th>
            <th>Price</th>
            <th>Paid</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(room, i) in bookings" :key="room.id">
            <td>{{ i + 1 }}</td>
            <td>{{ room.booking?.email }}</td>
            <td>{{ room.booking?.check_in }}</td>
            <td>{{ room.booking?.check_out }}</td>
            <td>{{ room.bed_type }}</td>
            <td>{{ room.quantity }}</td>
            <td>
              <span v-if="room.price !== null">₹{{ room.price }}</span>
              <span v-else>₹ --</span>
            </td>
            <td>
              <span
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
                    ? "Expired"
                    : "✘"
                }}
              </span>
            </td>

            <td>
              <button
                v-if="room.is_paid == 0"
                class="btn-payment"
                @click="openPaymentEditor(room)"
              >
                💰 Payment
              </button>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Payment Panel -->
      <div v-if="selectedRoom" class="payment-panel">
        <h3>Update Payment for Room ID: {{ selectedRoom.id }}</h3>
        <form @submit.prevent="saveRoomPayment">
          <label>
            Price:
            <input type="number" v-model.number="paymentForm.price" required />
          </label>
          <label>
            <input
              type="checkbox"
              v-model="paymentForm.is_paid"
              :disabled="paymentForm.is_paid"
            />
            Mark as Paid
          </label>
          <button type="submit">Save</button>
          <button type="button" @click="selectedRoom = null">Cancel</button>
        </form>
      </div>
    </main>

    <!-- Footer -->
    <Footer />
  </div>
</template>

<script>
import axios from "axios";
import Header from "@/components/layout/Header.vue";
import Nav from "@/components/layout/Nav.vue";
import Footer from "@/components/layout/Footer.vue";

export default {
  name: "AdminBookingList",
  components: {
    Header,
    Nav,
    Footer,
  },
  data() {
    return {
      bookings: [],
      selectedRoom: null,
      paymentForm: {
        price: null,
        is_paid: false,
      },
    };
  },
  async mounted() {
    try {
      const res = await axios.get("/fetch-third-party-bookings", {
        headers: {
          Accept: "application/json",
        },
      });
      console.log("✅ Bookings fetched:", res.data);
      this.bookings = res.data;
    } catch (error) {
      console.error("❌ Failed to fetch bookings:", error);
    }
  },
  methods: {
    openPaymentEditor(room) {
      const today = new Date().toISOString().split("T")[0]; // Format: YYYY-MM-DD

      if (room.booking?.check_in < today) {
        // Automatically mark it as expired
        this.paymentForm.is_paid = 2;
      } else {
        this.paymentForm.is_paid = !!room.is_paid;
      }
      this.selectedRoom = room;
      this.paymentForm.price = room.price || 0;
    },
    async saveRoomPayment() {
      try {
        const res = await axios.patch(
          `/third-party-booking-room/${this.selectedRoom.id}/payment`,
          {
            price: this.paymentForm.price,
            is_paid: this.paymentForm.is_paid,
          }
        );

        const updatedRoom = res.data;

        // Find the room directly in the bookings array
        const room = this.bookings.find((r) => r.id === updatedRoom.id);

        if (room) {
          room.price = updatedRoom.price;
          room.is_paid = updatedRoom.is_paid;
        }

        this.selectedRoom = null;
      } catch (error) {
        console.error("Failed to update room payment:", error);
      }
    },
  },
};
</script>

<style scoped>
.layout-wrapper {
  display: flex;
  flex-direction: column;
  min-height: 100vh;
}

.dashboard-container {
  flex: 1;
  max-width: 1000px;
  margin: 60px auto;
  background: #fff;
  padding: 40px 30px;
  border-radius: 10px;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
  font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
}

h2 {
  font-size: 26px;
  margin-bottom: 20px;
  color: #333;
}

table {
  width: 100%;
  border-collapse: collapse;
  margin-bottom: 30px;
}

th,
td {
  padding: 12px;
  text-align: left;
  border: 1px solid #ddd;
}

.room-box {
  margin-bottom: 10px;
  background: #f9f9f9;
  padding: 8px;
  border-radius: 5px;
}

.payment-panel {
  background: #f0f8ff;
  border: 1px solid #cce;
  padding: 20px;
  border-radius: 6px;
}

.payment-panel form label {
  margin-right: 15px;
  display: inline-block;
  margin-bottom: 10px;
}

.booking-table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 30px;
  font-family: "Segoe UI", sans-serif;
  background-color: #fff;
  border-radius: 10px;
  overflow: hidden;
  box-shadow: 0 0 20px rgba(0, 0, 0, 0.05);
}

.booking-table th,
.booking-table td {
  padding: 14px 18px;
  text-align: center;
  border-bottom: 1px solid #eee;
}

.booking-table thead {
  background-color: #2c3e50;
  color: #fff;
  font-weight: 600;
}

.booking-table tbody tr:hover {
  background-color: #f9f9f9;
}

.booking-table .paid-yes {
  color: green;
  font-weight: bold;
}

.booking-table .paid-no {
  color: red;
  font-weight: bold;
}

.booking-table .btn-payment {
  background-color: #f59e0b;
  border: none;
  padding: 6px 12px;
  color: #fff;
  font-size: 14px;
  border-radius: 4px;
  cursor: pointer;
  transition: background-color 0.2s;
}

.booking-table .btn-payment:hover {
  background-color: #d97706;
}

.layout-wrapper {
  display: flex;
  min-height: 100vh;
}

/* Sidebar Nav */
nav {
  width: 250px;
  background-color: #1f2937;
  min-height: 100vh;
  padding-top: 20px;
  color: white;
  position: fixed;
  top: 0;
  left: 0;
  z-index: 10;
}

/* Push content beside the nav */
.dashboard-container {
  margin-left: 250px; /* equal to nav width */
  flex: 1;
  max-width: calc(100% - 250px);
  background: #fff;
  padding: 40px 30px;
  margin-top: 60px; /* header height */
  border-radius: 10px;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
  font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
}
</style>
