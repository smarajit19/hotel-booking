<template>
  <div class="layout-wrapper">
    <!-- Sidebar -->
    <Nav />

    <div class="main-content-area">
      <!-- Header -->
      <Header />

      <!-- Main Content -->
      <main class="content">
        <div class="property-form-container">
          <h2>Add New Property</h2>

          <form @submit.prevent="submitProperty" class="property-form">
            <!-- BASIC INFO -->
            <label>
              Name:
              <input
                v-model="form.name"
                placeholder="Enter property name"
                required
              />
            </label>

            <label>
              Property Type:
              <select v-model="form.property_type" required>
                <option value="">Select type</option>
                <option value="hotel">Hotel</option>
                <option value="apartment">Apartment</option>
                <option value="resort">Resort</option>
                <option value="villa">Villa</option>
                <option value="homestay">Homestay</option>
              </select>
            </label>

            <!-- LOCATION -->
            <label>
              Address:
              <input
                v-model="form.address"
                placeholder="Street / Area"
                required
              />
            </label>

            <label>
              City:
              <input v-model="form.city" placeholder="Enter city" required />
            </label>

            <label>
              State / Region:
              <input
                v-model="form.state"
                placeholder="e.g. West Bengal"
                required
              />
            </label>

            <label>
              PIN Code:
              <input
                v-model="form.pin_code"
                placeholder="Enter PIN / ZIP"
                required
              />
            </label>

            <!-- CONTACT -->
            <label>
              Phone:
              <input
                v-model="form.phone"
                placeholder="+91 XXXXX-XXXXX"
                required
              />
            </label>

            <!-- HOST -->
            <label>
              Host Name:
              <input
                v-model="form.host_name"
                placeholder="Owner or Manager name"
                required
              />
            </label>

            <!-- LIMITS -->
            <label>
              Max Guests:
              <input
                v-model.number="form.max_guests"
                type="number"
                min="1"
                placeholder="Total allowed guests"
                required
              />
            </label>

            <!-- LANDMARKS -->
            <label>
              Nearby Landmarks:
              <input
                v-model="form.nearby_landmarks"
                placeholder="e.g. 500m from Digha Beach"
              />
            </label>

            <!-- TRANSPORTATION -->
            <fieldset class="transport">
              <legend>Transportation Options:</legend>
              <label
                ><input
                  type="checkbox"
                  value="airport-shuttle"
                  v-model="form.transport_options"
                />
                Airport Shuttle</label
              >
              <label
                ><input
                  type="checkbox"
                  value="taxi"
                  v-model="form.transport_options"
                />
                Taxi</label
              >
              <label
                ><input
                  type="checkbox"
                  value="local-bus"
                  v-model="form.transport_options"
                />
                Local Bus</label
              >
            </fieldset>

            <!-- DESCRIPTION -->
            <label>
              Description:
              <textarea
                v-model="form.description"
                placeholder="Write a short description"
                required
              ></textarea>
            </label>

            <!-- CHECK-IN / CHECK-OUT -->
            <label>
              Check-in Time:
              <input v-model="form.check_in_time" type="time" required />
            </label>

            <label>
              Check-out Time:
              <input v-model="form.check_out_time" type="time" required />
            </label>

            <!-- CHECK-IN / CHECK-OUT -->

            <label>
              Latitude :
              <input
                v-model.number="form.lat"
                type="number"
                step="0.0001"
                required
                placeholder="Enter decimal value"
              />
            </label>

            <label>
              Longitude :
              <input
                v-model.number="form.lon"
                type="number"
                step="0.0001"
                required
                placeholder="Enter decimal value"
              />
            </label>

            <!-- MEALS -->
            <label>
              Meals Provided?
              <select v-model="form.meals_provided" required>
                <option value="">Select option</option>
                <option value="none">None</option>
                <option value="breakfast">Breakfast Only</option>
                <option value="all-meals">All Meals</option>
              </select>
            </label>

            <!-- COVER IMAGE -->
            <label>
              Cover Image URL:
              <input
                v-model="form.cover_image"
                placeholder="https://example.com/cover.jpg"
              />
            </label>

            <!-- AMENITIES -->
            <fieldset class="amenities">
              <legend>Amenities:</legend>
              <label
                ><input type="checkbox" value="wifi" v-model="form.amenities" />
                Wi‑Fi</label
              >
              <label
                ><input
                  type="checkbox"
                  value="parking"
                  v-model="form.amenities"
                />
                Parking</label
              >
              <label
                ><input type="checkbox" value="ac" v-model="form.amenities" />
                AC</label
              >
              <label
                ><input type="checkbox" value="pool" v-model="form.amenities" />
                Pool</label
              >
              <label
                ><input
                  type="checkbox"
                  value="pet-friendly"
                  v-model="form.amenities"
                />
                Pet‑friendly</label
              >
            </fieldset>

            <!-- PAYMENT OPTIONS -->
            <fieldset class="payments">
              <legend>Payment Options:</legend>
              <label
                ><input
                  type="checkbox"
                  value="upi"
                  v-model="form.payment_options"
                />
                UPI</label
              >
              <label
                ><input
                  type="checkbox"
                  value="card"
                  v-model="form.payment_options"
                />
                Credit Card</label
              >
              <label
                ><input
                  type="checkbox"
                  value="cash"
                  v-model="form.payment_options"
                />
                Cash</label
              >
            </fieldset>
            <!-- average price -->
             <label>
              Average Price :
              <input
                v-model.number="form.average_price"
                type="number"
                min="1"
                placeholder="Total allowed guests"
                required
              />
            </label>

            <button type="submit">Submit Property</button>
          </form>
        </div>
      </main>

      <!-- Footer -->
      <Footer />
    </div>
  </div>
</template>

<script>
import axios from "axios";
import Header from "@/components/layout/Header.vue";
import Nav from "@/components/layout/Nav.vue";
import Footer from "@/components/layout/Footer.vue";
import { loadStripe } from "@stripe/stripe-js";
const stripePromise = loadStripe(
  "pk_test_51K3mDVSHGH42u9oKQLmFHnlGlCF1v9VVIJJT7TrltQC3w1XX49bAUA9qJzn3yy5qhTysaPLBM8ZmzDuJ3TWPxA6q00vkvYkS0c"
);

axios.defaults.baseURL = "http://localhost:8000/api";

export default {
  name: "AddProperty",
  components: { Header, Nav, Footer },
  data() {
    return {
      form: {
        name: "",
        property_type: "",
        address: "",
        city: "",
        state: "",
        pin_code: "",
        phone: "",
        host_name: "",
        max_guests: null,
        nearby_landmarks: "",
        transport_options: [],
        description: "",
        check_in_time: "",
        check_out_time: "",
        meals_provided: "",
        cover_image: "",
        amenities: [],
        payment_options: [],
        lat: "",
        lon: "",
        average_price: "",
      },
    };
  },

  methods: {
    async submitProperty() {
      try {
        const token = localStorage.getItem("token");
        if (!token) {
          alert("You must log in first");
          this.$router.push("/login");
          return;
        }

        const userData = JSON.parse(localStorage.getItem("userData"));
        if (!userData || !userData.id) {
          alert("User ID is missing from localStorage.");
          return;
        }

        // Step 1: Send the property data to backend to create Stripe session (and property if backend does it)
        const propertyData = {
          ...this.form,
          user_id: userData.id, // Add user ID from localStorage to the property data
        };

        const { data } = await axios.post(
          "/create-stripe-session-property",
          propertyData
        );

        // Check if response contains the URL
        if (!data.url) {
          throw new Error("Stripe session creation failed: No URL received");
        }

        // Step 2: Redirect to Stripe Checkout session
        const stripe = await stripePromise;
        if (!stripe) throw new Error("Stripe JS failed");

        // Redirect the user to the Stripe checkout page
        console.log(data.url, ">>>>>");
        window.location.href = data.url;
      } catch (err) {
        console.error("Error details:", err.response?.data || err.message);
        alert("Failed to submit property or create Stripe session.");
      }
    },
  },
};
</script>

<style scoped>
.layout-wrapper {
  display: flex;
  min-height: 100vh;
}

.main-content-area {
  flex: 1;
  display: flex;
  flex-direction: column;
  margin-left: 220px;
  width: calc(100% - 220px);
}

@media (max-width: 768px) {
  .main-content-area {
    margin-left: 0;
    width: 100%;
  }
}

.content {
  flex: 1;
  padding: 24px;
}

.property-form-container {
  max-width: 560px;
  margin: 0 auto;
  background: #fff;
  padding: 32px;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}

.property-form {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.property-form label,
.property-form textarea,
.property-form input,
.property-form select,
.amenities label,
.transport label,
.payments label {
  display: flex;
  flex-direction: column;
  font-weight: 500;
  color: #333;
  gap: 6px;
}

.property-form input,
.property-form textarea,
.property-form select {
  padding: 10px;
  border: 1px solid #ccc;
  border-radius: 8px;
  font-size: 14px;
  transition: border-color 0.3s ease;
}

.property-form input:focus,
.property-form textarea:focus,
.property-form select:focus {
  outline: none;
  border-color: #4f46e5;
}

fieldset {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 12px 16px;
}

legend {
  padding: 0 6px;
  font-size: 14px;
  font-weight: 600;
}

.property-form button {
  background-color: #4f46e5;
  color: #fff;
  border: none;
  padding: 12px;
  font-size: 16px;
  border-radius: 8px;
  cursor: pointer;
  transition: background 0.3s ease;
}

.property-form button:hover {
  background-color: #3730a3;
}
</style>
