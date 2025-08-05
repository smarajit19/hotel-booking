<script setup>
import { ref, computed, onMounted } from "vue";
import { useRoute, useRouter } from "vue-router";
import axios from "axios";

import { loadStripe } from "@stripe/stripe-js";
const stripePromise = loadStripe(
  "pk_test_51K3mDVSHGH42u9oKQLmFHnlGlCF1v9VVIJJT7TrltQC3w1XX49bAUA9qJzn3yy5qhTysaPLBM8ZmzDuJ3TWPxA6q00vkvYkS0c"
);

/* -------------------------------------------------
   BASIC STATE
------------------------------------------------- */
const route = useRoute();
const router = useRouter();
const propertyId = Number(route.params.id); // /hotels/:id/book

// wizard steps
const STEP_EMAIL = 1;
const STEP_LOGIN = 2;
const STEP_OTP = 3;
const STEP_BOOKING = 4;

const step = ref(STEP_EMAIL); // start at e‑mail input
const loading = ref(false);
const errorMsg = ref("");
const successMsg = ref("");

const email = ref("");
const otp = ref("");
const guestToken = ref(null); // returned by /check‑email
const isLoggedIn = ref(false); // true ⇢ calling /bookings
const isGuestFlow = computed(() => isLoggedIn.value);

const today = new Date().toISOString().split("T")[0];

/* -------------------------------------------------
   BOOKING FORM STATE
------------------------------------------------- */
const form = ref({
  name: "",
  phone: "",
  bed_type: "",
  check_in: "",
  check_out: "",
  guests: 1,
  room_id: null,
});

const availableRooms = ref([]);
const roomCheckPerformed = ref(false);

const minCheckInDate = ref(today);
const minCheckOutDate = computed(() => {
  if (!form.value.check_in) return today;
  const checkInDate = new Date(form.value.check_in);
  checkInDate.setDate(checkInDate.getDate() + 1);
  return checkInDate.toISOString().split("T")[0];
});

/* -------------------------------------------------
   1) CHECK E‑MAIL
------------------------------------------------- */
async function checkEmail() {
  loading.value = true;
  errorMsg.value = "";

  try {
    console.log("📧 Checking email:", email.value);

    const { data } = await axios.post("/check-email", { email: email.value });

    console.log("📩 checkEmail response:", JSON.stringify(data, null, 2));

    /*  data = { exists: bool, message, guest_token? } */
    if (data.exists) {
      console.log("🔐 User exists, must log in.");

      // ✅ Save email and redirect route for after login
      localStorage.setItem("loginRedirectEmail", email.value);
      localStorage.setItem(
        "postLoginRedirect",
        window.location.pathname + window.location.search
      );

      step.value = STEP_LOGIN; // user must log‑in
    } else {
      console.log("👤 Guest user – OTP required:", data.guest_token);
      guestToken.value = data.guest_token;
      step.value = STEP_OTP; // first‑time guest → verify
    }
  } catch (err) {
    console.error("❌ checkEmail error:", err.response?.data || err);
    errorMsg.value = err.response?.data?.message ?? "Could not check e‑mail.";
  } finally {
    loading.value = false;
  }
}

/* -------------------------------------------------
   2) (LOGIN prompt handled in template)           */
/* -------------------------------------------------
   3) VERIFY OTP  (guest flow)
------------------------------------------------- */
async function verifyOtp() {
  loading.value = true;
  errorMsg.value = "";

  try {
    console.log(
      "🔑 Verifying OTP for:",
      email.value,
      " with token:",
      otp.value
    );

    const { data } = await axios.post(
      "/verify-otp",
      {
        email: email.value,
        otp_token: otp.value,
      },
      {
        headers: {
          Accept: "application/json",
        },
      }
    );

    console.log("✅ OTP verified – Response:", JSON.stringify(data, null, 2));

    // 🔐 Store token in localStorage
    // After successful OTP verification
    localStorage.setItem("auth_token", data.token); // already present
    localStorage.setItem("guest_token", otp.value); // add this
    localStorage.setItem("guest_email", email.value); // add this
    axios.defaults.headers.common["Authorization"] = `Bearer ${data.token}`;

    isLoggedIn.value = true;
    step.value = STEP_BOOKING;
    // ✅ Trigger UserHeader to update
    window.syncHeader?.();
  } catch (err) {
    console.error("❌ OTP verification error:", err.response?.data || err);
    errorMsg.value = err.response?.data?.message ?? "OTP verification failed.";
  } finally {
    loading.value = false;
  }
}

/* -------------------------------------------------
   4) ROOM AVAILABILITY
------------------------------------------------- */
const hasSearchParams = () =>
  form.value.bed_type && form.value.check_in && form.value.check_out;

async function fetchAvailableRooms() {
  if (!hasSearchParams()) {
    errorMsg.value = "Please choose bed type and dates first.";
    return;
  }

  loading.value = true;
  errorMsg.value = "";
  successMsg.value = "";
  try {
    const { data } = await axios.get("/rooms/available", {
      params: {
        property_id: propertyId,
        bed_type: form.value.bed_type,
        check_in: form.value.check_in,
        check_out: form.value.check_out,
        guests: form.value.guests,
      },
    });
    availableRooms.value = data;
    roomCheckPerformed.value = true;

    // reset chosen room if it disappeared
    if (!data.find((r) => r.id === form.value.room_id))
      form.value.room_id = null;

    if (!data.length) errorMsg.value = "No rooms match those criteria.";
  } catch (err) {
    errorMsg.value = "Could not fetch rooms.";
  } finally {
    loading.value = false;
  }
}

/* -------------------------------------------------
   4) SUBMIT BOOKING
------------------------------------------------- */
async function submitBooking() {
  errorMsg.value = "";
  successMsg.value = "";

  /* 1) Pre‑flight room */
  await fetchAvailableRooms();
  if (!availableRooms.value.length || !form.value.room_id) {
    errorMsg.value ||= "Select a room first.";
    return;
  }

  /* 2) Build payload to send to backend & later booking API */

  const checkInDate = new Date(form.value.check_in);
  const isWeekend = checkInDate.getDay() === 0 || checkInDate.getDay() === 6; // Sunday = 0, Saturday = 6

  // Read localStorage flags
  const hasGoaOffer = localStorage.getItem("andaman30Offer") === "true";
  const hasKashmirOffer =
    localStorage.getItem("kashmirWeekendOffer") === "true";

  // Apply Goa offer if available (priority over Kashmir)
  let goa_offer = 0;
  let kashmir_offer = 0;

  if (hasGoaOffer) {
    goa_offer = 1;
  } else if (hasKashmirOffer && isWeekend) {
    kashmir_offer = 1;
  }

  const payload = {
    property_id: propertyId,
    room_id: form.value.room_id,
    bed_type: form.value.bed_type,
    check_in: form.value.check_in,
    check_out: form.value.check_out,
    guests: form.value.guests,
    email: email.value,
    guest_token: String(localStorage.getItem("guest_token")), // undefined for registered user
    first_name: form.value.first_name,
    last_name: form.value.last_name,
    phone: form.value.phone,
    goa_offer,
    kashmir_offer,
  };
  console.log(payload, ">>>>>>>>>>>>>>");

  /* 3) Save payload so success page can create booking later */
  localStorage.setItem("pendingBooking", JSON.stringify(payload));

  /* 4) Ask backend to create Stripe Checkout session  */
  try {
    loading.value = true;
    const { data } = await axios.post("/create-stripe-session", payload);

    const stripe = await stripePromise;
    if (!stripe) throw new Error("Stripe JS failed");

    window.location.href = data.url; // <-- redirect
  } catch (e) {
    errorMsg.value = "Could not start payment, try again.";
  } finally {
    loading.value = false;
  }
}

/* -------------------------------------------------
   ON MOUNT — detect auth (registered user)
------------------------------------------------- */
onMounted(async () => {
  try {
    const { data } = await axios.get("/user");
    if (data && data.id) {
      isLoggedIn.value = true;
      step.value = STEP_BOOKING;
      email.value = data.email;
      return;
    }
  } catch {
    // Not a logged-in user
  }

  // Guest flow fallback
  const storedToken = localStorage.getItem("guest_token");
  const storedEmail = localStorage.getItem("guest_email");
  const authToken = localStorage.getItem("auth_token");

  if (storedToken && storedEmail && authToken) {
    guestToken.value = storedToken;
    email.value = storedEmail;
    axios.defaults.headers.common["Authorization"] = `Bearer ${authToken}`;
    isLoggedIn.value = true;
    step.value = STEP_BOOKING;
  }
});

/* -------------------------------------------------
   MISC
------------------------------------------------- */
function resetEmailFlow() {
  step.value = STEP_EMAIL;
  email.value = "";
  otp.value = "";
  guestToken.value = null;
  errorMsg.value = "";
}

function logout() {
  localStorage.removeItem("auth_token");
  localStorage.removeItem("guest_token");
  localStorage.removeItem("guest_email");
  delete axios.defaults.headers.common["Authorization"];

  isLoggedIn.value = false;
  resetEmailFlow();
}
</script>

<template>
  <!-- Guest User Header -->
  <header v-if="step === STEP_BOOKING && isGuestFlow" class="header-bar">
    <div class="header-left">👋 Welcome, {{ email }}</div>
    <button class="logout-btn" @click="logout">Logout</button>
  </header>

  <div class="booking-form-container">
    <h2>Book Your Stay</h2>

    <!-- ───────────────── STEP 1 ───────────────── -->
    <form v-if="step === 1" @submit.prevent="checkEmail">
      <div class="form-group">
        <label>Email</label>
        <input
          v-model="email"
          type="email"
          required
          placeholder="you@example.com"
        />
      </div>
      <button class="submit-btn" :disabled="loading">
        {{ loading ? "Checking…" : "Continue" }}
      </button>
      <p v-if="errorMsg" class="error-msg">{{ errorMsg }}</p>
    </form>

    <!-- ───────────────── STEP 2 ───────────────── -->
    <div v-else-if="step === 2" class="login-prompt">
      <p>
        This e‑mail already exists. Please
        <router-link to="/login">log in</router-link>.
      </p>
      <button class="submit-btn" @click="resetEmailFlow">
        Use another e‑mail
      </button>
    </div>

    <!-- ───────────────── STEP 3 ───────────────── -->
    <form v-else-if="step === 3" @submit.prevent="verifyOtp">
      <p>
        We just created a guest profile for <strong>{{ email }}</strong
        >.<br />
        Enter the OTP you received (simulated).
      </p>

      <div class="form-group">
        <label>OTP</label>
        <input v-model="otp" required placeholder="123456" />
      </div>

      <button class="submit-btn" :disabled="loading">
        {{ loading ? "Verifying…" : "Verify OTP" }}
      </button>
      <p v-if="errorMsg" class="error-msg">{{ errorMsg }}</p>
    </form>

    <!-- ───────────────── STEP 4 ───────────────── -->
    <form v-else @submit.prevent="submitBooking" class="booking-form">
      <!-- Guest extra fields -->
      <template v-if="isGuestFlow">
        <div class="form-row">
          <div class="form-group">
            <label>First Name</label>
            <input
              v-model="form.first_name"
              required
              placeholder="First name"
            />
          </div>
          <div class="form-group">
            <label>Last Name</label>
            <input v-model="form.last_name" required placeholder="Last name" />
          </div>
        </div>
        <div class="form-group">
          <label>Phone</label>
          <input v-model="form.phone" required placeholder="+1234567890" />
        </div>
      </template>

      <!-- Bed type / dates / guests -->
      <div class="form-group">
        <label>Bed Type</label>
        <select v-model="form.bed_type" required>
          <option disabled value="">Select</option>
          <option value="SG">Single</option>
          <option value="DB">Double</option>
          <option value="DX">Delux</option>
          <option value="KC">Kitchen</option>
          <option value="DR">Dormetory</option>
        </select>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label>Check‑in</label>
          <input
            type="date"
            v-model="form.check_in"
            :min="minCheckInDate"
            required
          />
        </div>
        <div class="form-group">
          <label>Check‑out</label>
          <input
            type="date"
            v-model="form.check_out"
            :min="minCheckOutDate"
            required
          />
        </div>
      </div>

      <div class="form-group">
        <label>Guests</label>
        <input type="number" v-model.number="form.guests" min="1" required />
      </div>

      <!-- Check Rooms button -->
      <div class="form-group">
        <button
          type="button"
          class="submit-btn"
          @click="fetchAvailableRooms"
          :disabled="loading"
        >
          {{ loading ? "Checking…" : "Check Rooms" }}
        </button>
      </div>

      <!-- Room dropdown -->
      <div class="form-group" v-if="availableRooms.length">
        <label>Select Room</label>
        <select v-model="form.room_id" required>
          <option disabled value="">Choose room</option>
          <option v-for="r in availableRooms" :key="r.id" :value="r.id">
            {{ r.room_no }} — max {{ r.max_guest }}
          </option>
        </select>
      </div>
      <p v-else-if="roomCheckPerformed" class="error-msg">
        No rooms available for that search.
      </p>

      <!-- Confirm booking -->
      <div class="form-group">
        <button class="submit-btn" :disabled="loading">
          {{ loading ? "Booking…" : "Confirm Booking" }}
        </button>
      </div>

      <p v-if="errorMsg" class="error-msg">{{ errorMsg }}</p>
      <p v-if="successMsg" class="success-msg">{{ successMsg }}</p>
    </form>
  </div>
</template>

<style scoped>
/* same CSS you already had …  (kept intact) */
.booking-form-container {
  max-width: 600px;
  margin: 40px auto;
  background: #f9fafb;
  padding: 30px;
  border-radius: 12px;
  box-shadow: 0 6px 18px rgba(0, 0, 0, 0.06);
  font-family: "Segoe UI", sans-serif;
}
h2 {
  text-align: center;
  color: #4f46e5;
  margin-bottom: 20px;
}
.form-group {
  margin-bottom: 16px;
}
label {
  font-weight: 600;
  margin-bottom: 6px;
  color: #374151;
}
input,
select {
  width: 100%;
  padding: 10px;
  border-radius: 8px;
  border: 1px solid #d1d5db;
  font-size: 1rem;
  outline: none;
}
input:focus,
select:focus {
  border-color: #4f46e5;
}
.form-row {
  display: flex;
  gap: 16px;
}
.form-row .form-group {
  flex: 1;
}
.submit-btn {
  width: 100%;
  background: #4f46e5;
  color: #fff;
  font-weight: 600;
  padding: 12px;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  transition: background 0.3s;
}
.submit-btn:disabled {
  background: #a5b4fc;
  cursor: not-allowed;
}
.submit-btn:not(:disabled):hover {
  background: #3730a3;
}
.error-msg {
  color: #dc2626;
  font-weight: bold;
  margin-top: 12px;
  text-align: center;
}
.success-msg {
  color: #059669;
  font-weight: bold;
  margin-top: 12px;
  text-align: center;
}
.login-prompt {
  text-align: center;
}

.header-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  background: #4f46e5;
  color: #fff;
  padding: 12px 20px;
  border-radius: 10px;
  margin-bottom: 20px;
  box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
}
.logout-btn {
  background: #ef4444;
  border: none;
  padding: 8px 16px;
  color: #fff;
  font-weight: 600;
  border-radius: 6px;
  cursor: pointer;
  transition: background 0.3s;
}
.logout-btn:hover {
  background: #b91c1c;
}
</style>
